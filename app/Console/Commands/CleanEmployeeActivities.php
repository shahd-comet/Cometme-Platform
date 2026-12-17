<?php

namespace App\Console\Commands;

use App\Support\ActivityArchive;
use App\Support\ActivityCleanup;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CleanEmployeeActivities extends Command
{
    protected $signature = 'employee-activities:clean
                            {--apply : Move the rows found to the removed table (without it, only a report is shown)}
                            {--force : With --apply, do not ask for confirmation}
                            {--restore : Move every removed row back to the activities table}';

    protected $description = 'Find employee activities that are not employee work (automatic recalculations, saves with no change) and move them aside; nothing is deleted';

    public function handle(): int
    {
        $removed = ActivityCleanup::removedTable();
        $db = ActivityArchive::connection();

        if ($this->option('restore')) {
            if (!$db->getSchemaBuilder()->hasTable($removed)) {
                $this->info('There is no removed table, so there is nothing to restore.');

                return self::SUCCESS;
            }
            [$moved, $skipped] = ActivityArchive::moveIds($removed, ActivityArchive::mainTable(), $db->table($removed)->pluck('id')->all());
            $this->info("Moved {$moved} rows back to the activities table.");
            $this->reportSkipped($skipped);

            return self::SUCCESS;
        }

        $tables = [ActivityArchive::mainTable()];
        if (ActivityArchive::exists()) {
            $tables[] = ActivityArchive::table();
        }

        $found = [];
        $total = 0;
        foreach ($tables as $table) {
            $found[$table] = ActivityCleanup::find($table);
            $all = $db->table($table)->count();
            $count = array_sum(array_map('count', $found[$table]));
            $total += $count;

            $this->line('');
            $this->info("{$table}: {$all} rows, {$count} to remove");
            $this->table(['Rule', 'Rows', 'Why'], collect(ActivityCleanup::RULES)->map(function ($why, $rule) use ($found, $table) {
                return [$rule, count($found[$table][$rule]), $why];
            })->values()->all());
            $this->examples($table, $found[$table]);
        }

        if ($total === 0) {
            $this->info('Nothing to clean.');

            return self::SUCCESS;
        }

        if (!$this->option('apply')) {
            $this->line('');
            $this->comment("This was only a report. Run with --apply to move these {$total} rows to \"{$removed}\" (they can be brought back with --restore).");

            return self::SUCCESS;
        }

        if (!$db->getSchemaBuilder()->hasTable($removed)) {
            $this->error("The table \"{$removed}\" does not exist. Run php artisan migrate first.");

            return self::FAILURE;
        }

        if (!$this->option('force') && !$this->confirm("Move {$total} rows to \"{$removed}\"?")) {
            $this->info('Nothing was moved.');

            return self::SUCCESS;
        }

        foreach ($found as $table => $rules) {
            [$moved, $skipped] = ActivityArchive::moveIds($table, $removed, array_merge(...array_values($rules)));
            $this->info("{$table}: moved {$moved} rows to {$removed}.");
            $this->reportSkipped($skipped);
        }

        return self::SUCCESS;
    }

    /**
     * A few rows of each rule, so the report can be checked before --apply.
     */
    private function examples(string $table, array $rules): void
    {
        $rows = [];
        foreach ($rules as $rule => $ids) {
            $sample = ActivityArchive::connection()->table($table)
                ->whereIn('id', array_slice($ids, 0, 3))
                ->get(['id', 'created_at', 'employee_name', 'subject_name', 'old_values', 'new_values']);
            foreach ($sample as $row) {
                $rows[] = [$rule, $row->id, $row->created_at, Str::limit((string) $row->employee_name, 25),
                    Str::limit((string) $row->subject_name, 35),
                    Str::limit((string) $row->old_values, 45) . ' → ' . Str::limit((string) $row->new_values, 45)];
            }
        }
        if ($rows) {
            $this->line('Examples:');
            $this->table(['Rule', 'Id', 'When', 'Employee', 'Record', 'Change'], $rows);
        }
    }

    private function reportSkipped(int $skipped): void
    {
        if ($skipped) {
            $this->warn("{$skipped} rows were left in place because a row with the same id already exists in the other table.");
        }
    }
}
