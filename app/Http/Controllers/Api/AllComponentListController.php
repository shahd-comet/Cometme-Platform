<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Town;
use App\Exports\TownExport;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Maatwebsite\Excel\Facades\Excel;

use App\Models\EnergyBattery;
use App\Models\EnergyPv;
use App\Models\EnergyBatteryStatusProcessor;
use App\Models\EnergyBatteryTemperatureSensor;
use App\Models\EnergyChargeController;
use App\Models\EnergyGenerator;
use App\Models\EnergyInverter;
use App\Models\EnergyLoadRelay;
use App\Models\EnergyMcbAc;
use App\Models\EnergyMcbPv;
use App\Models\EnergyFireExtinguisher;
use App\Models\EnergyMonitoring;
use App\Models\EnergyMcbChargeController;
use App\Models\EnergyMcbInverter;
use App\Models\EnergyRelayDriver;
use App\Models\EnergyRemoteControlCenter;
use App\Models\EnergyPvMount;
use App\Models\EnergyBatteryMount;
use App\Models\EnergyAirConditioner;
use App\Models\EnergyWindTurbine;
use App\Models\EnergyCabinet;
use App\Models\EnergyAccessory;
use App\Models\EnergyMeter;
use App\Models\EnergyCable;
use App\Models\EnergyCircuitBreaker;

use App\Models\Household;
use App\Models\Photo;
use App\Models\Region;
use App\Models\SubRegion;
use App\Models\SubCommunity;
use App\Models\Settlement;
use App\Models\ServiceType;
use App\Models\EnergySystemGrid;
use App\Models\EnergySystemRefrigeratorCost;
use App\Models\FbsSystem;
use App\Models\WaterConnector;
use App\Models\WaterElectrical;
use App\Models\WaterFilter;
use App\Models\WaterPipe;
use App\Models\WaterPump;
use App\Models\WaterTap;
use App\Models\WaterValve;
use App\Models\WaterTank;

use App\Models\Router;
use App\Models\Switche;
use App\Models\CameraShelve; 
use App\Models\AirPatchPanel; 
use App\Models\PatchPanel; 
use App\Models\PatchCord; 
use App\Models\PowerDistributor; 
use App\Models\Keystone; 
use App\Models\NvrCamera;
use App\Models\Camera;
use App\Models\InternetAp;
use App\Models\InternetController;
use App\Models\InternetConnector;
use App\Models\InternetPtp;
use App\Models\InternetUisp;
use App\Models\ElectricalAccessory;
use App\Models\MountingAccessory;

use App\Models\AgricultureComponent;
use App\Models\AgricultureComponentModel;
use App\Models\AgricultureComponentCategory;
use App\Models\AgricultureLabTool;
use App\Models\AgricultureScrewsAndTool;


use Illuminate\Support\Facades\DB;

class AllComponentListController extends Controller
{
    /**
     * Display a listing of all component list.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            // Energy Component List
            $componentList = EnergyBattery::query()
                ->where('is_archived', 0)
                ->select([
                    DB::raw("'Energy' as service"),
                    'id as unique_identifier',
                    'battery_model as model',
                    'battery_brand as brand',
                    'serial_number',
                    DB::raw("'battery' as type"),
                ])
                ->unionAll(
                    EnergyPv::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            'id as unique_identifier',
                            'pv_model as model',
                            'pv_brand as brand',
                            'serial_number',
                            DB::raw("'pv' as type"),
                        ])
                )
                ->unionAll(
                    EnergyChargeController::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            'id as unique_identifier',
                            'charge_controller_model as model',
                            'charge_controller_brand as brand',
                            'serial_number',
                            DB::raw("'charge_controller' as type"),
                        ])
                )
                ->unionAll(
                    EnergyInverter::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            'id as unique_identifier',
                            'inverter_model as model',
                            'inverter_brand as brand',
                            'serial_number',
                            DB::raw("'inverter' as type"),
                        ])
                )
                ->unionAll(
                    EnergyRelayDriver::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'relay_driver' as type")
                        ])
                )
                ->unionAll(
                    EnergyGenerator::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "generator_model as model",
                            "generator_brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'generator' as type")
                        ])
                )
                ->unionAll(
                    EnergyMonitoring::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "monitoring_model as model",
                            "monitoring_brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'monitoring' as type")
                        ])
                )
                ->unionAll(
                    EnergyRemoteControlCenter::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'remote_control_center' as type")
                        ])
                )
                ->unionAll(
                    EnergyBatteryStatusProcessor::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'battery_status_processor' as type")
                        ])
                )
                ->unionAll(
                    EnergyLoadRelay::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "load_relay_model as model",
                            "load_relay_brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'load_relay' as type")
                        ])
                )
                ->unionAll(
                    EnergyWindTurbine::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "wind_turbine_model as model",
                            "wind_turbine_brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'wind_turbine' as type")
                        ])
                )
                ->unionAll(
                    EnergyPvMount::query()
                        ->where('is_archived', 0)
                        ->where('is_visible', 1)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'pv_mount' as type")
                        ])
                )
                ->unionAll(
                    EnergyBatteryMount::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'battery_mount' as type")
                        ])
                )
                ->unionAll(
                    EnergyAirConditioner::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'air_conditioner' as type")
                        ])
                )
                ->unionAll(
                    EnergyBatteryTemperatureSensor::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "BTS_model as model",
                            "BTS_brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'battery_temperature_sensor' as type")
                        ])
                )
                ->unionAll(
                    EnergyFireExtinguisher::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'fire_extinguisher' as type")
                        ])
                )

                ->unionAll(
                    EnergyCabinet::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'energy_cabinet' as type")
                        ])
                )

                ->unionAll(
                    EnergyAccessory::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'energy_accessory' as type")
                        ])
                )
                ->unionAll(
                    EnergyMeter::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'energy_meter' as type")
                        ])
                )
                ->unionAll(
                    EnergyCable::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'energy_cable' as type")
                        ])
                )
                ->unionAll(
                    EnergyCircuitBreaker::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Energy' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'mcb' as type")
                        ])
                )
                // Water
                ->unionAll(
                    WaterTank::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Water' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'tank' as type")
                        ])
                )
                ->unionAll(
                    WaterValve::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Water' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'valve' as type")
                        ])
                )
                ->unionAll(
                    WaterTap::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Water' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'tap' as type")
                        ])
                )
                ->unionAll(
                    WaterPump::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Water' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'pump' as type")
                        ])
                )
                ->unionAll(
                    WaterPipe::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Water' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'pipe' as type")
                        ])
                )
                ->unionAll(
                    WaterFilter::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Water' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'filter' as type")
                        ])
                )
                ->unionAll(
                    WaterElectrical::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Water' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'water_electrical' as type")
                        ])
                )
                ->unionAll(
                    WaterConnector::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Water' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'water_connector' as type")
                        ])
                )
 
                // Internet
                ->unionAll(
                    Router::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand_name as brand",
                            "serial_number as serial_number",
                            DB::raw("'router' as type")
                        ])
                )
                ->unionAll(
                    Switche::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand_name as brand",
                            "serial_number as serial_number",
                            DB::raw("'switch' as type")
                        ])
                )
                ->unionAll(
                    PatchCord::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'patch_cord' as type")
                        ])
                )
                ->unionAll(
                    PatchPanel::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'patch_panel' as type")
                        ])
                )
                ->unionAll(
                    AirPatchPanel::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'air_patch_panel' as type")
                        ])
                )
                ->unionAll(
                    InternetAp::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'internet_ap' as type")
                        ])
                )
                ->unionAll(
                    InternetPtp::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'internet_ptp' as type")
                        ])
                )
                ->unionAll(
                    InternetUisp::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'internet_uisp' as type")
                        ])
                )
                ->unionAll(
                    InternetController::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'internet_controller' as type")
                        ])
                )
                ->unionAll(
                    InternetConnector::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'internet_connector' as type")
                        ])
                )
                ->unionAll(
                    PowerDistributor::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'power_distributor' as type")
                        ])
                )
                ->unionAll(
                    Keystone::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'keystone' as type")
                        ])
                )
                ->unionAll(
                    ElectricalAccessory::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'electrical_accessory' as type")
                        ])
                )
                ->unionAll(
                    MountingAccessory::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Internet' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'mounting_accessory' as type")
                        ])
                )
                ->unionAll(
                    Camera::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Camera' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'camera' as type")
                        ])
                )
                ->unionAll(
                    NvrCamera::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Camera' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'nvr' as type")
                        ])
                )
                ->unionAll(
                    CameraShelve::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Camera' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'camera_shelve' as type")
                        ])
                )
                // Agriculture
                ->unionAll(
                    AgricultureLabTool::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Agriculture' as service"),
                            "id as unique_identifier",
                            "english_name as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'lab_tool' as type")
                        ])
                )
                ->unionAll(
                    AgricultureScrewsAndTool::query()
                        ->where('is_archived', 0)
                        ->select([
                            DB::raw("'Agriculture' as service"),
                            "id as unique_identifier",
                            "arabic_name as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'screws_and_tool' as type")
                        ])
                    );

            $categories = AgricultureComponentCategory::where('is_archived', 0)->get();

            foreach ($categories as $category) {

                $type = \Str::snake($category->name);

                $componentList = $componentList->unionAll(

                    AgricultureComponentModel::query()
                        ->where('is_archived', 0)
                        ->whereHas('agricultureComponent', function ($q) use ($category) {

                            $q->where(
                                'agriculture_component_category_id',
                                $category->id
                            );

                        })
                        ->select([
                            DB::raw("'Agriculture' as service"),
                            "id as unique_identifier",
                            "model as model",
                            "brand as brand",
                            "serial_number as serial_number",
                            DB::raw("'{$type}' as type")
                        ])
                );
            }

            $componentList = $componentList->get();


            $query = null;

            return response()->json([
                'success' => true,
                'message' => 'Component List retrieved successfully',
                'data' => $componentList,
                'count' => $componentList->count()
            ], 200);


        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve component list',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}