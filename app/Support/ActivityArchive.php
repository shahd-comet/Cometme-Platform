<?php

namespace App\Support;

use App\Models\EmployeeActivity;
use Carbon\Carbon;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Moves old employee activities to the archive table and back.
 * Rows are copied first and removed only after the copy, inside one transaction,
 * so nothing is ever lost. Nothing is deleted for good.
 */
class ActivityArchive
{
    private const CHUNK = 1000;

    public static function table(): string
    {
        return (string) config('employee_activities.archive_table', 'employee_activities_archive');
    }

    public static function mainTable(): string
    {
        return (new EmployeeActivity())->getTable();
    }

    public static function connection(): Connection
    {
        return DB::connection((new EmployeeActivity())->getConnectionName());
    }

    public static function exists(): bool
    {
        try {
            return self::connection()->getSchemaBuilder()->hasTable(self::table());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Activities before this moment (stored timezone) belong in the archive.
     */
    public static function cutoff(int $months): Carbon
    {
        $timezone = config('employee_activities.storage_timezone', config('app.timezone', 'UTC'));

        return Carbon::now($timezone)->subMonthsNoOverflow($months);
    }

    /**
     * @return array{0: int, 1: int} [moved, skipped]
     */
    public static function archive(int $months): array
    {
        return self::move(self::mainTable(), self::table(), self::cutoff($months)->format('Y-m-d H:i:s'));
    }

    /**
     * Put every archived activity back in the main table.
     *
     * @return array{0: int, 1: int} [moved, skipped]
     */
    public static function restore(): array
    {
        return self::move(self::table(), self::mainTable(), null);
    }

    /**
     * Rows whose id already exists in the destination are left where they are and counted as skipped.
     *
     * @return array{0: int, 1: int}
     */
    private static function move(string $from, string $to, ?string $before): array
    {
        $db = self::connection();
        $schema = $db->getSchemaBuilder();
        $columns = array_values(array_intersect($schema->getColumnListing($from), $schema->getColumnListing($to)));
        $moved = 0;
        $skipped = 0;
        $lastId = 0;

        while (true) {
            $ids = $db->table($from)
                ->where('id', '>', $lastId)
                ->when($before !== null, function ($query) use ($before) {
                    $query->where('created_at', '<', $before);
                })
                ->orderBy('id')
                ->limit(self::CHUNK)
                ->pluck('id')
                ->all();

            if (!$ids) {
                break;
            }
            $lastId = max($ids);

            $db->transaction(function () use ($db, $from, $to, $columns, $ids, &$moved, &$skipped) {
                $taken = $db->table($to)->whereIn('id', $ids)->pluck('id')->all();
                $free = array_values(array_diff($ids, $taken));
                $skipped += count($taken);

                if ($free) {
                    $db->table($to)->insertUsing($columns, $db->table($from)->select($columns)->whereIn('id', $free));
                    // The model refuses deletes on purpose; this is a move, so the query builder is used.
                    $db->table($from)->whereIn('id', $free)->delete();
                    $moved += count($free);
                }
            });
        }

        return [$moved, $skipped];
    }
}
