<?php

namespace App\Providers;

use App\Services\ActivityLogger;
use App\Services\RelatedChangeTracker;
use App\Support\ActivityBatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Maatwebsite\Excel\Events\AfterImport;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Events\ImportFailed;
use Maatwebsite\Excel\Reader;

/**
 * Logs every added, changed, archived or deleted record on the platform in
 * Employee Activities, without touching each model.
 *
 * Models with their own Tracks*Activity trait (households, agriculture holders,
 * energy and water records) keep their own logging and are skipped here, as
 * are the models in config('employee_activities.untracked').
 *
 * Only Eloquent saves are seen: Model::where(...)->update() and DB::table() writes are not.
 */
class EmployeeActivityServiceProvider extends ServiceProvider
{
    /** @var array<string, bool> class => tracked? */
    private static array $tracked = [];

    public function boot()
    {
        $events = [
            'eloquent.created: App\Models\*' => 'created',
            'eloquent.updated: App\Models\*' => 'updated',
            'eloquent.deleted: App\Models\*' => 'deleted',
        ];

        foreach ($events as $event => $method) {
            Event::listen($event, function (string $eventName, array $payload) use ($method) {
                $model = $payload[0] ?? null;
                if ($model instanceof Model
                    && self::isTracked(get_class($model))
                    && !RelatedChangeTracker::paused(get_class($model))) {
                    app(ActivityLogger::class)->{$method}($model);
                }
            });
        }

        $this->groupImports();
    }

    /** Excel listeners are global (static), so they are registered once per process. */
    private static bool $importsHooked = false;

    /**
     * Each Excel import is logged as one summary line instead of one line per row.
     */
    private function groupImports(): void
    {
        // Whatever is still collected when the request ends is written, not lost.
        $this->app->terminating(function () {
            \App\Support\AgricultureComponentChanges::flush();
            ActivityBatch::flush();
            \App\Support\HouseholdSurveyChanges::forget();
        });

        if (self::$importsHooked || !class_exists(Reader::class)) {
            return;
        }
        self::$importsHooked = true;

        Reader::listen(BeforeImport::class, function () {
            ActivityBatch::begin(ActivityBatch::uploadedFileName());
        });
        Reader::listen(AfterImport::class, function () {
            ActivityBatch::end();
        });
        // The import's database transaction was rolled back: its rows were not saved.
        Reader::listen(ImportFailed::class, function () {
            ActivityBatch::discard();
        });
    }

    public static function isTracked(string $class): bool
    {
        if (!config('employee_activities.track_all_models', true)) {
            return false;
        }
        if (isset(self::$tracked[$class])) {
            return self::$tracked[$class];
        }

        $ownTrait = false;
        foreach (class_uses_recursive($class) as $trait) {
            if (str_starts_with($trait, 'App\\Models\\Concerns\\Tracks')) {
                $ownTrait = true;
                break;
            }
        }

        return self::$tracked[$class] = !$ownTrait
            && !in_array($class, config('employee_activities.untracked', []), true);
    }
}
