<?php

namespace App\Support;

use App\Models\Community;
use App\Models\EnergySystem;
use Illuminate\Support\Facades\DB;

/**
 * Finds employee activities that are not employee work and only fill the log:
 * values the platform recalculated by itself when a page was opened, and saves
 * that changed nothing. Used by employee-activities:clean, which moves them
 * to the removed table (nothing is deleted).
 */
class ActivityCleanup
{
    public const RULES = [
        'recalculated_cost' => 'Energy system total cost / number of families recalculated by the platform when a page was opened (not an employee edit)',
        'recalculated_counts' => 'Community household / people counts recalculated for many communities at once when a page was opened',
        'no_change' => 'Saved without a real change (same value written in another form, e.g. 0 → false)',
        'flip_back' => 'Changed and changed back in the same second (e.g. incident status 1 → 34 → 1 when the incidents page was opened)',
        'empty' => 'No record and no values',
    ];

    /** Community fields the communities list used to recalculate (and log) on every visit. */
    private const COMMUNITY_COUNT_FIELDS = ['number_of_household', 'number_of_people', 'camera_service', 'camera_service_beginning_year'];

    /** Energy system fields only the platform writes (the energy cost page recalculates them on every visit). */
    private const ENERGY_SYSTEM_RECALCULATED = ['total_costs', 'number_of_families'];

    /** Fields that never count as a change on their own. */
    private const TIMESTAMPS = ['updated_at', 'created_at'];

    /**
     * Staff can type community counts by hand, one community at a time. Only this many or more
     * communities "edited" by the same person in the same second are treated as a recalculation.
     */
    private const COUNTS_BURST = 3;

    private const CHUNK = 1000;

    public static function removedTable(): string
    {
        return (string) config('employee_activities.removed_table', 'employee_activities_removed');
    }

    /**
     * @return array<string, int[]> rule => activity ids
     */
    public static function find(string $table): array
    {
        $found = array_fill_keys(array_keys(self::RULES), []);
        $countCandidates = [];
        $sameSecond = [];

        DB::connection((new \App\Models\EmployeeActivity())->getConnectionName())
            ->table($table)
            ->select(['id', 'user_id', 'action', 'section', 'subject_type', 'subject_id', 'subject_name', 'description', 'old_values', 'new_values', 'created_at'])
            ->orderBy('id')
            ->chunkById(self::CHUNK, function ($rows) use (&$found, &$countCandidates, &$sameSecond) {
                foreach ($rows as $row) {
                    $rule = self::rule($row);
                    if ($rule === 'recalculated_counts') {
                        $countCandidates[$row->user_id . '|' . $row->created_at][] = (int) $row->id;
                    } elseif ($rule !== null) {
                        $found[$rule][] = (int) $row->id;
                    } elseif ($row->action === 'update' && $row->subject_id !== null) {
                        $key = $row->subject_type . '|' . $row->subject_id . '|' . $row->user_id . '|' . $row->created_at;
                        $sameSecond[$key][] = [(int) $row->id, self::values($row->old_values), self::values($row->new_values)];
                    }
                }
            });

        foreach ($countCandidates as $ids) {
            if (count($ids) >= self::COUNTS_BURST) {
                array_push($found['recalculated_counts'], ...$ids);
            }
        }

        foreach ($sameSecond as $updates) {
            if (count($updates) >= 2 && self::endsWhereItStarted($updates)) {
                array_push($found['flip_back'], ...array_column($updates, 0));
            }
        }

        return $found;
    }

    /**
     * Several updates of one record in the same second (in id order) that, taken together,
     * leave every field as it was before the first one.
     *
     * @param  array<int, array{0: int, 1: array, 2: array}>  $updates  [id, old, new]
     */
    private static function endsWhereItStarted(array $updates): bool
    {
        $start = [];
        $end = [];
        foreach ($updates as [, $old, $new]) {
            foreach ($old as $field => $value) {
                if (!array_key_exists($field, $start)) {
                    $start[$field] = $value;
                }
            }
            foreach ($new as $field => $value) {
                $end[$field] = $value;
            }
        }
        foreach ($end as $field => $value) {
            if (!array_key_exists($field, $start) || !ActivityChanges::same($start[$field], $value)) {
                return false;
            }
        }

        return $end !== [];
    }

    /**
     * The rule a row matches, or null when it is real work and stays.
     * 'recalculated_counts' is only a candidate here; find() keeps it only inside a burst.
     */
    public static function rule(object $row): ?string
    {
        $old = self::values($row->old_values);
        $new = self::values($row->new_values);

        if ($row->action === 'update') {
            [$o, $n] = ActivityChanges::onlyReal($old, $new);
            $fields = array_values(array_diff(array_unique(array_merge(array_keys($o), array_keys($n))), self::TIMESTAMPS));

            if (!$fields) {
                return 'no_change';
            }
            if ($row->subject_type === EnergySystem::class && !array_diff($fields, self::ENERGY_SYSTEM_RECALCULATED)) {
                return 'recalculated_cost';
            }
            if ($row->subject_type === Community::class && !array_diff($fields, self::COMMUNITY_COUNT_FIELDS)) {
                return 'recalculated_counts';
            }

            return null;
        }

        if (!in_array($row->action, ['login', 'logout'], true)
            && !$row->subject_id && trim((string) $row->subject_name) === ''
            && trim((string) $row->description) === ''
            && !ActivityChanges::withoutEmpty($old) && !ActivityChanges::withoutEmpty($new)) {
            return 'empty';
        }

        return null;
    }

    private static function values($values): array
    {
        if (is_string($values)) {
            $values = json_decode($values, true);
        }

        return is_array($values) ? $values : [];
    }
}
