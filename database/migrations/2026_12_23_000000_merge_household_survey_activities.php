<?php

use App\Models\Household;
use App\Support\ActivityArchive;
use App\Support\HouseholdSurveyChanges;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The household form saves its "Door to door survey" answers in three tables (cisterns, structures,
 * community_households), and each was logged as a line of its own: "added cistern …", "added
 * structure …", most of them with no answer at all.
 *
 * Each of those lines is folded into the household's line of the same save (same employee, a few
 * moments before), or into one "updated household" line when there is none. Lines without any answer
 * are simply removed. Every original line is moved to the removed table: nothing is deleted.
 * New lines are written to the activities table (the daily archive run moves old ones on).
 *
 * Rolling back deletes the lines written here and moves the originals back.
 */
return new class extends Migration
{
    /** A survey row is saved right after its household, in the same request. */
    private const BEFORE_SECONDS = 120;
    private const AFTER_SECONDS = 5;

    private const TABLES = [
        App\Models\Cistern::class => 'cisterns',
        App\Models\Structure::class => 'structures',
        App\Models\CommunityHousehold::class => 'community_households',
    ];

    public function up()
    {
        $removed = $this->removedTable();
        if (!Schema::hasTable($removed)) {
            return;
        }

        foreach ([ActivityArchive::mainTable(), ActivityArchive::table()] as $table) {
            if (Schema::hasTable($table)) {
                $this->merge($table, $removed);
            }
        }
    }

    public function down()
    {
        $main = ActivityArchive::mainTable();
        $removed = $this->removedTable();
        if (!Schema::hasTable($removed)) {
            return;
        }

        foreach ([$main, ActivityArchive::table()] as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            $merged = DB::table($table)->whereIn('description', array_values(HouseholdSurveyChanges::MERGED))->get();
            foreach ($merged as $line) {
                // The household line it replaced: same household, time, employee and source.
                $ids = $this->sameLine(DB::table($removed), $line)
                    ->whereNotIn('description', array_values(HouseholdSurveyChanges::MERGED))
                    ->pluck('id')->all();
                DB::transaction(function () use ($main, $removed, $table, $line, $ids) {
                    ActivityArchive::moveIds($removed, $main, $ids);
                    DB::table($table)->where('id', $line->id)->delete();
                });
            }
        }

        $ids = DB::table($removed)->whereIn('subject_type', array_keys(self::TABLES))->pluck('id')->all();
        ActivityArchive::moveIds($removed, $main, $ids);
    }

    private function merge(string $table, string $removed): void
    {
        $main = ActivityArchive::mainTable();
        $groups = [];

        DB::table($table)->whereIn('subject_type', array_keys(self::TABLES))->orderBy('id')
            ->chunkById(500, function ($rows) use ($table, &$groups) {
                foreach ($rows as $row) {
                    $old = json_decode((string) $row->old_values, true) ?: [];
                    $new = json_decode((string) $row->new_values, true) ?: [];
                    $householdId = $new['household_id'] ?? $old['household_id'] ?? $this->householdOf($row);
                    $action = in_array($row->action, ['create', 'delete'], true) ? $row->action : 'update';
                    [$old, $new] = HouseholdSurveyChanges::pair(
                        $action,
                        HouseholdSurveyChanges::answers($old),
                        HouseholdSurveyChanges::answers($new)
                    );

                    $line = $householdId ? $this->householdLine($table, $row, $householdId) : null;
                    $key = $line
                        ? 'line:' . $line->id
                        : 'alone:' . $row->user_id . '|' . $householdId . '|' . $row->source . '|' . substr((string) $row->created_at, 0, 16);

                    if (!isset($groups[$key])) {
                        $groups[$key] = ['line' => $line, 'household_id' => $householdId, 'last' => $row, 'ids' => [], 'old' => [], 'new' => []];
                    }
                    $groups[$key]['ids'][] = $row->id;
                    $groups[$key]['last'] = $row;
                    // The first old value and the last new value of each answer.
                    $groups[$key]['old'] = array_merge($old, $groups[$key]['old']);
                    $groups[$key]['new'] = array_merge($groups[$key]['new'], $new);
                }
            });

        foreach ($groups as $group) {
            [$old, $new] = \App\Support\ActivityChanges::onlyReal($group['old'], $group['new']);
            $line = $group['line'];
            $insert = null;

            if ($new !== [] && $line) {
                [$lineOld, $lineNew] = HouseholdSurveyChanges::merge(
                    $line->action,
                    json_decode((string) $line->old_values, true) ?: [],
                    json_decode((string) $line->new_values, true) ?: [],
                    $old,
                    $new
                );
                $insert = [
                    'user_id' => $line->user_id,
                    'employee_name' => $line->employee_name,
                    'action' => $line->action,
                    'section' => $line->section,
                    'description' => HouseholdSurveyChanges::MERGED[$line->action],
                    'subject_type' => $line->subject_type,
                    'subject_id' => $line->subject_id,
                    'subject_name' => $line->subject_name,
                    'old_values' => $lineOld ? json_encode($lineOld, JSON_UNESCAPED_UNICODE) : null,
                    'new_values' => $lineNew ? json_encode($lineNew, JSON_UNESCAPED_UNICODE) : null,
                    'source' => $line->source,
                    'created_at' => $line->created_at,
                ];
            } elseif ($new !== [] && $group['household_id']) {
                $last = $group['last'];
                $insert = [
                    'user_id' => $last->user_id,
                    'employee_name' => $last->employee_name,
                    'action' => 'update',
                    'section' => 'households',
                    'description' => HouseholdSurveyChanges::MERGED['update'],
                    'subject_type' => Household::class,
                    'subject_id' => (string) $group['household_id'],
                    'subject_name' => HouseholdSurveyChanges::householdName(Household::find($group['household_id']), $group['household_id']),
                    'old_values' => json_encode($old, JSON_UNESCAPED_UNICODE),
                    'new_values' => json_encode($new, JSON_UNESCAPED_UNICODE),
                    'source' => $last->source,
                    'created_at' => $last->created_at,
                ];
            }

            $move = $group['ids'];
            if ($insert && $line) {
                $move[] = $line->id;
            }

            DB::transaction(function () use ($main, $table, $removed, $insert, $move) {
                if ($insert) {
                    DB::table($main)->insert($insert);
                }
                ActivityArchive::moveIds($table, $removed, $move);
            });
        }
    }

    /**
     * The household line saved together with this survey row, if any.
     */
    private function householdLine(string $table, object $row, $householdId): ?object
    {
        $at = Carbon::parse($row->created_at);

        return $this->who(DB::table($table), $row)
            ->where('subject_type', Household::class)
            ->where('subject_id', (string) $householdId)
            ->whereIn('action', ['create', 'update'])
            ->whereBetween('created_at', [
                $at->copy()->subSeconds(self::BEFORE_SECONDS)->format('Y-m-d H:i:s'),
                $at->copy()->addSeconds(self::AFTER_SECONDS)->format('Y-m-d H:i:s'),
            ])
            ->orderByDesc('created_at')->orderByDesc('id')
            ->first();
    }

    /** Same employee and source (either may be empty). */
    private function who($query, object $row)
    {
        return $query
            ->when($row->user_id === null, function ($q) {
                $q->whereNull('user_id');
            }, function ($q) use ($row) {
                $q->where('user_id', $row->user_id);
            })
            ->when($row->source === null, function ($q) {
                $q->whereNull('source');
            }, function ($q) use ($row) {
                $q->where('source', $row->source);
            });
    }

    private function sameLine($query, object $line)
    {
        return $this->who($query, $line)
            ->where('subject_type', $line->subject_type)
            ->where('subject_id', $line->subject_id)
            ->where('action', $line->action)
            ->where('created_at', $line->created_at);
    }

    /** Old lines may not hold the household: read it from the survey row, if it is still there. */
    private function householdOf(object $row)
    {
        $table = self::TABLES[$row->subject_type] ?? null;
        if (!$table || !$row->subject_id || !Schema::hasTable($table)) {
            return null;
        }

        return DB::table($table)->where('id', $row->subject_id)->value('household_id');
    }

    private function removedTable(): string
    {
        return (string) config('employee_activities.removed_table', 'employee_activities_removed');
    }
};
