<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which team an employee belongs to, from their job title (users.user_type_id) and
 * employee_activities.monthly_report.teams. Anyone not listed is in the "other" team.
 */
class EmployeeTeams
{
    /**
     * Team names in report order, the "other" team last.
     *
     * @return string[]
     */
    public static function names(): array
    {
        return array_merge(array_keys(self::map()), [self::other()]);
    }

    public static function other(): string
    {
        return (string) config('employee_activities.monthly_report.other_team', 'Other employees');
    }

    public static function teamOf($userTypeId): string
    {
        foreach (self::map() as $team => $types) {
            if ($userTypeId !== null && in_array((int) $userTypeId, array_map('intval', $types), true)) {
                return $team;
            }
        }

        return self::other();
    }

    /**
     * The employees' current name, job title and team.
     *
     * @param  int[]  $userIds
     * @return array<int, array{name: ?string, job: string, team: string}>
     */
    public static function forUsers(array $userIds): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (!$userIds) {
            return [];
        }

        $query = DB::table('users')->whereIn('users.id', $userIds);
        if (Schema::hasTable('user_types')) {
            $query->leftJoin('user_types', 'user_types.id', '=', 'users.user_type_id')
                ->select('users.id', 'users.name', 'users.user_type_id', 'user_types.name as job');
        } else {
            $query->select('users.id', 'users.name', 'users.user_type_id');
        }

        $employees = [];
        foreach ($query->get() as $row) {
            $employees[(int) $row->id] = [
                'name' => trim((string) $row->name) !== '' ? trim((string) $row->name) : null,
                'job' => trim((string) ($row->job ?? '')),
                'team' => self::teamOf($row->user_type_id),
            ];
        }

        return $employees;
    }

    private static function map(): array
    {
        return (array) config('employee_activities.monthly_report.teams', []);
    }
}
