<?php

namespace App\Support;

use App\Http\Controllers\EmployeeActivityController;
use App\Models\EmployeeActivity;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns stored activities into readable timeline items:
 * "Ahmad updated household Mohammad Ali · Household status: Initial → Approved · 2 hours ago".
 */
class ActivityPresenter
{
    public const ACTIONS = [
        'create' => ['verb' => 'added', 'label' => 'Added', 'color' => 'create', 'icon' => 'bx-plus'],
        'update' => ['verb' => 'updated', 'label' => 'Updated', 'color' => 'update', 'icon' => 'bx-edit-alt'],
        'archive' => ['verb' => 'archived', 'label' => 'Archived', 'color' => 'archive', 'icon' => 'bx-archive-in'],
        'restore' => ['verb' => 'restored', 'label' => 'Restored', 'color' => 'archive', 'icon' => 'bx-archive-out'],
        'delete' => ['verb' => 'deleted', 'label' => 'Deleted', 'color' => 'delete', 'icon' => 'bx-trash'],
        'import' => ['verb' => 'imported', 'label' => 'Imported', 'color' => 'import', 'icon' => 'bx-import'],
        'sync' => ['verb' => 'synced', 'label' => 'Synced', 'color' => 'import', 'icon' => 'bx-sync'],
        'login' => ['verb' => 'signed in', 'label' => 'Signed in', 'color' => 'login', 'icon' => 'bx-log-in'],
        'logout' => ['verb' => 'signed out', 'label' => 'Signed out', 'color' => 'logout', 'icon' => 'bx-log-out'],
    ];

    public const SOURCES = ['api' => 'API', 'import' => 'Import', 'system' => 'System'];

    /** How many changes are written in the sentence itself; the rest are under "Show all". */
    private const SUMMARY_CHANGES = 3;

    private string $displayTimezone;
    private string $storageTimezone;

    /** @var array<string, array<string, string>> "table.column" => [id => name] */
    private array $names = [];

    /** @var array<int|string, string> user id => current employee name */
    private array $employeeNames = [];

    /**
     * Current names of employees from the users table.
     * Older activities stored the e-mail address, so the name is looked up when shown.
     *
     * @return array<int|string, string>
     */
    public static function employeeNames(array $userIds): array
    {
        $userIds = array_values(array_unique(array_filter($userIds)));
        if (!$userIds) {
            return [];
        }

        try {
            return DB::table('users')->whereIn('id', $userIds)->pluck('name', 'id')
                ->filter(function ($name) {
                    return trim((string) $name) !== '';
                })->all();
        } catch (Throwable $e) {
            return [];
        }
    }

    public function __construct(string $displayTimezone, string $storageTimezone)
    {
        $this->displayTimezone = $displayTimezone;
        $this->storageTimezone = $storageTimezone;
    }

    /**
     * @param  iterable<EmployeeActivity>  $activities
     */
    public function present(iterable $activities): array
    {
        $activities = collect($activities);
        $this->loadNames($activities);
        $this->employeeNames = self::employeeNames($activities->pluck('user_id')->all());
        $now = Carbon::now($this->displayTimezone);

        return $activities->map(function (EmployeeActivity $activity) use ($now) {
            return $this->item($activity, $now);
        })->all();
    }

    private function item(EmployeeActivity $activity, Carbon $now): array
    {
        $action = self::ACTIONS[$activity->action] ?? [
            'verb' => Str::lower($activity->action), 'label' => Str::headline($activity->action),
            'color' => 'update', 'icon' => 'bx-edit-alt',
        ];
        $subject = config('employee_activities.subjects.' . $activity->subject_type, []);
        $raw = $activity->getRawOriginal('created_at');
        $time = $raw ? Carbon::parse($raw, $this->storageTimezone)->setTimezone($this->displayTimezone) : null;

        [$changes, $snapshot] = $this->changes($activity);
        // Imports and syncs name what they brought in: "imported 180 households from file.xlsx".
        $isImport = in_array($activity->action, ['import', 'sync'], true);
        $archived = $activity->getTable() !== (new EmployeeActivity())->getTable();

        return [
            'id' => $activity->id,
            'action' => $activity->action,
            'action_label' => $action['label'],
            'color' => $action['color'],
            'icon' => $action['icon'],
            'actor' => $this->actor($activity),
            'verb' => $action['verb'],
            // An import names what it brought in: "imported 180 households from file.xlsx".
            'subject_label' => $isImport ? null : ActivityCatalog::label($activity->subject_type),
            'record_name' => $isImport ? $activity->subject_name : $this->recordName($activity->subject_name, $subject['strip'] ?? null),
            'record_url' => $isImport ? null : $this->recordUrl($activity, $subject['route'] ?? null),
            'section' => config('employee_activities.sections.' . $activity->section, Str::headline((string) $activity->section)),
            'source' => $this->sourceBadge($activity->source),
            'changes' => $changes,
            'summary' => array_slice($changes, 0, self::SUMMARY_CHANGES),
            'snapshot' => $snapshot,
            // Details are loaded only when opened.
            'details_url' => Route::has('employee-activities.details')
                ? route('employee-activities.details', array_filter(['activity' => $activity->id, 'archive' => $archived ? 1 : null]))
                : null,
            'day' => $time ? $time->toDateString() : '',
            'day_label' => $time ? $this->dayLabel($time, $now) : '',
            'time' => $time ? $time->format('H:i') : '',
            'ago' => $time && $time->diffInHours($now) < 24 ? $time->diffForHumans() : null,
            'full_time' => $time ? $time->format('Y-m-d H:i') . ' (Palestine time)' : '',
        ];
    }

    private function recordName(?string $name, ?string $strip): ?string
    {
        if ($name === null || !$strip) {
            return $name;
        }
        $short = preg_replace($strip, '', $name, 1);

        return is_string($short) && trim($short) !== '' ? $short : $name;
    }

    private function actor(EmployeeActivity $activity): string
    {
        if ($activity->user_id && isset($this->employeeNames[$activity->user_id])) {
            return $this->employeeNames[$activity->user_id];
        }
        if ($activity->employee_name) {
            return $activity->employee_name;
        }
        if ($activity->user_id) {
            return 'Unnamed employee';
        }
        if (in_array($activity->source, EmployeeActivityController::SYSTEM_SOURCES, true)) {
            return 'System';
        }
        if ($activity->source === 'api') {
            return 'Mobile app';
        }

        return 'Unknown user';
    }

    private function sourceBadge(?string $source): ?string
    {
        if ($source === null || $source === 'web') {
            return null;
        }
        if (in_array($source, EmployeeActivityController::SYSTEM_SOURCES, true)) {
            return self::SOURCES['system'];
        }

        return self::SOURCES[$source] ?? Str::headline($source);
    }

    private function recordUrl(EmployeeActivity $activity, ?string $route): ?string
    {
        if (!$route || $activity->action === 'delete' || !$activity->subject_id || !Route::has($route)) {
            return null;
        }

        return route($route, $activity->subject_id);
    }

    private function dayLabel(Carbon $time, Carbon $now): string
    {
        if ($time->isSameDay($now)) {
            return 'Today';
        }
        if ($time->isSameDay($now->copy()->subDay())) {
            return 'Yesterday';
        }

        return $time->format($time->year === $now->year ? 'l, j F' : 'l, j F Y');
    }

    /**
     * @return array{0: array, 1: array} [changes for updates, snapshot for create/delete]
     */
    private function changes(EmployeeActivity $activity): array
    {
        $old = $this->asArray($activity->old_values);
        $new = $this->asArray($activity->new_values);

        // Import summary: counts per type and the record names, shown as they are.
        if (in_array($activity->action, ['import', 'sync'], true)) {
            $snapshot = [];
            foreach ($new as $label => $value) {
                $snapshot[] = ['label' => (string) $label, 'value' => is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE)];
            }

            return [[], $snapshot];
        }

        if (in_array($activity->action, ['create', 'delete'], true)) {
            $values = $activity->action === 'create' ? $new : $old;
            $snapshot = [];
            foreach ($values as $field => $value) {
                if (ActivityChanges::same($value, null)) {
                    continue;
                }
                $snapshot[] = ['label' => $this->fieldLabel($field), 'value' => $this->value($field, $value)];
            }

            return [[], $snapshot];
        }

        $changes = [];
        foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $field) {
            // "Archived: No → Yes" repeats what the sentence already says.
            if ($field === 'is_archived' && in_array($activity->action, ['archive', 'restore'], true)) {
                continue;
            }
            $before = $this->value($field, $old[$field] ?? null);
            $after = $this->value($field, $new[$field] ?? null);
            // Older activities (before unchanged saves were skipped) can hold "Yes → Yes".
            if ($before === $after || ActivityChanges::same($old[$field] ?? null, $new[$field] ?? null)) {
                continue;
            }
            $changes[] = ['label' => $this->fieldLabel($field), 'old' => $before, 'new' => $after];
        }

        return [$changes, []];
    }

    private function asArray($values): array
    {
        if (is_string($values)) {
            $values = json_decode($values, true);
        }

        return is_array($values) ? $values : [];
    }

    private function fieldLabel(string $field): string
    {
        return config('employee_activities.fields.' . $field)
            ?? Str::ucfirst(str_replace('_', ' ', preg_replace('/_id$/', '', $field)));
    }

    private function value(string $field, $value): string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return 'empty';
        }
        $yesNoField = Str::startsWith($field, 'is_') || $field === 'meter_active';
        if (is_bool($value) || ($yesNoField && in_array((string) $value, ['0', '1'], true))) {
            return (string) (int) $value === '1' ? 'Yes' : 'No';
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        $lookup = config('employee_activities.lookups.' . $field);
        if ($lookup) {
            $name = $this->names[$lookup[0] . '.' . $lookup[1]][(string) $value] ?? null;
            if ($name !== null && trim($name) !== '') {
                return trim($name);
            }
        }

        return (string) $value;
    }

    /**
     * Fetch the names for every id shown on this page: one query per lookup table.
     */
    private function loadNames($activities): void
    {
        $lookups = config('employee_activities.lookups', []);
        $wanted = [];

        foreach ($activities as $activity) {
            foreach ([$activity->old_values, $activity->new_values] as $values) {
                foreach ($this->asArray($values) as $field => $value) {
                    if (isset($lookups[$field]) && is_scalar($value) && (string) $value !== '') {
                        $key = $lookups[$field][0] . '.' . $lookups[$field][1];
                        $wanted[$key][(string) $value] = true;
                    }
                }
            }
        }

        foreach ($wanted as $key => $ids) {
            [$table, $column] = explode('.', $key, 2);
            try {
                $this->names[$key] = DB::table($table)
                    ->whereIn('id', array_keys($ids))
                    ->pluck($column, 'id')
                    ->mapWithKeys(function ($name, $id) {
                        return [(string) $id => (string) $name];
                    })->all();
            } catch (Throwable $e) {
                // Missing table or column: fall back to showing the id.
                $this->names[$key] = [];
            }
        }
    }
}
