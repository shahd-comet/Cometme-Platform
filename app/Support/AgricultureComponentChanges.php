<?php

namespace App\Support;

use App\Models\AgricultureHolder;
use App\Models\EmployeeActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A farmer's own copy of a system's components is saved one component (and one field) at a time.
 * Instead of one activity line per component, the changes of one request are collected here and
 * written at the end as ONE line on the farmer:
 *   "Ibraheem updated agriculture holder Audeh Najadah · Mixing machine · Quantity: 43 → 0 · …"
 */
class AgricultureComponentChanges
{
    public const DESCRIPTION = 'Agriculture system components updated.';

    private const FIELDS = ['quantity' => 'Quantity', 'unit_price' => 'Unit price', 'is_archived' => 'Removed'];

    /** @var array<string, array> holder key => pending change */
    private static array $pending = [];

    /** @var array<string, string> "connection|system component id" => label */
    private static array $labels = [];

    /**
     * Collect one component holder change. Written by flush() when the request ends.
     */
    public static function add(object $componentHolder, array $old, array $new, ?object $user, string $source): void
    {
        $holderId = $componentHolder->agriculture_holder_id;
        $connection = $componentHolder->getConnectionName();
        $key = $connection . '|' . $holderId . '|' . ($user->id ?? '') . '|' . $source;

        if (!isset(self::$pending[$key])) {
            self::$pending[$key] = [
                'connection' => $connection, 'holder_id' => $holderId, 'user' => $user,
                'source' => $source, 'old' => [], 'new' => [],
            ];
        }

        $component = self::componentLabel($connection, $componentHolder->agriculture_system_component_id);
        foreach ($new as $field => $value) {
            $label = $component . ' · ' . (self::FIELDS[$field] ?? ucfirst(str_replace('_', ' ', $field)));
            // The first old value and the last new value: two saves of the same field read as one change.
            if (!array_key_exists($label, self::$pending[$key]['old'])) {
                self::$pending[$key]['old'][$label] = self::value($field, $old[$field] ?? null);
            }
            self::$pending[$key]['new'][$label] = self::value($field, $value);
        }
    }

    public static function flush(): void
    {
        $pending = self::$pending;
        self::$pending = [];

        foreach ($pending as $change) {
            try {
                self::write($change);
            } catch (Throwable $e) {
                Log::error('Employee activity could not be logged.', [
                    'model' => AgricultureHolder::class, 'id' => $change['holder_id'], 'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private static function write(array $change): void
    {
        [$old, $new] = ActivityChanges::onlyReal($change['old'], $change['new']);
        if ($new === []) {
            return;
        }

        $holder = AgricultureHolder::on($change['connection'])->find($change['holder_id']);
        $user = $change['user'];

        $activity = new EmployeeActivity();
        $activity->setConnection($change['connection']);
        $activity->fill([
            'user_id' => $user ? $user->id : null,
            'employee_name' => $user ? mb_substr($user->name ?: ($user->fname ?: $user->email), 0, 255) : null,
            'action' => 'update',
            'section' => 'agriculture',
            'description' => self::DESCRIPTION,
            'subject_type' => AgricultureHolder::class,
            'subject_id' => (string) $change['holder_id'],
            'subject_name' => $holder ? ActivityCatalog::recordName($holder) : 'Agriculture holder #' . $change['holder_id'],
            'old_values' => $old,
            'new_values' => $new,
            'source' => $change['source'],
            'created_at' => now(),
        ]);
        ActivityRecorder::save($activity);
    }

    /**
     * "Mixing machine (Model X)": the component's name and model, as on the components form.
     */
    public static function componentLabel(?string $connection, $systemComponentId): string
    {
        $key = $connection . '|' . $systemComponentId;
        if (isset(self::$labels[$key])) {
            return self::$labels[$key];
        }

        $row = null;
        try {
            $row = DB::connection($connection)->table('agriculture_system_components as sc')
                ->leftJoin('agriculture_component_models as m', 'm.id', '=', 'sc.agriculture_component_model_id')
                ->leftJoin('agriculture_components as c', 'c.id', '=', 'm.agriculture_component_id')
                ->where('sc.id', $systemComponentId)
                ->first(['c.english_name', 'm.model']);
        } catch (Throwable $e) {
            // Fall back to the id below.
        }

        $name = trim((string) ($row->english_name ?? ''));
        $model = trim((string) ($row->model ?? ''));
        if ($name === '' || ($model !== '' && mb_stripos($model, $name) !== false)) {
            // The model already says what it is: "Pond plastic (liner) 4M".
            $name = $model !== '' ? $model : 'Component #' . $systemComponentId;
        } elseif ($model !== '' && mb_strtolower($model) !== mb_strtolower($name)) {
            $name .= ' (' . $model . ')';
        }

        return self::$labels[$key] = mb_substr($name, 0, 120);
    }

    public static function value(string $field, $value)
    {
        if ($field === 'is_archived' && $value !== null) {
            return (string) (int) $value === '1' ? 'Yes' : 'No';
        }

        return $value;
    }
}
