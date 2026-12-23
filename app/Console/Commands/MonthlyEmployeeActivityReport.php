<?php

namespace App\Console\Commands;

use App\Mail\MonthlyActivityReportFailed;
use App\Support\ActivityArchive;
use App\Support\Dropbox;
use App\Support\MonthlyActivityReport;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

/**
 * Runs on the 1st of each month (see App\Console\Kernel):
 *  1. writes last month's reports: a summary for management and one file per team;
 *  2. uploads them to Dropbox, checking each file arrived complete;
 *  3. only then moves the activities before last month to the archive (last month stays on the page).
 * If anything fails, nothing is archived and employee_activities.monthly_report.notify is emailed.
 */
class MonthlyEmployeeActivityReport extends Command
{
    protected $signature = 'employee-activities:monthly-report
                            {--month= : The month to report, e.g. 2026-11 (default: last month)}
                            {--no-upload : Only write the files on the server (nothing is uploaded or archived)}
                            {--no-archive : Upload, but do not archive anything}';

    protected $description = 'Write the monthly team reports of employee activities, upload them to Dropbox and archive older activities';

    public function handle(): int
    {
        $month = (string) ($this->option('month') ?: MonthlyActivityReport::lastMonth());
        try {
            $report = new MonthlyActivityReport($month);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $finished = $report->month() < Carbon::now(MonthlyActivityReport::TIMEZONE)->format('Y-m');
        if (!$finished && !$this->option('no-upload')) {
            $this->error("{$report->title()} is not over yet. Use --no-upload to only preview its files.");

            return self::FAILURE;
        }

        $uploaded = [];
        try {
            $directory = storage_path('app/employee-activity-reports/' . $report->month());
            $files = $report->write($directory);
            $this->info('Wrote ' . count($files) . " files for {$report->title()} in {$directory}");

            if ($this->option('no-upload')) {
                $this->info('Not uploaded (--no-upload): nothing was archived.');

                return self::SUCCESS;
            }

            $dropbox = app(Dropbox::class);
            $folder = self::folder($report->month());
            foreach ($files as $name => $path) {
                $dropbox->upload($path, $folder . '/' . $name);
                $uploaded[] = $name;
                $this->line("Uploaded {$folder}/{$name}");
            }
        } catch (Throwable $e) {
            return $this->failed($report, $e, $uploaded);
        }

        if ($this->option('no-archive')) {
            $this->info('Not archived (--no-archive).');

            return self::SUCCESS;
        }
        if (!ActivityArchive::exists()) {
            $this->warn('The archive table does not exist (php artisan migrate): nothing was archived.');

            return self::SUCCESS;
        }

        try {
            // Everything before the reported month: that month stays on the page until next time.
            [$start] = $report->range();
            [$moved, $skipped] = ActivityArchive::archiveBefore($start);
        } catch (Throwable $e) {
            return $this->failed($report, new \RuntimeException('The reports are in Dropbox, but moving older activities to the archive failed: ' . $e->getMessage(), 0, $e), $uploaded);
        }
        $this->info("Moved {$moved} activities from before {$report->title()} to the archive.");
        if ($skipped) {
            $this->warn("{$skipped} activities were left in place because a row with the same id is already in the archive.");
        }

        return self::SUCCESS;
    }

    /** "/Employee Activity Reports/2026-12" */
    public static function folder(string $month): string
    {
        $root = trim((string) config('employee_activities.monthly_report.dropbox_folder', '/Employee Activity Reports'), '/');

        return ($root === '' ? '' : '/' . $root) . '/' . $month;
    }

    private function failed(MonthlyActivityReport $report, Throwable $e, array $uploaded): int
    {
        Log::error('Monthly employee activity report failed.', ['month' => $report->month(), 'error' => $e->getMessage()]);
        $this->error('The report failed: ' . $e->getMessage());

        $recipients = (array) config('employee_activities.monthly_report.notify', []);
        if (!$recipients) {
            $this->warn('No one was emailed: EMPLOYEE_ACTIVITY_REPORT_NOTIFY is empty.');

            return self::FAILURE;
        }

        try {
            Mail::to($recipients)->send(new MonthlyActivityReportFailed($report->month(), $e->getMessage(), $uploaded));
            $this->line('Emailed ' . implode(', ', $recipients) . '.');
        } catch (Throwable $mailError) {
            Log::error('The monthly report failure email could not be sent.', ['error' => $mailError->getMessage()]);
            $this->warn('The email could not be sent either: ' . $mailError->getMessage());
        }

        return self::FAILURE;
    }
}
