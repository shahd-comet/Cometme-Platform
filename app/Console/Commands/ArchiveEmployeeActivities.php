<?php

namespace App\Console\Commands;

use App\Support\ActivityArchive;
use Illuminate\Console\Command;

class ArchiveEmployeeActivities extends Command
{
    protected $signature = 'employee-activities:archive
                            {--months= : Archive activities older than this many months (default: employee_activities.archive_after_months)}
                            {--restore : Move every archived activity back to the main table}';

    protected $description = 'Move old employee activities to the archive table (nothing is deleted)';

    public function handle(): int
    {
        if (!ActivityArchive::exists()) {
            $this->error('The archive table "' . ActivityArchive::table() . '" does not exist. Run php artisan migrate first.');

            return self::FAILURE;
        }

        if ($this->option('restore')) {
            [$moved, $skipped] = ActivityArchive::restore();
            $this->info("Moved {$moved} archived activities back.");
            $this->reportSkipped($skipped);

            return self::SUCCESS;
        }

        $months = (int) ($this->option('months') ?? config('employee_activities.archive_after_months', 6));
        if ($months <= 0) {
            $this->info('Archiving is turned off (employee_activities.archive_after_months is 0).');

            return self::SUCCESS;
        }

        [$moved, $skipped] = ActivityArchive::archive($months);
        $this->info("Moved {$moved} activities older than {$months} months to the archive.");
        $this->reportSkipped($skipped);

        return self::SUCCESS;
    }

    private function reportSkipped(int $skipped): void
    {
        if ($skipped) {
            $this->warn("{$skipped} activities were left in place because a row with the same id already exists in the other table.");
        }
    }
}
