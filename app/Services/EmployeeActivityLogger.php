<?php

namespace App\Services;

use App\Models\AgricultureHolder;
use App\Models\EmployeeActivity;
use App\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class EmployeeActivityLogger
{
    public function authentication(User $user, string $action): EmployeeActivity
    {
        if (!in_array($action, ['login', 'logout'], true)) {
            throw new InvalidArgumentException('Unsupported authentication activity.');
        }

        return EmployeeActivity::create([
            'user_id' => $user->id,
            'employee_name' => $user->name ?: ($user->fname ?: $user->email),
            'action' => $action,
            'section' => 'authentication',
            'description' => $action === 'login'
                ? 'Signed in after successful two-factor verification.'
                : 'Signed out.',
            'source' => 'web',
            'created_at' => now(),
        ]);
    }

    public function household(
        Household $household,
        string $action,
        array $oldValues,
        array $newValues
    ): EmployeeActivity {
        $descriptions = [
            'create' => 'Household created.',
            'update' => 'Household updated.',
            'archive' => 'Household archived.',
            'restore' => 'Household unarchived.',
            'delete' => 'Household permanently deleted.',
        ];

        if (!isset($descriptions[$action])) {
            throw new InvalidArgumentException('Unsupported household activity.');
        }

        $user = null;
        $source = 'console';

        if (!app()->runningInConsole()) {
            $request = request();
            $source = $request->is('api', 'api/*') ? 'api' : 'web';

            if ($request->attributes->get('employee_activity_source') === 'import') {
                $source = 'import';
            }

            // Only attribute browser writes to a fully verified employee session.
            if ($request->hasSession()) {
                $candidate = Auth::guard('user')->user();
                if ($candidate
                    && (string) $request->session()->get('user_2fa', '')
                        === (string) $candidate->id) {
                    $user = $candidate;
                }
            }
        }

        $activity = new EmployeeActivity();
        $activity->setConnection($household->getConnectionName());
        $activity->fill([
            'user_id' => $user ? $user->id : null,
            'employee_name' => $user
                ? mb_substr($user->name ?: ($user->fname ?: $user->email), 0, 255)
                : null,
            'action' => $action,
            'section' => 'households',
            'description' => $descriptions[$action],
            'subject_type' => Household::class,
            'subject_id' => (string) $household->getKey(),
            'subject_name' => mb_substr(
                (string) ($household->english_name ?: $household->arabic_name ?: $household->getKey()),
                0,
                255
            ),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'source' => $source,
            'created_at' => now(),
        ]);
        \App\Support\ActivityRecorder::save($activity);
        // The survey answers saved right after (cisterns, structures…) are added to this line.
        \App\Support\HouseholdSurveyChanges::remember($activity);

        return $activity;
    }

    public function agriculture(
        AgricultureHolder $holder,
        string $action,
        array $oldValues,
        array $newValues
    ): EmployeeActivity {
        $descriptions = [
            'create' => 'Agriculture record created.',
            'update' => 'Agriculture record updated.',
            'archive' => 'Agriculture record archived.',
            'restore' => 'Agriculture record unarchived.',
            'delete' => 'Agriculture record permanently deleted.',
        ];

        if (!isset($descriptions[$action])) {
            throw new InvalidArgumentException('Unsupported agriculture activity.');
        }

        $user = null;
        $source = 'console';

        if (!app()->runningInConsole()) {
            $request = request();
            $source = $request->is('api', 'api/*') ? 'api' : 'web';

            if ($request->attributes->get('employee_activity_source') === 'import') {
                $source = 'import';
            }

            // Only attribute browser writes to a fully verified employee session.
            if ($request->hasSession()) {
                $candidate = Auth::guard('user')->user();
                if ($candidate
                    && (string) $request->session()->get('user_2fa', '')
                        === (string) $candidate->id) {
                    $user = $candidate;
                }
            }
        }

        $household = $holder->household()->first();
        $recordName = $household
            ? ($household->english_name ?: $household->arabic_name)
            : null;

        $activity = new EmployeeActivity();
        $activity->setConnection($holder->getConnectionName());
        $activity->fill([
            'user_id' => $user ? $user->id : null,
            'employee_name' => $user
                ? mb_substr($user->name ?: ($user->fname ?: $user->email), 0, 255)
                : null,
            'action' => $action,
            'section' => 'agriculture',
            'description' => $descriptions[$action],
            'subject_type' => AgricultureHolder::class,
            'subject_id' => (string) $holder->getKey(),
            'subject_name' => mb_substr(
                (string) ($recordName ?: 'Agriculture record #' . $holder->getKey()),
                0,
                255
            ),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'source' => $source,
            'created_at' => now(),
        ]);
        \App\Support\ActivityRecorder::save($activity);

        return $activity;
    }
}
