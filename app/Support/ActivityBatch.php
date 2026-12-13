<?php

namespace App\Support;

use App\Models\EmployeeActivity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Groups the activities of a bulk action (an Excel import) into one summary line:
 * "Shahd imported 180 households from households.xlsx".
 *
 * Excel imports are grouped automatically (see EmployeeActivityServiceProvider).
 * Other bulk actions can use ActivityBatch::run('label', function () { ... }).
 */
class ActivityBatch
{
    /** How many record names are listed in the summary's details. */
    private const LISTED_NAMES = 30;

    private static int $depth = 0;

    /** @var EmployeeActivity[] */
    private static array $collected = [];

    private static ?string $label = null;

    public static function begin(?string $label = null): void
    {
        if (self::$depth++ === 0) {
            self::$collected = [];
            self::$label = $label;
        }
    }

    public static function active(): bool
    {
        return self::$depth > 0;
    }

    public static function collect(EmployeeActivity $activity): void
    {
        self::$collected[] = $activity;
    }

    /**
     * Close one level; the outermost one writes the summary.
     */
    public static function end(): void
    {
        if (self::$depth === 0 || --self::$depth > 0) {
            return;
        }

        $items = self::$collected;
        $label = self::$label;
        self::$collected = [];
        self::$label = null;

        try {
            $summary = self::summary($items, $label);
            if ($summary) {
                ActivityRecorder::write($summary);
            }
        } catch (Throwable $e) {
            Log::error('Employee activity import summary could not be logged.', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Close every open level and write what was collected (end of request).
     */
    public static function flush(): void
    {
        if (self::$depth > 0) {
            self::$depth = 1;
            self::end();
        }
    }

    /**
     * Forget everything collected: the bulk action failed and its changes were rolled back.
     */
    public static function discard(): void
    {
        self::$depth = 0;
        self::$collected = [];
        self::$label = null;
    }

    public static function run(string $label, callable $callback)
    {
        self::begin($label);
        try {
            $result = $callback();
        } catch (Throwable $e) {
            self::discard();
            throw $e;
        }
        self::end();

        return $result;
    }

    /**
     * Name of the uploaded file in the current request, if any.
     */
    public static function uploadedFileName(): ?string
    {
        if (app()->runningInConsole() && !app()->runningUnitTests()) {
            return null;
        }

        foreach (request()->allFiles() as $file) {
            $file = is_array($file) ? (array_values($file)[0] ?? null) : $file;
            if ($file instanceof UploadedFile) {
                return $file->getClientOriginalName();
            }
        }

        return null;
    }

    /**
     * @param  EmployeeActivity[]  $items
     */
    public static function summary(array $items, ?string $label): ?EmployeeActivity
    {
        if (!$items) {
            return null;
        }
        if (count($items) === 1) {
            // Nothing to group: keep the normal, detailed line.
            return $items[0];
        }

        $verbs = ['create' => 'added', 'update' => 'updated', 'archive' => 'archived',
            'restore' => 'restored', 'delete' => 'deleted'];
        $counts = [];
        $perType = [];
        $sections = [];
        $names = [];
        $actor = null;

        foreach ($items as $item) {
            $type = (string) $item->subject_type;
            $perType[$type] = ($perType[$type] ?? 0) + 1;
            $sections[$item->section] = ($sections[$item->section] ?? 0) + 1;
            $key = Str::ucfirst(Str::plural(ActivityCatalog::label($type) ?: 'record'))
                . ' ' . ($verbs[$item->action] ?? $item->action);
            $counts[$key] = ($counts[$key] ?? 0) + 1;
            if ($item->subject_name !== null && $item->subject_name !== '') {
                $names[$item->subject_name] = true;
            }
            if (!$actor && $item->user_id) {
                $actor = $item;
            }
        }

        arsort($perType);
        arsort($sections);
        $mainType = (string) array_key_first($perType);
        $mainCount = $perType[$mainType];
        $total = count($items);

        $what = $mainCount . ' ' . Str::plural(ActivityCatalog::label($mainType) ?: 'record', $mainCount);
        if ($total > $mainCount) {
            $other = $total - $mainCount;
            $what .= ' and ' . $other . ' other ' . Str::plural('record', $other);
        }
        if ($label) {
            $what .= ' from ' . $label;
        }

        $names = array_keys($names);
        $listed = array_slice($names, 0, self::LISTED_NAMES);
        $values = $counts;
        if ($listed) {
            $values['Records'] = implode(', ', $listed)
                . (count($names) > count($listed) ? ' and ' . (count($names) - count($listed)) . ' more' : '');
        }

        $first = $items[0];
        $summary = new EmployeeActivity();
        $summary->setConnection($first->getConnectionName());
        $summary->fill([
            'user_id' => $actor ? $actor->user_id : null,
            'employee_name' => $actor ? $actor->employee_name : null,
            'action' => 'import',
            'section' => (string) array_key_first($sections),
            'description' => mb_substr('Imported ' . $total . ' records.', 0, 255),
            'subject_type' => $mainType ?: null,
            'subject_id' => null,
            'subject_name' => mb_substr($what, 0, 255),
            'old_values' => null,
            'new_values' => $values,
            'source' => 'import',
            'created_at' => now(),
        ]);

        return $summary;
    }
}
