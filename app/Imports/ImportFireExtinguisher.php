<?php

namespace App\Imports;

use App\Models\User;
use App\Models\Repository;
use App\Models\EnergySystem;
use App\Models\EnergyFireExtinguisher;
use App\Models\EnergySystemFireExtinguisher;
use App\Models\FireExtinguisherInstallation;
use App\Models\FireExtinguisherInstallationType;
use App\Models\FireExtinguisherInstallationTeam;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportFireExtinguisher implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        if (empty($row['location'])) {
            return null;
        }

        $location = trim($row['location']);

        $energySystem = EnergySystem::where('name', $location)->first(); 
        $repository    = Repository::where('name', $location)->first();

        if (!$energySystem && !$repository) {
            return null;
        }

        $date = $this->parseDate($row['date'] ?? null);

        DB::beginTransaction();

        try {

            $systemFireExtinguisherId = $this->storeSystemFireExtinguishers($energySystem, $row);

            $installation = FireExtinguisherInstallation::where([
                'repository_id' => $repository?->id,
                'energy_system_id' => $energySystem?->id,
                'installation_date' => $date?->format('Y-m-d'),
                'quantity' => $row['quantity'] ?? 0,
                'notes' => $row['notes'] ?? null,
            ])->first();

            if (!$installation) {

                $installation = FireExtinguisherInstallation::create([
                    'repository_id' => $repository?->id,
                    'energy_system_id' => $energySystem?->id,
                    'installation_date' => $date?->format('Y-m-d'),
                    'quantity' => $row['quantity'] ?? 0,
                    'notes' => $row['notes'] ?? null,
                ]);
            }

            $this->storeInstallationTypes($installation, $row);

            $this->storeTeam($installation, $row);

            DB::commit();

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return null;
    }

    /**
     * Create EnergySystemFireExtinguisher from type1/type2
     * and return the LAST inserted ID (important fix)
     */
    private function storeSystemFireExtinguishers($energySystem, $row)
    {
        $lastId = null;

        foreach ([
            ['type' => 'type1', 'qty' => 'q_type1'],
            ['type' => 'type2', 'qty' => 'q_type2'],
        ] as $item) {

            $type = $row[$item['type']] ?? null;
            $qty  = $row[$item['qty']] ?? null;

            if (!$type || !$energySystem) {
                continue;
            }

            $extinguisher = EnergyFireExtinguisher::where('model', trim($type))->first();

            if (!$extinguisher) {
                continue;
            }

            $record = EnergySystemFireExtinguisher::updateOrCreate(
                [
                    'energy_system_id' => $energySystem->id,
                    'energy_fire_extinguisher_id' => $extinguisher->id,
                ],
                [
                    'unit' => $qty,
                ]
            );

            $lastId = $record->id;
        }

        return $lastId;
    }

    /**
     * Installation types
     */
    private function storeInstallationTypes($installation, $row)
    {
        foreach ([
            ['type' => 'type1', 'qty' => 'q_type1'],
            ['type' => 'type2', 'qty' => 'q_type2'],
        ] as $item) {

            $type = $row[$item['type']] ?? null;
            $qty  = $row[$item['qty']] ?? null;

            if (!$type) continue;

            $extinguisher = EnergyFireExtinguisher::where('model', trim($type))->first();

            if (!$extinguisher) continue;

            FireExtinguisherInstallationType::updateOrCreate(
                [
                    'fire_extinguisher_installation_id' => $installation->id,
                    'energy_fire_extinguisher_id' => $extinguisher->id,
                ],
                [
                    'quantity' => $qty,
                ]
            );
        }
    }

    /**
     * Team
     */
    private function storeTeam($installation, $row)
    {
        if (empty($row['installed_by'])) return;

        $users = array_map('trim', explode(',', $row['installed_by']));

        foreach ($users as $name) {

            $user = User::where('name', $name)->first();

            if (!$user) continue;

            FireExtinguisherInstallationTeam::firstOrCreate([
                'fire_extinguisher_installation_id' => $installation->id,
                'user_id' => $user->id,
            ]);
        }
    }

    /**
     * Date parser
     */
    private function parseDate($value)
    {
        if (empty($value)) {
            return null;
        }

        try {

            // Case 1: Excel numeric date
            if (is_numeric($value)) {
                return Carbon::instance(
                    \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value)
                );
            }

            // Case 2: string date like 6/8/2026
            $value = trim($value);

            return Carbon::createFromFormat('m/d/Y', $value);

        } catch (\Throwable $e) {

            try {
                // fallback (more flexible)
                return Carbon::parse($value);
            } catch (\Throwable $e2) {
                return null;
            }
        }
    }
}