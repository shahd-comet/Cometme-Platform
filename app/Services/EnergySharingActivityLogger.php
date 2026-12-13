<?php

namespace App\Services;

use App\Models\AllEnergyMeter;
use App\Models\EmployeeActivity;
use App\Models\Household;
use App\Models\HouseholdMeter;
use App\Models\PublicStructure;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class EnergySharingActivityLogger
{
    public function record(HouseholdMeter $link, string $action, array $oldValues, array $newValues): EmployeeActivity
    {
        $descriptions = [
            'create' => 'Energy sharing link created.',
            'update' => 'Energy sharing link updated.',
            'archive' => 'Energy sharing link archived.',
            'restore' => 'Energy sharing link unarchived.',
            'delete' => 'Energy sharing link permanently deleted.',
        ];
        if (!isset($descriptions[$action])) {
            throw new InvalidArgumentException('Unsupported energy sharing activity.');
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
            if ($source !== 'automatic' && $request->hasSession()) {
                $candidate = Auth::guard('user')->user();
                if ($candidate
                    && (string) $request->session()->get('user_2fa', '') === (string) $candidate->id) {
                    $user = $candidate;
                }
            }
        }

        // Use only known foreign keys; household_meters has no assumed community_id.
        $sharedName = null;
        if ($link->household_id) {
            $holder = (new Household())->setConnection($link->getConnectionName())
                ->newQuery()->find($link->household_id);
            $sharedName = $holder ? ($holder->english_name ?: $holder->arabic_name) : null;
        }
        if (!$sharedName && $link->public_structure_id) {
            $holder = (new PublicStructure())->setConnection($link->getConnectionName())
                ->newQuery()->find($link->public_structure_id);
            $sharedName = $holder ? ($holder->english_name ?: $holder->arabic_name) : null;
        }
        $sharedName = $sharedName ?: 'Sharing record #' . $link->getKey();

        $mainLabel = $this->mainMeterLabel($link->energy_user_id, $link->getConnectionName());
        $description = $descriptions[$action];
        if ($action === 'create') {
            $description = 'Shared beneficiary linked to ' . $mainLabel . '.';
        } elseif ($action === 'update' && array_key_exists('energy_user_id', $newValues)) {
            $oldMainLabel = $this->mainMeterLabel(
                $oldValues['energy_user_id'] ?? null,
                $link->getConnectionName()
            );
            $description = 'Shared beneficiary moved from ' . $oldMainLabel
                . ' to ' . $mainLabel . '.';
        }
        if ($source === 'automatic') {
            $description = 'Automatic change: ' . $description;
        }

        $activity = new EmployeeActivity();
        $activity->setConnection($link->getConnectionName());
        $activity->fill([
            'user_id' => $user ? $user->id : null,
            'employee_name' => $user ? mb_substr($user->name ?: ($user->fname ?: $user->email), 0, 255) : null,
            'action' => $action,
            'section' => 'energy',
            'description' => mb_substr($description, 0, 255),
            'subject_type' => HouseholdMeter::class,
            'subject_id' => (string) $link->getKey(),
            'subject_name' => mb_substr('Sharing: ' . $sharedName . ' — ' . $mainLabel, 0, 255),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            // Automatic syncs are stored as System activities.
            'source' => $source === 'automatic' ? 'system' : $source,
            'created_at' => now(),
        ]);
        \App\Support\ActivityRecorder::save($activity);

        return $activity;
    }

    private function mainMeterLabel($id, ?string $connection): string
    {
        if (!$id) {
            return 'no main meter';
        }
        $meter = (new AllEnergyMeter())->setConnection($connection)->newQuery()->find($id);
        if (!$meter) {
            return 'main meter record #' . $id;
        }
        $number = $meter->meter_number ?: $meter->fake_meter_number;

        return $number ? 'main meter ' . $number : 'main meter record #' . $id;
    }
}
