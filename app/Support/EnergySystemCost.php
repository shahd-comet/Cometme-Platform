<?php

namespace App\Support;

use App\Models\EnergySystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * An energy system's total_costs is the sum of the cost column of its components.
 *
 * It is recalculated when a component is added, changed, moved or deleted,
 * so the list pages only read it.
 */
class EnergySystemCost
{
    /** Component models whose `cost` counts towards the system's total_costs. */
    public const COMPONENTS = [
        \App\Models\EnergySystemBattery::class,
        \App\Models\EnergySystemBatteryMount::class,
        \App\Models\EnergySystemPv::class,
        \App\Models\EnergySystemPvMount::class,
        \App\Models\EnergySystemChargeController::class,
        \App\Models\EnergySystemInverter::class,
        \App\Models\EnergySystemRelayDriver::class,
        \App\Models\EnergySystemLoadRelay::class,
        \App\Models\EnergySystemBatteryStatusProcessor::class,
        \App\Models\EnergySystemMonitoring::class,
        \App\Models\EnergySystemBatteryTemperatureSensor::class,
        \App\Models\EnergySystemRemoteControlCenter::class,
        \App\Models\EnergySystemGenerator::class,
        \App\Models\EnergySystemWindTurbine::class,
        \App\Models\EnergySystemMcbPv::class,
        \App\Models\EnergySystemMcbChargeController::class,
        \App\Models\EnergySystemMcbInverter::class,
        \App\Models\EnergySystemAirConditioner::class,
        \App\Models\EnergySystemWiringHouse::class,
        \App\Models\EnergySystemElectricityRoom::class,
        \App\Models\EnergySystemElectricityBosRoom::class,
        \App\Models\EnergySystemGrid::class,
        \App\Models\EnergySystemRefrigeratorCost::class,
        \App\Models\EnergySystemFbsCabinet::class,
        \App\Models\EnergySystemFbsFan::class,
        \App\Models\EnergySystemFbsLock::class,
        \App\Models\EnergySystemFbsWiring::class,
        \App\Models\EnergySystemCable::class,
    ];

    /** Recalculate a component's system (and its old system, if it was moved) after it was saved or deleted. */
    public static function listen(): void
    {
        foreach (self::COMPONENTS as $class) {
            // Named (non-wildcard) Eloquent events pass the model itself to the listener
            Event::listen(["eloquent.saved: {$class}", "eloquent.deleted: {$class}"], function ($component) {
                $ids = [$component->energy_system_id, $component->getOriginal('energy_system_id')];

                foreach (array_unique(array_filter($ids)) as $systemId) {
                    self::recalculate($systemId);
                }
            });
        }
    }

    /** Sum the component costs of one system (one query) and store the total. */
    public static function recalculate($systemId): void
    {
        $system = EnergySystem::find($systemId);
        if (!$system) {
            return;
        }

        $parts = [];
        $bindings = [];
        foreach (self::COMPONENTS as $class) {
            $table = (new $class)->getTable();
            $parts[] = "(SELECT COALESCE(SUM(cost), 0) FROM `{$table}` WHERE energy_system_id = ?)";
            $bindings[] = $system->id;
        }

        $total = DB::selectOne('SELECT ' . implode(' + ', $parts) . ' AS total', $bindings)->total;

        EnergySystem::storeTotalCost($system, $total);
    }

    /** Recalculate every active system (used by php artisan energy:recalculate-costs). */
    public static function recalculateAll(): int
    {
        $count = 0;
        EnergySystem::where('is_archived', 0)->pluck('id')->each(function ($id) use (&$count) {
            self::recalculate($id);
            $count++;
        });

        return $count;
    }
}
