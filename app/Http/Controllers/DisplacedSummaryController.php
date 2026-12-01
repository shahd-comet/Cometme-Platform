<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Log;
use App\Models\Community;
use App\Models\AllEnergyMeter;
use App\Models\Donor;
use App\Models\User;
use App\Models\DisplacedHousehold;
use App\Models\DisplacedHouseholdStatus;
use App\Models\EnergySystemCycle;
use App\Models\HouseholdMeter;
use App\Models\HouseholdStatus;
use App\Models\EnergySystemType;
use App\Models\Region;
use App\Models\SubRegion;
use App\Models\ReturnedEnergySystem;
use App\Models\ReturnedEnergySystemComponent;
use App\Helpers\SequenceHelper;
use App\Exports\DisplacedHouseholdExport;
use Carbon\Carbon;
use Image;
use DataTables; 
use Excel;
use Auth; 
use DB; 
use Route;

class DisplacedSummaryController extends Controller
{

    /**
     * Getting the total for different agents
     *
     * @return \Illuminate\Http\Response
     */
    public function getCounts()
    {
        $displacedCount = DisplacedHousehold::where("is_archived", 0)->count();

        return response()->json([
            
            'displacedCount' => $displacedCount
        ]);
    }
    

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $displacedHouseholds = DisplacedHousehold::where("is_archived", 0)
            ->whereNotNull("new_community_id")
            ->get();

        foreach ($displacedHouseholds as $displacedHousehold) {

            $energyUser = AllEnergyMeter::where("household_id", $displacedHousehold->household_id)
                ->where("is_archived", 0)
                ->where("community_id", $displacedHousehold->new_community_id)
                ->where("meter_case_id", 1)
                ->first();

            if (!$energyUser) {
                continue;
            }

            $sharedUser = HouseholdMeter::where("household_id", $displacedHousehold->household_id)
                ->where("is_archived", 0)
                ->first();
            
            if (!$sharedUser) {
                continue;
            }

            $data = [
                'new_energy_system_id' => $energyUser?->energy_system_id,
                'new_meter_number' => $energyUser?->meter_number,
            ];

            if (!$shared || !$energyUser) {
                
                $data['displaced_household_status_id'] = 4;
            }

            $displacedHousehold->update($data);
        }

        if (Auth::guard('user')->user() != null) {

            $communities = Community::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $energySystemTypes = EnergySystemType::where('is_archived', 0)->get();
            $householdStatuses = HouseholdStatus::where('is_archived', 0)->get();
            $subRegions = SubRegion::where('is_archived', 0)->get();
            $displacedStatuses = DisplacedHouseholdStatus::where("id", "!=", 4)->get();

            $oldCommunityFilter = $request->input('filter');
            $newCommunityFilter = $request->input('second_filter');
            $regionFilter = $request->input('third_filter');

            if ($request->ajax()) {

                $data = DB::table('displaced_households')
                    ->join('communities as old_communities', 'displaced_households.old_community_id', 'old_communities.id')
                    ->join('regions', 'old_communities.region_id', 'regions.id')
                    ->leftJoin('communities as new_communities', 'displaced_households.new_community_id', 
                        'new_communities.id')
                    ->leftJoin('sub_regions', 'displaced_households.sub_region_id', 'sub_regions.id')
                    ->leftJoin('displaced_household_statuses', 'displaced_households.displaced_household_status_id', 
                        'displaced_household_statuses.id')
                    ->leftJoin('all_energy_meters', 'displaced_households.household_id', 
                        'all_energy_meters.household_id')
                    ->join('households', 'displaced_households.household_id', 'households.id')
                    ->where('displaced_households.is_archived', 0);
                    
                    $data->when($oldCommunityFilter, fn($q) => $q->where('old_communities.id', $oldCommunityFilter))
                    ->when($newCommunityFilter, fn($q) => $q->where('new_communities.id', $newCommunityFilter))
                    ->when($regionFilter, fn($q) => $q->where('sub_regions.id', $regionFilter));
                    
                $search = $request->input('search.value');
                if (!empty($search)) {
                    $data->where(function ($w) use ($search) {
                        $w->where('households.english_name', 'LIKE', "%$search%")
                        ->orWhere('old_communities.english_name', 'LIKE', "%$search%")
                        ->orWhere('old_communities.arabic_name', 'LIKE', "%$search%")
                        ->orWhere('new_communities.english_name', 'LIKE', "%$search%")
                        ->orWhere('new_communities.arabic_name', 'LIKE', "%$search%")
                        ->orWhere('sub_regions.arabic_name', 'LIKE', "%$search%")
                        ->orWhere('sub_regions.english_name', 'LIKE', "%$search%")
                        ->orWhere('households.arabic_name', 'LIKE', "%$search%");
                    });
                }

                $totalRecords = DB::table('displaced_households')
                    ->where('displaced_households.is_archived', 0)
                    ->join('communities as old_communities', 'displaced_households.old_community_id', 'old_communities.id')
                    ->join('regions', 'old_communities.region_id', 'regions.id')
                    ->distinct('regions.id')
                    ->count('regions.id');

                $filteredRecords = $totalRecords;

                $data = $data
                    ->select(
                        'regions.english_name as region',
                        DB::raw('COUNT(displaced_households.id) as total_displaced'),
                        DB::raw("COUNT(DISTINCT all_energy_meters.id) as total_energy_holders"),
                        DB::raw("SUM(CASE WHEN displaced_household_statuses.id = 1 THEN 1 ELSE 0 END) as connected_to_grid"),
                        DB::raw("SUM(CASE WHEN displaced_household_statuses.id = 2 THEN 1 ELSE 0 END) as reconnection_pending_old"),
                        DB::raw("SUM(CASE WHEN displaced_household_statuses.id = 3 THEN 1 ELSE 0 END) as reconnection_pending_new"),
                        DB::raw("SUM(CASE WHEN displaced_household_statuses.id = 4 THEN 1 ELSE 0 END) as reconnected")
                    )
                    ->groupBy('regions.id', 'regions.english_name')
                    ->latest('displaced_households.id')
                    ->offset($request->start)
                    ->limit($request->length)
                    ->get();

                return response()->json([
                    "draw" => $request->draw, 
                    "recordsTotal" => $totalRecords,
                    "recordsFiltered" => $filteredRecords,
                    "data" => $data
                ]); 
            }

            $summary = DB::table('displaced_households')
                ->join('communities as old_communities', 'displaced_households.old_community_id', 'old_communities.id')
                ->join('regions', 'old_communities.region_id', 'regions.id')
                ->leftJoin('communities as new_communities', 'displaced_households.new_community_id', 
                    'new_communities.id')
                ->leftJoin('sub_regions', 'displaced_households.sub_region_id', 'sub_regions.id')
                ->leftJoin('displaced_household_statuses', 'displaced_households.displaced_household_status_id', 
                    'displaced_household_statuses.id')
                ->join('households', 'displaced_households.household_id', 'households.id')
                ->where('displaced_households.is_archived', 0) 
                ->select(
                    DB::raw('COUNT(displaced_households.id) as total_displaced'),
                    DB::raw("SUM(CASE WHEN displaced_household_statuses.id = 1 THEN 1 ELSE 0 END) as connected_to_grid"),
                    DB::raw("SUM(CASE WHEN displaced_household_statuses.id = 2 THEN 1 ELSE 0 END) as reconnection_pending_old"),
                    DB::raw("SUM(CASE WHEN displaced_household_statuses.id = 3 THEN 1 ELSE 0 END) as reconnection_pending_new"),
                    DB::raw("SUM(CASE WHEN displaced_household_statuses.id = 4 THEN 1 ELSE 0 END) as reconnected"),
                    DB::raw("SUM(CASE WHEN displaced_households.system_retrieved = 'Yes' THEN 1 ELSE 0 END) as system_retrieved"),
                    DB::raw("SUM(CASE WHEN displaced_households.system_retrieved = 'No' THEN 1 ELSE 0 END) as system_not_retrieved"),
                    DB::raw("SUM(CASE WHEN displaced_households.system_retrieved = 'Destroyed' THEN 1 ELSE 0 END) as destroyed"),
                )
                ->first();
            
            return view('employee.household.displaced.index', compact('communities', 'summary',
                'energySystemTypes', 'subRegions', 'displacedStatuses', 'householdStatuses'));
        } else {

            return view('errors.not-found');
        }
    }


    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function getCommunitiesByRegion(String $region)
    {
        $region = Region::where("english_name", $region)->first(); 

        $communities = DB::table('displaced_households')
            ->join('communities as old_c', 'displaced_households.old_community_id', 'old_c.id')
            ->leftJoin('displaced_household_statuses as dhs', 'displaced_households.displaced_household_status_id', 'dhs.id')
            ->leftJoin('all_energy_meters', 'displaced_households.household_id', 'all_energy_meters.household_id')
            ->where('old_c.region_id', $region->id)
            ->where('displaced_households.is_archived', 0)
            ->select(
                'old_c.english_name as community',
                DB::raw("COUNT(DISTINCT all_energy_meters.household_id) as total_energy_holders"),
                DB::raw('COUNT(displaced_households.id) as total_displaced'),
                DB::raw("SUM(CASE WHEN dhs.id = 1 THEN 1 ELSE 0 END) as connected_to_grid"),
                DB::raw("SUM(CASE WHEN dhs.id = 2 THEN 1 ELSE 0 END) as reconnection_pending_old"),
                DB::raw("SUM(CASE WHEN dhs.id = 3 THEN 1 ELSE 0 END) as reconnection_pending_new"),
                DB::raw("SUM(CASE WHEN dhs.id = 4 THEN 1 ELSE 0 END) as reconnected")
            )
            ->groupBy('old_c.id', 'old_c.english_name')
            ->orderBy('old_c.english_name')
            ->get();

        return response()->json($communities);
    }

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function export(Request $request) 
    {
        $request->validate([
            'file_type' => 'required|in:energy,returned'
        ]);

        if ($request->file_type == "energy") {
            return Excel::download(new EnergySystemExport($request), 'All Energy Systems.xlsx');
        } 

        else if ($request->file_type == "returned") {

            // Fetch returned energy systems
            $systems = DB::table('returned_energy_systems')
                ->join('energy_systems', 'returned_energy_systems.energy_system_id', 'energy_systems.id')
                ->leftJoin('returned_system_reasons', 'returned_energy_systems.returned_system_reason_id', 'returned_system_reasons.id')
                ->leftJoin('repositories', 'returned_energy_systems.repository_id', 'repositories.id')
                ->leftJoin('users', 'returned_energy_systems.user_id', 'users.id')
                ->where('returned_energy_systems.is_archived', 0)
                ->select(
                    'returned_energy_systems.id',
                    'energy_systems.name as system_name',
                    'returned_system_reasons.english_name as reason_name',
                    'repositories.name as repository_name',
                    'returned_energy_systems.date as returned_date',
                    'users.name as user_name'
                )
                ->get()
                ->map(function($system) {

                    // Fetch components dynamically
                    $components = DB::table('returned_energy_system_components')
                        ->where('returned_energy_system_id', $system->id)
                        ->get()
                        ->map(function($component) {

                            $componentName = '-';
                            $componentUnit = 0;

                            // Fetch component model/unit based on type
                            switch ($component->component_type) {
                                case 'Battery':
                                    $battery = \App\Models\EnergyBattery::find($component->component_id);
                                    $componentName = $battery->battery_model ?? '-';
                                    $componentUnit = $battery->battery_units ?? 0;
                                    break;

                                case 'PV':
                                    $pv = \App\Models\EnergyPV::find($component->component_id);
                                    $componentName = $pv->pv_model ?? '-';
                                    $componentUnit = $pv->pv_units ?? 0;
                                    break;

                                case 'Charge Controller':
                                    $cc = \App\Models\EnergyChargeController::find($component->component_id);
                                    $componentName = $cc->charge_controller_model ?? '-';
                                    $componentUnit = $cc->controller_units ?? 0;
                                    break;

                                case 'PV Mount':
                                    $pm = \App\Models\EnergyPvMount::find($component->component_id);
                                    $componentName = $pm->model ?? '-';
                                    $componentUnit = $pm->unit ?? 0;
                                    break;

                                case 'Battery Mount':
                                    $bm = \App\Models\EnergyBatteryMount::find($component->component_id);
                                    $componentName = $bm->model ?? '-';
                                    $componentUnit = $bm->unit ?? 0;
                                    break;

                                case 'Generator':
                                    $gen = \App\Models\EnergyGenerator::find($component->component_id);
                                    $componentName = $gen->generator_model ?? '-';
                                    $componentUnit = $gen->generator_units ?? 0;
                                    break;

                                case 'Battery Temperature Sensor':
                                    $gen = \App\Models\EnergyBatteryTemperatureSensor::find($component->component_id);
                                    $componentName = $gen->model ?? '-';
                                    $componentUnit = $gen->bts_units ?? 0;
                                    break;

                                case 'Battery Status Processor':
                                    $gen = \App\Models\EnergyBatteryStatusProcessor::find($component->component_id);
                                    $componentName = $gen->model ?? '-';
                                    $componentUnit = $gen->bsp_units ?? 0;
                                    break;

                                case 'Air Conditioners':
                                    $gen = \App\Models\EnergyAirConditioner::find($component->component_id);
                                    $componentName = $gen->model ?? '-';
                                    $componentUnit = $gen->energy_air_conditioner_units ?? 0;
                                    break;

                                case 'Inverter':
                                    $gen = \App\Models\EnergyInverter::find($component->component_id);
                                    $componentName = $gen->inverter_model ?? '-';
                                    $componentUnit = $gen->inverter_units ?? 0;
                                    break;

                                case 'Load Relay':
                                    $gen = \App\Models\EnergyLoadRelay::find($component->component_id);
                                    $componentName = $gen->load_relay_model ?? '-';
                                    $componentUnit = $gen->load_relay_units ?? 0;
                                    break;

                                case 'mcb Charge Controller':
                                    $gen = \App\Models\EnergyMcbChargeController::find($component->component_id);
                                    $componentName = $gen->model ?? '-';
                                    $componentUnit = $gen->mcb_controller_units ?? 0;
                                    break;

                                case 'mcb Inverter':
                                    $gen = \App\Models\EnergyMcbInverter::find($component->component_id);
                                    $componentName = $gen->inverter_MCB_model ?? '-';
                                    $componentUnit = $gen->mcb_inverter_units ?? 0;
                                    break;

                                case 'mcb PV':
                                    $gen = \App\Models\EnergyMcbPv::find($component->component_id);
                                    $componentName = $gen->model ?? '-';
                                    $componentUnit = $gen->mcb_pv_units ?? 0;
                                    break;

                                case 'Monitoring':
                                    $gen = \App\Models\EnergyMonitoring::find($component->component_id);
                                    $componentName = $gen->monitoring_model ?? '-';
                                    $componentUnit = $gen->monitoring_units ?? 0;
                                    break;

                                case 'Relay Driver':
                                    $gen = \App\Models\EnergyRelayDriver::find($component->component_id);
                                    $componentName = $gen->model ?? '-';
                                    $componentUnit = $gen->relay_driver_units ?? 0;
                                    break;

                                case 'RCC':
                                    $gen = \App\Models\EnergyRemoteControlCenter::find($component->component_id);
                                    $componentName = $gen->model ?? '-';
                                    $componentUnit = $gen->rcc_units ?? 0;
                                    break;

                                case 'Wind Turbine':
                                    $gen = \App\Models\EnergyWindTurbine::find($component->component_id);
                                    $componentName = $gen->wind_turbine_model ?? '-';
                                    $componentUnit = $gen->turbine_units ?? 0;
                                    break;
                            }

                            return (object)[
                                'component_type' => $component->component_type,
                                'component_name' => $componentName,
                                'unit_cost' => $component->unit_cost,
                                'unit' => $component->unit ?? $componentUnit,
                                'number_of_retrieved_by_us' => $component->number_of_retrieved_by_us,
                                'number_of_taken_by_residents' => $component->number_of_taken_by_residents,
                                'number_of_damaged' => $component->number_of_damaged,
                                'date_retrieved_by_us' => $component->date_retrieved_by_us ?? null,
                            ];
                        });

                    $system->components = $components;

                    return $system;
                });

            return Excel::download(new EnergySystemReturnedExport($systems), 'Returned Energy Systems.xlsx');
        }
    }
}