<?php

namespace App\Exports\EmployeeActivities;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * One team's month: a "Team summary" sheet (one row per employee), then one sheet per employee
 * with their numbers, their days and every change they made.
 */
class TeamMonthlyReport implements WithMultipleSheets
{
    private string $team;
    private string $month;
    private string $createdAt;
    /** @var array[] employees: id, name, job, changes, logins (presented items, oldest first) */
    private array $employees;

    public function __construct(string $team, string $month, string $createdAt, array $employees)
    {
        $this->team = $team;
        $this->month = $month;
        $this->createdAt = $createdAt;
        $this->employees = $employees;
    }

    public function sheets(): array
    {
        $sheets = [$this->summarySheet()];
        $titles = ['team summary' => true];
        foreach ($this->employees as $employee) {
            $sheets[] = $this->employeeSheet($employee, self::sheetTitle($employee['name'], $titles));
        }

        return $sheets;
    }

    private function summarySheet(): ReportSheet
    {
        $rows = [
            [$this->team . ' team — ' . $this->month],
            ['Created', $this->createdAt . ' (Palestine time)'],
            ['Employees with activity', count($this->employees)],
            [],
        ];
        $header = count($rows) + 1;
        $rows[] = array_merge(['Employee', 'Job title'], array_values(ReportRows::STATS_TITLES), ['Sections worked on']);

        $totals = array_fill(0, count(ReportRows::STATS_TITLES), 0);
        foreach ($this->employees as $employee) {
            $stats = ReportRows::stats($employee['changes'], $employee['logins']);
            $numbers = ReportRows::numbers($stats);
            foreach ($numbers as $i => $number) {
                $totals[$i] += $number;
            }
            $rows[] = array_merge([$employee['name'], $employee['job']], $numbers, [$stats['sections']]);
        }

        $bold = [1, $header];
        if ($this->employees) {
            $rows[] = array_merge(['Total', ''], $totals, ['']);
            $bold[] = count($rows);
        } else {
            $rows[] = ['No activity on the platform this month.'];
        }

        return new ReportSheet('Team summary', $rows,
            ['A' => 26, 'B' => 26, 'C' => 11, 'D' => 9, 'E' => 9, 'F' => 9, 'G' => 9, 'H' => 9, 'I' => 9, 'J' => 9, 'K' => 9, 'L' => 50],
            $bold, null);
    }

    private function employeeSheet(array $employee, string $title): ReportSheet
    {
        $changes = $employee['changes'];
        $logins = $employee['logins'];
        $stats = ReportRows::stats($changes, $logins);

        $rows = [
            [$employee['name']],
            ['Job title', $employee['job']],
            ['Team', $this->team],
            ['Month', $this->month],
            [],
        ];
        $bold = [1];

        $bold[] = count($rows) + 1;
        $rows[] = array_values(ReportRows::STATS_TITLES);
        $rows[] = ReportRows::numbers($stats);
        $rows[] = [];

        $bold[] = count($rows) + 1;
        $rows[] = ['Day by day'];
        $bold[] = count($rows) + 1;
        $rows[] = ['Date', 'Day', 'First activity', 'Last activity', 'Sign-ins', 'Changes', 'Sections worked on'];
        foreach (ReportRows::days($changes, $logins) as $day => $items) {
            $dayChanges = array_values(array_filter($items, function ($item) {
                return !in_array($item['action'], ['login', 'logout'], true);
            }));
            $rows[] = [
                $day,
                Carbon::parse($day)->format('l'),
                $items[0]['time'],
                end($items)['time'],
                ReportRows::countAction($items, 'login'),
                count($dayChanges),
                ReportRows::sections($dayChanges),
            ];
        }
        $rows[] = [];

        $bold[] = count($rows) + 1;
        $rows[] = ['Every change'];
        $bold[] = count($rows) + 1;
        $rows[] = ['Date', 'Time', 'Section', 'Action', 'Record type', 'Record', 'Details', 'Made from'];
        foreach ($changes as $item) {
            $rows[] = [
                $item['day'],
                $item['time'],
                $item['section'],
                $item['action_label'],
                $item['subject_label'] ?? '',
                (string) ($item['record_name'] ?? ''),
                ReportRows::details($item),
                $item['source'] ?? 'Platform',
            ];
        }
        if (!$changes) {
            $rows[] = ['No changes this month.'];
        }

        return new ReportSheet($title, $rows,
            ['A' => 14, 'B' => 11, 'C' => 18, 'D' => 14, 'E' => 18, 'F' => 32, 'G' => 70, 'H' => 12, 'I' => 10],
            $bold, null);
    }

    /**
     * A sheet name Excel accepts: at most 31 characters, none of : \ / ? * [ ], and not used twice.
     *
     * @param  array<string, true>  $taken  lower-case titles already used (updated here)
     */
    public static function sheetTitle(string $name, array &$taken): string
    {
        $base = trim(preg_replace('/[:\\\\\/?*\[\]]+/u', ' ', $name)) ?: 'Employee';
        $base = trim(preg_replace('/\s+/u', ' ', $base), " '");
        $title = mb_substr($base, 0, 31);
        for ($i = 2; isset($taken[mb_strtolower($title)]); $i++) {
            $title = mb_substr($base, 0, 31 - mb_strlen(" ({$i})")) . " ({$i})";
        }
        $taken[mb_strtolower($title)] = true;

        return $title;
    }
}
