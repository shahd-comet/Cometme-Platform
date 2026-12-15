<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Log;
use App\Models\Community;
use App\Models\Donor;
use App\Models\User;
use App\Models\ServiceType;
use App\Models\Vendor;
use App\Models\EnergySystem;
use App\Models\EnergySystemCycle;
use App\Models\EnergySystemType;
use App\Models\EnergySystemStatus;
use App\Models\ReturnedEnergySystem;
use App\Models\ReturnedEnergySystemComponent;
use App\Models\EnergyFireExtinguisher;
use App\Models\FireExtinguisherInstallation;
use App\Models\FireExtinguisherInstallationType;
use App\Models\FireExtinguisherInstallationTeam;
use App\Models\Repository;
use App\Helpers\SequenceHelper;
use App\Exports\EnergySystemExport;
use App\Exports\EnergySystemReturnedExport;
use App\Exports\FireExtinguishersExport;
use Carbon\Carbon;
use Image;
use DataTables;
use Excel;
use Auth;
use DB; 
use Route;

class EnergySystemSummaryController extends Controller
{

    /**
     * Getting the total for different agents
     *
     * @return \Illuminate\Http\Response
     */
    public function getCounts()
    {
        $energySystemCount = EnergySystem::where("is_archived", 0)->count();
        $energySystemReturnedCount = ReturnedEnergySystem::where("is_archived", 0)->count();
        $fireExtinguisherCount = FireExtinguisherInstallation::where("is_archived", 0)->count();

        return response()->json([
            
            'energySystemCount' => $energySystemCount,
            'energySystemReturnedCount' => $energySystemReturnedCount,
            'fireExtinguisherCount' => $fireExtinguisherCount,
        ]);
    }
    

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if (Auth::guard('user')->user() != null) {

           $communities = Community::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $donors = Donor::paginate();
            $services = ServiceType::all();
    
            $dataEnergySystem = DB::table('energy_systems')
                ->join('energy_system_types', 'energy_systems.energy_system_type_id', 
                    '=', 'energy_system_types.id')
                ->select(
                    DB::raw('energy_system_types.name as name'),
                    DB::raw('count(*) as number'))
                ->groupBy('energy_system_types.name')
                ->get();
            $arrayEnergySystem[] = ['System Type', 'Number'];
            
            foreach($dataEnergySystem as $key => $value) {
    
                $arrayEnergySystem[++$key] = 
                [$value->name, $value->number];
            }

            $energyTypes = EnergySystemType::where('is_archived', 0)
                ->orderBy('name', 'ASC')
                ->get();

            $energyStatuses = EnergySystemStatus::where('is_archived', 0)
                ->orderBy('name', 'ASC')
                ->get();

        
            $energyCycles = EnergySystemCycle::orderBy('name', 'ASC')
                ->get();

            $systems = [];
            foreach ($arrayEnergySystem as $item) {

                if ($item[0] !== "System Type") { 

                    $systems[$item[0]] = $item[1];
                }
            }
            // Optional: define colors per system type
            $systemColors = [
                'MG'  => 'bg-info',
                'SMG' => 'bg-primary',
                'FBS' => 'bg-success',
            ];

            $returnedSystems = ReturnedEnergySystemComponent::where("is_archived", 0)
                ->whereHas('returnedEnergySystem', function($query) {
                    $query->where('is_archived', 0);
                })
                ->get();

            $summary = [
                'total_retrieved' => $returnedSystems->sum('number_of_retrieved_by_us'),
                'total_taken' => $returnedSystems->sum('number_of_taken_by_residents'),
                'total_damaged' => $returnedSystems->sum('number_of_damaged'),
                'total_units' => $returnedSystems->sum(function($item) {
                    return $item->number_of_retrieved_by_us + $item->number_of_taken_by_residents + $item->number_of_damaged;
                }),
                'total_cost' => $returnedSystems->sum(function($item) {
                    $totalUnits = $item->number_of_retrieved_by_us + $item->number_of_taken_by_residents + $item->number_of_damaged;
                    return $totalUnits * $item->unit_cost;
                }),
                'cost_saved' => $returnedSystems->sum(function($item) {
                    $totalUnits = $item->number_of_retrieved_by_us ;
                    return $totalUnits * $item->unit_cost;
                }),
                'total_monetary_losses' => $returnedSystems->sum(function($item) {
                    return (
                        $item->number_of_damaged +
                        $item->number_of_taken_by_residents
                    ) * $item->unit_cost;
                }),
            ]; 

            $extinguishers = EnergyFireExtinguisher::all();
            $users = User::where("is_archived", 0)->get();

            $repositories = Repository::whereNotIn('id', function ($query) {
                $query->select('repository_id')
                    ->from('fire_extinguisher_installations')
                    ->whereNotNull('repository_id');
            })
            ->select(
                'id',
                'name'
            )
            ->get()
            ->map(function($item){
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'type' => 'repository'
                ];
            });


           $energySystems = EnergySystem::where('is_archived', 0)->where("energy_system_type_id", "!=", 2)
                ->whereNotIn('id', function ($query) {
                    $query->select('energy_system_id')
                        ->from('energy_system_fire_extinguishers')
                        ->whereIn('id', function ($subQuery) {
                            $subQuery->select('energy_system_fire_extinguisher_id')
                                ->from('fire_extinguisher_installations')
                                ->whereNotNull('energy_system_fire_extinguisher_id');
                        });

                })
                ->select('id', 'name')
                ->get()
                ->map(function($item){
                    return [
                        'id' => $item->id,
                        'name' => $item->name,
                        'type' => 'energy_system'
                    ];
                });


            // Merge both collections
            $locations = $repositories->merge($energySystems);

            $summaryFire = [

                'total_installations' => FireExtinguisherInstallation::where("is_archived", 0)->count(),

                'total_extinguishers' => FireExtinguisherInstallationType::sum('quantity'),

                'total_types' => FireExtinguisherInstallationType::distinct(
                    'energy_fire_extinguisher_id'
                )->count(
                    'energy_fire_extinguisher_id'
                ),

                'total_team_members' => FireExtinguisherInstallationTeam::distinct(
                    'user_id'
                )->count(
                    'user_id'
                ),

                'total_energy_systems' => FireExtinguisherInstallation::where("is_archived", 0)
                    ->whereNotNull('energy_system_id')
                    ->distinct('energy_system_id')
                    ->count('energy_system_id'),


                'total_repositories' => FireExtinguisherInstallation::where("is_archived", 0)
                    ->whereNotNull('repository_id')
                    ->distinct('repository_id')
                    ->count('repository_id'),
            ];

            // Installed systems tab: upgrade cards
            $upgradeStats = [
                'systems'  => EnergySystem::where('is_archived', 0)->count(),
                'upgraded' => DB::table('energy_system_upgrades')
                    ->join('energy_systems', 'energy_system_upgrades.energy_system_id', 'energy_systems.id')
                    ->where('energy_systems.is_archived', 0)
                    ->distinct()->count('energy_system_upgrades.energy_system_id'),
                'upgrades' => DB::table('energy_system_upgrades')
                    ->join('energy_systems', 'energy_system_upgrades.energy_system_id', 'energy_systems.id')
                    ->where('energy_systems.is_archived', 0)
                    ->count(),
            ];

            return view('system.energy.index', compact('communities', 'donors', 'services',
                'energyTypes', 'energyCycles', 'systems', 'systemColors', 'returnedSystems',
                'summary', 'extinguishers', 'users', 'locations', 'summaryFire', 'energyStatuses',
                'upgradeStats'))
            ->with(
                'energySystemData', json_encode($arrayEnergySystem)
            );
        } else {

            return view('errors.not-found');
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    { 
        $vendingHistory = new VendingHistory();
        $vendingHistory->vendor_id = $request->vendor_id;
        $vendorService = VendorService::where("vendor_id", $request->vendor_id)
            ->where("service_type_id", $request->service_type_id)
            ->first();
        $vendingHistory->vendor_service_id = $vendorService->id;
        $vendingHistory->visit_date = $request->visit_date;
        $vendingHistory->user_id = $request->user_id;
        $vendingHistory->collecting_date_from = $request->collecting_date_from;
        $vendingHistory->collecting_date_to = $request->collecting_date_to;
        $vendingHistory->total_amount_due = $request->total_amount_due;
        $vendingHistory->amount_collected = $request->amount_collected;
        $vendingHistory->remaining_balance = $request->remaining_balance;
        $vendingHistory->notes = $request->notes;
        $vendingHistory->save();

        return redirect('/vending-history')
            ->with('message', 'New Vending History Added Successfully!');
    }


    /**
     * Show the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    { 
        $town = null; 
        $community = null;
        $vendorRegion = null;
        $vendorUserName = null;
        $vendorService = null;
        $user = null;

        $vendingHistory = VendingHistory::findOrFail($id); 
        $vendorService = VendorService::findOrFail($vendingHistory->vendor_service_id);
        
        if($vendorService->vendor_user_name_id) $vendorUserName = VendorUserName::findOrFail($vendorService->vendor_user_name_id);

        $vendor = Vendor::findOrFail($vendingHistory->vendor_id); 
        $vendorRegion = VendorRegion::findOrFail($vendor->vendor_region_id);
        
        if($vendor->community_id) $community = Community::where("id", $vendor->community_id)->first();
        if($vendor->town_id) $town = Town::where("id", $vendor->town_id)->first();

        if($vendingHistory->user_id) $user = User::where("id", $vendingHistory->user_id)->first();

        $response['town'] = $town;
        $response['vendingHistory'] = $vendingHistory;
        $response['vendorService'] = $vendorService;
        $response['community'] = $community;
        $response['vendor'] = $vendor;
        $response['vendorRegion'] = $vendorRegion;
        $response['vendorUserName'] = $vendorUserName;
        $response['user'] = $user;

        return response()->json($response);
    }

    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $vendingHistory = VendingHistory::findOrFail($id);

        $users = User::where('is_archived', 0)->get();

        return view('vendor.history.edit', compact('vendingHistory', 'users'));
    }

    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $vendingHistory = VendingHistory::find($id);
        $vendingHistory->visit_date = $request->visit_date;
        if($request->user_id) $vendingHistory->user_id = $request->user_id;
        $vendingHistory->collecting_date_from = $request->collecting_date_from;
        $vendingHistory->collecting_date_to = $request->collecting_date_to;
        $vendingHistory->total_amount_due = $request->total_amount_due;
        $vendingHistory->amount_collected = $request->amount_collected;
        $vendingHistory->remaining_balance = $request->remaining_balance;
        $vendingHistory->notes = $request->notes;
        $vendingHistory->save();

        return redirect('/vending-history')->with('message', 'Vending Visit Record Updated Successfully!');
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteVendingHistory(Request $request)
    {
        $id = $request->id;

        $vendingHistory = VendingHistory::find($id);
        if($vendingHistory) {

            $vendingHistory->is_archived = 1;
            $vendingHistory->save();

            $response['success'] = 1;
            $response['msg'] = 'Vending History Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function import(Request $request)
    {
        if (!$request->hasFile('excel_file')) {

            return redirect()->back()->with('error', 'No file uploaded.');
        }

        $file = $request->file('excel_file');

        if (!$file->isValid()) {

            return redirect()->back()->with('error', 'File upload failed.');
        }

        $extension = $file->getClientOriginalExtension();
        $allowedExtensions = ['xlsx', 'xls', 'csv'];

        if (!in_array($extension, $allowedExtensions)) {

            return redirect()->back()->with('error', 'Invalid file format. Please upload an Excel or CSV file.');
        }

        try {

            DB::table('vending_histories')->truncate();

            Excel::import(new ImportVendingHistory, $file);

            return redirect()->back()->with('success', 'Vedning History Data Imported Successfully!');
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {

            $failures = $e->failures();
            return redirect()->back()->with('error', 'Validation failed during import: ' . $failures[0]->errors()[0]);
        } catch (\Exception $e) {

            return redirect()->back()->with('error', 'An error occurred during import: ' . $e->getMessage());
        }
    }

    /**
     * Get resources from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getServiceByVendor($vendor_id)
    {
        if (!$vendor_id) {

            $html = '<option value="">Choose One...</option>';
        } else {

            $html = '<option value="">Select...</option>';

            $services = DB::table('vendor_services')
                ->join('service_types', 'vendor_services.service_type_id', 'service_types.id')
                ->where("vendor_services.vendor_id", $vendor_id)
                ->select('service_types.id', 'service_types.service_name')
                ->get();

            foreach ($services as $service) {

                $html .= '<option value="'.$service->id.'">'.$service->service_name.'</option>';
            }
        }

        return response()->json(['html' => $html]);
    }


    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function export(Request $request) 
    {
        $request->validate([
            'file_type' => 'required|in:energy,costs,returned,fire'
        ]);

        if ($request->file_type == "energy") {
            return Excel::download(new EnergySystemExport($request), 'All Energy Systems.xlsx');
        }

        else if ($request->file_type == "costs") {

            // Summary + Installation + Upgrades workbook, with the same filters
            return Excel::download(
                new \App\Exports\Energy\System\EnergySystemCostExport(
                    $request->only(['community_id', 'energy_type_id', 'year_from'])),
                'Energy Systems Costs and Upgrades.xlsx');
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
                                    $pv = \App\Models\EnergyPv::find($component->component_id);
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
        else if ($request->file_type == "fire") {

            return Excel::download(new FireExtinguishersExport($request), 'Fire Extinguishers Installation.xlsx');
        } 
    }
}