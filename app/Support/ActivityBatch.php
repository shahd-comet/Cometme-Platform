<?php

namespace App\Support;

use App\Models\EmployeeActivity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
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

    /** For a sync: the record type it brings in (e.g. InternetUser::class). Null for an import. */
    private static ?string $syncType = null;

    /** How many new record names a sync line lists. */
    private const SYNC_NAMES = 50;

    /** True while collecting a mobile app / API request: it is written as one summary line. */
    private static bool $apiRequest = false;

    /**
     * Everything one API request (mobile app, outside sync) changes becomes ONE line,
     * written when the request ends, instead of one line per record.
     */
    public static function beginApiRequest(): void
    {
        if (self::$depth === 0) {
            self::begin();
            self::$apiRequest = true;
        }
    }

    public static function begin(?string $label = null, ?string $syncType = null): void
    {
        if (self::$depth++ === 0) {
            self::$collected = [];
            self::$label = $label;
            self::$syncType = $syncType;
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
        $syncType = self::$syncType;
        $apiRequest = self::$apiRequest;
        self::$collected = [];
        self::$label = null;
        self::$syncType = null;
        self::$apiRequest = false;

        try {
            if ($apiRequest) {
                $summary = self::apiSummary($items);
            } else {
                $summary = $syncType ? self::syncSummary($items, (string) $label, $syncType) : self::summary($items, $label);
            }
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
        self::$syncType = null;
        self::$apiRequest = false;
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
     * A "get data" button (e.g. Get Internet Holders) as ONE line, written even when nothing is new:
     * "Ahmad synced internet users: 12 new" with the new names, and how many existing ones changed.
     * Everything else the sync touches (households, communities...) is not listed.
     *
     * @param  string  $label     what is synced, e.g. 'internet users'
     * @param  string  $syncType  the record type counted, e.g. InternetUser::class
     */
    public static function sync(string $label, string $syncType, callable $callback)
    {
        self::begin($label, $syncType);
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
     * @param  EmployeeActivity[]  $items
     */
    public static function syncSummary(array $items, string $label, string $syncType): EmployeeActivity
    {
        $new = [];
        $updated = [];
        foreach ($items as $item) {
            if ($item->subject_type !== $syncType) {
                continue;
            }
            if ($item->action === 'create') {
                $new[] = (string) ($item->subject_name ?: '#' . $item->subject_id);
            } elseif (in_array($item->action, ['update', 'archive', 'restore'], true)) {
                $updated[(string) $item->subject_id] = true;
            }
        }

        $values = ['New ' . $label => count($new)];
        if ($new) {
            $listed = array_slice($new, 0, self::SYNC_NAMES);
            $values['Names'] = implode(', ', $listed)
                . (count($new) > count($listed) ? ' and ' . (count($new) - count($listed)) . ' more' : '');
        }
        $values['Updated ' . $label] = count($updated);

        [$user, $source] = self::syncActor();

        $summary = new EmployeeActivity();
        $summary->fill([
            'user_id' => $user ? $user->id : null,
            'employee_name' => $user ? mb_substr($user->name ?: ($user->fname ?: $user->email), 0, 255) : null,
            'action' => 'sync',
            'section' => ActivityCatalog::section($syncType),
            'description' => mb_substr('Synced ' . $label . '.', 0, 255),
            'subject_type' => $syncType,
            'subject_id' => null,
            'subject_name' => mb_substr($label . ': ' . ($new ? count($new) . ' new' : 'no new ' . $label), 0, 255),
            'old_values' => null,
            'new_values' => $values,
            'source' => $source,
            'created_at' => now(),
        ]);

        return $summary;
    }

    /**
     * One line for an API request: "Mobile app synced 25 records: 13 internet users and 12 other records",
     * with a count per record type and action, and only the names of the records it ADDED.
     * What each record changed is not listed.
     *
     * @param  EmployeeActivity[]  $items
     */
    public static function apiSummary(array $items): ?EmployeeActivity
    {
        if (!$items) {
            return null;
        }

        $verbs = ['create' => 'added', 'update' => 'updated', 'archive' => 'archived',
            'restore' => 'restored', 'delete' => 'deleted'];
        $counts = [];
        $perType = [];
        $sections = [];
        $added = [];
        foreach ($items as $item) {
            $type = (string) $item->subject_type;
            $perType[$type] = ($perType[$type] ?? 0) + 1;
            $sections[$item->section] = ($sections[$item->section] ?? 0) + 1;
            $key = Str::ucfirst(Str::plural(ActivityCatalog::label($type) ?: 'record'))
                . ' ' . ($verbs[$item->action] ?? $item->action);
            $counts[$key] = ($counts[$key] ?? 0) + 1;
            if ($item->action === 'create') {
                $added[(string) ($item->subject_name ?: '#' . $item->subject_id)] = true;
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

        $values = $counts;
        if ($added) {
            $names = array_keys($added);
            $listed = array_slice($names, 0, self::SYNC_NAMES);
            $values['Added'] = implode(', ', $listed)
                . (count($names) > count($listed) ? ' and ' . (count($names) - count($listed)) . ' more' : '');
        }

        $summary = new EmployeeActivity();
        $summary->setConnection($items[0]->getConnectionName());
        $summary->fill([
            'user_id' => null,
            'employee_name' => null,
            'action' => 'sync',
            'section' => (string) array_key_first($sections),
            'description' => mb_substr('Synced ' . $total . ' ' . Str::plural('record', $total) . '.', 0, 255),
            'subject_type' => $mainType ?: null,
            'subject_id' => null,
            'subject_name' => mb_substr($what, 0, 255),
            'old_values' => null,
            'new_values' => $values,
            'source' => 'api',
            'created_at' => now(),
        ]);

        return $summary;
    }

    /**
     * The employee who pressed the button (a verified browser session), and where it came from.
     */
    private static function syncActor(): array
    {
        if (app()->runningInConsole()) {
            return [null, 'console'];
        }

        $request = request();
        $user = null;
        if ($request->hasSession()) {
            $candidate = Auth::guard('user')->user();
            if ($candidate && (string) $request->session()->get('user_2fa', '') === (string) $candidate->id) {
                $user = $candidate;
            }
        }

        return [$user, $user || !$request->is('api', 'api/*') ? 'web' : 'api'];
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
