<?php

namespace App\Services;

use App\Models\AllEnergyMeter;
use App\Models\EmployeeActivity;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class EnergyActivityLogger
{
    public function record(AllEnergyMeter $meter, string $action, array $oldValues, array $newValues): EmployeeActivity
    {
        $descriptions = [
            'create' => 'Energy meter record created.',
            'update' => 'Energy meter record updated.',
            'archive' => 'Energy meter record archived.',
            'restore' => 'Energy meter record unarchived.',
            'delete' => 'Energy meter record permanently deleted.',
        ];
        if (!isset($descriptions[$action])) {
            throw new InvalidArgumentException('Unsupported energy activity.');
        }

        $user = null;
        $source = EnergyActivityContext::source();
        if (app()->runningInConsole()) {
            $source = $source ?? 'console';
        } else {
            $request = request();
            $source = $source ?? ($request->is('api', 'api/*') ? 'api' : 'web');
            if (EnergyActivityContext::source() === null
                && $request->attributes->get('employee_activity_source') === 'import') {
                $source = 'import';
            }
            // Automatic sync is a system activity even when initiated by a page visit.
            if ($source !== 'automatic' && $request->hasSession()) {
                $candidate = Auth::guard('user')->user();
                if ($candidate
                    && (string) $request->session()->get('user_2fa', '') === (string) $candidate->id) {
                    $user = $candidate;
                }
            }
        }

        $name = null;
        if ($meter->household_id) {
            $holder = $meter->Household()->first();
            $name = $holder ? ($holder->english_name ?: $holder->arabic_name) : null;
        }
        if (!$name && $meter->public_structure_id) {
            $holder = $meter->PublicStructure()->first();
            $name = $holder ? ($holder->english_name ?: $holder->arabic_name) : null;
        }
        $number = $meter->meter_number ?: $meter->fake_meter_number;
        $name = $name ?: 'Energy record #' . $meter->getKey();
        if ($number) {
            $name .= ' — Meter ' . $number;
        }

        $activity = new EmployeeActivity();
        $activity->setConnection($meter->getConnectionName());
        $activity->fill([
            'user_id' => $user ? $user->id : null,
            'employee_name' => $user ? mb_substr($user->name ?: ($user->fname ?: $user->email), 0, 255) : null,
            'action' => $action,
            'section' => 'energy',
            'description' => $source === 'automatic'
                ? 'Automatic energy status synchronization.'
                : $descriptions[$action],
            'subject_type' => AllEnergyMeter::class,
            'subject_id' => (string) $meter->getKey(),
            'subject_name' => mb_substr($name, 0, 255),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            // Automatic syncs are stored as System activities.
            'source' => $source === 'automatic' ? 'system' : $source,
            'created_at' => now(),
        ]);
        \App\Support\ActivityRecorder::save($activity);

        return $activity;
    }
}
