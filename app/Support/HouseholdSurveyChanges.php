<?php

namespace App\Support;

use App\Models\Cistern;
use App\Models\CommunityHousehold;
use App\Models\EmployeeActivity;
use App\Models\Household;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The household form also saves the "Door to door survey" answers (cisterns, structures, house in
 * town…) in three tables of their own: cisterns, structures and community_households. These rows are
 * saved on every add / edit, even when nothing was filled in.
 *
 * They are not shown as lines of their own ("added cistern", "added structure"…): their answers are
 * part of the household's line, as on the form:
 *   "Leqa added household Muhammad Najada" · Show details: … Cisterns: 2 · Kitchens: 1
 * Empty answers are not logged at all.
 */
class HouseholdSurveyChanges
{
    public const MODELS = [
        Cistern::class,
        \App\Models\Structure::class,
        CommunityHousehold::class,
    ];

    /** Lines written by the migration that merged the older separate lines. */
    public const MERGED = [
        'create' => 'Household created (survey answers merged from earlier lines).',
        'update' => 'Household updated (survey answers merged from earlier lines).',
    ];

    private const DESCRIPTIONS = ['create' => 'Household created.', 'update' => 'Household updated.'];

    /** A household line older than this is never folded into (another request, a stale test…). */
    private const SAME_REQUEST_SECONDS = 600;

    /** @var array<string, EmployeeActivity> "connection|household id" => the household line of this request */
    private static array $lines = [];

    /** @var array<string, true> households deleted in this request */
    private static array $deleted = [];

    public static function handles(Model $model): bool
    {
        return in_array(get_class($model), self::MODELS, true);
    }

    /**
     * Called each time a household line is written in this request, so the survey answers saved
     * right after it go into the same line.
     */
    public static function remember(EmployeeActivity $activity): void
    {
        $key = $activity->getConnection()->getName() . '|' . $activity->subject_id;
        unset(self::$lines[$key]);
        if ($activity->action === 'delete') {
            self::$deleted[$key] = true;
        } elseif (in_array($activity->action, ['create', 'update'], true) && $activity->exists) {
            self::$lines[$key] = $activity;
        }
    }

    /** The request is over. */
    public static function forget(): void
    {
        self::$lines = [];
        self::$deleted = [];
    }

    /**
     * The answers of one survey row, without its link to the household and its own keys.
     */
    public static function answers(array $values): array
    {
        unset($values['id'], $values['household_id'], $values['created_at'], $values['updated_at']);

        return $values;
    }

    /**
     * One survey row was added, changed or deleted.
     */
    public static function add(Model $row, string $action, array $old, array $new, ?object $user, string $source): void
    {
        // Imports and the mobile app: the household itself is counted; its survey rows are not.
        if (ActivityBatch::active()) {
            return;
        }

        $householdId = $row->getAttribute('household_id') ?? $row->getRawOriginal('household_id');
        if (!$householdId) {
            return;
        }
        $connection = $row->getConnectionName();
        // The resolved name: one model may say "mysql", another nothing (the default).
        $key = $row->getConnection()->getName() . '|' . $householdId;

        [$old, $new] = self::pair($action, self::answers($old), self::answers($new));
        if ($new === []) {
            return;
        }

        // The household was deleted with its survey rows: its own "deleted" line says it all.
        if ($action === 'delete'
            && (isset(self::$deleted[$key]) || !Household::on($connection)->whereKey($householdId)->exists())) {
            return;
        }

        $earlier = self::$lines[$key] ?? null;
        if ($earlier && self::canFoldInto($earlier, $user, $source)) {
            self::fold($earlier, $old, $new);

            return;
        }

        $household = Household::on($connection)->find($householdId);
        $activity = new EmployeeActivity();
        $activity->setConnection($connection);
        $activity->fill([
            'user_id' => $user ? $user->id : null,
            'employee_name' => $user ? mb_substr($user->name ?: ($user->fname ?: $user->email), 0, 255) : null,
            'action' => 'update',
            'section' => 'households',
            'description' => self::DESCRIPTIONS['update'],
            'subject_type' => Household::class,
            'subject_id' => (string) $householdId,
            'subject_name' => self::householdName($household, $householdId),
            'old_values' => $old,
            'new_values' => $new,
            'source' => $source,
            'created_at' => now(),
        ]);
        ActivityRecorder::save($activity);
        self::remember($activity);
    }

    /**
     * Old and new answers as one change: added rows start from "empty", deleted rows end there.
     * Answers that are empty on both sides are dropped.
     *
     * @return array{0: array, 1: array}
     */
    public static function pair(string $action, array $old, array $new): array
    {
        if ($action === 'create') {
            $new = ActivityChanges::withoutEmpty($new);
            $old = array_fill_keys(array_keys($new), null);
        } elseif ($action === 'delete') {
            $old = ActivityChanges::withoutEmpty($old);
            $new = array_fill_keys(array_keys($old), null);
        }

        return ActivityChanges::onlyReal($old, $new);
    }

    /**
     * Old and new values of a household line with more survey answers added: the line's own first
     * old value and the latest new value win. An "added" line keeps no old values.
     *
     * @return array{0: array, 1: array}
     */
    public static function merge(string $action, array $lineOld, array $lineNew, array $old, array $new): array
    {
        if ($action === 'create') {
            return [[], ActivityChanges::withoutEmpty(array_merge($lineNew, $new))];
        }

        return ActivityChanges::onlyReal(array_merge($old, $lineOld), array_merge($lineNew, $new));
    }

    public static function householdName(?Household $household, $householdId): string
    {
        return mb_substr(
            (string) ($household ? ($household->english_name ?: $household->arabic_name ?: $householdId) : 'Household #' . $householdId),
            0,
            255
        );
    }

    private static function canFoldInto(EmployeeActivity $earlier, ?object $user, string $source): bool
    {
        if ((string) $earlier->user_id !== (string) ($user->id ?? '') || $earlier->source !== $source) {
            return false;
        }
        $removed = self::removedTable();
        $db = DB::connection($earlier->getConnectionName());
        if (!$db->getSchemaBuilder()->hasTable($removed)) {
            return false;
        }

        // Still there (not archived or cleaned meanwhile) and written moments ago.
        return EmployeeActivity::on($earlier->getConnectionName())
            ->whereKey($earlier->getKey())
            ->where('created_at', '>=', now()->subSeconds(self::SAME_REQUEST_SECONDS))
            ->exists();
    }

    /**
     * Activities are never edited: the household line is written again with the answers added,
     * and the earlier one goes to the removed table.
     */
    private static function fold(EmployeeActivity $earlier, array $old, array $new): void
    {
        [$lineOld, $lineNew] = self::merge(
            $earlier->action,
            (array) $earlier->old_values,
            (array) $earlier->new_values,
            $old,
            $new
        );

        $line = new EmployeeActivity();
        $line->setConnection($earlier->getConnectionName());
        $line->fill(array_merge($earlier->only([
            'user_id', 'employee_name', 'action', 'section', 'description',
            'subject_type', 'subject_id', 'subject_name', 'source',
        ]), [
            'old_values' => $lineOld ?: null,
            'new_values' => $lineNew ?: null,
            // Keep the line where it was in the list.
            'created_at' => $earlier->getRawOriginal('created_at'),
        ]));

        DB::connection($earlier->getConnectionName())->transaction(function () use ($line, $earlier) {
            ActivityRecorder::write($line);
            ActivityArchive::moveIds(ActivityArchive::mainTable(), self::removedTable(), [$earlier->getKey()]);
        });

        self::remember($line);
    }

    private static function removedTable(): string
    {
        return (string) config('employee_activities.removed_table', 'employee_activities_removed');
    }
}
