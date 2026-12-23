<?php

namespace App\Exports\EmployeeActivities;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * The month for management: every team side by side, then every employee.
 */
class MonthlySummaryReport implements WithMultipleSheets
{
    private string $month;
    private string $createdAt;
    /** @var array<string, array[]> team => employees (id, name, job, changes, logins) */
    private array $teams;

    public function __construct(string $month, string $createdAt, array $teams)
    {
        $this->month = $month;
        $this->createdAt = $createdAt;
        $this->teams = $teams;
    }

    public function sheets(): array
    {
        return [$this->teamsSheet(), $this->employeesSheet()];
    }

    private function teamsSheet(): ReportSheet
    {
        $rows = [
            ['Employee activities on the platform — ' . $this->month],
            ['Created', $this->createdAt . ' (Palestine time)'],
            [],
        ];
        $header = count($rows) + 1;
        $titles = ReportRows::STATS_TITLES;
        unset($titles['days']);
        $rows[] = array_merge(['Team', 'Employees with activity'], array_values($titles));

        $totals = array_fill(0, count($titles) + 1, 0);
        foreach ($this->teams as $team => $employees) {
            $sum = array_fill(0, count($titles), 0);
            foreach ($employees as $employee) {
                $numbers = array_slice(ReportRows::numbers(ReportRows::stats($employee['changes'], $employee['logins'])), 1);
                foreach ($numbers as $i => $number) {
                    $sum[$i] += $number;
                }
            }
            $line = array_merge([count($employees)], $sum);
            foreach ($line as $i => $number) {
                $totals[$i] += $number;
            }
            $rows[] = array_merge([$team], $line);
        }
        $rows[] = array_merge(['Total'], $totals);

        return new ReportSheet('Teams', $rows,
            ['A' => 24, 'B' => 14, 'C' => 9, 'D' => 9, 'E' => 9, 'F' => 9, 'G' => 9, 'H' => 9, 'I' => 9, 'J' => 9],
            [1, $header, count($rows)], null);
    }

    private function employeesSheet(): ReportSheet
    {
        $rows = [array_merge(['Team', 'Employee', 'Job title'], array_values(ReportRows::STATS_TITLES), ['Sections worked on'])];
        foreach ($this->teams as $team => $employees) {
            foreach ($employees as $employee) {
                $stats = ReportRows::stats($employee['changes'], $employee['logins']);
                $rows[] = array_merge([$team, $employee['name'], $employee['job']], ReportRows::numbers($stats), [$stats['sections']]);
            }
        }
        if (count($rows) === 1) {
            $rows[] = ['No activity on the platform this month.'];
        }

        return new ReportSheet('Employees', $rows,
            ['A' => 20, 'B' => 26, 'C' => 26, 'D' => 11, 'E' => 9, 'F' => 9, 'G' => 9, 'H' => 9, 'I' => 9, 'J' => 9, 'K' => 9, 'L' => 9, 'M' => 50]);
    }
}
