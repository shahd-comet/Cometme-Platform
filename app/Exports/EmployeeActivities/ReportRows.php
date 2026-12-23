<?php

namespace App\Exports\EmployeeActivities;

use App\Support\ActivityPresenter;

/**
 * Helpers shared by the employee report and the monthly team reports.
 * Items are presented activities (ActivityPresenter).
 */
class ReportRows
{
    /** Change actions, in the order they are counted. */
    public const CHANGE_ACTIONS = ['create', 'update', 'archive', 'restore', 'delete', 'import', 'sync'];

    /**
     * Every item (changes and sign-ins), grouped by day, oldest first.
     *
     * @return array<string, array[]>
     */
    public static function days(array $changes, array $logins): array
    {
        $all = array_merge($changes, $logins);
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

    /**
     * "Household status: Initial → Approved", one change per line;
     * for added / deleted / imported records, the values they had.
     */
    public static function details(array $item): string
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

    public static function countAction(array $items, string $action): int
    {
        return count(array_filter($items, function ($item) use ($action) {
            return $item['action'] === $action;
        }));
    }

    /**
     * Changes per action, every action present (0 when none).
     *
     * @return array<string, int>
     */
    public static function byAction(array $changes): array
    {
        $counts = array_fill_keys(self::CHANGE_ACTIONS, 0);
        foreach ($changes as $item) {
            $counts[in_array($item['action'], self::CHANGE_ACTIONS, true) ? $item['action'] : 'update']++;
        }

        return $counts;
    }

    /**
     * The sections worked on, most changes first: "Households (12), Water (3)".
     */
    public static function sections(array $changes): string
    {
        $counts = [];
        foreach ($changes as $item) {
            $counts[$item['section']] = ($counts[$item['section']] ?? 0) + 1;
        }
        arsort($counts);
        $parts = [];
        foreach ($counts as $section => $count) {
            $parts[] = $section . ' (' . $count . ')';
        }

        return implode(', ', $parts);
    }

    /**
     * One employee's numbers for a period.
     *
     * @return array{days: int, logins: int, changes: int, added: int, updated: int, archived: int, restored: int, deleted: int, imported: int, sections: string}
     */
    public static function stats(array $changes, array $logins): array
    {
        $actions = self::byAction($changes);

        return [
            'days' => count(self::days($changes, $logins)),
            'logins' => self::countAction($logins, 'login'),
            'changes' => count($changes),
            'added' => $actions['create'],
            'updated' => $actions['update'],
            'archived' => $actions['archive'],
            'restored' => $actions['restore'],
            'deleted' => $actions['delete'],
            'imported' => $actions['import'] + $actions['sync'],
            'sections' => self::sections($changes),
        ];
    }

    /** Column titles for stats(), in order, without "sections". */
    public const STATS_TITLES = [
        'days' => 'Days active', 'logins' => 'Sign-ins', 'changes' => 'Changes', 'added' => 'Added',
        'updated' => 'Updated', 'archived' => 'Archived', 'restored' => 'Restored', 'deleted' => 'Deleted',
        'imported' => 'Imported',
    ];

    /** The numbers of stats() in STATS_TITLES order. */
    public static function numbers(array $stats): array
    {
        return array_values(array_intersect_key(array_merge(self::STATS_TITLES, $stats), self::STATS_TITLES));
    }

    public static function label(string $action): string
    {
        return ActivityPresenter::ACTIONS[$action]['label'] ?? ucfirst($action);
    }
}
