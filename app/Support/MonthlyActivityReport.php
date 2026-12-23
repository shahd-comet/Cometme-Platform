<?php

namespace App\Support;

use App\Exports\EmployeeActivities\MonthlySummaryReport;
use App\Exports\EmployeeActivities\TeamMonthlyReport;
use App\Models\EmployeeActivity;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;

/**
 * One month of employee work, by team: one Excel file per team and a summary for management.
 * Only activities made by an employee are counted (not the mobile app or automatic updates),
 * from the activities table and the archive.
 */
class MonthlyActivityReport
{
    public const TIMEZONE = 'Asia/Hebron';

    private Carbon $start;

    /** @param  string  $month  "2026-12" */
    public function __construct(string $month)
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw new InvalidArgumentException("The month must look like 2026-12, not \"{$month}\".");
        }
        $this->start = Carbon::createFromFormat('!Y-m', $month, self::TIMEZONE);
    }

    /** Last month, in Palestine time. */
    public static function lastMonth(): string
    {
        return Carbon::now(self::TIMEZONE)->startOfMonth()->subMonthNoOverflow()->format('Y-m');
    }

    public function month(): string
    {
        return $this->start->format('Y-m');
    }

    /** "December 2026" */
    public function title(): string
    {
        return $this->start->format('F Y');
    }

    /**
     * The month as [start, end) in the stored timezone.
     *
     * @return array{0: string, 1: string}
     */
    public function range(): array
    {
        $storage = self::storageTimezone();

        return [
            $this->start->copy()->setTimezone($storage)->format('Y-m-d H:i:s'),
            $this->start->copy()->addMonthNoOverflow()->setTimezone($storage)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Every team (even without activity), each with its employees by name.
     *
     * @return array<string, array[]> team => [id, name, job, changes, logins]
     */
    public function teams(): array
    {
        [$start, $end] = $this->range();
        $tables = $this->tables();

        $userIds = [];
        foreach ($tables as $table) {
            $userIds = array_merge($userIds, $this->query($table, $start, $end)->distinct()->pluck('user_id')->all());
        }
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        $people = EmployeeTeams::forUsers($userIds);

        $teams = array_fill_keys(EmployeeTeams::names(), []);
        $presenter = new ActivityPresenter(self::TIMEZONE, self::storageTimezone());

        foreach ($userIds as $userId) {
            $activities = collect();
            foreach ($tables as $table) {
                $activities = $activities->concat($this->model($table)->newQuery()
                    ->where('user_id', $userId)
                    ->where('created_at', '>=', $start)
                    ->where('created_at', '<', $end)
                    ->get());
            }
            $activities = $activities->sort(function ($a, $b) {
                return [$a->getRawOriginal('created_at'), $a->id] <=> [$b->getRawOriginal('created_at'), $b->id];
            })->values();

            [$logins, $changes] = $activities->partition(function ($activity) {
                return $activity->section === 'authentication';
            });

            $person = $people[$userId] ?? null;
            $team = $person['team'] ?? EmployeeTeams::other();
            $teams[$team][] = [
                'id' => $userId,
                'name' => $person['name'] ?? (optional($activities->last())->employee_name ?: 'Employee #' . $userId),
                'job' => $person['job'] ?? '',
                'changes' => $presenter->present($changes->values()),
                'logins' => $presenter->present($logins->values()),
            ];
        }

        foreach ($teams as $team => $employees) {
            usort($employees, function ($a, $b) {
                return strnatcasecmp($a['name'], $b['name']);
            });
            $teams[$team] = $employees;
        }

        return $teams;
    }

    /**
     * Write the files into $directory (emptied first).
     *
     * @return array<string, string> file name => full path, the summary first
     */
    public function write(string $directory): array
    {
        File::ensureDirectoryExists($directory);
        File::cleanDirectory($directory);

        $teams = $this->teams();
        $createdAt = Carbon::now(self::TIMEZONE)->format('Y-m-d H:i');
        $files = [];

        $name = "All teams summary - {$this->title()}.xlsx";
        $files[$name] = $this->store(new MonthlySummaryReport($this->title(), $createdAt, $teams), $directory, $name);

        foreach ($teams as $team => $employees) {
            $name = self::fileName($team) . " - {$this->title()}.xlsx";
            $files[$name] = $this->store(new TeamMonthlyReport($team, $this->title(), $createdAt, $employees), $directory, $name);
        }

        return $files;
    }

    private function store(object $export, string $directory, string $name): string
    {
        $path = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $name;
        File::put($path, Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX));

        return $path;
    }

    /** Text that is safe as a file name in Windows and Dropbox. */
    public static function fileName(string $text): string
    {
        return trim(preg_replace('#[\\\\/:*?"<>|]+#u', '-', $text)) ?: 'Team';
    }

    private function tables(): array
    {
        return ActivityArchive::exists() ? [ActivityArchive::mainTable(), ActivityArchive::table()] : [ActivityArchive::mainTable()];
    }

    private function model(string $table): EmployeeActivity
    {
        $model = new EmployeeActivity();
        $model->setTable($table);

        return $model;
    }

    /** Activities made by an employee in the period. */
    private function query(string $table, string $start, string $end)
    {
        return DB::connection((new EmployeeActivity())->getConnectionName())->table($table)
            ->whereNotNull('user_id')
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end);
    }

    private static function storageTimezone(): string
    {
        return (string) config('employee_activities.storage_timezone', config('app.timezone', 'UTC'));
    }
}
