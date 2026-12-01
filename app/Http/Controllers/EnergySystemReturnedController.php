<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use App\Models\User;
use App\Models\Community; 
use App\Models\EnergySystem;
use App\Models\EnergyBattery;  
use App\Models\EnergyPv;
use App\Models\EnergyAirConditioner; 
use App\Models\EnergyBatteryStatusProcessor;
use App\Models\EnergyBatteryTemperatureSensor;
use App\Models\EnergyChargeController;
use App\Models\EnergyGenerator;
use App\Models\EnergyInverter; 
use App\Models\EnergyLoadRelay;
use App\Models\EnergyMcbAc;
use App\Models\EnergyMcbPv;
use App\Models\EnergyMonitoring;
use App\Models\EnergyWindTurbine;
use App\Models\EnergyMcbChargeController;
use App\Models\EnergyMcbInverter;
use App\Models\EnergyRelayDriver;
use App\Models\EnergyRemoteControlCenter;
use App\Models\EnergySystemType;
use App\Models\EnergySystemRelayDriver;
use App\Models\EnergySystemBattery;
use App\Models\EnergyBatteryMount;
use App\Models\EnergySystemBatteryMount;
use App\Models\EnergySystemMonitoring;
use App\Models\EnergySystemPv;
use App\Models\EnergyPvMount;
use App\Models\EnergySystemCycle;
use App\Models\EnergySystemPvMount;
use App\Models\EnergySystemChargeController;
use App\Models\EnergySystemWindTurbine;
use App\Models\EnergySystemGenerator;
use App\Models\EnergySystemBatteryStatusProcessor;
use App\Models\EnergySystemBatteryTemperatureSensor;
use App\Models\EnergySystemInverter;
use App\Models\EnergySystemLoadRelay;
use App\Models\EnergySystemMcbPv;
use App\Models\EnergySystemMcbChargeController;
use App\Models\EnergySystemRemoteControlCenter;
use App\Models\EnergySystemMcbInverter;
use App\Models\EnergySystemAirConditioner;
use App\Models\ServiceType;
use App\Models\PublicStructure;
use App\Models\EnergySystemGrid;
use App\Models\ReturnedSystemReason;
use App\Models\ReturnedEnergySystem;
use App\Models\ReturnedEnergySystemComponent;
use App\Models\EnergySystemCable;
use App\Models\Repository;
use App\Exports\EnergySystemExport;
use Carbon\Carbon;
use Auth;
use DataTables;
use DB;
use Excel;
use Image;
use Route;

class EnergySystemReturnedController extends Controller
{

    // This method for generating the action buttons
    private function generateActionButtons($row)
    {
        $viewButton = "<a type='button' class='viewEnergySystemReturned'  data-id='".$row->id."' data-bs-toggle='modal' data-bs-target='#viewEnergySystemReturnedModal' ><i class='fa-solid fa-eye text-info'></i></a>";
        $updateButton = "<a type='button' class='updateEnergySystemReturned' data-id='".$row->id."' ><i class='fa-solid fa-pen-to-square text-success'></i></a>";
        $deleteButton = "<a type='button' class='deleteEnergySystemReturned' data-id='".$row->id."'><i class='fa-solid fa-trash text-danger'></i></a>";
        
        if(Auth::guard('user')->user()->user_type_id == 1 || 
            Auth::guard('user')->user()->user_type_id == 2 ||
            Auth::guard('user')->user()->user_type_id == 3 ||
            Auth::guard('user')->user()->user_type_id == 4) 
        {
                
            return $viewButton." ". $updateButton." ". $deleteButton;
        } else return $viewButton;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {	  
        if (Auth::guard('user')->user() != null) {
            
            $communityFilter = $request->input('community_filter');
            $typeFilter = $request->input('type_filter');
            $yearFilter = $request->input('year_filter');
            $search = $request->input('search.value');

            if ($request->ajax()) {

                $data = DB::table('returned_energy_systems')
                    ->join('energy_systems', 'returned_energy_systems.energy_system_id', 'energy_systems.id')
                    ->join('energy_system_types', 'energy_systems.energy_system_type_id', 
                        'energy_system_types.id')
                    ->leftJoin('returned_system_reasons', 'returned_energy_systems.returned_system_reason_id', 'returned_system_reasons.id')
                    ->leftJoin('repositories', 'returned_energy_systems.repository_id', 'repositories.id')
                    ->leftJoin('users', 'returned_energy_systems.user_id', 'users.id')
                    ->leftJoin('returned_energy_system_components', 'returned_energy_systems.id', 
                        'returned_energy_system_components.returned_energy_system_id')
                    ->where('returned_energy_systems.is_archived', 0);

                $data->when($communityFilter, fn($q) => $q->where('energy_systems.community_id', $communityFilter))
                    ->when($typeFilter, fn($q) => $q->where('energy_system_types.id', $typeFilter))
                    ->when($yearFilter, fn($q) => $q->where('energy_systems.installation_year', '>=', $yearFilter));

                if (!empty($search)) {
                    $data->where(function ($w) use ($search) {
                        $w->where('energy_systems.name', 'LIKE', "%$search%")
                        ->orWhere('energy_systems.installation_year', 'LIKE', "%$search%")
                        ->orWhere('returned_energy_systems.date', 'LIKE', "%$search%")
                        ->orWhere('users.name', 'LIKE', "%$search%")
                        ->orWhere('repositories.name', 'LIKE', "%$search%")
                        ->orWhere('returned_system_reasons.english_name', 'LIKE', "%$search%")
                        ->orWhere('energy_system_types.name', 'LIKE', "%$search%");
                    });
                }

                $totalRecords = DB::table('returned_energy_systems')
                    ->where('is_archived', 0)
                    ->count();

                $filteredRecords = (clone $data)
                    ->distinct('returned_energy_systems.id')
                    ->count('returned_energy_systems.id');

                $data = $data
                    ->select(
                        'returned_energy_systems.id as id', 'returned_energy_systems.created_at',
                        'returned_energy_systems.updated_at', 'energy_systems.name as energy_system',
                        'returned_energy_systems.date', 'users.name as user',
                        'returned_system_reasons.english_name as reason',
                        DB::raw("'action' AS action")
                    )
                   ->groupBy('returned_energy_systems.id')
                    ->latest('returned_energy_systems.id')
                    ->offset($request->start)
                    ->limit($request->length)
                    ->get();


                foreach ($data as $row) {

                    $row->action = $this->generateActionButtons($row); // Add the action buttons
                }

                return response()->json([
                    "draw" => $request->draw,  // DataTables draw count
                    "recordsTotal" => $totalRecords,
                    "recordsFiltered" => $filteredRecords,
                    "data" => $data
                ]); 
            }
        } else {

            return view('errors.not-found');
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $communities = Community::where('is_archived', 0)
            ->orderBy('english_name', 'ASC')
            ->get();

        $repositories = Repository::all();

        $returnedReasons = ReturnedSystemReason::where('is_archived', 0)->get();
        
        return view('system.energy.returned.create', compact('communities', 'repositories', 'returnedReasons'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {       
        //dd($request->all());
        $energySystemReturned = new ReturnedEnergySystem();
 
        $energySystemReturned->energy_system_id = $request->energy_system_id;
        $energySystemReturned->date = $request->date;
        $energySystemReturned->returned_system_reason_id  = $request->returned_system_reason_id ;
        if($request->repository_id) $energySystemReturned->repository_id = $request->repository_id;
        $energySystemReturned->user_id = Auth::guard('user')->user()->id;
        $energySystemReturned->notes = $request->notes;
        $energySystemReturned->save();

        // Save the components 
        $selectedComponents = $request->selected_components ?? [];

        foreach ($selectedComponents as $key) { 

            ReturnedEnergySystemComponent::create([
                'returned_energy_system_id' => $energySystemReturned->id,

                'component_type' => $request->component_type[$key],
                'component_id'   => $request->component_id[$key],

                'unit_cost' => $request->cost[$key] ?? 0,
                'unit'      => $request->unit[$key] ?? 0,

                'number_of_retrieved_by_us'    => $request->retrieved[$key] ?? 0,
                'number_of_taken_by_residents' => $request->taken[$key] ?? 0,
                'number_of_damaged'            => $request->damaged[$key] ?? 0,
            ]);
        }

        return redirect('/energy-system-summary')
            ->with('message', 'Returned Energy System Added Successfully!');
    }

 
    /**
     * Check the returned system
     *
     * @param  int $id 
     * @return \Illuminate\Http\Response
     */
    public function checkReturned($id)
    {
        $returned = ReturnedEnergySystem::where('energy_system_id', $id)->first();

        if ($returned) {
            return response()->json([
                'exists' => true,
                'id' => $returned->id
            ]);
        }

        return response()->json([
            'exists' => false
        ]);
    }

    /**
     * View Edit page.
     *
     * @param  int $id 
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $energySystemReturned = ReturnedEnergySystem::findOrFail($id);
        $communities = Community::all();
        $returnedReasons = ReturnedSystemReason::all();
        $repositories = Repository::all();
  

        return view('system.energy.returned.edit', compact(
 
            'communities',
            'returnedReasons',
            'repositories',
            'energySystemReturned'
        ));
    }


    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //dd($request->all());
        $returned = ReturnedEnergySystem::findOrFail($id);
        if($request->date) $returned->date = $request->date;
        if($request->returned_system_reason_id) $returned->returned_system_reason_id = $request->returned_system_reason_id;
        if($request->repository_id) $returned->repository_id = $request->repository_id;
        if($request->notes) $returned->notes = $request->notes;
        $returned->save();


        $selected = $request->selected_components ?? [];

        // Build the real numeric component ids
        $selectedIds = [];

        foreach ($selected as $key) {

            $selectedIds[] = $request->component_id[$key];
        }

        // Delete old components
        ReturnedEnergySystemComponent::where('returned_energy_system_id', $id)
            ->whereNotIn('component_id', $selectedIds)
            ->delete();

        foreach ($selected as $key) {

            $componentId = $request->component_id[$key];

            ReturnedEnergySystemComponent::updateOrCreate(
                [
                    'returned_energy_system_id' => $id,
                    'component_id'              => $componentId,
                    'component_type'            => $request->component_type[$key],
                ],
                [
                    'number_of_retrieved_by_us'      => $request->retrieved[$key] ?? 0,
                    'number_of_taken_by_residents'   => $request->taken[$key] ?? 0,
                    'number_of_damaged'              => $request->damaged[$key] ?? 0,
                    'unit_cost'                      => $request->cost[$key] ?? 0,
                    'unit'                           => $request->unit[$key] ?? 0,
                ]
            );
        }

        return redirect('/energy-system-summary')->with('message', 'Returned Energy System Updated successfully');
    }

    /**
     * View show page.
     *
     * @param  int $id 
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $repository = null; $user = null;
        $energySystemReturned = ReturnedEnergySystem::findOrFail($id);
        $energySystem = EnergySystem::findOrFail($energySystemReturned->energy_system_id);
        $community = Community::findOrFail($energySystem->community_id);
        $reason = ReturnedSystemReason::findOrFail($energySystemReturned->returned_system_reason_id);
        if($energySystemReturned->repository_id) $repository = Repository::findOrFail($energySystemReturned->repository_id);
        if($energySystemReturned->user_id) $user = User::findOrFail($energySystemReturned->user_id);
        
        $returnedSystemComponents = ReturnedEnergySystemComponent::where('returned_energy_system_id', $energySystemReturned->id)
            ->get()
            ->map(function ($component) {
                // Depending on type, get the component name/model
                $componentName = '-';
                $componentUnit = 0;
                switch ($component->component_type) {
                    case 'Battery':
                        $battery = EnergyBattery::find($component->component_id);
                        $componentName = $battery->battery_model ?? '-';
                        $componentUnit = $cc->battery_units ?? 0;
                        break;
                    case 'PV':
                        $pv = EnergyPV::find($component->component_id);
                        $componentName = $pv->pv_model ?? '-';
                        $componentUnit = $cc->pv_units ?? 0;
                        break;
                    case 'Charge Controller':
                        $cc = EnergyChargeController::find($component->component_id);
                        $componentName = $cc->charge_controller_model ?? '-';
                        $componentUnit = $cc->controller_units ?? 0;
                        break; 
                    case 'PV Mount':
                        $cc = EnergyPvMount::find($component->component_id);
                        $componentName = $cc->model ?? '-';
                        $componentUnit = $cc->unit ?? 0;
                        break;
                    case 'Battery Mount':
                        $cc = EnergyBatteryMount::find($component->component_id);
                        $componentName = $cc->model ?? '-';
                        $componentUnit = $cc->unit ?? 0;
                        break;
                    case 'Generator':
                        $cc = EnergyGenerator::find($component->component_id);
                        $componentName = $cc->generator_model ?? '-';
                        $componentUnit = $cc->generator_units ?? 0;
                        break;
                    case 'Battery Temperature Sensor':
                        $cc = EnergyBatteryTemperatureSensor::find($component->component_id);
                        $componentName = $cc->model ?? '-';
                        $componentUnit = $cc->bts_units ?? 0;
                        break;
                    case 'Battery Status Processor':
                        $cc = EnergyBatteryStatusProcessor::find($component->component_id);
                        $componentName = $cc->model ?? '-';
                        $componentUnit = $cc->bsp_units ?? 0;
                        break;
                    case 'Air Conditioners':
                        $cc = EnergyAirConditioner::find($component->component_id);
                        $componentName = $cc->model ?? '-';
                        $componentUnit = $cc->energy_air_conditioner_units ?? 0;
                        break;
                    case 'Inverter':
                        $cc = EnergyInverter::find($component->component_id);
                        $componentName = $cc->inverter_model ?? '-';
                        $componentUnit = $cc->inverter_units ?? 0;
                        break;
                    case 'Load Relay':
                        $cc = EnergyLoadRelay::find($component->component_id);
                        $componentName = $cc->load_relay_model ?? '-';
                        $componentUnit = $cc->load_relay_units ?? 0;
                        break;
                    case 'MCB Charge Controller':
                        $cc = EnergyMcbChargeController::find($component->component_id);
                        $componentName = $cc->model ?? '-';
                        $componentUnit = $cc->mcb_controller_units ?? 0;
                        break;
                    case 'MCB Inverter':
                        $cc = EnergyMcbInverter::find($component->component_id);
                        $componentName = $cc->inverter_MCB_model ?? '-';
                        $componentUnit = $cc->mcb_inverter_units ?? 0;
                        break;
                    case 'MCB PV':
                        $cc = EnergyMcbPv::find($component->component_id);
                        $componentName = $cc->model ?? '-';
                        $componentUnit = $cc->mcb_pv_units ?? 0;
                        break;
                    case 'Monitoring':
                        $cc = EnergyMonitoring::find($component->component_id);
                        $componentName = $cc->monitoring_model ?? '-';
                        $componentUnit = $cc->monitoring_units ?? 0;
                        break;
                    case 'Relay Driver':
                        $cc = EnergyRelayDriver::find($component->component_id);
                        $componentName = $cc->model ?? '-';
                        $componentUnit = $cc->relay_driver_units ?? 0;
                        break;
                    case 'RCC':
                        $cc = EnergyRemoteControlCenter::find($component->component_id);
                        $componentName = $cc->model ?? '-';
                        $componentUnit = $cc->rcc_units ?? 0;
                        break;
                    case 'Wind Turbine':
                        $cc = EnergyWindTurbine::find($component->component_id);
                        $componentName = $cc->wind_turbine_model ?? '-';
                        $componentUnit = $cc->turbine_units ?? 0;
                        break;
                }
   
                return [
                    'id' => $component->id,
                    'component_type' => $component->component_type,
                    'component_name' => $componentName,
                    'total_unit' => $componentUnit,
                    'unit_cost' => $component->unit_cost,
                    'unit' => $component->unit,
                    'number_of_retrieved_by_us' => $component->number_of_retrieved_by_us,
                    'number_of_taken_by_residents' => $component->number_of_taken_by_residents,
                    'number_of_damaged' => $component->number_of_damaged,
                ];
            });


        $response['energySystemReturned'] = $energySystemReturned;
        $response['energySystem'] = $energySystem;
        $response['reason'] = $reason;
        $response['repository'] = $repository;
        $response['returnedSystemComponents'] = $returnedSystemComponents;
        $response['community'] = $community;
        $response['user'] = $user;

        return response()->json($response);
    }


    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteEnergySystemReturned(Request $request)
    {
        $id = $request->id;

        $energySystemReturned = ReturnedEnergySystem::find($id);

        if($energySystemReturned) {

            $energySystemReturned->is_archived = 1;
            $energySystemReturned->save();

            $response['success'] = 1;
            $response['msg'] = 'Returned Energy System Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }


    private function generateComponentRows($components, $type, $modelField = 'model', $unitField = null, $existingComponents = [])
    {
        $html = '';

        foreach ($components as $component) {

            $pivot = $component->pivot ?? null;

            // Check if this component already exists in ReturnedEnergySystemComponent
            $key = strtolower(trim($type)) . '_' . $component->id;

            $existing = $existingComponents[$key] ?? null;

            // Use existing values if available
            $unitValue = $existing ? $existing->unit : ($unitField ? ($pivot->$unitField ?? '-') : '-');
            $costValue = $existing ? $existing->unit_cost : ($pivot->cost ?? 0);
            $retrievedValue = $existing ? $existing->number_of_retrieved_by_us : 0;
            $takenValue = $existing ? $existing->number_of_taken_by_residents : 0;
            $damagedValue = $existing ? $existing->number_of_damaged : 0;
            $checked = $existing ? 'checked' : '';

            $html .= '<tr class="component-row" style="opacity:' . ($existing ? '1' : '0.5') . '">';
            $html .= '<td>
                <div style="display:flex; align-items:center; gap:8px; white-space:nowrap;">
                    <input type="checkbox" class="row-toggle" name="selected_components[]" value="' . $key . '" ' . $checked . '>
                    <span>' . $type . '</span>
                </div>
                <input type="hidden" name="component_type[' . $key . ']" value="' . $type . '">
                <input type="hidden" name="component_id[' . $key . ']" value="' . $component->id . '">
            </td>';

            $html .= '<td>' . ($component->$modelField ?? '-') . '</td>';
            $html .= '<td><input type="number" step="0.01" name="cost[' . $key . ']" value="' . $costValue . '" class="form-control"></td>';
            $html .= '<td>' . $unitValue . '<input type="hidden" name="unit[' . $key . ']" value="' . $unitValue . '"></td>';
            $html .= '<td><input type="number" name="retrieved[' . $key . ']" value="' . $retrievedValue . '" class="form-control"></td>';
            $html .= '<td><input type="number" name="taken[' . $key . ']" value="' . $takenValue . '" class="form-control"></td>';
            $html .= '<td><input type="number" name="damaged[' . $key . ']" value="' . $damagedValue . '" class="form-control"></td>';
            $html .= '</tr>';
        }

        return $html;
    }

    /**
     * Get a resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function getComponents($id, Request $request)
    {
        $energySystem = EnergySystem::with([
            'batteries', 'pvs', 'inverter', 'chargeController', 'generator',
            'airConditioners', 'batteryMount', 'bsp', 'bts', 'loadRelay',
            'mcbChargeController', 'mcbInverter', 'mcbPv', 'monitoring',
            'pvMount', 'relayDriver', 'remoteControlCenter', 'windTurbine'
        ])->find($id);

        if (!$energySystem) {
            return response()->json(['html' => '<tr><td colspan="7">No components found</td></tr>']);
        }

        $returnedEnergySystemId = $request->get('returned_energy_system_id');
        $existingComponents = [];

        if ($returnedEnergySystemId) {

            $existingComponents = ReturnedEnergySystemComponent::where(
                'returned_energy_system_id',
                $returnedEnergySystemId
            )
            ->get()
            ->mapWithKeys(function ($item) {

                return [
                    strtolower(trim($item->component_type)) . '_' . $item->component_id => $item
                ];
            });
        }

        $componentsMap = [
            'batteries' => ['label' => 'Battery', 'modelField' => 'battery_model', 'unitField' => 'battery_units'],
            'pvs' => ['label' => 'PV', 'modelField' => 'pv_model', 'unitField' => 'pv_units'],
            'pvMount' => ['label' => 'PV Mount', 'modelField' => 'model', 'unitField' => 'unit'],
            'batteryMount' => ['label' => 'Battery Mount', 'modelField' => 'model', 'unitField' => 'unit'],
            'airConditioners' => ['label' => 'Air Conditioners', 'modelField' => 'model', 'unitField' => 'energy_air_conditioner_units'],
            'bsp' => ['label' => 'Battery Status Processor', 'modelField' => 'model', 'unitField' => 'bsp_units'],
            'bts' => ['label' => 'Battery Temperature Sensor', 'modelField' => 'model', 'unitField' => 'bts_units'],
            'chargeController' => ['label' => 'Charge Controller', 'modelField' => 'charge_controller_model', 'unitField' => 'controller_units'],
            'generator' => ['label' => 'Generator', 'modelField' => 'generator_model', 'unitField' => 'generator_units'],
            'inverter' => ['label' => 'Inverter', 'modelField' => 'inverter_model', 'unitField' => 'inverter_units'],
            'loadRelay' => ['label' => 'Load Relay', 'modelField' => 'load_relay_model', 'unitField' => 'load_relay_units'],
            'mcbChargeController' => ['label' => 'MCB Charge Controller', 'modelField' => 'model', 'unitField' => 'mcb_controller_units'],
            'mcbInverter' => ['label' => 'MCB Inverter', 'modelField' => 'inverter_MCB_model', 'unitField' => 'mcb_inverter_units'],
            'mcbPv' => ['label' => 'MCB PV', 'modelField' => 'model', 'unitField' => 'mcb_pv_units'],
            'monitoring' => ['label' => 'Monitoring', 'modelField' => 'monitoring_model', 'unitField' => 'monitoring_units'],
            'relayDriver' => ['label' => 'Relay Driver', 'modelField' => 'model', 'unitField' => 'relay_driver_units'],
            'remoteControlCenter' => ['label' => 'RCC', 'modelField' => 'model', 'unitField' => 'rcc_units'],
            'windTurbine' => ['label' => 'Wind Turbine', 'modelField' => 'wind_turbine_model', 'unitField' => 'turbine_units'],
        ];

        $html = '';

        foreach ($componentsMap as $relation => $info) {
            $collection = $energySystem->$relation ?? collect();

            // Only render rows if the collection is not empty
            if ($collection->isNotEmpty()) {
                $html .= $this->generateComponentRows($collection, $info['label'], $info['modelField'], $info['unitField'], $existingComponents);
            }
        }

        return response()->json(['html' => $html]);
    }

    /**
     * Get a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function validateComponentNumbers(Request $request)
    {
        $componentId = $request->component_id;
        $retrieved = (int) $request->retrieved;
        $taken = (int) $request->taken;
        $damaged = (int) $request->damaged;
        $units = (int) $request->units;

        $messages = [];

        if ($retrieved > $units) $messages[] = 'Retrieved by us cannot exceed total units.';
        if ($taken > $units) $messages[] = 'Taken by residents cannot exceed total units.';
        if ($damaged > $units) $messages[] = 'Damaged cannot exceed total units.';
        if (($retrieved + $taken + $damaged) > $units) $messages[] = 'The total of Retrieved, Taken, and Damaged cannot exceed total units.';

        if (!empty($messages)) {
            return response()->json([
                'valid' => false,
                'messages' => $messages
            ]);
        }

        return response()->json(['valid' => true]);
    }

}