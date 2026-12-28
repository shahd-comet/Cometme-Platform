<?php

namespace App\Support;

use App\Models\EnergyAirConditioner;
use App\Models\EnergyBattery;
use App\Models\EnergyBatteryMount;
use App\Models\EnergyBatteryStatusProcessor;
use App\Models\EnergyBatteryTemperatureSensor;
use App\Models\EnergyChargeController;
use App\Models\EnergyGenerator;
use App\Models\EnergyInverter;
use App\Models\EnergyLoadRelay;
use App\Models\EnergyMcbChargeController;
use App\Models\EnergyMcbInverter;
use App\Models\EnergyMcbPv;
use App\Models\EnergyMonitoring;
use App\Models\EnergyPv;
use App\Models\EnergyPvMount;
use App\Models\EnergyRelayDriver;
use App\Models\EnergyRemoteControlCenter;
use App\Models\EnergyWindTurbine;

/**
 * The component types of an energy system, in one place, for the upgrade
 * form, the details page and the Excel export.
 *
 * Keys are the stable component_type values (the same ones the serial-number
 * API uses). Every type has:
 *   label / plural / icon (boxicons)
 *   pivot, pivot_fk, units : the installation table (energy_system_*), the column
 *                            that points to the catalog, and its quantity column
 *   catalog                : the catalog model, or null for cost-only items (cables, wiring...)
 *   table, model, brand    : the catalog table and its model / brand columns
 *   upgrade_fk             : the column on energy_system_upgrade_items that points to the catalog
 */
class EnergySystemComponents
{
    public static function all(): array
    {
        return [
            'battery' => self::catalog('Battery', 'Batteries', 'bx-battery', EnergyBattery::class,
                'energy_batteries', 'battery_model', 'battery_brand', 'energy_battery_id',
                'energy_system_batteries', 'battery_type_id', 'battery_units'),
            'battery_mount' => self::catalog('Battery mount', 'Battery mounts', 'bx-grid-alt', EnergyBatteryMount::class,
                'energy_battery_mounts', 'model', 'brand', 'energy_battery_mount_id',
                'energy_system_battery_mounts', 'energy_battery_mount_id', 'unit'),
            'pv' => self::catalog('Solar panel', 'Solar panels', 'bx-sun', EnergyPv::class,
                'energy_pvs', 'pv_model', 'pv_brand', 'energy_pv_id',
                'energy_system_pvs', 'pv_type_id', 'pv_units'),
            'pv_mount' => self::catalog('Solar panel mount', 'Solar panel mounts', 'bx-layer', EnergyPvMount::class,
                'energy_pv_mounts', 'model', 'brand', 'energy_pv_mount_id',
                'energy_system_pv_mounts', 'energy_pv_mount_id', 'unit'),
            'charge_controller' => self::catalog('Charge controller', 'Charge controllers', 'bx-chip', EnergyChargeController::class,
                'energy_charge_controllers', 'charge_controller_model', 'charge_controller_brand', 'energy_charge_controller_id',
                'energy_system_charge_controllers', 'energy_charge_controller_id', 'controller_units'),
            'inverter' => self::catalog('Inverter', 'Inverters', 'bx-transfer-alt', EnergyInverter::class,
                'energy_inverters', 'inverter_model', 'inverter_brand', 'energy_inverter_id',
                'energy_system_inverters', 'energy_inverter_id', 'inverter_units'),
            'bts' => self::catalog('BTS', 'BTS', 'bx-tachometer', EnergyBatteryTemperatureSensor::class,
                'energy_battery_temperature_sensors', 'BTS_model', 'BTS_brand', 'energy_battery_temperature_sensor_id',
                'energy_system_battery_temperature_sensors', 'energy_battery_temperature_sensor_id', 'bts_units'),
            'relay_driver' => self::catalog('Relay driver', 'Relay drivers', 'bx-toggle-left', EnergyRelayDriver::class,
                'energy_relay_drivers', 'model', 'brand', 'energy_relay_driver_id',
                'energy_system_relay_drivers', 'relay_driver_type_id', 'relay_driver_units'),
            'load_relay' => self::catalog('Load relay', 'Load relays', 'bx-slider-alt', EnergyLoadRelay::class,
                'energy_load_relays', 'load_relay_model', 'load_relay_brand', 'energy_load_relay_id',
                'energy_system_load_relays', 'energy_load_relay_id', 'load_relay_units'),
            'bsp' => self::catalog('Battery status processor', 'Battery status processors', 'bx-analyse', EnergyBatteryStatusProcessor::class,
                'energy_battery_status_processors', 'model', 'brand', 'energy_battery_status_processor_id',
                'energy_system_battery_status_processors', 'energy_battery_status_processor_id', 'bsp_units'),
            'rcc' => self::catalog('RCC', 'RCC', 'bx-broadcast', EnergyRemoteControlCenter::class,
                'energy_remote_control_centers', 'model', 'brand', 'energy_remote_control_center_id',
                'energy_system_remote_control_centers', 'energy_remote_control_center_id', 'rcc_units'),
            'monitoring' => self::catalog('Logger', 'Loggers', 'bx-line-chart', EnergyMonitoring::class,
                'energy_monitorings', 'monitoring_model', 'monitoring_brand', 'energy_monitoring_id',
                'energy_system_monitorings', 'energy_monitoring_id', 'monitoring_units'),
            'generator' => self::catalog('Generator', 'Generators', 'bx-cog', EnergyGenerator::class,
                'energy_generators', 'generator_model', 'generator_brand', 'energy_generator_id',
                'energy_system_generators', 'energy_generator_id', 'generator_units'),
            'wind_turbine' => self::catalog('Wind turbine', 'Wind turbines', 'bx-wind', EnergyWindTurbine::class,
                'energy_wind_turbines', 'wind_turbine_model', 'wind_turbine_brand', 'energy_wind_turbine_id',
                'energy_system_wind_turbines', 'energy_wind_turbine_id', 'turbine_units'),
            'mcb_pv' => self::catalog('PV MCB', 'PV MCB', 'bx-plug', EnergyMcbPv::class,
                'energy_mcb_pvs', 'model', 'brand', 'energy_mcb_pv_id',
                'energy_system_mcb_pvs', 'energy_mcb_pv_id', 'mcb_pv_units'),
            'mcb_controller' => self::catalog('Controller MCB', 'Controller MCB', 'bx-plug', EnergyMcbChargeController::class,
                'energy_mcb_charge_controllers', 'model', 'brand', 'energy_mcb_charge_controller_id',
                'energy_system_mcb_charge_controllers', 'energy_mcb_charge_controller_id', 'mcb_controller_units'),
            'mcb_inverter' => self::catalog('Inverter MCB', 'Inverter MCB', 'bx-plug', EnergyMcbInverter::class,
                'energy_mcb_inverters', 'inverter_MCB_model', 'inverter_MCB_brand', 'energy_mcb_inverter_id',
                'energy_system_mcb_inverters', 'energy_mcb_inverter_id', 'mcb_inverter_units'),
            'air_conditioner' => self::catalog('Air conditioner', 'Air conditioners', 'bx-wind', EnergyAirConditioner::class,
                'energy_air_conditioners', 'model', 'brand', 'energy_air_conditioner_id',
                'energy_system_air_conditioners', 'energy_air_conditioner_id', 'energy_air_conditioner_units'),

            // Cost-only items: no catalog model, just units and cost.
            'cable'                => self::plain('Cable', 'Cables', 'bx-git-merge', 'energy_system_cables'),
            'fbs_cabinet'          => self::plain('FBS cabinet', 'FBS cabinets', 'bx-cabinet', 'energy_system_fbs_cabinets'),
            'fbs_fan'              => self::plain('FBS fan', 'FBS fans', 'bx-wind', 'energy_system_fbs_fans'),
            'fbs_lock'             => self::plain('FBS lock', 'FBS locks', 'bx-lock-alt', 'energy_system_fbs_locks'),
            'fbs_wiring'           => self::plain('FBS wiring', 'FBS wiring', 'bx-git-merge', 'energy_system_fbs_wirings'),
            'refrigerator'         => self::plain('Refrigerator', 'Refrigerators', 'bx-fridge', 'energy_system_refrigerator_costs'),
            'electricity_room'     => self::plain('Electricity room', 'Electricity rooms', 'bx-building', 'energy_system_electricity_rooms'),
            'electricity_bos_room' => self::plain('Electricity BOS room', 'Electricity BOS rooms', 'bx-building', 'energy_system_electricity_bos_rooms'),
            'community_grid'       => self::plain('Community grid', 'Community grids', 'bx-network-chart', 'energy_system_grids'),
            'house_wiring'         => self::plain('House wiring', 'House wiring', 'bx-home', 'energy_system_wiring_houses'),
        ];
    }

    /** Types that point to a catalog model. */
    public static function catalogTypes(): array
    {
        return array_filter(self::all(), fn ($c) => $c['catalog'] !== null);
    }

    public static function get(string $type): ?array
    {
        return self::all()[$type] ?? null;
    }

    /**
     * Component types for a component form (upgrades, system edit): label, icon and,
     * for catalog types, the active models plus any archived model that $used
     * (type => ids) still points to.
     */
    public static function formCatalog(array $used = []): array
    {
        $catalog = [];

        foreach (self::all() as $type => $c) {
            $models = [];

            if ($c['catalog'] !== null) {
                $keep = $used[$type] ?? [];

                $models = \Illuminate\Support\Facades\DB::table($c['table'])
                    ->select('id', $c['model'] . ' as model', $c['brand'] . ' as brand')
                    ->where(function ($q) use ($keep) {
                        $q->where('is_archived', 0)->orWhereNull('is_archived');
                        if ($keep) {
                            $q->orWhereIn('id', $keep);
                        }
                    })
                    ->orderBy($c['model'])
                    ->get()->map(fn ($m) => [
                        'id'    => $m->id,
                        'model' => $m->model,
                        'brand' => $m->brand,
                    ])->all();
            }

            $catalog[$type] = [
                'label'   => $c['label'],
                'icon'    => $c['icon'],
                'catalog' => $c['catalog'] !== null,
                'models'  => $models,
            ];
        }

        return $catalog;
    }

    /** The Eloquent model of a type's installation table (EnergySystemBattery, ...), or null. */
    public static function pivotModel(string $type): ?string
    {
        static $byTable = null;

        if ($byTable === null) {
            $byTable = [];
            foreach (EnergySystemCost::COMPONENTS as $class) {
                $byTable[(new $class)->getTable()] = $class;
            }
        }

        $c = self::get($type);

        return $c ? ($byTable[$c['pivot']] ?? null) : null;
    }

    /** Short "Battery 200Ah · Victron" text for an upgrade item, used in logs. */
    public static function describe(string $type, ?object $catalogRow): string
    {
        $c = self::get($type);
        if (!$c) {
            return $type;
        }
        if ($c['catalog'] === null) {
            return $c['label'];
        }

        return $c['label'] . ' ' . ($catalogRow->{$c['model']} ?? 'unknown model');
    }

    private static function catalog(string $label, string $plural, string $icon, string $model, string $table,
        string $modelCol, string $brandCol, string $upgradeFk, string $pivot, string $pivotFk, string $units): array
    {
        return [
            'label' => $label, 'plural' => $plural, 'icon' => $icon,
            'catalog' => $model, 'table' => $table, 'model' => $modelCol, 'brand' => $brandCol,
            'upgrade_fk' => $upgradeFk,
            'pivot' => $pivot, 'pivot_fk' => $pivotFk, 'units' => $units,
        ];
    }

    private static function plain(string $label, string $plural, string $icon, string $pivot): array
    {
        return [
            'label' => $label, 'plural' => $plural, 'icon' => $icon,
            'catalog' => null, 'table' => null, 'model' => null, 'brand' => null,
            'upgrade_fk' => null,
            'pivot' => $pivot, 'pivot_fk' => null, 'units' => 'unit',
        ];
    }
}
