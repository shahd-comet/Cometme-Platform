<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use App\Models\AllWaterHolder;
use App\Models\User;
use App\Models\BsfStatus;
use App\Models\HouseholdStatus;
use App\Models\Community;
use App\Models\CommunityWaterSource;
use App\Models\GridUser;
use App\Models\H2oSharedUser;
use App\Models\H2oStatus;
use App\Models\H2oUser;
use App\Models\Household;
use App\Models\WaterConnector;
use App\Models\WaterElectrical;
use App\Models\WaterFilter;
use App\Models\WaterPipe;
use App\Models\WaterPump;
use App\Models\WaterTap;
use App\Models\WaterValve;
use App\Models\WaterSystemConnector;
use App\Models\WaterSystemTap;
use App\Models\WaterSystemValve;
use App\Models\WaterSystemElectrical;  
use App\Models\WaterSystemCycle;
use App\Models\WaterSystemFilter;
use App\Models\WaterSystemPipe;
use App\Models\WaterSystemPump;
use App\Models\WaterSystemTank;
use App\Models\WaterHolderStatus;
use App\Models\WaterNetworkUser;
use App\Models\WaterTank;
use App\Models\WaterUser;
use App\Models\WaterSystem;
use App\Models\WaterSystemType;
use App\Models\H2oSystemIncident;
use App\Models\Incident;
use App\Models\IncidentStatus;
use App\Models\WaterSystemCable;
use App\Models\WaterSystemUpgrade;
use App\Models\WaterSystemUpgradeItem;
use App\Exports\Water\OldSystemHolders;
use App\Exports\Water\GridLargeHolders;
use App\Exports\Water\GridSmallHolders;
use App\Exports\Water\NetworkHolders;
use App\Exports\Water\WaterSystemExport;  
use Auth;
use DB;
use Route;
use DataTables;
use Excel;

class WaterSystemController extends Controller
{ 
    /**
     * Component types an upgrade can contain.
     */
    private const COMPONENTS = [
        'tank'      => ['label' => 'Tank',   'model' => WaterTank::class,      'fk' => 'water_tank_id'],
        'pump'      => ['label' => 'Pump',   'model' => WaterPump::class,      'fk' => 'water_pump_id'],
        'pipe'      => ['label' => 'Pipe',   'model' => WaterPipe::class,      'fk' => 'water_pipe_id'],
        'filter'    => ['label' => 'Filter', 'model' => WaterFilter::class,    'fk' => 'water_filter_id'],
        'connector' => ['label' => 'Connector',   'model' => WaterConnector::class, 'fk' => 'water_connector_id'],
        'tap'       => ['label' => 'Tap',    'model' => WaterTap::class,       'fk' => 'water_tap_id'],
        'valve'     => ['label' => 'Valve',  'model' => WaterValve::class,     'fk' => 'water_valve_id'],
        'electrical'=> ['label' => 'Electrical', 'model' => WaterElectrical::class, 'fk' => 'water_electrical_id'],
    ];

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {	
        if (Auth::guard('user')->user() != null) {

            if ($request->ajax()) { 

                $canManage = in_array(Auth::guard('user')->user()->user_type_id, [1, 2, 5, 11]);

                $upgradesCountSql = '(SELECT COUNT(*) FROM water_system_upgrades
                    WHERE water_system_upgrades.water_system_id = water_systems.id)';

                $data = DB::table('water_systems')
                    ->join('water_system_types', 'water_systems.water_system_type_id', 
                        'water_system_types.id')
                    ->select('water_systems.id as id', 'water_systems.name as name',
                        'water_systems.description', 'water_systems.year',
                        'water_system_types.id as type_id', 'water_system_types.type',
                        DB::raw($upgradesCountSql . ' as upgrades_count'),
                        'water_systems.created_at as created_at',
                        'water_systems.updated_at as updated_at');

                return Datatables::of($data)
                    ->addIndexColumn()
                    ->addColumn('action', function($row) use ($canManage) {

                        $view = "<a href='" . url('/water-system/' . $row->id) . "' class='ws-act view' title='View details'><i class='bx bx-show'></i></a>";

                        if (!$canManage) return $view;

                        $edit = "<a href='" . url('/water-system/' . $row->id . '/edit') . "' target='_blank' class='ws-act edit' title='Edit system'><i class='bx bx-edit'></i></a>";
                        $upgrade = "<a href='" . url('/water-system/' . $row->id . '/upgrade') . "' target='_blank' class='ws-act upgrade' title='Add upgrade'><i class='bx bx-trending-up'></i></a>";
                        $export = "<a href='" . url('/water-system/' . $row->id . '/export-components') . "' class='ws-act export' title='Export to Excel'><i class='bx bx-download'></i></a>";
                        $delete = "<a href='#' class='ws-act delete deleteWaterSystem' data-id='" . $row->id . "' title='Delete system'><i class='bx bx-trash'></i></a>";

                        return $view . $edit . $upgrade . $export . $delete;
                    })
                    ->addColumn('systemName', function($row) {

                        return "<a type='button' class='getWaterHolders text-info fw-semibold' data-id='" . $row->id . "' data-bs-toggle='modal' data-bs-target='#waterSystemHolderModal' >" . e($row->name) . "</a>";
                    })
                    ->editColumn('type', function($row) {

                        $colors = ['primary', 'info', 'success', 'warning', 'secondary', 'danger'];
                        $color = $colors[$row->type_id % count($colors)];

                        return "<span class='badge bg-label-" . $color . "'>" . e($row->type) . "</span>";
                    })
                    ->editColumn('description', function($row) {

                        return \Illuminate\Support\Str::limit($row->description, 90);
                    })
                    ->addColumn('upgrades', function($row) {

                        return $row->upgrades_count > 0
                            ? "<span class='badge rounded-pill bg-label-warning'><i class='bx bx-trending-up'></i> " . $row->upgrades_count . "</span>"
                            : "<span class='text-muted'>-</span>";
                    })
                    ->orderColumn('systemName', 'water_systems.name $1')
                    ->orderColumn('upgrades', 'upgrades_count $1')
                    // same year: the most recently added system first; no year: last
                    ->orderColumn('year', "(water_systems.year IS NULL OR water_systems.year = ''), water_systems.year $1, water_systems.id $1")
                    ->filter(function ($instance) use ($request, $upgradesCountSql) {

                        $search = $request->get('search');

                        if (!empty($search) && is_string($search)) {
                            $instance->where(function($w) use($search){
                                $w->orWhere('water_systems.name', 'LIKE', "%$search%")
                                ->orWhere('water_systems.description', 'LIKE', "%$search%")
                                ->orWhere('water_system_types.type', 'LIKE', "%$search%")
                                ->orWhere('water_systems.year', 'LIKE', "%$search%");
                            });
                        }

                        if ($request->filled('type_id')) {
                            $instance->where('water_system_types.id', $request->get('type_id'));
                        }

                        if ($request->get('upgraded') == 1) {
                            $instance->whereRaw($upgradesCountSql . ' > 0');
                        }
                    })
                ->rawColumns(['action', 'systemName', 'type', 'upgrades'])
                ->make(true);
            }
    
            $gridLarge = GridUser::selectRaw('SUM(grid_integration_large) AS sumLarge')
                ->first();
            $gridSmall = GridUser::selectRaw('SUM(grid_integration_small) AS sumSmall')
                ->first();
            $h2oSystem = H2oUser::selectRaw('SUM(number_of_h20) AS h2oSystem')
                ->first();
            
            $waterArray[] = ['System Type', 'Total'];
            
            for($key=0; $key <=3; $key++) {
                if($key == 1) $waterArray[$key] = ["Grid Large", $gridLarge->sumLarge];
                if($key == 2) $waterArray[$key] = ["Grid Small", $gridSmall->sumSmall];
                if($key == 3) $waterArray[$key] = ["H2O System", $h2oSystem->h2oSystem];
            }
    
            $h2oIncidentsNumber = H2oSystemIncident::count();
    
            // H2O incidents
            $dataIncidents = DB::table('h2o_system_incidents')
                ->join('communities', 'h2o_system_incidents.community_id', '=', 'communities.id')
                ->join('sub_regions', 'communities.sub_region_id', '=', 'sub_regions.id')
                ->join('incidents', 'h2o_system_incidents.incident_id', '=', 'incidents.id')
                ->join('incident_statuses', 'h2o_system_incidents.incident_status_id', 
                    '=', 'incident_statuses.id')
                ->select(
                    DB::raw('incident_statuses.name as name'),
                    DB::raw('count(*) as number'))
                ->groupBy('incident_statuses.name')
                ->get();
    
            $arrayIncidents[] = ['English Name', 'Number'];
            
            foreach($dataIncidents as $key => $value) {
    
                $arrayIncidents[++$key] = [$value->name, $value->number];
            }

            // Summary cards + type filter on the list page
            $systemsCount = WaterSystem::count();
            $upgradesCount = WaterSystemUpgrade::count();
            $upgradedSystems = WaterSystemUpgrade::distinct()->count('water_system_id');
            $waterSystemTypes = WaterSystemType::orderBy('type', 'ASC')->get();

            // Summary tab: water systems per type (types with no system show 0)
            $systemsByType = DB::table('water_system_types')
                ->leftJoin('water_systems', 'water_systems.water_system_type_id', 'water_system_types.id')
                ->select('water_system_types.id', 'water_system_types.type',
                    DB::raw('COUNT(water_systems.id) as number'))
                ->groupBy('water_system_types.id', 'water_system_types.type')
                ->orderBy('water_system_types.type')
                ->get();

            // Summary tab: water holders
            $summaryHolders = [
                'total_holders'   => AllWaterHolder::where('is_archived', 0)->count(),
                'h2o_users'       => H2oUser::where('is_archived', 0)->count(),
                'h2o_systems'     => (int) H2oUser::where('is_archived', 0)->sum('number_of_h20'),
                'grid_users'      => GridUser::where('is_archived', 0)->count(),
                'grid_large'      => (int) GridUser::where('is_archived', 0)->sum('grid_integration_large'),
                'grid_small'      => (int) GridUser::where('is_archived', 0)->sum('grid_integration_small'),
                'network_users'   => WaterNetworkUser::where('is_archived', 0)->count(),
            ];

            // Summary tab: water incidents
            $waterIncidents = DB::table('all_water_incidents')
                ->join('all_incidents', 'all_water_incidents.all_incident_id', 'all_incidents.id')
                ->where('all_incidents.is_archived', 0);

            $summaryIncidents = [
                'total'   => (clone $waterIncidents)->count(),
                'systems' => (clone $waterIncidents)->whereNotNull('all_water_incidents.water_system_id')->count(),
                'holders' => (clone $waterIncidents)->whereNotNull('all_water_incidents.all_water_holder_id')->count(),
                'systems_affected' => (clone $waterIncidents)->whereNotNull('all_water_incidents.water_system_id')
                    ->distinct()->count('all_water_incidents.water_system_id'),
            ];

            return view('system.water.index', compact('h2oIncidentsNumber', 'systemsCount',
                'upgradesCount', 'upgradedSystems', 'waterSystemTypes', 'systemsByType',
                'summaryHolders', 'summaryIncidents'))
            ->with(
                'waterSystemTypeData', json_encode($waterArray))
            ->with('h2oIncidents', json_encode($arrayIncidents));
            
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
        $waterSystemTypes = WaterSystemType::all();
        $communities = Community::where('is_archived', 0)
            ->orderBy('english_name', 'ASC')
            ->get();

        $waterTanks = WaterTank::orderBy('model', 'ASC')->get();
        $waterPumps = WaterPump::orderBy('model', 'ASC')->get();
        $waterPipes = WaterPipe::orderBy('model', 'ASC')->get();
        $waterFilters = WaterFilter::orderBy('model', 'ASC')->get();
        $waterConnectors = WaterConnector::orderBy('model', 'ASC')->get();
        $waterSystemCycles = WaterSystemCycle::orderBy('name', 'ASC')->get();

        return view('system.water.create', compact('waterSystemTypes', 'communities', 'waterTanks', 'waterPumps',
            'waterPipes', 'waterFilters', 'waterConnectors', 'waterSystemCycles'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {       
        // Get Last comet_id
        $last_comet_id = WaterSystem::latest('id')->value('comet_id');

        $waterSystem = new WaterSystem();
        $waterSystem->comet_id = ++$last_comet_id;
        $waterSystem->fake_meter_number = 'WS' . ++$last_comet_id;
        $waterSystem->water_system_type_id = $request->water_system_type_id;
        $waterSystem->name = $request->name;
        $waterSystem->description = $request->description;
        if($request->water_system_cycle_id) $waterSystem->water_system_cycle_id = $request->water_system_cycle_id;
        $waterSystem->year = $request->year;
        $waterSystem->notes = $request->notes;
        $waterSystem->save();

        if($request->community_id && $request->water_system_type_id == 4) {

            $waterSystem->community_id = $request->community_id;
            $waterSystem->save();

            $community = Community::findOrFail($request->community_id);
            $community->water_service = "Yes";
            $community->save();

            // Statuses to exclude
            $excludedStatuses = ['Left', 'Displaced', 'On Hold'];
            $excludedStatusIds = HouseholdStatus::whereIn('status', $excludedStatuses)->pluck('id')->toArray();

            $households = Household::where("is_archived", 0)
                ->where("community_id", $request->community_id)
                ->whereNotIn("household_status_id", $excludedStatusIds)
                ->orderBy('english_name', 'ASC')
                ->get();

            foreach($households as $household) {

                $confirmed = "Confirmed";
                $confirmedStatus = WaterHolderStatus::where('status', 'like', '%' . $confirmed. '%')->first(); 

                $household->water_service = "Yes";
                $household->water_system_status = "Served";
                $household->water_system_cycle_id = $request->water_system_cycle_id;
                $household->water_holder_status_id = $confirmedStatus->id;
                $household->save();

                $exist = AllWaterHolder::where("household_id", $household->id)->first();
                $existNetwork = WaterNetworkUser::where("household_id", $household->id)->first();

                $createForCompound = true;

                if($request->compound_id) {
                    // Check if household belongs to this compound
                    $link = DB::table('compound_households')
                        ->where('is_archived', 0)
                        ->where('household_id', $household->id)
                        ->where('compound_id', $request->compound_id)
                        ->first();

                    if(!$link) {
                        $createForCompound = false;
                    }
                }

                if(!$exist && $createForCompound) {

                    $allWaterHolder = new AllWaterHolder();
                    $allWaterHolder->is_main = "Yes";
                    $allWaterHolder->household_id = $household->id;
                    $allWaterHolder->community_id = $request->community_id;
                    $allWaterHolder->water_system_id = $waterSystem->id;
                    $allWaterHolder->save();
                }

                if(!$existNetwork && $createForCompound) {

                    $networkUser = new WaterNetworkUser();
                    $networkUser->household_id = $household->id;
                    $networkUser->community_id = $request->community_id;
                    $networkUser->compound_id = $request->compound_id;
                    $networkUser->save();
                }
            }
        }

        return redirect('/water-system')
            ->with('message', 'New Water System Added Successfully!');
    }

    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function editPage($id)
    {
        $waterSystem = WaterSystem::findOrFail($id);

        return response()->json($waterSystem);
    }

    /**
     * Show the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function showPage($id)
    {
        $waterSystem = WaterSystem::findOrFail($id);

        return response()->json($waterSystem);
    }

    /**
     * Show the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $waterSystem = WaterSystem::findOrFail($id);

        // Components
        $components = [
            'waterSystemConnectors' => [
                'pivot' => 'water_system_connectors',
                'table' => 'water_connectors',
                'foreign_key' => 'water_connector_id',
                'units' => 'connector_units',
                'cost' => 'connector_costs',
            ],
            'waterSystemFilters' => [
                'pivot' => 'water_system_filters',
                'table' => 'water_filters',
                'foreign_key' => 'water_filter_id',
                'units' => 'filter_units',
                'cost' => 'filter_costs',
            ],
            'waterSystemPipes' => [
                'pivot' => 'water_system_pipes',
                'table' => 'water_pipes',
                'foreign_key' => 'water_pipe_id',
                'units' => 'pipe_units',
                'cost' => 'pipe_costs',
            ],
            'waterSystemPumps' => [
                'pivot' => 'water_system_pumps',
                'table' => 'water_pumps',
                'foreign_key' => 'water_pump_id',
                'units' => 'pump_units',
                'cost' => 'pump_costs',
            ],
            'waterSystemTanks' => [
                'pivot' => 'water_system_tanks',
                'table' => 'water_tanks',
                'foreign_key' => 'water_tank_id',
                'units' => 'tank_units',
                'cost' => 'tank_costs',
            ],
            'waterSystemTaps' => [
                'pivot' => 'water_system_taps',
                'table' => 'water_taps',
                'foreign_key' => 'water_tap_id',
                'units' => 'tap_units',
                'cost' => 'tap_costs',
            ],
            'waterSystemValves' => [
                'pivot' => 'water_system_valves',
                'table' => 'water_valves',
                'foreign_key' => 'water_valve_id',
                'units' => 'valve_units',
                'cost' => 'valve_costs',
            ],
            'waterSystemElectricals' => [
                'pivot' => 'water_system_electricals',
                'table' => 'water_electricals',
                'foreign_key' => 'water_electrical_id',
                'units' => 'electrical_units',
                'cost' => 'electrical_costs',
            ],
        ];

        // Installation components
        $data = [];

        foreach ($components as $key => $component) {

            $pivot = $component['pivot'];
            $table = $component['table'];

            $data[$key] = DB::table($pivot)
                ->join($table, "$pivot.{$component['foreign_key']}", '=', "$table.id")
                ->where("$pivot.water_system_id", $id)
                ->select(
                    "$table.model as model",
                    "$table.brand as brand",
                    "$pivot.{$component['units']} as units",
                    "$pivot.{$component['cost']} as cost"
                )
                ->get();
        }

        // Cables
        $cables = DB::table('water_system_cables')
            ->where('water_system_id', $id)
            ->select('id', 'unit', 'cost')
            ->get();

        // Upgrades (newest first), each with its items grouped by component
        // NOTE: change 'year' to your actual column name if different.
        $waterSystemUpgrades = WaterSystemUpgrade::where('water_system_id', $id)
            ->orderByDesc('year')
            ->get()
            ->map(function ($upgrade) use ($components) {

                $grouped = [];

                foreach ($components as $key => $c) {

                    $rows = DB::table('water_system_upgrade_items')
                        ->join(
                            $c['table'],
                            "water_system_upgrade_items.{$c['foreign_key']}",
                            '=',
                            "{$c['table']}.id"
                        )
                        ->where('water_system_upgrade_items.water_system_upgrade_id', $upgrade->id)
                        ->select(
                            "{$c['table']}.model as model",
                            "{$c['table']}.brand as brand",
                            'water_system_upgrade_items.unit as units',
                            'water_system_upgrade_items.cost as cost'
                        )
                        ->get();

                    if ($rows->isNotEmpty()) {
                        $grouped[$key] = $rows;
                    }
                }

                $upgrade->grouped_items = $grouped;
                $upgrade->total_cost = collect($grouped)
                    ->flatten()
                    ->sum(fn ($i) => ($i->cost ?? 0) * ($i->units ?? 0));

                return $upgrade;
            });

        return view('system.water.show', compact('waterSystem', 'waterSystemUpgrades', 'data', 'cables'));
    }

    /**
     * The installation component types of a water system.
     *  catalog : the model (null for cables)
     *  pivot   : the model of the water_system_* table
     *  fk      : column on the pivot that points to the catalog row
     *  units / cost : the pivot's quantity and price columns
     */
    private function componentTypes(): array
    {
        return [
            'tank' => [
                'label' => 'Tank', 'catalog' => WaterTank::class, 'pivot' => WaterSystemTank::class,
                'fk' => 'water_tank_id', 'units' => 'tank_units', 'cost' => 'tank_costs',
            ],
            'pump' => [
                'label' => 'Pump', 'catalog' => WaterPump::class, 'pivot' => WaterSystemPump::class,
                'fk' => 'water_pump_id', 'units' => 'pump_units', 'cost' => 'pump_costs',
            ],
            'pipe' => [
                'label' => 'Pipe', 'catalog' => WaterPipe::class, 'pivot' => WaterSystemPipe::class,
                'fk' => 'water_pipe_id', 'units' => 'pipe_units', 'cost' => 'pipe_costs',
            ],
            'filter' => [
                'label' => 'Filter', 'catalog' => WaterFilter::class, 'pivot' => WaterSystemFilter::class,
                'fk' => 'water_filter_id', 'units' => 'filter_units', 'cost' => 'filter_costs',
            ],
            'connector' => [
                'label' => 'Connector', 'catalog' => WaterConnector::class, 'pivot' => WaterSystemConnector::class,
                'fk' => 'water_connector_id', 'units' => 'connector_units', 'cost' => 'connector_costs',
            ],
            'tap' => [
                'label' => 'Tap', 'catalog' => WaterTap::class, 'pivot' => WaterSystemTap::class,
                'fk' => 'water_tap_id', 'units' => 'tap_units', 'cost' => 'tap_costs',
            ],
            'valve' => [
                'label' => 'Valve', 'catalog' => WaterValve::class, 'pivot' => WaterSystemValve::class,
                'fk' => 'water_valve_id', 'units' => 'valve_units', 'cost' => 'valve_costs',
            ],
            'electrical' => [
                'label' => 'Electrical', 'catalog' => WaterElectrical::class, 'pivot' => WaterSystemElectrical::class,
                'fk' => 'water_electrical_id', 'units' => 'electrical_units', 'cost' => 'electrical_costs',
            ],
            'cable' => [
                'label' => 'Cable', 'catalog' => null, 'pivot' => WaterSystemCable::class,
                'fk' => null, 'units' => 'unit', 'cost' => 'cost',
            ],
        ];
    }

    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $waterSystem = WaterSystem::findOrFail($id);
        $waterSystemTypes = WaterSystemType::all();
        $communities = Community::where('is_archived', 0)
            ->orderBy('english_name', 'ASC')
            ->get();
        $waterSystemCycles = WaterSystemCycle::orderBy('name', 'ASC')->get();

        // $catalog = parts available per type, $items = what this system already has
        $catalog = [];
        $items = [];

        foreach ($this->componentTypes() as $type => $c) {

            $catalog[$type] = [
                'label'  => $c['label'],
                'simple' => $c['catalog'] === null,
                'models' => $c['catalog']
                    ? $c['catalog']::orderBy('model', 'ASC')->get(['id', 'model', 'brand'])
                    : [],
            ];

            $pivot = $c['pivot'];

            foreach ($pivot::where('water_system_id', $id)->get() as $row) {
                $items[] = [
                    'id'       => $row->id,
                    'type'     => $type,
                    'model_id' => $c['fk'] ? $row->{$c['fk']} : null,
                    'unit'     => $row->{$c['units']},
                    'cost'     => $row->{$c['cost']},
                ];
            }
        }

        return view('system.water.edit', compact('waterSystem', 'waterSystemTypes', 'communities',
            'waterSystemCycles', 'catalog', 'items'));
    }

    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request $request, int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        // Validate the components first, so nothing is saved if they are invalid
        $items = null;

        if ($request->has('components_present')) {

            $validated = $request->validate($this->componentRules(), $this->componentMessages());
            $items = $validated['items'] ?? [];

            foreach ($items as $item) {
                if ($item['type'] !== 'cable' && empty($item['model_id'])) {
                    throw ValidationException::withMessages([
                        'items' => 'Choose a model for every component row.',
                    ]);
                }
            }
        }

        $waterSystem = WaterSystem::findOrFail($id);
        if($request->water_system_type_id) $waterSystem->water_system_type_id = $request->water_system_type_id;
        if($request->name) $waterSystem->name = $request->name;
        if($request->description) $waterSystem->description = $request->description;
        if($request->water_system_cycle_id) $waterSystem->water_system_cycle_id = $request->water_system_cycle_id;
        if($request->year) $waterSystem->year = $request->year;
        if($request->notes) $waterSystem->notes = $request->notes;
        $waterSystem->save();

        if($request->community_id && $request->water_system_type_id == 4) {

            $waterSystem->community_id = $request->community_id;
            $waterSystem->save();

            $left = "Left";
            $leftStatus = HouseholdStatus::where('status', 'like', '%' . $left. '%')->first(); 

            $households = Household::where("is_archived", 0)
                ->where("community_id", $request->community_id)
                ->where("household_status_id", "!=", $leftStatus->id)
                ->orderBy('english_name', 'ASC')
                ->get();

            foreach($households as $household) {

                $complete = "Completed";
                $completedStatus = WaterHolderStatus::where('status', 'like', '%' . $complete. '%')->first(); 

                $household->water_service = "Yes";
                $household->water_system_status = "Served";
                $household->water_system_cycle_id = $request->water_system_cycle_id;
                $household->water_holder_status_id = $completedStatus->id;
                $household->save();

                $exist = AllWaterHolder::where("household_id", $household->id)->first();
                if($exist) {

                } else {

                    $allWaterHolder = new AllWaterHolder();
                    $allWaterHolder->is_main = "Yes";
                    $allWaterHolder->household_id = $household->id;
                    $allWaterHolder->community_id = $request->community_id;
                    $allWaterHolder->water_system_id = $waterSystem->id;
                    $allWaterHolder->save();
                }
            }
        }

        if ($items !== null) {
            $this->syncComponents($waterSystem->id, $items);
        }

        return redirect('/water-system')->with('message', 'Water System Updated Successfully!');
    }

    private function componentRules(): array
    {
        return [
            'items'            => 'nullable|array',
            'items.*.id'       => 'nullable|integer',
            'items.*.type'     => 'required|in:' . implode(',', array_keys($this->componentTypes())),
            'items.*.model_id' => 'nullable|integer',
            'items.*.unit'     => 'required|numeric|min:0',
            'items.*.cost'     => 'required|numeric|min:0',
        ];
    }

    private function componentMessages(): array
    {
        return [
            'items.*.unit.required' => 'Enter the units for every component row.',
            'items.*.cost.required' => 'Enter the cost for every component row.',
        ];
    }

    /**
     * Make the database match the form:
     *  - rows with an id        -> updated in place
     *  - rows without an id     -> created
     *  - saved rows not in form -> deleted (the user removed them)
     */
    private function syncComponents($systemId, array $items): void
    {
        DB::transaction(function () use ($systemId, $items) {

            $byType = collect($items)->groupBy('type');

            foreach ($this->componentTypes() as $type => $c) {

                $pivot = $c['pivot'];
                $keepIds = [];

                foreach ($byType->get($type, collect()) as $item) {

                    $row = !empty($item['id'])
                        ? $pivot::where('water_system_id', $systemId)->find($item['id'])
                        : null;

                    if (!$row) {
                        $row = new $pivot;
                        $row->water_system_id = $systemId;
                    }

                    if ($c['fk']) {
                        $row->{$c['fk']} = $item['model_id'];
                    }
                    $row->{$c['units']} = $item['unit'];
                    $row->{$c['cost']}  = $item['cost'];
                    $row->save();

                    $keepIds[] = $row->id;
                }

                $pivot::where('water_system_id', $systemId)
                    ->whereNotIn('id', $keepIds)
                    ->delete();
            }
        });
    }


    /**
     * Get resources.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function incidentH2oDetails(Request $request)
    {
        $incidentStatus = $request->selected_data;

        $status = IncidentStatus::where("name", $incidentStatus)->first();
        $status_id = $status->id;

        $dataIncidents = DB::table('h2o_system_incidents')
            ->join('communities', 'h2o_system_incidents.community_id', '=', 'communities.id')
            ->join('h2o_users', 'h2o_system_incidents.h2o_user_id', '=', 'h2o_users.id')
            ->join('households', 'h2o_users.household_id', '=', 'households.id')
            ->join('incidents', 'h2o_system_incidents.incident_id', '=', 'incidents.id')
            ->join('incident_statuses', 'h2o_system_incidents.incident_status_id', 
                '=', 'incident_statuses.id')
            ->where("h2o_system_incidents.incident_status_id", $status_id)
            ->select("communities.english_name as community_name", "h2o_system_incidents.date",
                "incidents.english_name as incident", "households.english_name as household",
                "h2o_system_incidents.equipment")
            ->get();

        $response = $dataIncidents; 
      
        return response()->json($response); 
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteWaterSystem (Request $request)
    {
        $id = $request->id;

        $waterSystem = WaterSystem::find($id);

        $households = Household::where("community_id", $waterSystem->community_id)->get();

        foreach($households as $household) {

            $household->water_service = "No";
            $household->water_system_status = "Not Served";
            $household->water_system_cycle_id = null;
            $household->water_holder_status_id = null;
            $household->save();
        }

        if($waterSystem->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water System Deleted successfully'; 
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
    public function deleteTank(Request $request)
    {
        $id = $request->id;

        $waterSystemTank = WaterSystemTank::find($id);

        if($waterSystemTank->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water Tank Deleted successfully'; 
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
    public function deletePipe(Request $request)
    {
        $id = $request->id;

        $waterSystemPipe = WaterSystemPipe::find($id);

        if($waterSystemPipe->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water Pipe Deleted successfully'; 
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
    public function deletePump(Request $request)
    {
        $id = $request->id;

        $waterSystemPump = WaterSystemPump::find($id);

        if($waterSystemPump->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water Pump Deleted successfully'; 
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
    public function deleteConnector(Request $request)
    {
        $id = $request->id;

        $waterSystemConnector = WaterSystemConnector::find($id);

        if($waterSystemConnector->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water Connector Deleted successfully'; 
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
    public function deleteFilter(Request $request)
    {
        $id = $request->id;

        $waterSystemFilter = WaterSystemFilter::find($id);

        if($waterSystemFilter->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water Filter Deleted successfully'; 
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
    public function deleteTap(Request $request)
    {
        $id = $request->id;

        $waterSystemTap = WaterSystemTap::find($id);

        if($waterSystemTap->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water Tap Deleted successfully'; 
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
    public function deleteValve(Request $request)
    {
        $id = $request->id;

        $waterSystemValve = WaterSystemValve::find($id);

        if($waterSystemValve->delete()) {

            $response['success'] = 1;
            $response['msg'] = 'Water Valve Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Get the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function getWaterHolders($id)
    {
        $waterSystem = WaterSystem::findOrFail($id);
        $data = null;

        if($id == 1) {

            $data = DB::table('all_water_holders')
                ->join('communities', 'all_water_holders.community_id', 'communities.id')
                ->leftJoin('h2o_public_structures', 'all_water_holders.public_structure_id', 
                    'h2o_public_structures.public_structure_id')
                ->leftJoin('h2o_users', 'h2o_users.household_id', 'all_water_holders.household_id')
                ->join('h2o_statuses', 'h2o_users.h2o_status_id', 'h2o_statuses.id')
                ->select(
                    'communities.id',
                    'communities.english_name as community',
                    DB::raw('COUNT(DISTINCT h2o_users.id) as number_of_users'),
                    DB::raw('COUNT(DISTINCT h2o_public_structures.public_structure_id) as number_of_structures'),
                    DB::raw('COUNT(DISTINCT h2o_users.id) + COUNT(DISTINCT h2o_public_structures.public_structure_id) 
                    as total_number_of_holders')
                )
                ->groupBy('communities.id')
                ->get();
        } else if($id == 2) {

            $data = DB::table('all_water_holders')
                ->join('communities', 'all_water_holders.community_id', 'communities.id')
                ->LeftJoin('grid_public_structures', 'all_water_holders.public_structure_id', 
                    'grid_public_structures.public_structure_id')
                ->LeftJoin('grid_users', 'all_water_holders.household_id', 'grid_users.household_id')
                ->where('all_water_holders.is_archived', 0)
                ->where('grid_users.grid_integration_large', '!=', 0)
                ->select(
                    'communities.id',
                    'communities.english_name as community',
                    DB::raw('COUNT(DISTINCT grid_users.id) as number_of_users'),
                    DB::raw('COUNT(DISTINCT grid_public_structures.public_structure_id) as number_of_structures'),
                    DB::raw('COUNT(DISTINCT grid_users.id) + COUNT(DISTINCT grid_public_structures.public_structure_id) 
                    as total_number_of_holders')
                )
                ->groupBy('communities.id')
                ->get();
        } else if($id == 3) {

            $data = DB::table('all_water_holders')
                ->join('communities', 'all_water_holders.community_id', 'communities.id')
                ->LeftJoin('grid_public_structures', 'all_water_holders.public_structure_id', 
                    'grid_public_structures.public_structure_id')
                ->LeftJoin('grid_users', 'all_water_holders.household_id', 'grid_users.household_id')
                ->where('all_water_holders.is_archived', 0)
                ->where('grid_users.grid_integration_small', '!=', 0)
                ->select(
                    'communities.id',
                    'communities.english_name as community',
                    DB::raw('COUNT(DISTINCT grid_users.id) as number_of_users'),
                    DB::raw('COUNT(DISTINCT grid_public_structures.public_structure_id) as number_of_structures'),
                    DB::raw('COUNT(DISTINCT grid_users.id) + COUNT(DISTINCT grid_public_structures.public_structure_id) 
                    as total_number_of_holders')
                )
                ->groupBy('communities.id')
                ->get();
        } else {
            
            if($waterSystem->community_id) {

                $data = DB::table('all_water_holders')
                    ->join('communities', 'all_water_holders.community_id', 'communities.id')
                    ->where('all_water_holders.is_archived', 0)
                    ->where('communities.id', $waterSystem->community_id)
                    ->select(
                        'communities.id',
                        'communities.english_name as community',
                        DB::raw('COUNT(DISTINCT all_water_holders.household_id) as total_number_of_holders')
                    )
                    ->groupBy('communities.id')
                    ->get();
            }
        }

        $response['waterSystem'] = $waterSystem;
        $response['data'] = $data;

        return response()->json($response);
    }

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function exportWaterHolders(Request $request) 
    {
        $id = $request->input('water_system_id');
        if($id == 1) return Excel::download(new OldSystemHolders($id), 'old_system_holders.xlsx');
        else if($id == 2)  return Excel::download(new GridLargeHolders($id), 'grid_large_holders.xlsx');
        else if($id == 3)  return Excel::download(new GridSmallHolders($id), 'grid_small_holders.xlsx');
        else return Excel::download(new NetworkHolders($id), 'network_holders.xlsx');
    }

     /**
     * Download ONE water system (Summary + Installation + Upgrades) as Excel.
     */
    public function exportSystemComponents($id)
    {
        $waterSystem = WaterSystem::findOrFail($id);

        $fileName = 'water_system_' . $waterSystem->id . '_' . now()->format('Y-m-d') . '.xlsx';

        return Excel::download(new WaterSystemExport($waterSystem->id), $fileName);
    }

    /**
     * Download ALL water systems in one Excel file.
     */
    public function exportAllSystemComponents()
    {
        $fileName = 'water_systems_' . now()->format('Y-m-d') . '.xlsx';

        return Excel::download(new WaterSystemExport(), $fileName);
    }
}
