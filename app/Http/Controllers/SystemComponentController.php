<?php


namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use App\Models\User;
use App\Models\Community;
use App\Models\CommunityDonor;
use App\Models\CommunityStatus;
use App\Models\CommunityRepresentative;
use App\Models\CommunityRole;
use App\Models\Compound;
use App\Models\Donor;
use App\Models\EnergySystem;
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
use App\Models\EnergyCircuitBreaker;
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

use App\Exports\ComponentsExport;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Auth;
use DataTables;
use DB;
use Image;
use Route;
 

class SystemComponentController extends Controller
{

    private array $components = [];
    
    public function __construct()
    {
        $this->components = [

            'battery' => [
                'title' => 'Battery',
                'service' => 'Energy',
                'model' => EnergyBattery::class,
                'model_column' => 'battery_model',
                'brand_column' => 'battery_brand',
                'fields' => [
                    'battery_model',
                    'battery_brand',
                    'serial_number'
                ]
            ],
            'battery_mount' => [
                'title' => 'Battery Mount',
                'service' => 'Energy',
                'model' => EnergyBatteryMount::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'p_v' => [
                'title' => 'PV',
                'service' => 'Energy',
                'model' => EnergyPv::class,
                'model_column' => 'pv_model',
                'brand_column' => 'pv_brand',
                'fields' => [
                    'pv_model',
                    'pv_brand',
                    'serial_number'
                ]
            ],
            'p_v_mount' => [
                'title' => 'PV Mount',
                'service' => 'Energy',
                'model' => EnergyPvMount::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'charge_controller' => [
                'title' => 'Charge Controller',
                'service' => 'Energy',
                'model' => EnergyChargeController::class,
                'model_column' => 'charge_controller_model',
                'brand_column' => 'charge_controller_brand',
                'fields' => [
                    'charge_controller_model',
                    'charge_controller_brand',
                    'serial_number'
                ]
            ],
            'inverter' => [
                'title' => 'Inverter',
                'service' => 'Energy',
                'model' => EnergyInverter::class,
                'model_column' => 'inverter_model',
                'brand_column' => 'inverter_brand',
                'fields' => [
                    'inverter_model',
                    'inverter_brand',
                    'serial_number'
                ]
            ],
            'relay_driver' => [
                'title' => 'Relay Driver',
                'service' => 'Energy',
                'model' => EnergyRelayDriver::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'load_relay' => [
                'title' => 'Load Relay',
                'service' => 'Energy',
                'model' => EnergyLoadRelay::class,
                'model_column' => 'load_relay_model',
                'brand_column' => 'load_relay_brand',
                'fields' => [
                    'load_relay_model',
                    'load_relay_brand',
                    'serial_number'
                ]
            ],
            'generator' => [
                'title' => 'Generator',
                'service' => 'Energy',
                'model' => EnergyGenerator::class,
                'model_column' => 'generator_model',
                'brand_column' => 'generator_brand',
                'fields' => [
                    'generator_model',
                    'generator_brand',
                    'serial_number'
                ]
            ],
            'monitoring' => [
                'title' => 'Monitoring',
                'service' => 'Energy',
                'model' => EnergyMonitoring::class,
                'model_column' => 'monitoring_model',
                'brand_column' => 'monitoring_brand',
                'fields' => [
                    'monitoring_model',
                    'monitoring_brand',
                    'serial_number'
                ]
            ],
            'b_t_s' => [
                'title' => 'BTS',
                'service' => 'Energy',
                'model' => EnergyBatteryTemperatureSensor::class,
                'model_column' => 'BTS_model',
                'brand_column' => 'BTS_brand',
                'fields' => [
                    'BTS_model',
                    'BTS_brand',
                    'serial_number'
                ]
            ],
            'air_conditioner' => [
                'title' => 'Air Conditioner',
                'service' => 'Energy',
                'model' => EnergyAirConditioner::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'wind_turbine' => [
                'title' => 'Wind Turbine',
                'service' => 'Energy',
                'model' => EnergyWindTurbine::class,
                'model_column' => 'wind_turbine_model',
                'brand_column' => 'wind_turbine_brand',
                'fields' => [
                    'wind_turbine_model',
                    'wind_turbine_brand',
                    'serial_number'
                ]
            ],
            'b_s_p' => [
                'title' => 'BSP',
                'service' => 'Energy',
                'model' => EnergyBatteryStatusProcessor::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'remote_control_center' => [
                'title' => 'Remote Control Center',
                'service' => 'Energy',
                'model' => EnergyRemoteControlCenter::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'fire_extinguisher' => [
                'title' => 'Fire Extinguisher',
                'service' => 'Energy',
                'model' => EnergyFireExtinguisher::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'cabinet' => [
                'title' => 'Cabinet',
                'service' => 'Energy',
                'model' => EnergyCabinet::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'meter' => [
                'title' => 'Meter',
                'service' => 'Energy',
                'model' => EnergyMeter::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'energy_cable' => [
                'title' => 'Energy Cable',
                'service' => 'Energy',
                'model' => EnergyCable::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'energy_accessory' => [
                'title' => 'Energy Accessory',
                'service' => 'Energy',
                'model' => EnergyAccessory::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'energy_m_c_b' => [
                'title' => 'Energy MCB',
                'service' => 'Energy',
                'model' => EnergyCircuitBreaker::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],

            // Water
            'tank' => [
                'title' => 'Tank',
                'service' => 'Water',
                'model' => WaterTank::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'valve' => [
                'title' => 'Valve',
                'service' => 'Water',
                'model' => WaterValve::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'tap' => [
                'title' => 'Tap',
                'service' => 'Water',
                'model' => WaterTap::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'pump' => [
                'title' => 'Pump',
                'service' => 'Water',
                'model' => WaterPump::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'pipe' => [
                'title' => 'Pipe',
                'service' => 'Water',
                'model' => WaterPipe::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'water_filter' => [
                'title' => 'Water Filter',
                'service' => 'Water',
                'model' => WaterFilter::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'water_electrical' => [
                'title' => 'Water Electrical',
                'service' => 'Water',
                'model' => WaterElectrical::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'water_connector' => [
                'title' => 'Water Connector',
                'service' => 'Water',
                'model' => WaterConnector::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            
            // Internet
            'router' => [
                'title' => 'Router',
                'service' => 'Internet',
                'model' => Router::class,
                'model_column' => 'model',
                'brand_column' => 'brand_name',
                'fields' => [
                    'model',
                    'brand_name',
                    'serial_number'
                ]
            ],
            'switch' => [
                'title' => 'Switch',
                'service' => 'Internet',
                'model' => Switche::class,
                'model_column' => 'model',
                'brand_column' => 'brand_name',
                'fields' => [
                    'model',
                    'brand_name',
                    'serial_number'
                ]
            ],
            'patch_panel' => [
                'title' => 'PatchPanel',
                'service' => 'Internet',
                'model' => PatchPanel::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'patch_cord' => [
                'title' => 'PatchCord',
                'service' => 'Internet',
                'model' => PatchCord::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'power_distributor' => [
                'title' => 'PowerDistributor',
                'service' => 'Internet',
                'model' => PowerDistributor::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'p_t_p' => [
                'title' => 'PTP',
                'service' => 'Internet',
                'model' => InternetPtp::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'uisp' => [
                'title' => 'Uisp',
                'service' => 'Internet',
                'model' => InternetUisp::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'keystone' => [
                'title' => 'Keystone',
                'service' => 'Internet',
                'model' => Keystone::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'n_v_r' => [
                'title' => 'NVR',
                'service' => 'Internet',
                'model' => NvrCamera::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'camera' => [
                'title' => 'Camera',
                'service' => 'Internet',
                'model' => Camera::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'camera_shelve' => [
                'title' => 'Camera Shelve',
                'service' => 'Internet',
                'model' => CameraShelve::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'air_patch_panel' => [
                'title' => 'Air Patch Panel',
                'service' => 'Internet',
                'model' => AirPatchPanel::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'internet_ap' => [
                'title' => 'Internet Ap',
                'service' => 'Internet',
                'model' => InternetAp::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'internet_controller' => [
                'title' => 'Internet Controller',
                'service' => 'Internet',
                'model' => InternetController::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'internet_connector' => [
                'title' => 'Internet Connector',
                'service' => 'Internet',
                'model' => InternetConnector::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'electrical_accessory' => [
                'title' => 'Electrical Accessory',
                'service' => 'Internet',
                'model' => ElectricalAccessory::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            'mounting_accessory' => [
                'title' => 'Mounting Accessory',
                'service' => 'Internet',
                'model' => MountingAccessory::class,
                'model_column' => 'model',
                'brand_column' => 'brand',
                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ],
            // Agriculture
            'lab_tool' => [
                'title' => 'Lab Tool',
                'service' => 'Agriculture',
                'model' => AgricultureLabTool::class,
                'model_column' => 'english_name',
                'brand_column' => 'brand',
                'fields' => [
                    'english_name',
                    'brand',
                    'serial_number'
                ]
            ],
            'screws_and_tool' => [
                'title' => 'Screws And Tool',
                'service' => 'Agriculture',
                'model' => AgricultureScrewsAndTool::class,
                'model_column' => 'english_name',
                'brand_column' => 'brand',
                'fields' => [
                    'english_name',
                    'arabic_name',
                    'brand',
                    'serial_number'
                ]
            ],
        ];

        $this->addAgricultureComponents();

        foreach ($this->components as &$component) {
            $component['fields'] = array_values(array_unique(array_merge(
                $component['fields'], ['arabic_name']
            )));
        }
        unset($component);
    }

    
    private function addAgricultureComponents()
    {
        $categories = AgricultureComponentCategory::where('is_archived', 0)->get();

        foreach ($categories as $category) {

            $key = \Str::snake($category->name);

            $this->components[$key] = [

                'title' => $category->name,
                'service' => 'Agriculture',

                'model' => AgricultureComponentModel::class,

                // this is agriculture_component_categories.id
                'category_id' => $category->id,

                'model_column' => 'model',
                'brand_column' => 'brand',

                'fields' => [
                    'model',
                    'brand',
                    'serial_number'
                ]
            ];
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if (Auth::guard('user')->user() != null) {

            $components = [
                [
                    'name'    => 'Battery',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-car-battery',
                    'color'   => 'success',
                    'model'   => EnergyBattery::class,
                    'model_column' => 'battery_model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Battery Mount',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-box-archive',
                    'color'   => 'primary',
                    'model'   => EnergyBatteryMount::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'PV',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-solar-panel',
                    'color'   => 'warning',
                    'model'   => EnergyPv::class,
                    'model_column' => 'pv_model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'PV Mount',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-ruler-combined',
                    'color'   => 'dark',
                    'model'   => EnergyPvMount::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Charge Controller',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-bolt',
                    'color'   => 'danger',
                    'model'   => EnergyChargeController::class,
                    'model_column' => 'charge_controller_model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Inverter',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-plug',
                    'color'   => 'info',
                    'model'   => EnergyInverter::class,
                    'model_column' => 'inverter_model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Relay Driver',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-toggle-on',
                    'color'   => 'secondary',
                    'model'   => EnergyRelayDriver::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Generator',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-gears',
                    'color'   => 'dark',
                    'model'   => EnergyGenerator::class,
                    'model_column' => 'generator_model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Monitoring',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-chart-line',
                    'color'   => 'success',
                    'model'   => EnergyMonitoring::class,
                    'model_column' => 'monitoring_model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Remote Control Center',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-desktop',
                    'color'   => 'primary',
                    'model'   => EnergyRemoteControlCenter::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'BSP',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-microchip',
                    'color'   => 'warning',
                    'model'   => EnergyBatteryStatusProcessor::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Load Relay',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-power-off',
                    'color'   => 'danger',
                    'model'   => EnergyLoadRelay::class,
                    'model_column' => 'load_relay_model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Energy MCB',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-bolt',
                    'color'   => 'warning',
                    'model'   => EnergyCircuitBreaker::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Wind Turbine',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-fan',
                    'color'   => 'success',
                    'model'   => EnergyWindTurbine::class,
                    'model_column' => 'wind_turbine_model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Air Conditioner',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-snowflake',
                    'color'   => 'info',
                    'model'   => EnergyAirConditioner::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'BTS',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-temperature-half',
                    'color'   => 'warning',
                    'model'   => EnergyBatteryTemperatureSensor::class,
                    'model_column' => 'BTS_model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Fire Extinguisher',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-fire-extinguisher',
                    'color'   => 'danger',
                    'model'   => EnergyFireExtinguisher::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Cabinet',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-server',
                    'color'   => 'secondary',
                    'model'   => EnergyCabinet::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Meter',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-gauge-high',
                    'color'   => 'info',
                    'model'   => EnergyMeter::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Energy Cable',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-plug-circle-bolt',
                    'color'   => 'warning',
                    'model'   => EnergyCable::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Energy Accessory',
                    'service' => 'Energy',
                    'icon'    => 'fa-solid fa-screwdriver-wrench',
                    'color'   => 'primary',
                    'model'   => EnergyAccessory::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],

                // Water
                [
                    'name'    => 'Tank',
                    'service' => 'Water',
                    'icon'    => 'fa-solid fa-database',
                    'color'   => 'info',
                    'model'   => WaterTank::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Valve',
                    'service' => 'Water',
                    'icon'    => 'fa-solid fa-toggle-on',
                    'color'   => 'success',
                    'model'   => WaterValve::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Tap',
                    'service' => 'Water',
                    'icon'    => 'fa-solid fa-faucet',
                    'color'   => 'dark',
                    'model'   => WaterTap::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Pump',
                    'service' => 'Water',
                    'icon'    => 'fa-solid fa-gears',
                    'color'   => 'danger',
                    'model'   => WaterPump::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Pipe',
                    'service' => 'Water',
                    'icon'    => 'fa-solid fa-grip-lines',
                    'color'   => 'success',
                    'model'   => WaterPipe::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Water Filter',
                    'service' => 'Water',
                    'icon'    => 'fa-solid fa-filter',
                    'color'   => 'primary',
                    'model'   => WaterFilter::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Water Electrical',
                    'service' => 'Water',
                    'icon'    => 'fa-solid fa-bolt',
                    'color'   => 'warning',
                    'model'   => WaterElectrical::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Water Connector',
                    'service' => 'Water',
                    'icon'    => 'fa-solid fa-link',
                    'color'   => 'secondary',
                    'model'   => WaterConnector::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                // Internet
                [
                    'name'    => 'Router',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-globe',
                    'color'   => 'primary',
                    'model'   => Router::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Switch',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-network-wired',
                    'color'   => 'primary',
                    'model'   => Switche::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Air Patch Panel',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-server',
                    'color'   => 'info',
                    'model'   => AirPatchPanel::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Patch Panel',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-ellipsis-vertical',
                    'color'   => 'info',
                    'model'   => PatchPanel::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Patch Cord',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-plug-circle-bolt',
                    'color'   => 'warning',
                    'model'   => PatchCord::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Power Distributor',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-plug-circle-check',
                    'color'   => 'danger',
                    'model'   => PowerDistributor::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Uisp',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-satellite-dish',
                    'color'   => 'success',
                    'model'   => InternetUisp::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'PTP',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-tower-broadcast',
                    'color'   => 'success',
                    'model'   => InternetPtp::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Keystone',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-puzzle-piece',
                    'color'   => 'secondary',
                    'model'   => Keystone::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Internet Ap',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-wifi',
                    'color'   => 'primary',
                    'model'   => InternetAp::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Internet Controller',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-sliders',
                    'color'   => 'dark',
                    'model'   => InternetController::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Internet Connector',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-plug',
                    'color'   => 'info',
                    'model'   => InternetConnector::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Electrical Accessory',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-bolt',
                    'color'   => 'warning',
                    'model'   => ElectricalAccessory::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Mounting Accessory',
                    'service' => 'Internet',
                    'icon'    => 'fa-solid fa-screwdriver-wrench',
                    'color'   => 'secondary',
                    'model'   => MountingAccessory::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Camera Shelve',
                    'service' => 'Camera',
                    'icon'    => 'fa-solid fa-layer-group',
                    'color'   => 'secondary',
                    'model'   => CameraShelve::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Camera',
                    'service' => 'Camera',
                    'icon'    => 'fa-solid fa-video',
                    'color'   => 'danger',
                    'model'   => Camera::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'NVR',
                    'service' => 'Camera',
                    'icon'    => 'fa-solid fa-hard-drive',
                    'color'   => 'dark',
                    'model'   => NvrCamera::class,
                    'model_column' => 'model',
                    'serial_column'=> 'serial_number',
                ],
                // Agriculture
                [
                    'name'    => 'Lab Tool',
                    'service' => 'Agriculture',
                    'icon'    => 'fa-solid fa-flask',
                    'color'   => 'dark',
                    'model'   => AgricultureLabTool::class,
                    'model_column' => 'english_name',
                    'serial_column'=> 'serial_number',
                ],
                [
                    'name'    => 'Screws And Tool',
                    'service' => 'Agriculture',
                    'icon'    => 'fa-solid fa-screwdriver-wrench',
                    'color'   => 'danger',
                    'model'   => AgricultureScrewsAndTool::class,
                    'model_column' => 'english_name',
                    'serial_column'=> 'serial_number',
                ],
            ];

            $categories = AgricultureComponentCategory::where("is_archived", 0)->get();

            foreach ($categories as $category) {

                $icon = match ($category->name) {

                    'Plastic Materials' => 'fa-solid fa-box',
                    'Machinery' => 'fa-solid fa-tractor',
                    'Plants' => 'fa-solid fa-seedling',
                    default => 'fa-solid fa-leaf',
                };
                $color =  match ($category->name) {

                    'Plastic Materials' => 'warning',
                    'Machinery' => 'primary',
                    'Plants' => 'success',
                    default => 'info',
                };

                $components[] = [
                    'name' => $category->name,
                    'service' => 'Agriculture',
                    'icon' => $icon,
                    'color' => $color,
                    'model' => AgricultureComponentModel::class,
                    'category_id' => $category->id,
                    'model_column' => 'model',
                    'brand_column' => 'brand',
                    'serial_column' => 'serial_number',
                ];
            }

            $serviceTypes = cache()->remember('service_types', 60, function () {

                return ServiceType::where('is_archived', 0)->get();
            });

            $allComponentList = collect($components)->map(function ($component) {

                $model = $component['model'];
                $query = $model::query();

                // Agriculture filtering
                if(isset($component['category_id'])) {

                    $query->whereHas('agricultureComponent', function($q) use ($component){

                        $q->where(
                            'agriculture_component_category_id',
                            $component['category_id']
                        );
                    });
                }

                $component['count'] = (clone $query)
                    ->where('is_archived',0)
                    ->count();

                $component['search'] = (clone $query)
                    ->where('is_archived',0)
                    ->get([
                        $component['model_column'],
                        $component['serial_column'],
                        'arabic_name'
                    ])
                    ->map(function($item) use($component){

                        return strtolower(

                            ($item->{$component['model_column']} ?? '') 
                            .' '.
                            ($item->arabic_name ?? '')
                            .' '.
                            ($item->{$component['serial_column']} ?? '')
                        );
                    })
                    ->implode(' ');

                return $component;
            })->values();

            return view('system.component.index', compact('allComponentList', 'serviceTypes'));
        } else {

            return view('errors.not-found');
        }
    }

    /**
     * Manage the componenets based on type
     *
     * @param  String  $type
     * @return \Illuminate\Http\Response
     */
    public function manage($type)
    {
        if (!isset($this->components[$type])) {
            abort(404);
        }

        $component = $this->components[$type];


        $modelColumn = $component['model_column'];
        $brandColumn = $component['brand_column'];


        $query = $component['model']::where('is_archived',0);


        // Agriculture categories filtering
        if(isset($component['category_id'])) {

            $query->whereHas('agricultureComponent', function($q) use ($component){

                $q->where(
                    'agriculture_component_category_id',
                    $component['category_id']
                );

            });

        }


        $items = $query->get()
            ->map(function($item) use($modelColumn,$brandColumn){

                $item->display_model = $item->{$modelColumn};
                $item->display_brand = $item->{$brandColumn};

                return $item;

            });


        return view('system.component.manage-modal',[
            'title'=>$component['title'],
            'type'=>$type,
            'items'=>$items,
        ]);
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create($type)
    {
        if (!isset($this->components[$type])) {
            abort(404);
        }

        $component = $this->components[$type];

        return view('system.component.create', [

            'title' => $component['title'],
            'type' => $type,
        ]);
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request, $type)
    {
        if (!isset($this->components[$type])) {
            abort(404);
        }

        $component = $this->components[$type];

        $request->validate([
            'model' => 'required',
            'brand' => 'nullable',
            'arabic_name' => 'nullable|string|max:255',
            'serial_number' => 'nullable',
        ]);

        $modelClass = $component['model'];

        if(isset($component['category_id'])) {

            // Find agriculture_component by category
            $agricultureComponent = AgricultureComponent::where(
                'agriculture_component_category_id',
                $component['category_id']
            )
            ->where('is_archived',0)
            ->first();


            if(!$agricultureComponent){

                return response()->json([
                    'success'=>false,
                    'message'=>'Agriculture component category not found.'
                ],422);
            }

            // Check duplicate inside this category
            $exists = $modelClass::where(
                    'agriculture_component_id',
                    $agricultureComponent->id
                )
                ->whereRaw(
                    'LOWER(model) = ?',
                    [
                        strtolower($request->model)
                    ]
                )
                ->exists();

            if($exists){

                return response()->json([
                    'success'=>false,
                    'message'=>'This model already exists.'
                ],422);
            }


            // Create agriculture model
            $item = new $modelClass();

            $item->agriculture_component_id = $agricultureComponent->id;

            $item->model = $request->model;
            $item->brand = $request->brand;
            $item->arabic_name = $request->arabic_name;
            $item->serial_number = $request->serial_number;
            $item->is_archived = 0;

            $item->save();

        } else {

            $exists = $modelClass::whereRaw(
                'LOWER('.$component['model_column'].') = ?',
                [
                    strtolower($request->model)
                ]
            )->exists();

            if($exists){

                return response()->json([
                    'success'=>false,
                    'message'=>'This model already exists.'
                ],422);
            }

            $item = new $modelClass();
            $item->{$component['model_column']} = $request->model;
            $item->{$component['brand_column']} = $request->brand;
            $item->arabic_name = $request->arabic_name;
            $item->serial_number = $request->serial_number;
            $item->is_archived = 0;
            $item->save();
        }

        return response()->json([
            'success'=>true,
            'message'=>$component['title'].' created successfully!'
        ]);
    }

    /**
     * View the edit form
     *
     * @param string $type 
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($type, $id)
    {
        if (!isset($this->components[$type])) {
        abort(404);
        }

        $component = $this->components[$type];

        $modelClass = $component['model'];

        $item = $modelClass::findOrFail($id);

        $item->display_model = $item->{$component['model_column']};
        $item->display_brand = $item->{$component['brand_column']};

        return view('system.component.edit', [
            'item'  => $item,
            'type'  => $type,
            'title' => $component['title'],
        ]);
    }

    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */ 
    public function update(Request $request, $type, $id)
    {
        if (!isset($this->components[$type])) {
            abort(404);
        }

        $component = $this->components[$type];

        $request->validate([
            'model' => 'required',
            'brand' => 'nullable',
            'arabic_name' => 'nullable|string|max:255',
            'serial_number' => 'nullable',
        ]);

        $modelClass = $component['model'];

        $item = $modelClass::findOrFail($id);

        if(isset($component['category_id'])) {

            // Check duplicate inside same agriculture category
            $exists = $modelClass::where(
                    'agriculture_component_id',
                    $item->agriculture_component_id
                )
                ->whereRaw(
                    'LOWER(model) = ?',
                    [
                        strtolower($request->model)
                    ]
                )
                ->where('id','!=',$id)
                ->exists();

            if($exists){

                return response()->json([
                    'success'=>false,
                    'message'=>'This model already exists.'
                ],422);
            }

            $item->model = $request->model;
            $item->brand = $request->brand;
            $item->arabic_name = $request->arabic_name;
            $item->serial_number = $request->serial_number;
            $item->save();
        }

        else {

            $exists = $modelClass::whereRaw(
                'LOWER('.$component['model_column'].') = ?',
                [
                    strtolower($request->model)
                ]
            )
            ->where('id','!=',$id)
            ->exists();

            if($exists){

                return response()->json([
                    'success'=>false,
                    'message'=>'This model already exists.'
                ],422);
            }

            $item->{$component['model_column']} = $request->model;
            $item->{$component['brand_column']} = $request->brand;
            $item->arabic_name = $request->arabic_name;
            $item->serial_number = $request->serial_number;
            $item->save();
        }

        return response()->json([
            'success'=>true,
            'message'=>$component['title'].' updated successfully.',
            'msg'=>$component['title'].' updated successfully.'
        ]);
    }

    /**
     * Delete an existing resource from storage.
     *
     * @param  String $type, int $id
     * @return \Illuminate\Http\Response
     */ 
    public function destroy($type, $id)
    {
        if (!isset($this->components[$type])) {
            abort(404);
        }

        $component = $this->components[$type];

        $modelClass = $component['model'];

        $query = $modelClass::query();

        if (isset($component['category_id'])) {
            $query->whereHas('agricultureComponent', function ($q) use ($component) {
                $q->where(
                    'agriculture_component_category_id',
                    $component['category_id']
                );
            });
        }

        $item = $query->findOrFail($id);

        $item->is_archived = 1;
        $item->save();

        return response()->json([
            'success' => true,
            'msg' => $component['title'] . ' deleted successfully.'
        ]);
    }

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function export()
    {
        $services = collect($this->components)
            ->groupBy('service')
            ->toArray(); 

        return Excel::download(new ComponentsExport($services), 'System Components.xlsx');
    }
}

