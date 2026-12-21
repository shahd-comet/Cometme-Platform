<?php

namespace App\Exports\EmployeeActivities;

use App\Support\ActivityPresenter;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Everything one employee did in a period, as an Excel workbook:
 * Summary, Daily (one row per working day), Activities (every change) and Sign in / out.
 */
class EmployeeActivityReport implements WithMultipleSheets
{
    /** Change actions, in the order they are counted. */
    private const CHANGE_ACTIONS = ['create', 'update', 'archive', 'restore', 'delete', 'import', 'sync'];

    private string $employeeName;
    private string $from;
    private string $to;
    private string $createdAt;
    /** @var array[] presented items (ActivityPresenter), oldest first */
    private array $changes;
    /** @var array[] presented sign-in / sign-out items, oldest first */
    private array $logins;

    public function __construct(string $employeeName, string $from, string $to, string $createdAt, array $changes, array $logins)
    {
        $this->employeeName = $employeeName;
        $this->from = $from;
        $this->to = $to;
        $this->createdAt = $createdAt;
        $this->changes = $changes;
        $this->logins = $logins;
    }

    public function sheets(): array
    {
        return [
            $this->summarySheet(),
            $this->dailySheet(),
            $this->activitiesSheet(),
            $this->loginsSheet(),
        ];
    }

    private function summarySheet(): ReportSheet
    {
        $byAction = array_fill_keys(self::CHANGE_ACTIONS, 0);
        $bySection = [];
        foreach ($this->changes as $item) {
            $action = in_array($item['action'], self::CHANGE_ACTIONS, true) ? $item['action'] : 'update';
            $byAction[$action]++;
            $bySection[$item['section']] = $bySection[$item['section']] ?? array_fill_keys(self::CHANGE_ACTIONS, 0);
            $bySection[$item['section']][$action]++;
        }
        uksort($bySection, 'strnatcasecmp');

        $rows = [
            ['Employee activity report'],
            ['Employee', $this->employeeName],
            ['Period', $this->from . ' to ' . $this->to],
            ['Created', $this->createdAt . ' (Palestine time)'],
            [],
            ['Totals'],
            ['Days with activity', count($this->days())],
            ['Sign-ins', $this->countAction($this->logins, 'login')],
            ['Changes', count($this->changes)],
        ];
        foreach (self::CHANGE_ACTIONS as $action) {
            $rows[] = ['    ' . $this->label($action), $byAction[$action]];
        }
        $rows[] = [];

        $sectionHeader = count($rows) + 1;
        $rows[] = array_merge(['Section'], array_map([$this, 'label'], self::CHANGE_ACTIONS), ['Total']);
        foreach ($bySection as $section => $counts) {
            $rows[] = array_merge([$section], array_values($counts), [array_sum($counts)]);
        }
        if (!$bySection) {
            $rows[] = ['No changes in this period.'];
        }

        return new ReportSheet('Summary', $rows,
            ['A' => 26, 'B' => 30, 'C' => 12, 'D' => 12, 'E' => 12, 'F' => 12, 'G' => 12, 'H' => 10],
            [1, 2, 6, $sectionHeader], null);
    }

    private function dailySheet(): ReportSheet
    {
        $rows = [['Date', 'Day', 'First activity', 'Last activity', 'Sign-ins', 'Changes', 'Added', 'Updated', 'Archived / deleted', 'Sections worked on']];

        foreach ($this->days() as $day => $items) {
            $changes = array_filter($items, function ($item) {
                return !in_array($item['action'], ['login', 'logout'], true);
            });
            $sections = array_unique(array_column($changes, 'section'));
            sort($sections, SORT_NATURAL | SORT_FLAG_CASE);

            $rows[] = [
                $day,
                Carbon::parse($day)->format('l'),
                $items[0]['time'],
                end($items)['time'],
                $this->countAction($items, 'login'),
                count($changes),
                $this->countAction($changes, 'create'),
                $this->countAction($changes, 'update'),
                $this->countAction($changes, 'archive') + $this->countAction($changes, 'delete'),
                implode(', ', $sections),
            ];
        }
        if (count($rows) === 1) {
            $rows[] = ['No activity in this period.'];
        }

        return new ReportSheet('Daily', $rows,
            ['A' => 12, 'B' => 11, 'C' => 14, 'D' => 14, 'E' => 9, 'F' => 9, 'G' => 9, 'H' => 9, 'I' => 18, 'J' => 50]);
    }

    private function activitiesSheet(): ReportSheet
    {
        $rows = [['Date', 'Time', 'Section', 'Action', 'Record type', 'Record', 'Details', 'Made from']];

        foreach ($this->changes as $item) {
            $rows[] = [
                $item['day'],
                $item['time'],
                $item['section'],
                $item['action_label'],
                $item['subject_label'] ?? '',
                (string) ($item['record_name'] ?? ''),
                $this->details($item),
                $item['source'] ?? 'Platform',
            ];
        }
        if (count($rows) === 1) {
            $rows[] = ['No changes in this period.'];
        }

        return new ReportSheet('Activities', $rows,
            ['A' => 12, 'B' => 8, 'C' => 20, 'D' => 11, 'E' => 18, 'F' => 32, 'G' => 70, 'H' => 11]);
    }

    private function loginsSheet(): ReportSheet
    {
        $rows = [['Date', 'Day', 'Time', 'Action', 'Made from']];
        foreach ($this->logins as $item) {
            $rows[] = [
                $item['day'],
                $item['day'] ? Carbon::parse($item['day'])->format('l') : '',
                $item['time'],
                $item['action_label'],
                $item['source'] ?? 'Platform',
            ];
        }
        if (count($rows) === 1) {
            $rows[] = ['No sign-ins in this period.'];
        }

        return new ReportSheet('Sign in - out', $rows, ['A' => 12, 'B' => 11, 'C' => 8, 'D' => 12, 'E' => 11]);
    }

    /**
     * "Household status: Initial → Approved", one change per line;
     * for added / deleted / imported records, the values they had.
     */
    private function details(array $item): string
    {
        $lines = [];
        foreach ($item['changes'] as $change) {
            $lines[] = $change['label'] . ': ' . $change['old'] . ' → ' . $change['new'];
        }
        foreach ($item['snapshot'] as $value) {
            $lines[] = $value['label'] . ': ' . $value['value'];
        }

        return implode("\n", $lines);
    }

    /**
     * Every item (changes and sign-ins), grouped by day, oldest first.
     *
     * @return array<string, array[]>
     */
    private function days(): array
    {
        $all = array_merge($this->changes, $this->logins);
        usort($all, function ($a, $b) {
            return [$a['day'], $a['time'], $a['id']] <=> [$b['day'], $b['time'], $b['id']];
        });

        $days = [];
        foreach ($all as $item) {
            if ($item['day'] !== '') {
                $days[$item['day']][] = $item;
            }
        }

        return $days;
    }

    private function countAction(array $items, string $action): int
    {
        return count(array_filter($items, function ($item) use ($action) {
            return $item['action'] === $action;
        }));
    }

    private function label(string $action): string
    {
        return ActivityPresenter::ACTIONS[$action]['label'] ?? ucfirst($action);
    }
}
