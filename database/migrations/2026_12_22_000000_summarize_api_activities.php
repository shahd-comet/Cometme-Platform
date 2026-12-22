<?php

use App\Models\EmployeeActivity;
use App\Support\ActivityArchive;
use App\Support\ActivityBatch;
use App\Support\AgricultureComponentChanges;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stored activities from the mobile app / API (no employee) were one line per record and field
 * ("Public structure updated · phone_number", "Internet user updated · last_purchase_date"…).
 * This writes ONE summary line per day ("Mobile app synced 120 public structures and 45 other records",
 * with a count per record type) and moves the original lines to the removed table (nothing is deleted).
 *
 * Rolling back deletes the summary lines and moves the API lines back to the activities table.
 */
return new class extends Migration
{
    /** Marks the lines written here, so a rollback removes only them. */
    private const MERGED = 'Synced records (merged from earlier lines).';

    public function up()
    {
        $removed = $this->removedTable();
        if (!Schema::hasTable($removed)) {
            return;
        }

        foreach ([ActivityArchive::mainTable(), ActivityArchive::table()] as $table) {
            if (Schema::hasTable($table)) {
                $this->summarize($table, $removed);
            }
        }
    }

    public function down()
    {
        $main = ActivityArchive::mainTable();
        $removed = $this->removedTable();

        foreach ([$main, ActivityArchive::table()] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->where('description', self::MERGED)->delete();
            }
        }
        if (Schema::hasTable($removed)) {
            $ids = $this->apiRows($removed)->pluck('id')->all();
            ActivityArchive::moveIds($removed, $main, $ids);
        }
    }

    private function summarize(string $table, string $removed): void
    {
        $groups = [];
        foreach ($this->apiRows($table)->orderBy('id')->get() as $row) {
            // One line per day in Palestine time.
            $groups[AgricultureComponentChanges::today((string) $row->created_at)[0]][] = $row;
        }

        foreach ($groups as $rows) {
            $items = EmployeeActivity::hydrate(array_map(function ($row) {
                return (array) $row;
            }, $rows))->all();

            $summary = ActivityBatch::apiSummary($items);
            $last = end($rows);

            DB::transaction(function () use ($table, $removed, $rows, $summary, $last) {
                if ($summary) {
                    DB::table($table)->insert([
                        'user_id' => null,
                        'employee_name' => null,
                        'action' => 'sync',
                        'section' => $summary->section,
                        'description' => self::MERGED,
                        'subject_type' => $summary->subject_type,
                        'subject_id' => null,
                        'subject_name' => $summary->subject_name,
                        'old_values' => null,
                        'new_values' => json_encode($summary->new_values, JSON_UNESCAPED_UNICODE),
                        'source' => 'api',
                        'created_at' => $last->created_at,
                    ]);
                }
                ActivityArchive::moveIds($table, $removed, array_column($rows, 'id'));
            });
        }
    }

    /** Lines from the mobile app / API with no employee, except the summary lines themselves. */
    private function apiRows(string $table)
    {
        return DB::table($table)
            ->where('source', 'api')
            ->whereNull('user_id')
            ->where('action', '!=', 'sync')
            ->select(['id', 'action', 'section', 'subject_type', 'subject_id', 'subject_name', 'created_at']);
    }

    private function removedTable(): string
    {
        return (string) config('employee_activities.removed_table', 'employee_activities_removed');
    }
};
