<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which team an employee belongs to (employee_activities.monthly_report):
 *  1. 'people': named employees (admins, whose job title on the platform is "Super Admin" / "Admin");
 *  2. 'teams': their job title, matched by NAME (user_types.name), never by id;
 *  3. anyone else is in the "other" team.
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
        $names = array_keys(self::config('teams'));
        foreach (array_keys(self::config('people')) as $team) {
            if (!in_array($team, $names, true) && $team !== self::other()) {
                $names[] = $team;
            }
        }
        $names[] = self::other();

        return $names;
    }

    public static function other(): string
    {
        return (string) config('employee_activities.monthly_report.other_team', 'Other employees');
    }

    /**
     * @param  string|null  $jobTitle  user_types.name
     */
    public static function teamOf(?string $jobTitle, ?int $userId = null, ?string $name = null): string
    {
        foreach (self::config('people') as $team => $people) {
            foreach ((array) $people as $person) {
                if ((is_int($person) && $userId === $person)
                    || (is_string($person) && $name !== null && self::same($person, $name))) {
                    return $team;
                }
            }
        }

        if ($jobTitle !== null && trim($jobTitle) !== '') {
            foreach (self::config('teams') as $team => $titles) {
                foreach ((array) $titles as $title) {
                    if (self::same((string) $title, $jobTitle)) {
                        return $team;
                    }
                }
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
                ->select('users.id', 'users.name', 'user_types.name as job');
        } else {
            $query->select('users.id', 'users.name');
        }

        $employees = [];
        foreach ($query->get() as $row) {
            $name = trim((string) $row->name) !== '' ? trim((string) $row->name) : null;
            $job = trim((string) ($row->job ?? ''));
            $employees[(int) $row->id] = [
                'name' => $name,
                'job' => $job,
                'team' => self::teamOf($job, (int) $row->id, $name),
            ];
        }

        return $employees;
    }

    /** Same text, whatever the capitals and spaces. */
    private static function same(string $a, string $b): bool
    {
        $normalize = function (string $text) {
            return mb_strtolower(preg_replace('/\s+/u', ' ', trim($text)));
        };

        return $normalize($a) === $normalize($b);
    }

    private static function config(string $key): array
    {
        return (array) config('employee_activities.monthly_report.' . $key, []);
    }
}
