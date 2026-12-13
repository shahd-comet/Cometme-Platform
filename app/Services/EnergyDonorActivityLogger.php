<?php

namespace App\Services;

use App\Models\AllEnergyMeter;
use App\Models\AllEnergyMeterDonor;
use App\Models\AllEnergyMeterNewDonor;
use App\Models\Donor;
use App\Models\EmployeeActivity;
use App\Models\Household;
use App\Models\PublicStructure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class EnergyDonorActivityLogger
{
    public function record(Model $link, string $action, array $oldValues, array $newValues): EmployeeActivity
    {
        if (!($link instanceof AllEnergyMeterDonor) && !($link instanceof AllEnergyMeterNewDonor)) {
            throw new InvalidArgumentException('Unsupported energy donor model.');
        }
        $verbs = [
            'create' => 'added', 'update' => 'updated', 'archive' => 'archived',
            'restore' => 'unarchived', 'delete' => 'removed',
        ];
        if (!isset($verbs[$action])) {
            throw new InvalidArgumentException('Unsupported energy donor activity.');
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

        $connection = $link->getConnectionName();
        $donorName = $this->donorName($link->donor_id, $connection);
        $meterName = $this->meterName($link->all_energy_meter_id, $connection);
        $kind = $link instanceof AllEnergyMeterNewDonor ? 'New-donor link' : 'Donor link';
        $description = $kind . ' ' . $verbs[$action] . ': ' . $donorName . '.';
        if ($action === 'update' && array_key_exists('donor_id', $newValues)) {
            $description .= ' Previous donor: '
                . $this->donorName($oldValues['donor_id'] ?? null, $connection) . '.';
        }
        if ($action === 'update' && array_key_exists('all_energy_meter_id', $newValues)) {
            $description .= ' Previous beneficiary: '
                . $this->meterName($oldValues['all_energy_meter_id'] ?? null, $connection) . '.';
        }
        if ($source === 'automatic') {
            $description = 'Automatic change. ' . $description;
        }

        $activity = new EmployeeActivity();
        $activity->setConnection($connection);
        $activity->fill([
            'user_id' => $user ? $user->id : null,
            'employee_name' => $user ? mb_substr($user->name ?: ($user->fname ?: $user->email), 0, 255) : null,
            'action' => $action,
            'section' => 'energy',
            'description' => mb_substr($description, 0, 255),
            'subject_type' => get_class($link),
            'subject_id' => (string) $link->getKey(),
            'subject_name' => mb_substr($kind . ': ' . $donorName . ' — ' . $meterName, 0, 255),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            // Automatic syncs are stored as System activities.
            'source' => $source === 'automatic' ? 'system' : $source,
            'created_at' => now(),
        ]);
        \App\Support\ActivityRecorder::save($activity);

        return $activity;
    }

    private function donorName($id, ?string $connection): string
    {
        if (!$id) return 'No donor';
        $donor = (new Donor())->setConnection($connection)->newQuery()->find($id);
        return $donor && $donor->donor_name ? $donor->donor_name : 'Donor #' . $id;
    }

    private function meterName($id, ?string $connection): string
    {
        if (!$id) return 'No energy meter';
        $meter = (new AllEnergyMeter())->setConnection($connection)->newQuery()->find($id);
        if (!$meter) return 'Energy record #' . $id;
        $name = null;
        if ($meter->household_id) {
            $holder = (new Household())->setConnection($connection)->newQuery()->find($meter->household_id);
            $name = $holder ? ($holder->english_name ?: $holder->arabic_name) : null;
        }
        if (!$name && $meter->public_structure_id) {
            $holder = (new PublicStructure())->setConnection($connection)->newQuery()->find($meter->public_structure_id);
            $name = $holder ? ($holder->english_name ?: $holder->arabic_name) : null;
        }
        $name = $name ?: 'Energy record #' . $id;
        $number = $meter->meter_number ?: $meter->fake_meter_number;
        return $number ? $name . ' — Meter ' . $number : $name;
    }
}
