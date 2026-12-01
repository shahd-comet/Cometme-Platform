<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models as M;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EnergySystemApiController extends Controller
{
    private function componentDefinitions(): array
    {
        return [
            'battery' => [
                M\EnergySystemBattery::class,
                'battery_units',
                M\EnergyBattery::class,
                'battery_type_id',
                'battery_model',
                'battery_brand'
            ],
            'battery_mount' => [
                M\EnergySystemBatteryMount::class,
                'unit',
                M\EnergyBatteryMount::class,
                'energy_battery_mount_id',
                'model',
                'brand'
            ],
            'pv' => [
                M\EnergySystemPv::class,
                'pv_units',
                M\EnergyPv::class,
                'pv_type_id',
                'pv_model',
                'pv_brand'
            ],
            'pv_mount' => [
                M\EnergySystemPvMount::class,
                'unit',
                M\EnergyPvMount::class,
                'energy_pv_mount_id',
                'model',
                'brand'
            ],
            'charge_controller' => [
                M\EnergySystemChargeController::class,
                'controller_units',
                M\EnergyChargeController::class,
                'energy_charge_controller_id',
                'charge_controller_model',
                'charge_controller_brand'
            ],
            'inverter' => [
                M\EnergySystemInverter::class,
                'inverter_units',
                M\EnergyInverter::class,
                'energy_inverter_id',
                'inverter_model',
                'inverter_brand'
            ],
            'relay_driver' => [
                M\EnergySystemRelayDriver::class,
                'relay_driver_units',
                M\EnergyRelayDriver::class,
                'relay_driver_type_id',
                'model',
                'brand'
            ],
            'load_relay' => [
                M\EnergySystemLoadRelay::class,
                'load_relay_units',
                M\EnergyLoadRelay::class,
                'energy_load_relay_id',
                'load_relay_model',
                'load_relay_brand'
            ],
            'bsp' => [
                M\EnergySystemBatteryStatusProcessor::class,
                'bsp_units',
                M\EnergyBatteryStatusProcessor::class,
                'energy_battery_status_processor_id',
                'model',
                'brand'
            ],
            'bts' => [
                M\EnergySystemBatteryTemperatureSensor::class,
                'bts_units',
                M\EnergyBatteryTemperatureSensor::class,
                'energy_battery_temperature_sensor_id',
                'BTS_model',
                'BTS_brand'
            ],
            'rcc' => [
                M\EnergySystemRemoteControlCenter::class,
                'rcc_units',
                M\EnergyRemoteControlCenter::class,
                'energy_remote_control_center_id',
                'model',
                'brand'
            ],
            'monitoring' => [
                M\EnergySystemMonitoring::class,
                'monitoring_units',
                M\EnergyMonitoring::class,
                'energy_monitoring_id',
                'monitoring_model',
                'monitoring_brand'
            ],
            'generator' => [
                M\EnergySystemGenerator::class,
                'generator_units',
                M\EnergyGenerator::class,
                'energy_generator_id',
                'generator_model',
                'generator_brand'
            ],
            'wind_turbine' => [
                M\EnergySystemWindTurbine::class,
                'turbine_units',
                M\EnergyWindTurbine::class,
                'energy_wind_turbine_id',
                'wind_turbine_model',
                'wind_turbine_brand'
            ],
            'mcb_pv' => [
                M\EnergySystemMcbPv::class,
                'mcb_pv_units',
                M\EnergyMcbPv::class,
                'energy_mcb_pv_id',
                'model',
                'brand'
            ],
            'mcb_controller' => [
                M\EnergySystemMcbChargeController::class,
                'mcb_controller_units',
                M\EnergyMcbChargeController::class,
                'energy_mcb_charge_controller_id',
                'model',
                'brand'
            ],
            'mcb_inverter' => [
                M\EnergySystemMcbInverter::class,
                'mcb_inverter_units',
                M\EnergyMcbInverter::class,
                'energy_mcb_inverter_id',
                'inverter_MCB_model',
                'inverter_MCB_brand'
            ],
            'air_conditioner' => [
                M\EnergySystemAirConditioner::class,
                'energy_air_conditioner_units',
                M\EnergyAirConditioner::class,
                'energy_air_conditioner_id',
                'model',
                'brand'
            ],

            // Components without catalogue
            'cable' => [
                M\EnergySystemCable::class, 'unit'
            ],
            'fbs_cabinet' => [
                M\EnergySystemFbsCabinet::class, 'unit'
            ],
            'fbs_fan' => [
                M\EnergySystemFbsFan::class, 'unit'
            ],
            'fbs_lock' => [
                M\EnergySystemFbsLock::class, 'unit'
            ],
            'fbs_wiring' => [
                M\EnergySystemFbsWiring::class, 'unit'
            ],
            'refrigerator' => [
                M\EnergySystemRefrigeratorCost::class, 'unit'
            ],
            'electricity_room' => [
                M\EnergySystemElectricityRoom::class, 'unit'
            ],
            'electricity_bos_room' => [
                M\EnergySystemElectricityBosRoom::class, 'unit'
            ],
            'community_grid' => [
                M\EnergySystemGrid::class, 'unit'
            ],
            'house_wiring' => [
                M\EnergySystemWiringHouse::class, 'unit'
            ],
        ];
    }

    // Get all energy systems
    public function index(Request $request)
    {
        $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $systems = M\EnergySystem::where('is_archived', 0)
            ->orderBy('id')
            ->paginate($request->input('per_page', 25));

        $data = $this->prepareSystems($systems->getCollection());

        $systems->setCollection($data);

        return response()->json($systems);
    }

    // Get a specific energy system
    public function show($id)
    {
        $system = M\EnergySystem::where('is_archived', 0)
            ->findOrFail($id);

        return response()->json(
            $this->prepareSystems(collect([$system]))->first()
        );
    }

    // Prepare systems and their components
    private function prepareSystems($systems)
    {
        $systemIds = $systems->pluck('id');

        $components = [];

        $serialNumbers = DB::table('energy_system_component_serials')
            ->whereIn('energy_system_id', $systemIds)
            ->where('is_archived', 0)
            ->get()
            ->groupBy(function ($item) {
                return $item->energy_system_id . ':' .
                       $item->component_type . ':' .
                       $item->component_row_id;
            });

        foreach ($this->componentDefinitions() as $type => $definition) {

            [$model, $quantityColumn] = $definition;

            $query = $model::whereIn('energy_system_id', $systemIds);

            if (Schema::hasColumn((new $model)->getTable(), 'is_archived')) {
                $query->where('is_archived', 0);
            }

            $rows = $query->get();

            if ($rows->isEmpty()) {
                continue;
            }

            $catalogueItems = collect();
            $hasCatalogue = count($definition) > 2;

            if ($hasCatalogue) {
                [, , $catalogueModel, $foreignKey,
                    $modelColumn, $brandColumn] = $definition;

                $catalogueItems = $catalogueModel::whereIn(
                    'id',
                    $rows->pluck($foreignKey)->filter()->unique()
                )->get()->keyBy('id');
            }

            foreach ($rows as $row) {

                $catalogueItem = $hasCatalogue
                    ? $catalogueItems->get($row->{$foreignKey})
                    : null;

                $serialKey = $row->energy_system_id . ':' .
                             $type . ':' . $row->id;

                $components[$row->energy_system_id][] = [
                    'component_type' => $type,

                    'component_row_id' => $row->id,

                    'component_id' => $hasCatalogue
                        ? $row->{$foreignKey}
                        : null,

                    'brand' => $hasCatalogue
                        ? ($catalogueItem?->{$brandColumn})
                        : null,

                    'model' => $hasCatalogue
                        ? ($catalogueItem?->{$modelColumn})
                        : null,

                    'arabic_name' => $catalogueItem?->arabic_name,

                    'quantity' => (int) $row->{$quantityColumn},

                    'serial_numbers' => $serialNumbers
                        ->get($serialKey, collect())
                        ->pluck('serial_number')
                        ->values()
                        ->all(),
                ];
            }
        }

        return $systems->map(function ($system) use ($components) {

            return [
                'id' => $system->id,
                'name' => $system->name,
                'serial_number' => $system->serial_number,
                'energy_system_type_id' => $system->energy_system_type_id,
                'community_id' => $system->community_id,
                'compound_id' => $system->compound_id,
                'installation_year' => $system->installation_year,
                'components' => $components[$system->id] ?? [],
            ];
        });
    }
}