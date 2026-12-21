<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Knows, for any model, which section it belongs to, what it is called in a
 * sentence ("energy incident photo") and what the record's readable name is.
 * Settings live in config/employee_activities.php.
 */
class ActivityCatalog
{
    /** Words that are written in capitals in record labels. */
    private const ACRONYMS = [
        'h2o' => 'H2O', 'fbs' => 'FBS', 'mg' => 'MG', 'smg' => 'SMG', 'ptp' => 'PTP', 'uisp' => 'UISP',
        'nvr' => 'NVR', 'ap' => 'AP', 'mcb' => 'MCB', 'ac' => 'AC', 'pv' => 'PV', 'bsf' => 'BSF',
        'bos' => 'BOS', 'switche' => 'switch',
    ];

    private static array $sections = [];
    private static array $labels = [];

    public static function section(string $class): string
    {
        if (isset(self::$sections[$class])) {
            return self::$sections[$class];
        }

        $configured = config('employee_activities.subjects.' . $class . '.section');
        if ($configured) {
            return self::$sections[$class] = $configured;
        }

        $base = class_basename($class);
        foreach (config('employee_activities.section_rules', []) as $pattern => $section) {
            if (preg_match($pattern, $base)) {
                return self::$sections[$class] = $section;
            }
        }

        return self::$sections[$class] = 'settings';
    }

    /**
     * The word used in sentences: "Ahmad added {energy incident photo} …".
     */
    public static function label(?string $class): ?string
    {
        if (!$class) {
            return null;
        }
        if (isset(self::$labels[$class])) {
            return self::$labels[$class];
        }

        $configured = config('employee_activities.subjects.' . $class . '.label');
        if ($configured) {
            return self::$labels[$class] = $configured;
        }

        $base = preg_replace('/^All(?=[A-Z])/', '', class_basename($class));
        $words = array_map(function ($word) {
            $lower = Str::lower($word);
            return self::ACRONYMS[$lower] ?? $lower;
        }, explode(' ', Str::headline($base)));

        return self::$labels[$class] = implode(' ', $words);
    }

    /**
     * A readable name for the record: its own name, or the name of the record it belongs to.
     */
    public static function recordName(Model $model): string
    {
        $attributes = $model->getAttributes();

        foreach (config('employee_activities.name_fields', []) as $field) {
            $value = $attributes[$field] ?? null;
            if (is_scalar($value) && trim((string) $value) !== '' && $field !== 'comet_id') {
                return self::short((string) $value);
            }
        }

        foreach (config('employee_activities.name_parents', []) as $field => $parent) {
            if (empty($attributes[$field]) || !is_scalar($attributes[$field])) {
                continue;
            }
            // [table, column] or, through one more record, [table, link_column, [table, column]].
            [$table, $column] = $parent;
            $next = $parent[2] ?? null;
            try {
                $db = DB::connection($model->getConnectionName());
                $name = $db->table($table)->where('id', $attributes[$field])->value($column);
                if ($next && $name !== null) {
                    $name = $db->table($next[0])->where('id', $name)->value($next[1]);
                }
            } catch (Throwable $e) {
                $name = null;
            }
            if (is_scalar($name) && trim((string) $name) !== '') {
                return self::short((string) $name);
            }
        }

        if (!empty($attributes['comet_id']) && is_scalar($attributes['comet_id'])) {
            return self::short((string) $attributes['comet_id']);
        }

        // Last resort: the record it is attached to, e.g. "all energy incident #12".
        foreach ($attributes as $field => $value) {
            if (Str::endsWith($field, '_id') && is_scalar($value) && (string) $value !== ''
                && !in_array($field, ['user_id', 'created_by', 'updated_by'], true)) {
                $parent = preg_replace('/^all_/', '', Str::beforeLast($field, '_id'));
                return Str::ucfirst(str_replace('_', ' ', $parent)) . ' #' . $value;
            }
        }

        return '#' . $model->getKey();
    }

    private static function short(string $value): string
    {
        return mb_substr(trim($value), 0, 255);
    }
}
