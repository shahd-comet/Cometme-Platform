<?php

namespace App\Support;

use App\Models\EmployeeActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * What the mobile app / API changes (no employee) is written as ONE line per day:
 *   "Mobile app synced 120 public structures and 45 other records"
 *   Public structures updated: 120 · Internet users updated: 40 · Internet users added: 5 · Added: …
 * Each request's changes are folded into today's line: a new line is written with the totals and
 * the earlier one is moved to the removed table (activities are never edited or deleted),
 * as with a farmer's component changes (AgricultureComponentChanges).
 */
class ApiActivityDay
{
    public const DESCRIPTION = 'Synced records from the mobile app.';

    /** Lines written by the migration that summarized the older per-record API lines. */
    public const MERGED = 'Synced records (merged from earlier lines).';

    /** How many added record names the line lists. */
    private const NAMES = 50;

    private const VERBS = ['create' => 'added', 'update' => 'updated', 'archive' => 'archived',
        'restore' => 'restored', 'delete' => 'deleted'];

    /**
     * Write the changes of one request into today's line.
     *
     * @param  EmployeeActivity[]  $items
     */
    public static function write(array $items): void
    {
        if (!$items) {
            return;
        }

        $connection = $items[0]->getConnectionName();
        $earlier = self::todaysLine($connection);
        $summary = self::summary($items, $earlier);

        if (!$earlier) {
            ActivityRecorder::write($summary);

            return;
        }

        DB::connection($connection)->transaction(function () use ($summary, $earlier) {
            ActivityRecorder::write($summary);
            ActivityArchive::moveIds(ActivityArchive::mainTable(), self::removedTable(), [$earlier->id]);
        });
    }

    /**
     * One summary line for these changes, added to an earlier line's totals when given.
     *
     * @param  EmployeeActivity[]  $items
     */
    public static function summary(array $items, ?EmployeeActivity $earlier = null): EmployeeActivity
    {
        $counts = [];       // "Public structures updated" => 12
        $types = [];        // "public structures" => [class, section]
        $added = [];        // names of added records
        $more = 0;          // added records beyond the listed names

        if ($earlier) {
            foreach ((array) $earlier->new_values as $key => $value) {
                if ($key === 'Added') {
                    [$names, $more] = self::splitNames((string) $value);
                    foreach ($names as $name) {
                        $added[$name] = true;
                    }
                } elseif (is_numeric($value)) {
                    $counts[$key] = (int) $value;
                }
            }
            $types[self::typeOf((string) array_key_first($counts))] = [$earlier->subject_type, $earlier->section];
        }

        foreach ($items as $item) {
            $plural = Str::plural(ActivityCatalog::label((string) $item->subject_type) ?: 'record');
            $key = Str::ucfirst($plural) . ' ' . (self::VERBS[$item->action] ?? $item->action);
            $counts[$key] = ($counts[$key] ?? 0) + 1;
            $types[mb_strtolower($plural)] = [$item->subject_type, $item->section];
            if ($item->action === 'create') {
                $added[(string) ($item->subject_name ?: '#' . $item->subject_id)] = true;
            }
        }

        // Records per type, from the counts: "Public structures updated" + "Public structures added"…
        $perType = [];
        foreach ($counts as $key => $count) {
            $type = self::typeOf($key);
            $perType[$type] = ($perType[$type] ?? 0) + $count;
        }
        arsort($perType);
        $mainType = (string) array_key_first($perType);
        $mainCount = $perType[$mainType];
        $total = array_sum($perType);
        [$class, $section] = $types[$mainType] ?? [$items[0]->subject_type, $items[0]->section];

        $what = $mainCount . ' ' . ($mainCount === 1 ? Str::singular($mainType) : $mainType);
        if ($total > $mainCount) {
            $other = $total - $mainCount;
            $what .= ' and ' . $other . ' other ' . Str::plural('record', $other);
        }

        $values = $counts;
        if ($added) {
            $names = array_keys($added);
            $listed = array_slice($names, 0, self::NAMES);
            $more += count($names) - count($listed);
            $values['Added'] = implode(', ', $listed) . ($more > 0 ? ' and ' . $more . ' more' : '');
        }

        $summary = new EmployeeActivity();
        $summary->setConnection($items[0]->getConnectionName());
        $summary->fill([
            'user_id' => null,
            'employee_name' => null,
            'action' => 'sync',
            'section' => (string) $section,
            'description' => self::DESCRIPTION,
            'subject_type' => $class ?: null,
            'subject_id' => null,
            'subject_name' => mb_substr($what, 0, 255),
            'old_values' => null,
            'new_values' => $values,
            'source' => 'api',
            'created_at' => now(),
        ]);

        return $summary;
    }

    /**
     * Today's mobile app line (Palestine day), if any.
     */
    private static function todaysLine(?string $connection): ?EmployeeActivity
    {
        if (!ActivityArchive::connection()->getSchemaBuilder()->hasTable(self::removedTable())) {
            return null;
        }

        [$from, $to] = AgricultureComponentChanges::today();

        return EmployeeActivity::on($connection)
            ->where('action', 'sync')
            ->where('source', 'api')
            ->whereNull('user_id')
            ->whereIn('description', [self::DESCRIPTION, self::MERGED])
            ->whereBetween('created_at', [$from, $to])
            ->orderByDesc('id')
            ->first();
    }

    /** "Public structures updated" → "public structures". */
    private static function typeOf(string $key): string
    {
        $verbs = implode('|', array_map('preg_quote', self::VERBS));

        return mb_strtolower((string) preg_replace('/ (' . $verbs . ')$/', '', $key));
    }

    /**
     * "A, B and 3 more" → [['A', 'B'], 3].
     *
     * @return array{0: string[], 1: int}
     */
    private static function splitNames(string $value): array
    {
        $more = 0;
        if (preg_match('/^(.*) and (\d+) more$/s', $value, $m)) {
            $value = $m[1];
            $more = (int) $m[2];
        }

        return [array_values(array_filter(array_map('trim', explode(', ', $value)), 'strlen')), $more];
    }

    private static function removedTable(): string
    {
        return (string) config('employee_activities.removed_table', 'employee_activities_removed');
    }
}
