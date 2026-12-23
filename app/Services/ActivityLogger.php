<?php

namespace App\Services;

use App\Models\EmployeeActivity;
use App\Support\ActivityCatalog;
use App\Support\ActivityChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Logs add / update / archive / restore / delete for any model that has no
 * dedicated Tracks*Activity trait. Called by EmployeeActivityServiceProvider.
 *
 * A failure here never stops the employee's save: it is written to the log instead.
 */
class ActivityLogger
{
    private const SENSITIVE = '/password|token|secret|verification|(^|_)code($|_)/i';

    public function created(Model $model): void
    {
        $this->safely($model, function () use ($model) {
            if ($this->surveyAnswers($model, 'create', [], $this->values($model, $model->getAttributes()))) {
                return;
            }
            $values = ActivityChanges::withoutEmpty($this->values($model, $model->getAttributes()));
            $this->write($model, 'create', [], $values);
        });
    }

    public function updated(Model $model): void
    {
        $this->safely($model, function () use ($model) {
            $new = $this->values($model, $model->getChanges());
            $old = [];
            foreach (array_keys($new) as $field) {
                $old[$field] = $model->getRawOriginal($field);
            }

            // Skip saves with no real change (timestamps only, null → '', 1.50 → 1.5).
            [$old, $new] = ActivityChanges::onlyReal($old, $new);
            if ($new === [] || $this->surveyAnswers($model, 'update', $old, $new)) {
                return;
            }

            $action = 'update';
            if (array_key_exists('is_archived', $new)) {
                if ((string) $new['is_archived'] === '1') {
                    $action = 'archive';
                } elseif ((string) ($old['is_archived'] ?? '') === '1' && (string) $new['is_archived'] === '0') {
                    $action = 'restore';
                }
            }

            // A farmer's own components: one line per save on the farmer, not one per component.
            if ($model instanceof \App\Models\AgricultureSystemComponentHolder && $model->agriculture_holder_id) {
                [$user, $source] = $this->context();
                \App\Support\AgricultureComponentChanges::add($model, $old, $new, $user, $source);

                return;
            }

            $this->write($model, $action, $old, $new);
        });
    }

    public function deleted(Model $model): void
    {
        $this->safely($model, function () use ($model) {
            if ($this->surveyAnswers($model, 'delete', $this->values($model, $model->getAttributes()), [])) {
                return;
            }
            $values = ActivityChanges::withoutEmpty($this->values($model, $model->getAttributes()));
            $this->write($model, 'delete', $values, []);
        });
    }

    /**
     * One change to a list of linked rows (donors, systems, served communities…),
     * logged as an update of the parent record. Used by RelatedChangeTracker.
     */
    public function related(Model $parent, string $label, ?string $before, ?string $after): void
    {
        $this->safely($parent, function () use ($parent, $label, $before, $after) {
            $this->write($parent, 'update', [$label => $before], [$label => $after]);
        });
    }

    /**
     * A household's survey answers (cisterns, structures, house in town…) go into the household's
     * own line, not a line of their own. True when the change was handled here.
     */
    private function surveyAnswers(Model $model, string $action, array $old, array $new): bool
    {
        if (!\App\Support\HouseholdSurveyChanges::handles($model)) {
            return false;
        }
        [$user, $source] = $this->context();
        \App\Support\HouseholdSurveyChanges::add($model, $action, $old, $new, $user, $source);

        return true;
    }

    private function write(Model $model, string $action, array $old, array $new): void
    {
        [$user, $source] = $this->context();
        $label = ActivityCatalog::label(get_class($model));
        $verbs = ['create' => 'added', 'update' => 'updated', 'archive' => 'archived',
            'restore' => 'restored', 'delete' => 'permanently deleted'];

        $activity = new EmployeeActivity();
        $activity->setConnection($model->getConnectionName());
        $activity->fill([
            'user_id' => $user ? $user->id : null,
            'employee_name' => $user ? mb_substr($user->name ?: ($user->fname ?: $user->email), 0, 255) : null,
            'action' => $action,
            'section' => ActivityCatalog::section(get_class($model)),
            'description' => mb_substr(Str::ucfirst($label) . ' ' . $verbs[$action] . '.', 0, 255),
            'subject_type' => get_class($model),
            'subject_id' => (string) $model->getKey(),
            'subject_name' => ActivityCatalog::recordName($model),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'source' => $source,
            'created_at' => now(),
        ]);
        \App\Support\ActivityRecorder::save($activity);
    }

    /**
     * Who did it, and from where. Same rules as the section loggers:
     * only a fully verified (2FA) browser session is attributed to an employee.
     */
    private function context(): array
    {
        $source = EnergyActivityContext::source() ?? WaterActivityContext::source();
        $user = null;

        if (app()->runningInConsole()) {
            $source = $source ?? 'console';
        } else {
            $request = request();
            if ($source === null) {
                $source = $request->is('api', 'api/*') ? 'api' : 'web';
                if ($request->attributes->get('employee_activity_source') === 'import') {
                    $source = 'import';
                }
            }
            if ($source !== 'automatic' && $request->hasSession()) {
                $candidate = Auth::guard('user')->user();
                if ($candidate && (string) $request->session()->get('user_2fa', '') === (string) $candidate->id) {
                    $user = $candidate;
                }
            }
        }

        // Automatic syncs are stored as System activities.
        return [$user, $source === 'automatic' ? 'system' : $source];
    }

    private function values(Model $model, array $values): array
    {
        unset($values[$model->getKeyName()]);
        if ($model->usesTimestamps()) {
            unset($values[$model->getCreatedAtColumn()], $values[$model->getUpdatedAtColumn()]);
        }

        // Never include credentials, verification fields or file blobs in the log.
        foreach ($values as $field => $value) {
            if (preg_match(self::SENSITIVE, $field) || (is_string($value) && strlen($value) > 5000)) {
                unset($values[$field]);
            }
        }

        return $values;
    }

    private function safely(Model $model, callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            Log::error('Employee activity could not be logged.', [
                'model' => get_class($model),
                'id' => $model->getKey(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
