<?php

namespace App\Http\Controllers;

use App\Services\EnergyActivityContext;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Auth;
use DB; 
use Route;
use App\Models\AllEnergyMeter;
use App\Models\AllWaterHolder;
use App\Models\AllCameraIncident;
use App\Models\AllCameraIncidentPhoto;
use App\Models\AllCameraIncidentDamagedEquipment;
use App\Models\AllEnergyIncident;
use App\Models\AllEnergyIncidentPhoto;
use App\Models\AllEnergyIncidentAffectedHousehold;
use App\Models\AllEnergyIncidentDamagedEquipment;
use App\Models\AllEnergyIncidentSystemDamagedEquipment;
use App\Models\AllIncident;
use App\Models\AllIncidentOccurredStatus;
use App\Models\AllIncidentStatus;
use App\Models\AllInternetIncident;
use App\Models\AllInternetIncidentPhoto;
use App\Models\AllIncidentImpactType;
use App\Models\AllInternetIncidentAffectedArea;
use App\Models\AllInternetIncidentAffectedHousehold;
use App\Models\AllInternetIncidentDamagedEquipment;
use App\Models\AllInternetIncidentSystemDamagedEquipment;
use App\Models\AllWaterIncident;
use App\Models\AllAgricultureIncident;
use App\Models\AllWaterIncidentPhoto;
use App\Models\AllWaterIncidentDamagedEquipment;
use App\Models\AllWaterIncidentSystemDamagedEquipment;
use App\Models\AllWaterIncidentAffectedHousehold;
use App\Models\User;
use App\Models\Community;
use App\Models\Donor;
use App\Models\DisplacedHousehold;
use App\Models\EnergySystem;
use App\Models\EnergySystemType;
use App\Models\MeterCase;
use App\Models\Household;
use App\Models\ServiceType;
use App\Models\PublicStructure;
use App\Models\Region;
use App\Models\Incident;
use App\Models\IncidentEquipment;
use App\Models\InternetUser;
use App\Models\WaterSystem;
use App\Models\InternetSystem;
use App\Models\InternetSystemCommunity;
use App\Models\Router;
use App\Models\Switche;
use App\Models\InternetPtp;
use App\Models\InternetUisp;
use App\Models\InternetController;
use App\Models\InternetAp;

use App\Models\MgIncident;
use App\Models\IncidentStatusMgSystem;
use App\Models\MgIncidentEquipment;
use App\Models\MgAffectedHousehold;
use App\Models\MgIncidentPhoto;

use App\Models\FbsUserIncident;
use App\Models\FbsIncidentEquipment;
use App\Models\FbsIncidentStatus;
use App\Models\FbsIncidentPhoto;
use App\Models\IncidentStatusSmallInfrastructure;

use App\Models\H2oSystemIncident;
use App\Models\WaterIncidentEquipment;
use App\Models\H2oIncidentStatus;
use App\Models\H2oIncidentPhoto;
use App\Models\IncidentStatus;

use App\Models\InternetNetworkIncident;
use App\Models\InternetNetworkAffectedArea;
use App\Models\InternetNetworkAffectedHousehold;
use App\Models\InternetNetworkIncidentEquipment;
use App\Models\InternetNetworkIncidentPhoto;
use App\Models\InternetIncidentStatus;


use App\Models\CameraIncident;
use App\Models\CameraIncidentEquipment;
use App\Models\CameraIncidentPhoto;

use App\Models\AllMaintenanceTicket;
use App\Models\AllMaintenanceTicketAction;

use App\Exports\Incidents\MainIncidentSheet;
use App\Exports\Incidents\AllAggregatedIncidents;
use App\Helpers\SequenceHelper;
use Carbon\Carbon;
use Image;
use DataTables;
use Excel;

class AllIncidentController extends Controller
{

    public function getTickets()
    {
        // Fetch tickets from the API
        $data = Http::get('https://cometme.org/api/tickets');
        $ticketsData = json_decode($data, true);
        $tickets = $ticketsData['tickets']; 

        // Loop through each ticket
        foreach ($tickets as $ticket) { 

            //This code is for incidents tickets
            if($ticket['is_incident'] === 1) $this->handleIncidentStatuses($ticket);
        }
    }

    private function checkResolutionStatus($resolutionId)
    {
        $issueTypes = [
            'energy' => ['issues' => 'energy_issues', 'actions' => 'energy_actions', 'column' => 'energy_action_id'],
            'refrigerator' => ['issues' => 'refrigerator_issues', 'actions' => 'refrigerator_actions', 'column' => 'refrigerator_action_id'],
            'water' => ['issues' => 'water_issues', 'actions' => 'water_actions', 'column' => 'water_action_id'],
            'internet' => ['issues' => 'internet_issues', 'actions' => 'internet_actions', 'column' => 'internet_action_id'],
        ];

        foreach ($issueTypes as $type) {

            $result = DB::table('all_maintenance_ticket_actions')
                ->leftJoin($type['issues'], "{$type['issues']}.comet_id", 'all_maintenance_ticket_actions.action_id')
                ->leftJoin($type['actions'], "{$type['issues']}.{$type['column']}", "{$type['actions']}.id")
                ->leftJoin('action_categories', 'action_categories.id', "{$type['actions']}.action_category_id")
                ->where('all_maintenance_ticket_actions.action_id', $resolutionId)
                ->select("{$type['actions']}.english_name as action_name")
                ->first();

            if ($result && isset($result->action_name)) {

                return $this->getStatusFromActionName($result->action_name);
            }
        }

        return 'unknown';
    }


    private function getStatusFromActionName($actionName)
    {
        $name = strtolower(trim(preg_replace('/\s+/', ' ', $actionName)));

        if (str_contains($name, 'replace') || str_contains($name, 'replacement') || str_contains($name, 'add')
                || str_contains($name, 'install water tap')) {

            return 'Replaced'; 
        }
        
        if (str_contains($name, 'repair') || str_contains($name, 'reconnect') || str_contains($name, 'fix') ||
            str_contains($name, 'system reinstallation') || str_contains($name, 'extending the line') ||
            str_contains($name, 'erouting the line') || str_contains($name, 'connect the line')) {

            return 'Repaired';
        } 
        
        if (str_contains($name, 'disconnect')) {

            return 'Safety Intervention';
        } 
        
        if (str_contains($name, 'move') || str_contains($name, 'nvr Installation')) {

            return 'Relocated';
        } 
        
        $notRepairedKeywords = [
            'update',
            'explanation',
            'providing', 
        ];

        foreach ($notRepairedKeywords as $word) {
            if (str_contains($name, $word)) {
                return 'Not repaired or replaced';
            }
        }

        return 'unchanged';
    }

    // Main function to handle incident statuses
    // The ticket's actions are read in order and the last one that maps to a status wins.
    // The status is saved once, and only when it differs: saving after every action flipped
    // it back and forth (Repaired -> Replaced -> Repaired) and logged each flip.
    private function handleIncidentStatuses($ticket)
    {
        if (empty($ticket['resolution']) || empty($ticket["ticket_comet_id"])) {
            return;
        }

        $incidentRecord = AllIncident::where("is_archived", 0)
            ->where("comet_id", $ticket["ticket_comet_id"])
            ->first();
        if (!$incidentRecord) {
            return;
        }

        // Unknown incidents use the statuses of incident 2.
        $targetIncidentId = in_array($incidentRecord->incident_id, [1, 2, 3, 5]) ? $incidentRecord->incident_id : 2;

        $finalStatusId = null;
        $hasKnownAction = false;
        foreach (array_unique($ticket['resolution']) as $actionId) {
            $status = $this->checkResolutionStatus($actionId);
            if ($status === 'unknown') {
                continue;
            }
            $hasKnownAction = true;

            $newStatus = AllIncidentStatus::where("incident_id", $targetIncidentId)
                ->where("status", $status)
                ->first();
            if ($newStatus) {
                $finalStatusId = $newStatus->id;
            }
        }

        if (!$hasKnownAction) {
            return;
        }

        $incidentOccurredStatus = AllIncidentOccurredStatus::where("all_incident_id", $incidentRecord->id)->first();
        if ($incidentOccurredStatus && $finalStatusId !== null
                && (int) $incidentOccurredStatus->all_incident_status_id !== (int) $finalStatusId) {
            $incidentOccurredStatus->all_incident_status_id = $finalStatusId;
            $incidentOccurredStatus->save();
        }

        // Update response time if provided (saved only when it changes)
        if (!empty($ticket['response_time'])) {
            $responseTime = Carbon::parse($ticket['response_time'])->toDateString();
            if ((string) $incidentRecord->response_date !== $responseTime) {
                $incidentRecord->response_date = $responseTime;
                $incidentRecord->save();
            }
        }
    }

    // This method for generating the action buttons
    private function generateActionButtons($row)
    {
        $viewButton = "<a type='button' class='viewAllIncident' data-id='".$row->id."' ><i class='fa-solid fa-eye text-info'></i></a>";
        $updateButton = "<a type='button' class='updateAllIncident' data-id='".$row->id."' ><i class='fa-solid fa-pen-to-square text-success'></i></a>";
        $deleteButton = "<a type='button' class='deleteAllIncident' data-id='".$row->id."'><i class='fa-solid fa-trash text-danger'></i></a>";

        if (Auth::guard('user')->user()->user_type_id == 1 || 
            Auth::guard('user')->user()->user_type_id == 2 || 
            Auth::guard('user')->user()->role_id == 21) 
        {

            return $viewButton . " " . $updateButton . " " . $deleteButton;
        } else {
            
            return $viewButton;
        }
    }


    // This function is to delete the new or in-progress statuses if they have other status 
    private function deleteNewInProgressTickets() {

        $statusIds  = DB::table('all_incident_statuses')
            ->whereIn('status', ['New', 'In Progress'])
            ->pluck('id');

        $incidentIds = DB::table('all_incident_occurred_statuses')
            ->select('all_incident_id', 'all_incident_occurred_statuses.id as all_incident_occurred_status')
            ->groupBy('all_incident_id')
            ->havingRaw(
                'SUM(all_incident_status_id IN (' . $statusIds->implode(',') . ')) > 0'
            )
            ->havingRaw(
                'SUM(all_incident_status_id NOT IN (' . $statusIds->implode(',') . ')) > 0'
            )
            ->get();

        foreach($incidentIds as $incidentId) {

            $allIncidentOccurredStatus = AllIncidentOccurredStatus::findOrFail($incidentId->all_incident_occurred_status);

            if($allIncidentOccurredStatus)  $allIncidentOccurredStatus->delete();
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    { 
        $serviceFilter = $request->input('service_filter');
        $communityFilter = $request->input('community_filter');
        $incidentTypeFilter = $request->input('incident_filter');
        $dateFilter = $request->input('date_filter');
        $dateFilterTo = $request->input('date_to_filter');

        $duplicates = DB::table('all_incident_occurred_statuses')
            ->select(DB::raw('MIN(id) as keep_id, all_incident_id, all_incident_status_id'))
            ->groupBy('all_incident_id', 'all_incident_status_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        // Step 2: Delete duplicates except the one to keep
        foreach ($duplicates as $dup) {
            DB::table('all_incident_occurred_statuses')
                ->where('all_incident_id', $dup->all_incident_id)
                ->where('all_incident_status_id', $dup->all_incident_status_id)
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }

        if (Auth::guard('user')->user() != null) {

            // Syncing statuses from the tickets API is automatic work, not an edit by whoever
            // opened the page: it is logged as a System activity.
            EnergyActivityContext::run('automatic', function () {
                $this->getTickets();
                $this->deleteNewInProgressTickets();
            });

            if ($request->ajax()) {   

                $query = DB::table('all_incidents')
                    ->join('communities', 'all_incidents.community_id', 'communities.id')
                    ->join('service_types', 'all_incidents.service_type_id', 'service_types.id')
                    ->join('incidents', 'all_incidents.incident_id', 'incidents.id')
                    ->leftJoin('all_incident_occurred_statuses', 'all_incidents.id', 'all_incident_occurred_statuses.all_incident_id')
                    ->leftJoin('all_incident_statuses', 'all_incident_statuses.id', 'all_incident_occurred_statuses.all_incident_status_id')

                    ->leftJoin('all_energy_incidents', 'all_energy_incidents.all_incident_id', 'all_incidents.id')
                    ->leftJoin('all_energy_meters', 'all_energy_incidents.all_energy_meter_id', 'all_energy_meters.id')
                    ->leftJoin('households as energy_users', 'energy_users.id', 'all_energy_meters.household_id')
                    ->leftJoin('public_structures as energy_publics', 'energy_publics.id', 'all_energy_meters.public_structure_id')
                    ->leftJoin('energy_systems', 'energy_systems.id', 'all_energy_incidents.energy_system_id')

                    ->leftJoin('all_water_incidents', 'all_water_incidents.all_incident_id', 'all_incidents.id')
                    ->leftJoin('all_water_holders', 'all_water_incidents.all_water_holder_id', 'all_water_holders.id')
                    ->leftJoin('households as water_users', 'water_users.id', 'all_water_holders.household_id')
                    ->leftJoin('public_structures as water_publics', 'water_publics.id', 'all_water_holders.public_structure_id')
                    ->leftJoin('water_systems', 'water_systems.id', 'all_water_incidents.water_system_id')

                    ->leftJoin('all_internet_incidents', 'all_internet_incidents.all_incident_id', 'all_incidents.id')
                    ->leftJoin('internet_users', 'all_internet_incidents.internet_user_id', 'internet_users.id')
                    ->leftJoin('households as internet_holders', 'internet_holders.id', 'internet_users.household_id')
                    ->leftJoin('public_structures as internet_publics', 'internet_publics.id', 'internet_users.public_structure_id')
                    ->leftJoin('internet_system_communities', 'internet_system_communities.community_id', 'all_incidents.community_id')
                    ->leftJoin('internet_systems', 'internet_systems.id', 'internet_system_communities.internet_system_id')

                    ->leftJoin('all_camera_incidents', 'all_incidents.id', 'all_camera_incidents.all_incident_id')
                    ->leftJoin('internet_system_communities as internet_system_cameras', 'internet_system_cameras.id', 'all_camera_incidents.internet_system_community_id')
                    ->leftJoin('internet_systems as camerass', 'camerass.id', 'internet_system_cameras.internet_system_id')
                    ->leftJoin('communities as cameras_communities', 'cameras_communities.id', 'all_camera_incidents.community_id')
                    ->leftJoin('all_agriculture_incidents', 'all_agriculture_incidents.all_incident_id', 'all_incidents.id')
                    ->leftJoin('agriculture_holders', 'agriculture_holders.id', 'all_agriculture_incidents.agriculture_holder_id')
                    ->leftJoin('households as agriculture_users', 'agriculture_users.id', 'agriculture_holders.household_id')
                    ->leftJoin('agriculture_systems', 'agriculture_systems.id', 'all_agriculture_incidents.agriculture_system_id')

                    ->where('all_incidents.is_archived', 0);
     
                $query->when($serviceFilter, fn($q) => $q->where('service_types.id', $serviceFilter))
                    ->when($communityFilter, fn($q) => $q->where('communities.id', $communityFilter))
                    ->when($incidentTypeFilter, fn($q) => $q->where('incidents.id', $incidentTypeFilter))
                    ->when($dateFilter, fn($q) => $q->where('all_incidents.date', '>=', $dateFilter))
                    ->when($dateFilterTo, fn($q) => $q->where('all_incidents.date', '<=', $dateFilterTo));

                $search = $request->input('search.value'); // Get the search value

                if (!empty($search)) {
                    $query->where(function ($w) use ($search) {
                        // Apply the search to multiple columns
                        $w->orWhere('communities.english_name', 'LIKE', "%$search%")
                        ->orWhere('communities.arabic_name', 'LIKE', "%$search%")
                        ->orWhere('incidents.english_name', 'LIKE', "%$search%")
                        ->orWhere('incidents.arabic_name', 'LIKE', "%$search%")
                        ->orWhere('service_types.service_name', 'LIKE', "%$search%")
                        ->orWhere('all_incidents.date', 'LIKE', "%$search%")
                        ->orWhere('all_incidents.year', 'LIKE', "%$search%")
                        ->orWhere('all_incident_statuses.status', 'LIKE', "%$search%")
                        ->orWhere('all_incidents.comet_id', 'LIKE', "%$search%")
                        ->orWhere(DB::raw("COALESCE(
                            energy_users.english_name,
                            energy_publics.english_name,
                            water_users.english_name,
                            water_publics.english_name,
                            internet_holders.english_name,
                            internet_publics.english_name,
                            energy_systems.name,
                            water_systems.name,
                            internet_systems.system_name,
                            cameras_communities.english_name,
                            camerass.system_name,
                            agriculture_users.english_name,
                            agriculture_systems.name
                        )"), 'LIKE', "%$search%");
                    });
                } 

                $totalRecords = DB::table('all_incidents')
                    ->where('is_archived', 0)
                    ->distinct()
                    ->count('id');

                $filteredRecords = (clone $query)
                    ->distinct()
                    ->count('all_incidents.id');


                $data = (clone $query)->select(
                    DB::raw(
                        "COALESCE(
                            energy_users.english_name,
                            energy_publics.english_name,
                            water_users.english_name,
                            water_publics.english_name,
                            internet_holders.english_name,
                            internet_publics.english_name,
                            energy_systems.name,
                            water_systems.name,
                            CASE 
                                WHEN all_incidents.service_type_id = 3 THEN internet_systems.system_name
                                WHEN all_incidents.service_type_id = 4 THEN camerass.system_name
                            END,
                            cameras_communities.english_name,
                            agriculture_users.english_name,
                            agriculture_systems.name
                        ) AS holder"),
                    DB::raw("GROUP_CONCAT(DISTINCT COALESCE(all_incident_statuses.status) 
                        SEPARATOR ', ') as incident_statuses"),
                    'all_incidents.date', 'all_incidents.year',
                    'all_incidents.id as id', 'all_incidents.created_at as created_at', 
                    'all_incidents.updated_at as updated_at', 
                    'communities.english_name as community_name',
                    'service_types.service_name as service',
                    'incidents.english_name as incident',
                    'all_incidents.comet_id',
                    DB::raw("'action' AS action")
                )
                    ->groupBy([
                        'all_incidents.id'
                    ])

                    ->orderBy('all_incidents.date', 'desc')
                    ->skip($request->start)
                    ->take($request->length)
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

            $communities = cache()->remember('communities', 60, function () {
                return Community::where('is_archived', 0)->orderBy('english_name', 'ASC')->get();
            });

            $regions = cache()->remember('regions', 60, function () {
                return Region::where('is_archived', 0)->orderBy('english_name', 'ASC')->get(); 
            });

            $serviceTypes = cache()->remember('service_types', 60, function () {
                return ServiceType::where('is_archived', 0)->get();
            });

            $incidents = cache()->remember('incidents', 60, function () {
                return Incident::where('is_archived', 0)->get();
            });


            return view('incidents.all.index', compact('communities', 'regions', 'serviceTypes', 'incidents'));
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

        $energySystems = EnergySystem::where('energy_system_type_id',1)
            ->where('is_archived', 0)
            ->get();

        $incidents = Incident::where('is_archived', 0)->get();

        $energyEquipments = IncidentEquipment::where('is_archived', 0)
            ->where("incident_equipment_type_id", 2)
            ->orWhere("incident_equipment_type_id", 3)
            ->orderBy('name', 'ASC')
            ->get(); 

        $waterEquipments = IncidentEquipment::where('is_archived', 0)
            ->where("incident_equipment_type_id", 1)
            ->orderBy('name', 'ASC')
            ->get();

        $internetEquipments = IncidentEquipment::where('is_archived', 0)
            ->where("incident_equipment_type_id", 4)
            ->orderBy('name', 'ASC')
            ->get(); 

        $cameraEquipments = IncidentEquipment::where('is_archived', 0)
            ->where("incident_equipment_type_id", 5)
            ->orderBy('name', 'ASC')
            ->get();

        $households = DB::table('all_energy_meters')
            ->join("households", "all_energy_meters.household_id", "households.id")
            ->select("households.id", "households.english_name")
            ->get();

        $waterUsers = DB::table('all_water_holders')
            ->join('households', 'all_water_holders.household_id', '=', 'households.id')
            ->where('all_water_holders.is_archived', 0)
            ->orderBy('households.english_name', 'ASC')
            ->select('households.english_name', 'all_water_holders.id')
            ->get();

        $incidentStatuses = AllIncidentStatus::get();

        $serviceTypes = ServiceType::get();

        $impactTypes = AllIncidentImpactType::get();

        return view('incidents.all.create', compact('communities', 'energySystems', 'incidents', 
            'energyEquipments', 'waterEquipments', 'internetEquipments', 'cameraEquipments',
            'households', 'waterUsers', 'incidentStatuses', 'serviceTypes', 'impactTypes'));
    }

    // This function is to store the common fields in AllIncident Model
    private function createBaseIncident(Request $request, int $serviceTypeId, string $notesField, string $prefix): int
    {
        $allIncident = new AllIncident();
        $allIncident->service_type_id = $serviceTypeId;
        $allIncident->community_id = $request->community_id;
        $allIncident->incident_id = $request->incident_id;
        $allIncident->all_incident_impact_type_id = $request->all_incident_impact_type_id;
        $allIncident->date = $request->date;
        $year = explode('-', $request->date);
        $allIncident->year = $year[0];
        $allIncident->response_date = $request->input("{$prefix}_response_date");
        $allIncident->notes = $request->{$notesField};

        if ($request->incident_id === 4) {

            $allIncident->order_date = $request->input("{$prefix}_order_date");
            $allIncident->geolocation_lat = $request->input("{$prefix}_geolocation_lat");
            $allIncident->geolocation_long = $request->input("{$prefix}_geolocation_long");
            $allIncident->hearing_date = $request->input("{$prefix}_hearing_date");
            $allIncident->structure_description = $request->input("{$prefix}_structure_description");
            $allIncident->building_permit_request_number = $request->input("{$prefix}_building_permit_request_number");
            $allIncident->building_permit_request_submission_date = $request->input("{$prefix}_building_permit_request_submission_date");
            $allIncident->illegal_construction_case_number = $request->input("{$prefix}_illegal_construction_case_number");
            $allIncident->district_court_case_number = $request->input("{$prefix}_district_court_case_number");
            $allIncident->supreme_court_case_number = $request->input("{$prefix}_supreme_court_case_number");
            $allIncident->case_chronology = $request->input("{$prefix}_case_chronology");
        }

        $allIncident->save();

        return $allIncident->id;
    }

    // This function for saving the statues
    private function attachIncidentStatuses(array $statusIds, int $incidentId): void
    {
        foreach ($statusIds as $statusId) {

            $incidentStatus = new AllIncidentOccurredStatus();
            $incidentStatus->all_incident_status_id = $statusId;
            $incidentStatus->all_incident_id = $incidentId;
            $incidentStatus->save();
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
        //dd($request->all()); 

        if($request->service_type_ids) {

            foreach ($request->service_type_ids as $serviceTypeId) {
 
                if($serviceTypeId == 1) {

                    $allIncidentId = $this->createBaseIncident($request, 1, 'energy_notes', 'energy');

                    $this->attachIncidentStatuses($request->energy_incident_status_ids ?? [], $allIncidentId);
 
                    // Energy Incidents
                    $newAllEnergyIncident = new AllEnergyIncident();
                    $newAllEnergyIncident->all_incident_id = $allIncidentId;
                    $meterCase = MeterCase::where('meter_case_name_english', "%Incident%")->first();

                    if($request->energy_system_holder == "user") {

                        $allEnergyMeter = AllEnergyMeter::where("is_archived", 0)
                            ->where("household_id", $request->energy_holder_system)
                            ->first();

                        if($allEnergyMeter) {

                            $newAllEnergyIncident->all_energy_meter_id = $allEnergyMeter->id;
                            if($meterCase) $allEnergyMeter->meter_case_id = $meterCase->id;
                            $allEnergyMeter->save();
                        }
                    } else if ($request->energy_system_holder == "public") {

                        $allEnergyMeter = AllEnergyMeter::where("is_archived", 0)
                            ->where("public_structure_id", $request->energy_holder_system)
                            ->first();

                        if($allEnergyMeter) {

                            $newAllEnergyIncident->all_energy_meter_id = $allEnergyMeter->id;
                            $allEnergyMeter->meter_case_id = $meterCase->id;
                            $allEnergyMeter->save();
                        }
                    } else if ($request->energy_system_holder == "system") {

                        $energySystem = EnergySystem::findOrFail($request->energy_holder_system);

                        if($energySystem) $newAllEnergyIncident->energy_system_id = $energySystem->id;
                    }
                    
                    $newAllEnergyIncident->save();

                    if($request->energy_system_holder == "system") {

                        if ($request->energy_equipment && $request->equipment_type) {

                            $equipmentIds = array_values($request->energy_equipment);
                            $equipmentTypes = array_values($request->equipment_type);
    
                            for ($eq = 0; $eq < count($equipmentIds); $eq++) {
                        
                                $equipmentId = $equipmentIds[$eq];
                                $equipmentType = $equipmentTypes[$eq];
                        
                                $energyEquipment = new AllEnergyIncidentSystemDamagedEquipment();
                                $energyEquipment->all_energy_incident_id = $newAllEnergyIncident->id;
                                $energyEquipment->count = $request->input("addMoreInputFieldsEnergyUnit.$eq.subject");
                                $energyEquipment->cost = $request->input("addMoreInputFieldsEnergyCost.$eq.subject");
                        
                                // Set the correct foreign key based on the equipment type
                                switch ($equipmentType) {
                                    case "EnergyBattery":
                                        $energyEquipment->energy_system_battery_id = $equipmentId;
                                        break;
                        
                                    case "EnergyBatteryMount":
                                        $energyEquipment->energy_system_battery_mount_id = $equipmentId;
                                        break;
                        
                                    case "EnergyBatteryStatusProcessor":
                                        $energyEquipment->energy_system_battery_status_processor_id = $equipmentId;
                                        break;
                        
                                    case "EnergyBatteryTemperatureSensor":
                                        $energyEquipment->energy_system_battery_temperature_sensor_id = $equipmentId;
                                        break;
                        
                                    case "EnergyChargeController":
                                        $energyEquipment->energy_system_charge_controller_id = $equipmentId;
                                        break;
                        
                                    case "EnergyGenerator":
                                        $energyEquipment->energy_system_generator_id = $equipmentId;
                                        break;
                        
                                    case "EnergyInverter":
                                        $energyEquipment->energy_system_inverter_id = $equipmentId;
                                        break;
                        
                                    case "EnergyLoadRelay":
                                        $energyEquipment->energy_system_load_relay_id = $equipmentId;
                                        break;
                    
                                    case "EnergyMcbChargeController":
                                        $energyEquipment->energy_system_mcb_charge_controller_id = $equipmentId;
                                        break;
                    
                                    case "EnergyMcbInverter":
                                        $energyEquipment->energy_system_mcb_inverter_id = $equipmentId;
                                        break;
            
                                    case "EnergyMcbPv":
                                        $energyEquipment->energy_system_mcb_pv_id = $equipmentId;
                                        break;
    
                                    case "EnergyMonitoring":
                                        $energyEquipment->energy_system_monitoring_id = $equipmentId;
                                        break;
    
                                    case "EnergyPv":
                                        $energyEquipment->energy_system_pv_id = $equipmentId;
                                        break;
                                
                                    case "EnergyPvMount":
                                        $energyEquipment->energy_system_pv_mount_id = $equipmentId;
                                        break;
                                            
                                    case "EnergyRelayDriver":
                                        $energyEquipment->energy_system_relay_driver_id = $equipmentId;
                                        break;
                                        
                                    case "EnergyRemoteControlCenter":
                                        $energyEquipment->energy_system_remote_control_center_id = $equipmentId;
                                        break;
                                        
                                    case "EnergyWindTurbine":
                                        $energyEquipment->energy_system_wind_turbine_id = $equipmentId;
                                        break;    
                                    
                                    case "EnergyAirConditioner":
                                        $energyEquipment->energy_system_air_conditioner_id = $equipmentId;
                                        break;  
                                        
                                    default:
                                        break;
                                }
                        
                                $energyEquipment->save();
                            }
                        }

                        if($request->affected_households) { 

                            for($eah=0; $eah < count($request->affected_households); $eah++) {
                
                                $energyAffectedHousehold = new AllEnergyIncidentAffectedHousehold();
                                $energyAffectedHousehold->household_id = $request->affected_households[$eah];
                                $energyAffectedHousehold->all_energy_incident_id = $newAllEnergyIncident->id;
                                $energyAffectedHousehold->save();
                
                                $energyUser = AllEnergyMeter::where("is_archived", 0)
                                    ->where("household_id", $request->affected_households[$eah])
                                    ->first();
                
                                if($energyUser) {
                
                                    $energyUser->meter_case_id = 20;
                                    $energyUser->save();
                                }
                            }
                        }
                    } else {

                        if ($request->energy_equipment) {

                            $equipmentIds = array_values($request->energy_equipment);
                            $units = array_values($request->addMoreInputFieldsEnergyUnit);
                            $costs = array_values($request->addMoreInputFieldsEnergyCost);
    
                            for ($eq = 0; $eq  < count($equipmentIds); $eq++) {
    
                                $energyEquipment = new AllEnergyIncidentDamagedEquipment();
                                $energyEquipment->incident_equipment_id = $request->energy_equipment[$eq];
                                $energyEquipment->all_energy_incident_id = $newAllEnergyIncident->id;
                        
                                $energyEquipment->count = $units[$eq]['subject'];
                                $energyEquipment->cost = $costs[$eq]['subject'];
                        
                                $energyEquipment->save();
                            }
                        }
                    }
            
                    if ($request->file('energy_photos')) {
            
                        foreach($request->energy_photos as $photo) {
            
                            $original_name = $photo->getClientOriginalName();
                            $extra_name  = uniqid().'_'.time().'_'.uniqid().'.'.$photo->extension();
                            $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                            if($request->energy_system_holder == "system") $destinationPath = public_path().'/incidents/mg/' ;
                            else $destinationPath = public_path().'/incidents/energy/' ;
                            $photo->move($destinationPath, $extra_name);
                
                            $energyIncidentPhoto = new AllEnergyIncidentPhoto();
                            $energyIncidentPhoto->slug = $extra_name;
                            $energyIncidentPhoto->all_energy_incident_id = $newAllEnergyIncident->id;
                            $energyIncidentPhoto->save();
                        }
                    }
                } else if($serviceTypeId == 2) {

                    // Water Incidents
                    $allIncidentId = $this->createBaseIncident($request, 2, 'water_notes', 'water');

                    $this->attachIncidentStatuses($request->water_incident_status_ids ?? [], $allIncidentId);

                    // Water Incidents
                    $newAllWaterIncident = new AllWaterIncident();
                    $newAllWaterIncident->all_incident_id = $allIncidentId;

                    if($request->water_system_holder == "user") {

                        $allWaterHolder = AllWaterHolder::where("is_archived", 0)
                            ->where("household_id", $request->water_holder_system)
                            ->first();

                        if($allWaterHolder) $newAllWaterIncident->all_water_holder_id = $allWaterHolder->id;
                    } else if ($request->water_system_holder == "public") {

                        $allWaterHolder = AllWaterHolder::where("is_archived", 0)
                            ->where("public_structure_id", $request->water_holder_system)
                            ->first();

                        if($allWaterHolder) $newAllWaterIncident->all_water_holder_id = $allWaterHolder->id;
                    } else if ($request->water_system_holder == "system") {

                        $waterSystem = WaterSystem::findOrFail($request->water_holder_system);

                        if($waterSystem) $newAllWaterIncident->water_system_id = $waterSystem->id;
                    }
                    
                    $newAllWaterIncident->save();

                    if($request->water_system_holder == "system") {

                        if ($request->water_equipment && $request->equipment_type) {

                            $equipmentIds = array_values($request->water_equipment);
                            $equipmentTypes = array_values($request->equipment_type);
    
                            for ($eq = 0; $eq < count($equipmentIds); $eq++) {
                        
                                $equipmentId = $equipmentIds[$eq];
                                $equipmentType = $equipmentTypes[$eq];
                        
                                $waterEquipment = new AllWaterIncidentSystemDamagedEquipment();
                                $waterEquipment->all_water_incident_id = $newAllWaterIncident->id;
                                $waterEquipment->count = $request->input("addMoreInputFieldsWaterUnit.$eq.subject");
                                $waterEquipment->cost = $request->input("addMoreInputFieldsWaterCost.$eq.subject");
                        
                                // Set the correct foreign key based on the equipment type
                                switch ($equipmentType) {
                                    case "WaterTank":
                                        $waterEquipment->water_system_tank_id = $equipmentId;
                                        break;
                        
                                    case "WaterPipe":
                                        $waterEquipment->water_system_pipe_id = $equipmentId;
                                        break;
                        
                                    case "WaterPump":
                                        $waterEquipment->water_system_pump_id = $equipmentId;
                                        break;
                        
                                    case "WaterFilter":
                                        $waterEquipment->water_system_filter_id = $equipmentId;
                                        break;
                        
                                    case "WaterConnector":
                                        $waterEquipment->water_system_connector_id = $equipmentId;
                                        break;
                        
                                    case "WaterValve":
                                        $waterEquipment->water_system_valve_id = $equipmentId;
                                        break;
                        
                                    case "WaterTap":
                                        $waterEquipment->water_system_tap_id = $equipmentId;
                                        break;
                                        
                                    default:
                                        break;
                                }
                        
                                $waterEquipment->save();
                            }
                        }

                        if($request->water_affected_households) { 

                            for($wah=0; $wah < count($request->water_affected_households); $wah++) {
                
                                $waterAffectedHousehold = new AllWaterIncidentAffectedHousehold();
                                $waterAffectedHousehold->household_id = $request->water_affected_households[$wah];
                                $waterAffectedHousehold->all_water_incident_id = $newAllWaterIncident->id;
                                $waterAffectedHousehold->save();
                            }
                        }
                    } else {

                        if ($request->water_equipment) {

                            $equipmentIds = array_values($request->water_equipment);
                            $units = array_values($request->addMoreInputFieldsWaterUnit);
                            $costs = array_values($request->addMoreInputFieldsWaterCost);
    
                            for ($eq = 0; $eq  < count($equipmentIds); $eq++) {
    
                                $waterEquipment = new AllWaterIncidentDamagedEquipment();
                                $waterEquipment->incident_equipment_id = $request->water_equipment[$eq];
                                $waterEquipment->all_water_incident_id = $newAllWaterIncident->id;
                        
                                $waterEquipment->count = $units[$eq]['subject'];
                                $waterEquipment->cost = $costs[$eq]['subject'];
                        
                                $waterEquipment->save();
                            }
                        }
                    }
            
                    if ($request->file('water_photos')) {
            
                        foreach($request->water_photos as $photo) {
            
                            $original_name = $photo->getClientOriginalName();
                            $extra_name  = uniqid().'_'.time().'_'.uniqid().'.'.$photo->extension();
                            $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                            $destinationPath = public_path().'/incidents/water/' ;
                            $photo->move($destinationPath, $extra_name);
                
                            $waterIncidentPhoto = new AllWaterIncidentPhoto();
                            $waterIncidentPhoto->slug = $extra_name;
                            $waterIncidentPhoto->all_water_incident_id = $newAllWaterIncident->id;
                            $waterIncidentPhoto->save();
                        }
                    }
                } else if($serviceTypeId == 3) {

                    // Internet Incidents
                    $allIncidentId = $this->createBaseIncident($request, 3, 'internet_notes', 'internet');

                    $this->attachIncidentStatuses($request->internet_incident_status_ids ?? [], $allIncidentId);

                    // Internet Incidents
                    $newAllInternetIncident = new AllInternetIncident();
                    $newAllInternetIncident->all_incident_id = $allIncidentId;

                    if($request->internet_system_holder == "user") {

                        $internetUser = InternetUser::where("is_archived", 0)
                            ->where("household_id", $request->internet_holder_system)
                            ->first();

                        if($internetUser) $newAllInternetIncident->internet_user_id = $internetUser->id;
                    } else if ($request->internet_system_holder == "public") {

                        $internetUser = InternetUser::where("is_archived", 0) 
                            ->where("public_structure_id", $request->internet_holder_system)
                            ->first();

                        if($internetUser) $newAllInternetIncident->internet_user_id = $internetUser->id;
                    } else if ($request->internet_system_holder == "system") {

                        $newAllInternetIncident->community_id = $request->community_id;
                    }
                    
                    $newAllInternetIncident->save();

                    if($request->internet_system_holder == "system") {

                        if ($request->internet_equipment && $request->equipment_type) {

                            $equipmentIds = array_values($request->internet_equipment);
                            $equipmentTypes = array_values($request->equipment_type);
                            $equipmentCabinetFlags = array_values($request->equipment_is_cabinet);
    
                           // dd($equipmentCabinetFlags);
                            for ($eq = 0; $eq < count($equipmentIds); $eq++) {
                        
                                $equipmentId = $equipmentIds[$eq];
                                $equipmentType = $equipmentTypes[$eq];
                                $isCabinet = $equipmentCabinetFlags[$eq];
                        
                                $internetEquipment = new AllInternetIncidentSystemDamagedEquipment();
                                $internetEquipment->all_internet_incident_id = $newAllInternetIncident->id;
                                $internetEquipment->count = $request->input("addMoreInputFieldsInternetUnit.$eq.subject");
                                $internetEquipment->cost = $request->input("addMoreInputFieldsInternetCost.$eq.subject");
                        
                                // Set the correct foreign key based on the equipment type
                                if ($isCabinet) {

                                    $internetEquipment->network_cabinet_component_id = $equipmentId;
                                } else {

                                    switch ($equipmentType) {

                                        case "Router":
                                            $internetEquipment->router_internet_system_id = $equipmentId;
                                            break;
                            
                                        case "Switche":
                                            $internetEquipment->switch_internet_system_id = $equipmentId;
                                            break;
                            
                                        case "InternetController":
                                            $internetEquipment->controller_internet_system_id = $equipmentId;
                                            break;
                            
                                        case "InternetPtp":
                                            $internetEquipment->ptp_internet_system_id = $equipmentId;
                                            break;
                            
                                        case "InternetAp":
                                            $internetEquipment->ap_internet_system_id = $equipmentId;
                                            break;
                            
                                        case "InternetApLite":
                                            $internetEquipment->ap_lite_internet_system_id = $equipmentId;
                                            break;
                            
                                        case "InternetUisp":
                                            $internetEquipment->uisp_internet_system_id = $equipmentId;
                                            break;
                            
                                        case "InternetConnector":
                                            $internetEquipment->connector_internet_system_id = $equipmentId;
                                            break;
                            
                                        case "InternetElectrician":
                                            $internetEquipment->electrician_internet_system_id = $equipmentId;
                                            break;
                                            
                                        default:
                                            break;
                                    }
                                }
                                $internetEquipment->save();
                            }
                        }

                        if($request->internet_affected_households) { 

                            for($inah=0; $inah < count($request->internet_affected_households); $inah++) {
                
                                $internetAffectedHousehold = new AllInternetIncidentAffectedHousehold();
                                $internetAffectedHousehold->household_id = $request->internet_affected_households[$inah];
                                $internetAffectedHousehold->all_internet_incident_id = $newAllInternetIncident->id;
                                $internetAffectedHousehold->save();
                            }
                        }

                        if($request->internet_affected_areas) { 

                            for($inaa=0; $inaa < count($request->internet_affected_areas); $inaa++) {
                
                                $internetAffectedArea = new AllInternetIncidentAffectedArea();
                                $internetAffectedArea->affected_community_id = $request->internet_affected_areas[$inaa];
                                $internetAffectedArea->all_internet_incident_id = $newAllInternetIncident->id;
                                $internetAffectedArea->save();
                            }
                        }
                    } else {

                        if ($request->internet_equipment) {

                            $equipmentIds = array_values($request->internet_equipment);
                            $units = array_values($request->addMoreInputFieldsInternetUnit);
                            $costs = array_values($request->addMoreInputFieldsInternetCost);
    
                            for ($eq = 0; $eq  < count($equipmentIds); $eq++) {
    
                                $internetEquipment = new AllInternetIncidentDamagedEquipment();
                                $internetEquipment->incident_equipment_id = $request->internet_equipment[$eq];
                                $internetEquipment->all_internet_incident_id = $newAllInternetIncident->id;
                        
                                $internetEquipment->count = $units[$eq]['subject'];
                                $internetEquipment->cost = $costs[$eq]['subject'];
                        
                                $internetEquipment->save();
                            }
                        }
                    }
                    
            
                    if ($request->file('internet_photos')) {
            
                        foreach($request->internet_photos as $photo) {
            
                            $original_name = $photo->getClientOriginalName();
                            $extra_name  = uniqid().'_'.time().'_'.uniqid().'.'.$photo->extension();
                            $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                            $destinationPath = public_path().'/incidents/internet/' ;
                            $photo->move($destinationPath, $extra_name);
                
                            $internetIncidentPhoto = new AllInternetIncidentPhoto();
                            $internetIncidentPhoto->slug = $extra_name;
                            $internetIncidentPhoto->all_internet_incident_id = $newAllInternetIncident->id;
                            $internetIncidentPhoto->save();
                        }
                    }
                } else if($serviceTypeId == 4) {

                    // Camera Incidents
                    $allIncidentId = $this->createBaseIncident($request, 4, 'camera_notes', 'camera');

                    $this->attachIncidentStatuses($request->camera_incident_status_ids ?? [], $allIncidentId);
                    
                    // Camera Incidents
                    $newAllCameraIncident = new AllCameraIncident();
                    $newAllCameraIncident->all_incident_id = $allIncidentId;
                    $newAllCameraIncident->community_id = $request->community_id;
                    $newAllCameraIncident->save();

                    if ($request->camera_equipment) {

                        for ($cnq = 0; $cnq < count($request->camera_equipment); $cnq++) {

                            $cameraEquipment = new AllCameraIncidentDamagedEquipment();
                            $cameraEquipment->incident_equipment_id = $request->camera_equipment[$cnq];
                            $cameraEquipment->all_camera_incident_id = $newAllCameraIncident->id;
                    
                            $cameraEquipment->count = $request->input("addMoreInputFieldsCameraUnit.$cnq.subject");
                            $cameraEquipment->cost = $request->input("addMoreInputFieldsCameraCost.$cnq.subject");
                    
                            $cameraEquipment->save();
                        }
                    }
            
                    if ($request->file('camera_photos')) {
            
                        foreach($request->camera_photos as $photo) {
            
                            $original_name = $photo->getClientOriginalName();
                            $extra_name  = uniqid().'_'.time().'_'.uniqid().'.'.$photo->extension();
                            $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                            $destinationPath = public_path().'/incidents/camera/' ;
                            $photo->move($destinationPath, $extra_name);
                
                            $cameraIncidentPhoto = new AllCameraIncidentPhoto();
                            $cameraIncidentPhoto->slug = $extra_name;
                            $cameraIncidentPhoto->all_camera_incident_id = $newAllCameraIncident->id;
                            $cameraIncidentPhoto->save();
                        }
                    }
                } 
            }
        }
    
        return redirect('/all-incident')
            ->with('message', 'New Incident Added Successfully!');
    }

     /**
     * Show the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $allIncident = AllIncident::findOrFail($id);
        $allIncidentOccurredStatus = AllIncidentOccurredStatus::where("all_incident_id", $id)->get();

        $allEnergyIncident = null;
        $allWaterIncident = null;
        $allInternetIncident = null;
        $allCameraIncident = null;
        $allAgricultureIncident = null;
        $waterActions = null;
        $energyActions = null;
        $internetActions = null;
        $agricultureActions = null;
        $agricultureHolderName = null;
        $agricultureSystemName = null;
        $isAgriculture = ServiceType::where('id', $allIncident->service_type_id)
            ->where('service_name', 'like', '%agriculture%')->exists();

        if($allIncident->service_type_id === 1)  {

            $allEnergyIncident = AllEnergyIncident::where("all_incident_id", $id)->firstOrFail();

           //die($allEnergyIncident);
        } 
       
        else if($allIncident->service_type_id === 2) $allWaterIncident = AllWaterIncident::where("all_incident_id", $id)->first();

        else if($allIncident->service_type_id === 3) $allInternetIncident = AllInternetIncident::where("all_incident_id", $id)->first();

        else if($allIncident->service_type_id === 4)  $allCameraIncident = AllCameraIncident::where("all_incident_id", $id)->first();
        else if ($isAgriculture) {
            $allAgricultureIncident = AllAgricultureIncident::where('all_incident_id', $id)->first();
            if ($allAgricultureIncident?->agriculture_holder_id) {
                $agricultureHolderName = DB::table('agriculture_holders')
                    ->join('households', 'households.id', '=', 'agriculture_holders.household_id')
                    ->where('agriculture_holders.id', $allAgricultureIncident->agriculture_holder_id)
                    ->value('households.english_name');
            }
            if ($allAgricultureIncident?->agriculture_system_id) {
                $agricultureSystemName = DB::table('agriculture_systems')
                    ->where('id', $allAgricultureIncident->agriculture_system_id)->value('name');
            }
        }
                

        $allMaintenance = AllMaintenanceTicket::where("comet_id_from_uss", $allIncident->comet_id)->first();
        if($allMaintenance) {

            if($allMaintenance->service_type_id == 1) {

                $energyActions = DB::table('all_maintenance_ticket_actions')
                    ->join('all_maintenance_tickets', 'all_maintenance_tickets.id', 'all_maintenance_ticket_actions.all_maintenance_ticket_id')
                    ->leftJoin('energy_issues', 'energy_issues.comet_id', 'all_maintenance_ticket_actions.action_id')
                    ->leftJoin('energy_actions', 'energy_issues.energy_action_id', 'energy_actions.id')
                    ->leftJoin('action_categories as energy_categories', 'energy_categories.id', 'energy_actions.action_category_id')

                    ->leftJoin('refrigerator_issues', 'refrigerator_issues.comet_id', 'all_maintenance_ticket_actions.action_id')
                    ->leftJoin('refrigerator_actions', 'refrigerator_issues.refrigerator_action_id', 'refrigerator_actions.id')
                    ->leftJoin('action_categories as refrigerator_categories', 'refrigerator_categories.id', 'refrigerator_actions.action_category_id')

                    ->where('all_maintenance_tickets.id', $allMaintenance->id)
                    ->where('all_maintenance_ticket_actions.is_archived', 0)
                    ->select(
                        'all_maintenance_ticket_actions.id',
                        DB::raw('IFNULL(energy_issues.english_name, refrigerator_issues.english_name) 
                            as issue_english_name'),
                        DB::raw('IFNULL(energy_issues.arabic_name, refrigerator_issues.arabic_name) 
                            as issue_arabic_name'),
                        DB::raw('IFNULL(energy_actions.english_name, refrigerator_actions.english_name) 
                            as action_english_name'),
                        DB::raw('IFNULL(energy_actions.arabic_name, refrigerator_actions.arabic_name) 
                            as action_arabic_name'),
                        DB::raw('IFNULL(energy_categories.english_name, refrigerator_categories.english_name) 
                            as category_english_name'),
                        DB::raw('IFNULL(energy_categories.arabic_name, refrigerator_categories.arabic_name) 
                            as category_arabic_name')
                    )
                    ->get();
            } else if($allMaintenance->service_type_id == 2) {

                $waterActions =  DB::table('all_maintenance_ticket_actions')
                    ->join('all_maintenance_tickets', 'all_maintenance_tickets.id', 'all_maintenance_ticket_actions.all_maintenance_ticket_id')
                    ->leftJoin('water_issues', 'water_issues.comet_id', 'all_maintenance_ticket_actions.action_id')
                    ->leftJoin('water_actions', 'water_issues.water_action_id', 'water_actions.id')
                    ->leftJoin('action_categories as water_categories', 'water_categories.id', 'water_actions.action_category_id')
                    ->where('all_maintenance_tickets.id', $allMaintenance->id)
                    ->where('all_maintenance_ticket_actions.is_archived', 0)
                    ->select(
                        'all_maintenance_ticket_actions.id',
                        'water_issues.english_name as issue_english_name',
                        'water_issues.arabic_name as issue_arabic_name',
                        'water_actions.english_name as action_english_name',
                        'water_actions.arabic_name as action_arabic_name',
                        'water_categories.english_name as category_english_name',
                        'water_categories.arabic_name as category_arabic_name'
                    )
                    ->get();
            } else if($allMaintenance->service_type_id == 3 || $allMaintenance->service_type_id == 4 ) {

                $internetActions =  DB::table('all_maintenance_ticket_actions')
                    ->join('all_maintenance_tickets', 'all_maintenance_tickets.id', 'all_maintenance_ticket_actions.all_maintenance_ticket_id')
                    ->leftJoin('internet_issues', 'internet_issues.comet_id', 'all_maintenance_ticket_actions.action_id')
                    ->leftJoin('internet_actions', 'internet_issues.internet_action_id', 'internet_actions.id')
                    ->leftJoin('action_categories as internet_categories', 'internet_categories.id', 'internet_actions.action_category_id')
                    ->where('all_maintenance_tickets.id', $allMaintenance->id)
                    ->where('all_maintenance_ticket_actions.is_archived', 0)
                    ->select(
                        'all_maintenance_ticket_actions.id',
                        'internet_issues.english_name as issue_english_name',
                        'internet_issues.arabic_name as issue_arabic_name',
                        'internet_actions.english_name as action_english_name',
                        'internet_actions.arabic_name as action_arabic_name',
                        'internet_categories.english_name as category_english_name',
                        'internet_categories.arabic_name as category_arabic_name'
                    )
                    ->get();
            } else if ($isAgriculture) {
                $agricultureActions = DB::table('all_maintenance_ticket_actions')
                    ->join('agriculture_issues', 'agriculture_issues.comet_id', '=', 'all_maintenance_ticket_actions.action_id')
                    ->leftJoin('agriculture_actions', 'agriculture_actions.id', '=', 'agriculture_issues.agriculture_action_id')
                    ->leftJoin('action_categories', 'action_categories.id', '=', 'agriculture_actions.action_category_id')
                    ->where('all_maintenance_ticket_actions.all_maintenance_ticket_id', $allMaintenance->id)
                    ->where('all_maintenance_ticket_actions.is_archived', 0)
                    ->select('agriculture_issues.english_name as issue_english_name',
                        'agriculture_actions.english_name as action_english_name',
                        'action_categories.english_name as category_english_name')
                    ->get();
            }
        }

        return view('incidents.all.show', compact('allIncident', 'allEnergyIncident', 'allIncidentOccurredStatus', 
            'allWaterIncident', 'allInternetIncident', 'allCameraIncident', 'waterActions', 'energyActions', 
            'internetActions', 'allAgricultureIncident', 'agricultureActions',
            'agricultureHolderName', 'agricultureSystemName', 'isAgriculture'));
    }


    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function editPage($id)
    {
        $energyUser = AllEnergyMeter::findOrFail($id);

        return response()->json($energyUser);
    }

    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
public function edit($id)
{
    $allIncident = AllIncident::findOrFail($id);

    $incidents = Incident::where('is_archived', 0)->get();

    $incidentStatuses = AllIncidentOccurredStatus::where('all_incident_id', $id)
        ->get();

    $allEnergyIncident = AllEnergyIncident::where('all_incident_id', $id)
        ->first();

    $allWaterIncident = AllWaterIncident::where('all_incident_id', $id)
        ->first();

    $allInternetIncident = AllInternetIncident::where('all_incident_id', $id)
        ->first();

    $allCameraIncident = AllCameraIncident::where('all_incident_id', $id)
        ->first();

    $allAgricultureIncident = AllAgricultureIncident::where('all_incident_id', $id)
        ->first();

    $statuses = AllIncidentStatus::get();

    $userPublicEnergyEquipments = IncidentEquipment::where('is_archived', 0)
        ->orderBy('name', 'ASC')
        ->get();

    $agricultureHolderName = null;
    $agricultureSystemName = null;

    if ($allAgricultureIncident?->agriculture_holder_id) {
        $agricultureHolderName = DB::table('agriculture_holders')
            ->join(
                'households',
                'households.id',
                '=',
                'agriculture_holders.household_id'
            )
            ->where(
                'agriculture_holders.id',
                $allAgricultureIncident->agriculture_holder_id
            )
            ->value('households.english_name');
    }

    if ($allAgricultureIncident?->agriculture_system_id) {
        $agricultureSystemName = DB::table('agriculture_systems')
            ->where('id', $allAgricultureIncident->agriculture_system_id)
            ->value('name');
    }

    $energySystemComponents = [];
    $energyAffectedHouseholds = collect();

    if ($allEnergyIncident && $allEnergyIncident->energy_system_id) {
        $energySystemComponents = $this->extractSystemComponents(
            $allEnergyIncident->energy_system_id
        ) ?? [];

        $energyAffectedHouseholds = DB::table('all_energy_meters')
            ->join(
                'households',
                'all_energy_meters.household_id',
                '=',
                'households.id'
            )
            ->where('all_energy_meters.is_archived', 0)
            ->where('all_energy_meters.community_id', $allIncident->community_id)
            ->orderBy('households.english_name', 'ASC')
            ->select('households.id as id', 'households.english_name')
            ->get();
    }

    $waterSystemComponents = [];
    $waterAffectedHouseholds = collect();

    if ($allWaterIncident && $allWaterIncident->water_system_id) {
        $waterSystemComponents = $this->extractWaterSystemComponents(
            $allWaterIncident->water_system_id
        ) ?? [];

        $waterAffectedHouseholds = DB::table('all_water_holders')
            ->join(
                'households',
                'all_water_holders.household_id',
                '=',
                'households.id'
            )
            ->where('all_water_holders.is_archived', 0)
            ->where('all_water_holders.community_id', $allIncident->community_id)
            ->orderBy('households.english_name', 'ASC')
            ->select('households.id as id', 'households.english_name')
            ->get();
    }

    $internetSystemComponents = [];
    $internetAffectedHouseholds = collect();
    $internetAffectedAreas = collect();

    if ($allInternetIncident && $allInternetIncident->community_id) {
        $internetSystemCommunity = InternetSystemCommunity::where('is_archived', 0)
            ->where('community_id', $allInternetIncident->community_id)
            ->select('internet_system_id')
            ->first();

        if ($internetSystemCommunity) {
            $internetSystemComponents = $this->extractInternetSystemComponents(
                $internetSystemCommunity->internet_system_id
            ) ?? [];
        }

        $internetAffectedHouseholds = DB::table('internet_users')
            ->join(
                'households',
                'internet_users.household_id',
                '=',
                'households.id'
            )
            ->where('internet_users.is_archived', 0)
            ->where(
                'internet_users.community_id',
                $allInternetIncident->community_id
            )
            ->orderBy('households.english_name', 'ASC')
            ->select('households.id as id', 'households.english_name')
            ->get();

        $internetAffectedAreas = Community::where('is_archived', 0)
            ->where('internet_service', 'yes')
            ->orderBy('english_name', 'ASC')
            ->select('id', 'english_name')
            ->get();
    }

    return view('incidents.all.edit', compact(
        'allIncident',
        'incidents',
        'allEnergyIncident',
        'allWaterIncident',
        'allInternetIncident',
        'allCameraIncident',
        'allAgricultureIncident',
        'agricultureHolderName',
        'agricultureSystemName',
        'incidentStatuses',
        'statuses',
        'userPublicEnergyEquipments',
        'energySystemComponents',
        'waterSystemComponents',
        'internetSystemComponents',
        'energyAffectedHouseholds',
        'waterAffectedHouseholds',
        'internetAffectedHouseholds',
        'internetAffectedAreas'
    ));
}

    // This function is to update the Energy Equipment Damaged
    public function updateEnergyEquipmentDamaged($id, $units, $cost)
    {
        $energyEquipmentDamaged = AllEnergyIncidentDamagedEquipment::findOrFail($id);
        $energyEquipmentDamaged->count = $units;
        $energyEquipmentDamaged->cost = $cost;
        $energyEquipmentDamaged->save();

        return response()->json(['success' => 1, 'msg' => 'Energy Equipment Damaged updated successfully']);
    }

    // This function is to update the Water Equipment Damaged
    public function updateWaterEquipmentDamaged($id, $units, $cost)
    {
        $waterEquipmentDamaged = AllWaterIncidentDamagedEquipment::findOrFail($id);
        $waterEquipmentDamaged->count = $units;
        $waterEquipmentDamaged->cost = $cost;
        $waterEquipmentDamaged->save();

        return response()->json(['success' => 1, 'msg' => 'Water Equipment Damaged updated successfully']);
    }

    // This function is to update the Internet Equipment Damaged
    public function updateInternetEquipmentDamaged($id, $units, $cost)
    {
        $internetEquipmentDamaged = AllInternetIncidentDamagedEquipment::findOrFail($id);
        $internetEquipmentDamaged->count = $units;
        $internetEquipmentDamaged->cost = $cost;
        $internetEquipmentDamaged->save();

        return response()->json(['success' => 1, 'msg' => 'Internet Equipment Damaged updated successfully']);
    }

    // This function is to update the Camera Equipment Damaged
    public function updateCameraEquipmentDamaged($id, $units, $cost)
    {
        $cameraEquipmentDamaged = AllCameraIncidentDamagedEquipment::findOrFail($id);
        $cameraEquipmentDamaged->count = $units;
        $cameraEquipmentDamaged->cost = $cost;
        $cameraEquipmentDamaged->save();

        return response()->json(['success' => 1, 'msg' => 'Camera Equipment Damaged updated successfully']);
    }

    // This function is to update the Energy System Equipment Damaged
    public function updateEnergySystemEquipmentDamaged($id, $units, $cost)
    {
        $energySystemEquipmentDamaged = AllEnergyIncidentSystemDamagedEquipment::findOrFail($id);
        $energySystemEquipmentDamaged->count = $units;
        $energySystemEquipmentDamaged->cost = $cost;
        $energySystemEquipmentDamaged->save();

        return response()->json(['success' => 1, 'msg' => 'Energy System Equipment Damaged updated successfully']);
    }

    // This function is to update the Water System Equipment Damaged
    public function updateWaterSystemEquipmentDamaged($id, $units, $cost)
    {
        $waterSystemEquipmentDamaged = AllWaterIncidentSystemDamagedEquipment::findOrFail($id);
        $waterSystemEquipmentDamaged->count = $units;
        $waterSystemEquipmentDamaged->cost = $cost;
        $waterSystemEquipmentDamaged->save();

        return response()->json(['success' => 1, 'msg' => 'Water System Equipment Damaged updated successfully']);
    }

    // This function is to update the Internet System Equipment Damaged
    public function updateInternetSystemEquipmentDamaged($id, $units, $cost)
    {
        $internetSystemEquipmentDamaged = AllInternetIncidentSystemDamagedEquipment::findOrFail($id);
        $internetSystemEquipmentDamaged->count = $units;
        $internetSystemEquipmentDamaged->cost = $cost;
        $internetSystemEquipmentDamaged->save();

        return response()->json(['success' => 1, 'msg' => 'Internet System Equipment Damaged updated successfully']);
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
        $allIncident = AllIncident::findOrFail($id);
        if($request->date) {

            $allIncident->date = $request->date;
            $year = explode('-', $request->date);
            $allIncident->year = $year[0];
        }
        $allIncident->response_date = $request->response_date;
        $allIncident->description = $request->description;
        if($request->order_number) $allIncident->order_number = $request->order_number;
        if($request->order_date) $allIncident->order_date = $request->order_date;
        if($request->geolocation_lat) $allIncident->geolocation_lat = $request->geolocation_lat;
        if($request->geolocation_long) $allIncident->geolocation_long = $request->geolocation_long;
        if($request->hearing_date) $allIncident->hearing_date = $request->hearing_date;
        if($request->structure_description) $allIncident->structure_description = $request->structure_description;
        if($request->case_chronology) $allIncident->case_chronology = $request->case_chronology;
        if($request->building_permit_request_number) $allIncident->building_permit_request_number = $request->building_permit_request_number;
        if($request->building_permit_request_submission_date) $allIncident->building_permit_request_submission_date = $request->building_permit_request_submission_date;
        if($request->illegal_construction_case_number) $allIncident->illegal_construction_case_number = $request->illegal_construction_case_number;
        if($request->district_court_case_number) $allIncident->district_court_case_number = $request->district_court_case_number;
        if($request->supreme_court_case_number) $allIncident->supreme_court_case_number = $request->supreme_court_case_number;
        if($request->monetary_losses) $allIncident->monetary_losses = $request->monetary_losses;
        if($request->next_step) $allIncident->next_step = $request->next_step;
        if($request->notes) $allIncident->notes = $request->notes;
        if($request->manager_description) $allIncident->manager_description = $request->manager_description;
        $allIncident->save();

        if($request->new_statuses) {

            for ($stas = 0; $stas < count($request->new_statuses); $stas++) {

                $incidentStatus = new AllIncidentOccurredStatus();
                $incidentStatus->all_incident_status_id = $request->new_statuses[$stas];
                $incidentStatus->all_incident_id = $id;
                $incidentStatus->save();
            }
        }

        $allEnergyIncident = AllEnergyIncident::where("all_incident_id", $id)->first();

        // Energy equipment damaged (USER/PUBLIC)
        if ($request->energy_equipment_damaged_ids && $allEnergyIncident) {
            
            for ($enrEqp = 0; $enrEqp < count($request->energy_equipment_damaged_ids); $enrEqp++) {

                $energyDamagedEquipment = new AllEnergyIncidentDamagedEquipment();
                $energyDamagedEquipment->incident_equipment_id = $request->energy_equipment_damaged_ids[$enrEqp];
                $energyDamagedEquipment->all_energy_incident_id = $allEnergyIncident->id;
                $energyDamagedEquipment->count = $request->input("energy_equipment_damaged_units.$enrEqp.subject") ?? 0;
                $energyDamagedEquipment->cost = $request->input("energy_equipment_damaged_costs.$enrEqp.subject") ?? 0;
        
                $energyDamagedEquipment->save();
            }
        }

        // Store new Energy photos
        if ($request->file('more_photos') && $allEnergyIncident) {

            foreach($request->more_photos as $photo) {

                $original_name = $photo->getClientOriginalName();
                $extra_name  = uniqid().'_'.time().'_'.uniqid().'.'.$photo->extension();
                $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                if($allEnergyIncident->all_energy_meter_id) $destinationPath = public_path().'/incidents/energy/' ;
                else $destinationPath = public_path().'/incidents/mg/' ;
                $photo->move($destinationPath, $extra_name);
    
                $energyIncidentPhoto = new AllEnergyIncidentPhoto();
                $energyIncidentPhoto->slug = $extra_name;
                $energyIncidentPhoto->all_energy_incident_id = $allEnergyIncident->id;
                $energyIncidentPhoto->save();
            }
        }

        // Store energy affected households
        if($request->energy_affected_households_ids) { 

            for($eah=0; $eah < count($request->energy_affected_households_ids); $eah++) {

                $energyAffectedHousehold = new AllEnergyIncidentAffectedHousehold();
                $energyAffectedHousehold->household_id = $request->energy_affected_households_ids[$eah];
                $energyAffectedHousehold->all_energy_incident_id = $allEnergyIncident->id;
                $energyAffectedHousehold->save();

                $energyUser = AllEnergyMeter::where("is_archived", 0)
                    ->where("household_id", $request->energy_affected_households_ids[$eah])
                    ->first();

                if($energyUser) {

                    $energyUser->meter_case_id = 20;
                    $energyUser->save();
                }
            }
        }


        $allWaterIncident = AllWaterIncident::where("all_incident_id", $id)->first();

        // Water equipment damaged (USER/PUBLIC)
        if ($request->water_equipment_damaged_ids && $allWaterIncident) {
            
            for ($enrEqp = 0; $enrEqp < count($request->water_equipment_damaged_ids); $enrEqp++) {

                $waterDamagedEquipment = new AllWaterIncidentDamagedEquipment();
                $waterDamagedEquipment->incident_equipment_id = $request->water_equipment_damaged_ids[$enrEqp];
                $waterDamagedEquipment->all_water_incident_id = $allWaterIncident->id;
                $waterDamagedEquipment->count = $request->input("water_equipment_damaged_units.$enrEqp.subject") ?? 0;
                $waterDamagedEquipment->cost = $request->input("water_equipment_damaged_costs.$enrEqp.subject") ?? 0;
        
                $waterDamagedEquipment->save();
            }
        }

        // Store new Water photos
        if ($request->file('more_photos') && $allWaterIncident) {

            foreach($request->more_photos as $photo) {

                $original_name = $photo->getClientOriginalName();
                $extra_name  = uniqid().'_'.time().'_'.uniqid().'.'.$photo->extension();
                $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                $destinationPath = public_path().'/incidents/water/' ;
                $photo->move($destinationPath, $extra_name);
    
                $waterIncidentPhoto = new AllWaterIncidentPhoto();
                $waterIncidentPhoto->slug = $extra_name;
                $waterIncidentPhoto->all_water_incident_id = $allWaterIncident->id;
                $waterIncidentPhoto->save();
            }
        }

        // Store water affected households
        if($request->water_affected_households_ids) { 

            for($wahs=0; $wahs < count($request->water_affected_households_ids); $wahs++) {

                $waterAffectedHousehold = new AllWaterIncidentAffectedHousehold();
                $waterAffectedHousehold->household_id = $request->water_affected_households_ids[$wahs];
                $waterAffectedHousehold->all_water_incident_id = $allWaterIncident->id;
                $waterAffectedHousehold->save();
            }
        }

        $allInternetIncident = AllInternetIncident::where("all_incident_id", $id)->first();

        // Internet equipment damaged (USER/PUBLIC)
        if ($request->internet_equipment_damaged_ids && $allInternetIncident) {
            
            for ($enrEqp = 0; $enrEqp < count($request->internet_equipment_damaged_ids); $enrEqp++) {

                $internetDamagedEquipment = new AllInternetIncidentDamagedEquipment();
                $internetDamagedEquipment->incident_equipment_id = $request->internet_equipment_damaged_ids[$enrEqp];
                $internetDamagedEquipment->all_internet_incident_id = $allInternetIncident->id;
                $internetDamagedEquipment->count = $request->input("internet_equipment_damaged_units.$enrEqp.subject") ?? 0;
                $internetDamagedEquipment->cost = $request->input("internet_equipment_damaged_costs.$enrEqp.subject") ?? 0;
        
                $internetDamagedEquipment->save();
            }
        }

        // Store new internet photos
        if ($request->file('more_photos') && $allInternetIncident) {

            foreach($request->more_photos as $photo) {

                $original_name = $photo->getClientOriginalName();
                $extra_name  = uniqid().'_'.time().'_'.uniqid().'.'.$photo->extension();
                $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                $destinationPath = public_path().'/incidents/internet/' ;
                $photo->move($destinationPath, $extra_name);
    
                $internetIncidentPhoto = new AllInternetIncidentPhoto();
                $internetIncidentPhoto->slug = $extra_name;
                $internetIncidentPhoto->all_internet_incident_id = $allInternetIncident->id;
                $internetIncidentPhoto->save();
            }
        }

        // Store internet affected households
        if($request->internet_affected_households_ids) { 

            for($itahs=0; $itahs < count($request->internet_affected_households_ids); $itahs++) {

                $internetAffectedHousehold = new AllInternetIncidentAffectedHousehold();
                $internetAffectedHousehold->household_id = $request->internet_affected_households_ids[$itahs];
                $internetAffectedHousehold->all_internet_incident_id = $allInternetIncident->id;
                $internetAffectedHousehold->save();
            }
        }

        // Store internet affected areas
        if($request->internet_affected_areas_ids) { 

            for($inaa=0; $inaa < count($request->internet_affected_areas_ids); $inaa++) {

                $internetAffectedArea = new AllInternetIncidentAffectedArea();
                $internetAffectedArea->affected_community_id = $request->internet_affected_areas_ids[$inaa];
                $internetAffectedArea->all_internet_incident_id = $allInternetIncident->id;
                $internetAffectedArea->save();
            }
        }

        $allCameraIncident = AllCameraIncident::where("all_incident_id", $id)->first();

        // Camera equipment damaged 
        if ($request->camera_equipment_damaged_ids && $allCameraIncident) {
            
            for ($enrEqp = 0; $enrEqp < count($request->camera_equipment_damaged_ids); $enrEqp++) {

                $cameraDamagedEquipment = new AllCameraIncidentDamagedEquipment();
                $cameraDamagedEquipment->incident_equipment_id = $request->camera_equipment_damaged_ids[$enrEqp];
                $cameraDamagedEquipment->all_camera_incident_id = $allCameraIncident->id;
                $cameraDamagedEquipment->count = $request->input("camera_equipment_damaged_units.$enrEqp.subject") ?? 0;
                $cameraDamagedEquipment->cost = $request->input("camera_equipment_damaged_costs.$enrEqp.subject") ?? 0;
        
                $cameraDamagedEquipment->save();
            }
        }

        // Store new camera photos
        if ($request->file('more_photos') && $allCameraIncident) {

            foreach($request->more_photos as $photo) {

                $original_name = $photo->getClientOriginalName();
                $extra_name  = uniqid().'_'.time().'_'.uniqid().'.'.$photo->extension();
                $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                $destinationPath = public_path().'/incidents/camera/' ;
                $photo->move($destinationPath, $extra_name);
    
                $cameraIncidentPhoto = new AllCameraIncidentPhoto();
                $cameraIncidentPhoto->slug = $extra_name;
                $cameraIncidentPhoto->all_camera_incident_id = $allCameraIncident->id;
                $cameraIncidentPhoto->save();
            }
        }


        // This for update the energy system equipments
        if ($request->energy_system_equipment_damaged_ids && $request->energy_system_equipment_types && $allEnergyIncident) {

            $equipmentIds = array_values($request->energy_system_equipment_damaged_ids);
            $equipmentTypes = array_values($request->energy_system_equipment_types);

            for ($eq = 0; $eq < count($equipmentIds); $eq++) {

                $equipmentId = $equipmentIds[$eq];
                $equipmentType = $equipmentTypes[$eq]['subject'] ?? null;

                $count = $request->input("energy_system_equipment_damaged_units.$eq.subject");
                $cost = $request->input("energy_system_equipment_damaged_costs.$eq.subject");

                if (!$equipmentId || !$equipmentType || !is_numeric($count) || !is_numeric($cost)) {
                    continue; // skip invalid or incomplete rows
                }

                $energyEquipment = new AllEnergyIncidentSystemDamagedEquipment();
                $energyEquipment->all_energy_incident_id = $allEnergyIncident->id;
                $energyEquipment->count = $count;
                $energyEquipment->cost = $cost;

                switch ($equipmentType) {
                    case "EnergyBattery":
                        $energyEquipment->energy_system_battery_id = $equipmentId;
                        break;
                    case "EnergyBatteryMount":
                        $energyEquipment->energy_system_battery_mount_id = $equipmentId;
                        break;
                    case "EnergyBatteryStatusProcessor":
                        $energyEquipment->energy_system_battery_status_processor_id = $equipmentId;
                        break;
                    case "EnergyBatteryTemperatureSensor":
                        $energyEquipment->energy_system_battery_temperature_sensor_id = $equipmentId;
                        break;
                    case "EnergyChargeController":
                        $energyEquipment->energy_system_charge_controller_id = $equipmentId;
                        break;
                    case "EnergyGenerator":
                        $energyEquipment->energy_system_generator_id = $equipmentId;
                        break;
                    case "EnergyInverter":
                        $energyEquipment->energy_system_inverter_id = $equipmentId;
                        break;
                    case "EnergyLoadRelay":
                        $energyEquipment->energy_system_load_relay_id = $equipmentId;
                        break;
                    case "EnergyMcbChargeController":
                        $energyEquipment->energy_system_mcb_charge_controller_id = $equipmentId;
                        break;
                    case "EnergyMcbInverter":
                        $energyEquipment->energy_system_mcb_inverter_id = $equipmentId;
                        break;
                    case "EnergyMcbPv":
                        $energyEquipment->energy_system_mcb_pv_id = $equipmentId;
                        break;
                    case "EnergyMonitoring":
                        $energyEquipment->energy_system_monitoring_id = $equipmentId;
                        break;
                    case "EnergyPv":
                        $energyEquipment->energy_system_pv_id = $equipmentId;
                        break;
                    case "EnergyPvMount":
                        $energyEquipment->energy_system_pv_mount_id = $equipmentId;
                        break;
                    case "EnergyRelayDriver":
                        $energyEquipment->energy_system_relay_driver_id = $equipmentId;
                        break;
                    case "EnergyRemoteControlCenter":
                        $energyEquipment->energy_system_remote_control_center_id = $equipmentId;
                        break;
                    case "EnergyWindTurbine":
                        $energyEquipment->energy_system_wind_turbine_id = $equipmentId;
                        break;
                    case "EnergyAirConditioner":
                        $energyEquipment->energy_system_air_conditioner_id = $equipmentId;
                        break;
                    case "EnergySystemCable":
                        $energyEquipment->energy_system_cable_id = $equipmentId;
                        break;
                    case "EnergySystemWiringHouse":
                        $energyEquipment->energy_system_wiring_house_id = $equipmentId;
                        break;
                    case "EnergySystemElectricityRoom":
                        $energyEquipment->energy_system_electricity_room_id = $equipmentId;
                        break;
                    case "EnergySystemElectricityBosRoom":
                        $energyEquipment->energy_system_electricity_bos_room_id = $equipmentId;
                        break;
                    case "EnergySystemGrid":
                        $energyEquipment->energy_system_grid_id = $equipmentId;
                        break;
                    default:
                        continue 2;
                }

                $energyEquipment->save();
            }
        }

        // This for update the water system equipments
        if ($request->water_system_equipment_damaged_ids && $request->water_system_equipment_types && $allWaterIncident) {
 
            $equipmentIds = array_values($request->water_system_equipment_damaged_ids);
            $equipmentTypes = array_values($request->water_system_equipment_types);

            for ($eq = 0; $eq < count($equipmentIds); $eq++) {

                $equipmentId = $equipmentIds[$eq];
                $equipmentType = $equipmentTypes[$eq]['subject'] ?? null;

                $count = $request->input("water_system_equipment_damaged_units.$eq.subject");
                $cost = $request->input("water_system_equipment_damaged_costs.$eq.subject");

                if (!$equipmentId || !$equipmentType || !is_numeric($count) || !is_numeric($cost)) {
                    continue; // skip invalid or incomplete rows
                }

                $waterEquipment = new AllWaterIncidentSystemDamagedEquipment();
                $waterEquipment->all_water_incident_id = $allWaterIncident->id;
                $waterEquipment->count = $count;
                $waterEquipment->cost = $cost;

                switch ($equipmentType) {
                    case "WaterTank":
                        $waterEquipment->water_system_tank_id = $equipmentId;
                    break;
        
                    case "WaterPipe":
                        $waterEquipment->water_system_pipe_id = $equipmentId;
                    break;
                    case "WaterPump":
                        $waterEquipment->water_system_pump_id = $equipmentId;
                    break;
                    case "WaterFilter":
                        $waterEquipment->water_system_filter_id = $equipmentId;
                    break;
                    case "WaterConnector":
                        $waterEquipment->water_system_connector_id = $equipmentId;
                    break;
                    case "WaterValve":
                        $waterEquipment->water_system_valve_id = $equipmentId;
                    break;
                    case "WaterTap":
                        $waterEquipment->water_system_tap_id = $equipmentId;
                        break;
                    case "WaterSystemCable":
                        $waterEquipment->water_system_cable_id = $equipmentId;
                        break;
                        
                    default:
                        continue 2;
                }

                $waterEquipment->save();
            }
        }

        // This for update the internet system equipments
        if ($request->internet_system_equipment_damaged_ids && $request->internet_system_equipment_types && $allInternetIncident) {

            $equipmentIds = array_values($request->internet_system_equipment_damaged_ids);
            $equipmentTypes = array_values($request->internet_system_equipment_types);
            $equipmentCabinetFlags = array_values($request->equipment_is_cabinet);

            for ($eq = 0; $eq < count($equipmentIds); $eq++) {

                $equipmentId = $equipmentIds[$eq];
                $equipmentType = $equipmentTypes[$eq]['subject'] ?? null;
                $isCabinet = $equipmentCabinetFlags[$eq] ?? '0';

                $count = $request->input("internet_system_equipment_damaged_units.$eq.subject");
                $cost = $request->input("internet_system_equipment_damaged_costs.$eq.subject");

                if (!$equipmentId || !$equipmentType || !is_numeric($count) || !is_numeric($cost)) {
                    continue; 
                }

                $internetEquipment = new AllInternetIncidentSystemDamagedEquipment();
                $internetEquipment->all_internet_incident_id = $allInternetIncident->id;
                $internetEquipment->count = $count;
                $internetEquipment->cost = $cost;

                if ($isCabinet == 1) {

                    $internetEquipment->network_cabinet_component_id = $equipmentId;
                } else {

                    switch ($equipmentType) {
                        case "Router":
                            $internetEquipment->router_internet_system_id = $equipmentId;
                            break;
            
                        case "Switche":
                            $internetEquipment->switch_internet_system_id = $equipmentId;
                            break;
            
                        case "InternetController":
                            $internetEquipment->controller_internet_system_id = $equipmentId;
                            break;
            
                        case "InternetPtp":
                            $internetEquipment->ptp_internet_system_id = $equipmentId;
                            break;
            
                        case "InternetAp":
                            $internetEquipment->ap_internet_system_id = $equipmentId;
                            break;
            
                        case "InternetApLite":
                            $internetEquipment->ap_lite_internet_system_id = $equipmentId;
                            break;
            
                        case "InternetUisp":
                            $internetEquipment->uisp_internet_system_id = $equipmentId;
                            break;
            
                        case "InternetConnector":
                            $internetEquipment->connector_internet_system_id = $equipmentId;
                            break;
            
                        case "InternetElectrician":
                            $internetEquipment->electrician_internet_system_id = $equipmentId;
                            break;
                            
                        case "InternetCable":
                            $internetEquipment->internet_system_cable_id = $equipmentId;
                            break;

                        default:
                            continue 2;
                    }
                }
                $internetEquipment->save();
            }
        }

        return redirect('/all-incident')->with('message', 'Incident Record Updated Successfully!');
    }

    protected function extractSystemComponents($systemId)
    {
        $system = EnergySystem::with([
            'batteries', 'batteryMount', 'pvs', 'pvMount', 'chargeController',
            'inverter', 'loadRelay', 'relayDriver', 'bsp', 'bts', 'monitoring',
            'remoteControlCenter', 'mcbChargeController', 'mcbInverter', 'mcbPv',
            'airConditioners', 'generator', 'windTurbine', 'electricityRooms',
            'cables', 'wiring', 'electricityBosRooms', 'grid'
        ])->find($systemId); 

        if (!$system) {
            return null;
        }

        $components = collect()
            ->merge($system->batteries)->merge($system->batteryMount)
            ->merge($system->pvs)->merge($system->pvMount)
            ->merge($system->chargeController)->merge($system->inverter)
            ->merge($system->loadRelay)->merge($system->relayDriver)
            ->merge($system->bsp)->merge($system->bts)->merge($system->monitoring)
            ->merge($system->remoteControlCenter)->merge($system->mcbChargeController)
            ->merge($system->mcbInverter)->merge($system->mcbPv)
            ->merge($system->airConditioners)->merge($system->generator)
            ->merge($system->windTurbine)
            ->merge($system->cables)
            ->merge($system->wiring)
            ->merge($system->electricityRooms)
            ->merge($system->electricityBosRooms)
            ->merge($system->grid);

        return $components->map(function ($component) {

            if ($component instanceof \App\Models\EnergySystemCable) {

                $name = $component->unit;  
                $cost = $component->cost;  
            } else if($component instanceof \App\Models\EnergySystemWiringHouse) {

                $name = $component->unit;  
                $cost = $component->cost; 
            } else if($component instanceof \App\Models\EnergySystemElectricityRoom) {

                $name = $component->unit;  
                $cost = $component->cost; 
            } else if($component instanceof \App\Models\EnergySystemElectricityBosRoom) {

                $name = $component->unit;  
                $cost = $component->cost; 
            } else if($component instanceof \App\Models\EnergySystemGrid) {

                $name = $component->unit;  
                $cost = $component->cost; 
            } else {
                switch (get_class($component)) {
    
                    case \App\Models\EnergyBattery::class:
                        $name = $component->battery_model;
                        break;
                    case \App\Models\EnergyPv::class:
                        $name = $component->pv_model;
                        break;
                    case \App\Models\EnergyChargeController::class:
                        $name = $component->charge_controller_model;
                        break;
                    case \App\Models\EnergyInverter::class:
                        $name = $component->inverter_model;
                        break;
                    case \App\Models\EnergyLoadRelay::class:
                        $name = $component->load_relay_model;
                        break;
                    case \App\Models\EnergyMonitoring::class:
                        $name = $component->monitoring_model;
                        break;
                    case \App\Models\EnergyGenerator::class:
                        $name = $component->generator_model;
                        break;
                    case \App\Models\EnergyWindTurbine::class:
                        $name = $component->wind_turbine_model;
                        break;
                    case \App\Models\EnergyBatteryTemperatureSensor::class:
                        $name = $component->BTS_model;
                        break;
                    case \App\Models\EnergyPvMount::class:
                        $name = $component->model;
                        break;
                    case \App\Models\EnergyBatteryMount::class:
                        $name = $component->model;
                        break;
                    case \App\Models\EnergyMcbInverter::class:
                        $name = $component->inverter_MCB_model;
                        break;
                    default:
                        $name = $component->model ?? 'Unnamed Component';
                }
            }

            return [
                'component_energy_system_id' => $component->pivot->id ?? $component->id,
                'model_name' => $name,
                'type' => class_basename($component),
                'cost' => $component->pivot->cost ?? null,
            ];
        })->values();
    }


    /**
     * Get resources from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getSystemComponents($systemId)
    {
        $equipmentList = $this->extractSystemComponents($systemId);

        if (!$equipmentList) {
            return response()->json(['message' => 'System not found'], 404);
        }

        return response()->json([
            'equipment' => $equipmentList,
        ]);
    }


    protected function extractWaterSystemComponents($systemId)
    {
        $system = WaterSystem::with([
            'tanks',
            'pipes',
            'pumps',
            'filters',
            'connectors',
            'valves',
            'taps',
            'cables'
        ])->find($systemId);

        if (!$system) {
            return null;
        }

        $components = collect();

        $components = $components->merge($system->tanks)
            ->merge($system->pipes)
            ->merge($system->pumps)
            ->merge($system->filters)
            ->merge($system->connectors)
            ->merge($system->valves)
            ->merge($system->taps)
            ->merge($system->cables);

        return $components->map(function ($component) {
            $class = get_class($component);
            $type = class_basename($component);
            $name = $component->model ?? 'Cables';

            // Set pivot cost field based on the component type
            $pivotCost = match ($class) {
                \App\Models\WaterTank::class      => $component->pivot->tank_costs ?? null,
                \App\Models\WaterPipe::class      => $component->pivot->pipe_costs ?? null,
                \App\Models\WaterPump::class      => $component->pivot->pump_costs ?? null,
                \App\Models\WaterFilter::class    => $component->pivot->filter_costs ?? null,
                \App\Models\WaterConnector::class => $component->pivot->connector_costs ?? null,
                \App\Models\WaterValve::class     => $component->pivot->valve_costs ?? null,
                \App\Models\WaterTap::class       => $component->pivot->tap_costs ?? null,
                \App\Models\WaterSystemCable::class => $component->cost ?? null,
                default                           => null,
            };

            return [
                'component_water_system_id' => $component->pivot->id ?? $component->id,
                'model_name' => $name,
                'type'       => $type,
                'cost'       => $pivotCost,
            ];
        })->values();
    }

  
    protected function extractInternetSystemComponents($systemId)
    {
        $system = InternetSystem::with([
            'routers',
            'ptps',
            'uisps',
            'aps',
            'aplites',
            'switches',
            'controllers',
            'connectors',
            'electricians',
            'cables',
            'networkCabinetInternetSystems.networkCabinet.components.component', // eager load polymorphic components
        ])->find($systemId);

        if (!$system) {
            return null; 
        }

        $componentSources = [
            ['relation' => $system->routers,     'type' => 'Router',             'pivotCostField' => 'router_costs'],
            ['relation' => $system->ptps,        'type' => 'InternetPtp',        'pivotCostField' => 'ptp_costs'],
            ['relation' => $system->uisps,       'type' => 'InternetUisp',       'pivotCostField' => 'uisp_costs'],
            ['relation' => $system->aps,         'type' => 'InternetAp',         'pivotCostField' => 'ap_costs'],
            ['relation' => $system->aplites,     'type' => 'InternetApLite',     'pivotCostField' => 'ap_lite_costs'],
            ['relation' => $system->switches,    'type' => 'Switche',            'pivotCostField' => 'switch_costs'],
            ['relation' => $system->controllers, 'type' => 'InternetController', 'pivotCostField' => 'controller_costs'],
            ['relation' => $system->connectors,  'type' => 'InternetConnector',  'pivotCostField' => 'connector_costs'],
            ['relation' => $system->electricians, 'type' => 'InternetElectrician', 'pivotCostField' => 'electrician_costs'],
            ['relation' => $system->cables,      'type' => 'InternetCable',      'pivotCostField' => 'cost'], 
        ];

        $components = collect();

        // Regular internet components
        foreach ($componentSources as $source) {
            $components = $components->merge(
                $source['relation']->map(function ($component) use ($source) {
                    return [
                        'component_internet_system_id' => $component->pivot->id ?? $component->id,
                        'model_name' => $component->model ?? 'Cables',
                        'type'       => $source['type'],
                        'cost'       => $component->pivot->{$source['pivotCostField']} ?? null,
                        'unit'       => null,
                        'cabinet_model' => null,
                        'cabinet_brand' => null,
                        'cabinet_cost'  => null,
                    ];
                })
            );
        }

        // Cabinet-based components
        foreach ($system->networkCabinetInternetSystems as $cabinetSystem) {

            $cabinet = $cabinetSystem->networkCabinet;

            //die($cabinet);
            foreach ($cabinet->components->where('network_cabinet_internet_system_id', $cabinetSystem->id) as $cabinetComponent) {

                $componentModel = $cabinetComponent->component;
                $componentName = $componentModel->model ?? 'Unnamed';
                $componentType = class_basename($cabinetComponent->component_type); // e.g., "Router"
                $fullName = "{$cabinet->model} - {$componentName} ";

                $components->push([
                    'component_internet_system_id' => $cabinetComponent->id,
                    'model_name' => $fullName,
                    'type'       => $componentType,
                    'cost'       => $cabinetComponent->cost,
                    'unit'       => $cabinetComponent->unit ?? null,
                    'cabinet_model' => $cabinet->model,
                    'cabinet_brand' => $cabinet->brand,
                    'cabinet_cost'  => $cabinetSystem->cost,
                ]);
            }
        }

        return $components->values();
    }



    /**
     * Get resources from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getWaterSystemComponents($systemId)
    {
        $equipmentList = $this->extractWaterSystemComponents($systemId);

        if (!$equipmentList) {
            return response()->json(['message' => 'System not found'], 404);
        }

        return response()->json([

            'equipmentWater' => $equipmentList,
        ]);
    }

    /**
     * Get resources from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getInternetSystemComponents($systemId)
    {
       $components = $this->extractInternetSystemComponents($systemId);

        if (!$components) {
            return response()->json(['message' => 'System not found'], 404);
        }

        return response()->json(['equipmentInternet' => $components]);
    }

    /**
     * Get resources from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getEnergyHolderSystemByCommunity($community_id, $flag)
    {
        $html = "<option disabled selected>Choose one...</option>";
        $htmlAffectedHouseholds = "<option disabled selected>Choose one...</option>";
        $systems = null;
        $userPublicEquipments = IncidentEquipment::where('is_archived', 0)
            ->where("incident_equipment_type_id", 2)
            ->orderBy('name', 'ASC')
            ->get(); 

        $households = DB::table('all_energy_meters')
            ->join('households', 'all_energy_meters.household_id', 'households.id')
            ->where('all_energy_meters.is_archived', 0)
            ->where("all_energy_meters.community_id", $community_id)
            ->orderBy('households.english_name', 'ASC')
            ->select('households.id as id', 'households.english_name')
            ->get();
 
        if($flag == "user") {

            $households = $households;
            $userPublicEquipments = $userPublicEquipments;
            
        } else if($flag == "public") {

            $households = DB::table('all_energy_meters')
                ->join('public_structures', 'all_energy_meters.public_structure_id', 'public_structures.id')
                ->where('all_energy_meters.is_archived', 0)
                ->where("all_energy_meters.community_id", $community_id)
                ->select('public_structures.id as id', 'public_structures.english_name')
                ->get();
            $userPublicEquipments = $userPublicEquipments;
        } else if($flag == "system") {

            $systems = DB::table('energy_systems')
                ->join('communities', 'energy_systems.community_id', 'communities.id')
                ->where("energy_systems.community_id", $community_id)
                ->select('energy_systems.id as id', 'energy_systems.name')
                ->get();
        }

        if($systems) {

            foreach ($systems as $system) {

                $html .= '<option value="'.$system->id.'">'.$system->name.'</option>';
            }

            foreach ($households as $affectedHousehold) {

                $htmlAffectedHouseholds .= '<option value="'.$affectedHousehold->id.'">'.$affectedHousehold->english_name.'</option>';
            }
        } else {

            foreach ($households as $household) {

                $html .= '<option value="'.$household->id.'">'.$household->english_name.'</option>';
            }    
        }

        return response()->json([
            'html' => $html, 
            'htmlAffectedHouseholds' => $htmlAffectedHouseholds,
            'userPublicEquipments' => $userPublicEquipments
        ]);
    }

    /**
     * Get resources from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getWaterHolderSystemByCommunity($community_id, $flag)
    {
        $html = "<option disabled selected>Choose one...</option>";
        $htmlAffectedHouseholds = "<option disabled selected>Choose one...</option>";
        $systems = null;
        $userPublicEquipments = IncidentEquipment::where('is_archived', 0)
            ->where("incident_equipment_type_id", 1)
            ->orderBy('name', 'ASC')
            ->get(); 
        
        $households = DB::table('all_water_holders')
            ->join('households', 'all_water_holders.household_id', 'households.id')
            ->where('all_water_holders.is_archived', 0)
            ->where("all_water_holders.community_id", $community_id)
            ->orderBy('households.english_name', 'ASC')
            ->select('households.id as id', 'households.english_name')
            ->get();

        if($flag == "user") {

            $households = $households;
            $userPublicEquipments = $userPublicEquipments;
            
        } else if($flag == "public") {

            $households = DB::table('all_water_holders')
                ->join('public_structures', 'all_water_holders.public_structure_id', 'public_structures.id')
                ->where('all_water_holders.is_archived', 0)
                ->where("all_water_holders.community_id", $community_id)
                ->select('public_structures.id as id', 'public_structures.english_name')
                ->get();
            $userPublicEquipments = $userPublicEquipments;
        } else if($flag == "system") {

            $systems = DB::table('water_systems')
                ->join('communities', 'water_systems.community_id', 'communities.id')
                ->where("water_systems.community_id", $community_id)
                ->select('water_systems.id as id', 'water_systems.name')
                ->get();
        }

        if($systems) {

            foreach ($systems as $system) {

                $html .= '<option value="'.$system->id.'">'.$system->name.'</option>';
            }

            foreach ($households as $affectedHousehold) {

                $htmlAffectedHouseholds .= '<option value="'.$affectedHousehold->id.'">'.$affectedHousehold->english_name.'</option>';
            }
        } else {

            foreach ($households as $household) {

                $html .= '<option value="'.$household->id.'">'.$household->english_name.'</option>';
            }    
        }

        return response()->json([
            'html' => $html, 
            'htmlAffectedHouseholds' => $htmlAffectedHouseholds,
            'userPublicEquipments' => $userPublicEquipments
        
        ]);
    }

    /**
     * Get resources from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getInternetHolderSystemByCommunity($community_id, $flag)
    {
        $html = "<option disabled selected>Choose one...</option>";
        $htmlAffectedHouseholds = "<option disabled selected>Choose one...</option>";
        $htmlAffectedAreas = "<option disabled selected>Choose one...</option>";
        $systems = null;
        $userPublicEquipments = IncidentEquipment::where('is_archived', 0)
            ->where("incident_equipment_type_id", 4)
            ->orderBy('name', 'ASC')
            ->get(); 
        
        $households = DB::table('internet_users')
            ->join('households', 'internet_users.household_id', 'households.id')
            ->where('internet_users.is_archived', 0)
            ->where("internet_users.community_id", $community_id)
            ->orderBy('households.english_name', 'ASC')
            ->select('households.id as id', 'households.english_name')
            ->get();

        if($flag == "user") {

            $households = $households;
            $userPublicEquipments = $userPublicEquipments;
        } else if($flag == "public") {

            $households = DB::table('internet_users')
                ->join('public_structures', 'internet_users.public_structure_id', 'public_structures.id')
                ->where('internet_users.is_archived', 0)
                ->where("internet_users.community_id", $community_id)
                ->select('public_structures.id as id', 'public_structures.english_name')
                ->get();
            $userPublicEquipments = $userPublicEquipments;
        } else if($flag == "system") {

            $systems = DB::table('internet_system_communities')
                ->join('communities', 'internet_system_communities.community_id', 'communities.id')
                ->join('internet_systems', 'internet_system_communities.internet_system_id', 'internet_systems.id')
                ->where("internet_system_communities.community_id", $community_id)
                ->select('internet_systems.id as id', 'internet_systems.system_name')
                ->get();

            $affectedAreas = Community::where('is_archived', 0)
                ->where('internet_service', 'yes')
                ->orderBy('english_name', 'ASC')
                ->get();
        }

        if($systems) {

            foreach ($systems as $system) {

                $html .= '<option value="'.$system->id.'">'.$system->system_name.'</option>';
            }

            foreach ($households as $affectedHousehold) {

                $htmlAffectedHouseholds .= '<option value="'.$affectedHousehold->id.'">'.$affectedHousehold->english_name.'</option>';
            }

            foreach ($affectedAreas as $affectedArea) {

                $htmlAffectedAreas .= '<option value="'.$affectedArea->id.'">'.$affectedArea->english_name.'</option>';
            }
        } else {

            foreach ($households as $household) {

                $html .= '<option value="'.$household->id.'">'.$household->english_name.'</option>';
            }    
        }

        return response()->json([
            'html' => $html, 
            'htmlAffectedHouseholds' => $htmlAffectedHouseholds,
            'htmlAffectedAreas' => $htmlAffectedAreas,
            'userPublicEquipments' => $userPublicEquipments
        ]);
    }

    /**
     * Get resources from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getIncidentStatusesByType($incident_id)
    {
        $html = "<option disabled selected>Choose one...</option>";
        
        $statuses = DB::table('all_incident_statuses')
            ->join('incidents', 'all_incident_statuses.incident_id', 'incidents.id')
            ->where("all_incident_statuses.incident_id", $incident_id)
            ->orderBy('all_incident_statuses.status', 'ASC')
            ->select('all_incident_statuses.id as id', 'all_incident_statuses.status')
            ->get();

        foreach ($statuses as $status) {

            $html .= '<option value="'. $status->id .'">'. $status->status .'</option>';
        }    
   
        return response()->json(['html' => $html]);
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteAllIncident(Request $request)
    {
        $id = $request->id;

        $allIncident = AllIncident::find($id);

        if($allIncident) {

            $allIncident->is_archived = 1;
            $allIncident->save();

            $response['success'] = 1;
            $response['msg'] = 'Incident Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */ 
    public function deleteAllIncidentStatus(Request $request)
    {
        $incidentStatus = AllIncidentOccurredStatus::find($request->id);

        if($incidentStatus->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Incident Status Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */ 
    public function deleteEnergyPhoto(Request $request)
    {
        $energyPhoto = AllEnergyIncidentPhoto::find($request->id);

        if($energyPhoto->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Energy Photo Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */ 
    public function deleteWaterPhoto(Request $request)
    {
        $waterPhoto = AllWaterIncidentPhoto::find($request->id);

        if($waterPhoto->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water Photo Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */ 
    public function deleteInternetPhoto(Request $request)
    {
        $internetPhoto = AllInternetIncidentPhoto::find($request->id);

        if($internetPhoto->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Internet Photo Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */ 
    public function deleteCameraPhoto(Request $request)
    {
        $cameraPhoto = AllCameraIncidentPhoto::find($request->id);

        if($cameraPhoto->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Camera Photo Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */ 
    public function deleteEnergyAffectedHousehold(Request $request)
    {
        $energyHousehold = AllEnergyIncidentAffectedHousehold::find($request->id);

        if($energyHousehold->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Energy Affected Household Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */ 
    public function deleteWaterAffectedHousehold(Request $request)
    {
        $waterHousehold = AllWaterIncidentAffectedHousehold::find($request->id);

        if($waterHousehold->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water Affected Household Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */ 
    public function deleteInternetAffectedHousehold(Request $request)
    {
        $internetHousehold = AllInternetIncidentAffectedHousehold::find($request->id);

        if($internetHousehold->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Internet Affected Household Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */ 
    public function deleteInternetAffectedArea(Request $request)
    {
        $internetArea = AllInternetIncidentAffectedArea::find($request->id);

        if($internetArea->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Internet Affected Area Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteEnergyEquipmentDamaged(Request $request)
    {
        $energyEqipment = AllEnergyIncidentDamagedEquipment::find($request->id);

        if($energyEqipment->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Energy Equipment Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteEnergySystemEquipmentDamaged(Request $request)
    {
        $energySystemEqipment = AllEnergyIncidentSystemDamagedEquipment::find($request->id);

        if($energySystemEqipment->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Energy System Equipment Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }


    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteWaterEquipmentDamaged(Request $request)
    {
        $waterEqipment = AllWaterIncidentDamagedEquipment::find($request->id);

        if($waterEqipment->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water Equipment Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteWaterSystemEquipmentDamaged(Request $request)
    {
        $waterSystemEqipment = AllWaterIncidentSystemDamagedEquipment::find($request->id);

        if($waterSystemEqipment->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water System Equipment Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteInternetEquipmentDamaged(Request $request)
    {
        $internetEqipment = AllInternetIncidentDamagedEquipment::find($request->id);

        if($internetEqipment->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Internet Equipment Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteInternetSystemEquipmentDamaged(Request $request)
    {
        $internetSystemEqipment = AllInternetIncidentSystemDamagedEquipment::find($request->id);

        if($internetSystemEqipment->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Internet System Equipment Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteCameraEquipmentDamaged(Request $request)
    {
        $cameraEqipment = AllCameraIncidentDamagedEquipment::find($request->id);

        if($cameraEqipment->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Camera Equipment Deleted successfully'; 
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
    public function export(Request $request) 
    {
        $request->validate([
            'file_type' => 'required|in:all,aggregated,donor,swo,ticket'
        ]);

        return Excel::download(new MainIncidentSheet($request), 'Incidents.xlsx');
    } 

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function exportAggregated(Request $request) 
    {

        return Excel::download(new AllAggregatedIncidents($request), 'All Aggregated Incidents.xlsx');
    }

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function import(Request $request) 
    {
      
    }
}
