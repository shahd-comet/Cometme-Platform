<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\Services\DisplacedHouseholdInsights;
use App\Services\SharedMeterService;
use App\Services\CommunityStatusSync;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Auth;
use DB;
use Route;
use App\Models\AllEnergyMeter;
use App\Models\Donor;
use App\Models\Community;
use App\Models\CommunityHousehold;
use App\Models\DisplacedCommunity;
use App\Models\CommunityStatus;
use App\Models\Household;
use App\Models\HouseholdMeter;
use App\Models\MeterCase;
use App\Models\HouseholdStatus;
use App\Models\AllEnergyMeterDonor;
use App\Models\DisplacedHousehold;
use App\Models\DisplacedHouseholdStatus;
use App\Models\EnergySystemType;
use App\Models\EnergySystem;
use App\Models\FbsUserIncident;
use App\Models\SubRegion;
use App\Exports\Displaced\DisplacedHouseholdExport;
use Carbon\Carbon;
use DataTables;
use Excel;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;


class DisplacedHouseholdController extends Controller
{

    private function generateActionButtons($row, bool $canEdit)
    {
        $details = "<a type='button' class='viewDisplacedHouseholdButton' data-id='" . $row->id . "'><i class='fa-solid fa-eye text-primary'></i></a>";

        if (!$canEdit) {
            return $details;
        }

        $update = "<a type='button' class='updateDisplacedHousehold' data-id='" . $row->id . "'><i class='fa-solid fa-pen-to-square text-success'></i></a>";
        $delete = "<a type='button' class='deleteDisplacedHousehold' data-id='" . $row->id . "'><i class='fa-solid fa-trash text-danger'></i></a>";
        $holder = '';

        if (!empty($row->energy_holder_id)) {
            $holder = "<a href='" . route('all-meter.edit', $row->energy_holder_id) . "' target='_blank' title='Edit Energy Holder'><i class='fa-solid fa-bolt text-warning'></i></a>";
        }

        return $details . ' ' . $update . ' ' . $delete . ' ' . $holder;
    }

    /**
     * Server-side list for the "Displaced families" tab.
     *
     * Why the old version was slow:
     *  1. It looped over EVERY displaced household on EVERY request (a DataTables page change,
     *     a search keystroke, a sort), loading relations, running 2 counts and saving rows.
     *     That bookkeeping now runs from DisplacedSummaryController, at most every few minutes.
     *  2. It joined a grouped copy of all_energy_meters and then did GROUP BY + COUNT(DISTINCT).
     *     Every join here is one-to-one, so neither is needed. The energy holder id is a
     *     subquery that MySQL only evaluates for the rows on the current page.
     *  3. Sorting was always "latest id" and page length was unbounded.
     */
    public function index(Request $request)
    {
        $user = Auth::guard('user')->user();

        if ($user == null) {
            return view('errors.not-found');
        }

        if (!$request->ajax()) {
            return redirect('/displaced-summary');
        }

        $canEdit = !in_array($user->user_type_id, [7, 8, 11]);

        $query = DB::table('displaced_households as dh')
            ->join('communities as oc', 'dh.old_community_id', '=', 'oc.id')
            ->join('households as h', 'dh.household_id', '=', 'h.id')
            ->leftJoin('communities as nc', 'dh.new_community_id', '=', 'nc.id')
            ->leftJoin('sub_regions as sr', 'dh.sub_region_id', '=', 'sr.id')
            ->where('dh.is_archived', 0);

        $query->when($request->input('filter'), fn ($q, $v) => $q->where('oc.id', $v))
            ->when($request->input('second_filter'), fn ($q, $v) => $q->where('nc.id', $v))
            ->when($request->input('third_filter'), fn ($q, $v) => $q->where('sr.id', $v));

        $search = trim((string) $request->input('search.value'));
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $like = '%' . $search . '%';
                $w->where('h.english_name', 'LIKE', $like)
                    ->orWhere('h.arabic_name', 'LIKE', $like)
                    ->orWhere('oc.english_name', 'LIKE', $like)
                    ->orWhere('oc.arabic_name', 'LIKE', $like)
                    ->orWhere('nc.english_name', 'LIKE', $like)
                    ->orWhere('nc.arabic_name', 'LIKE', $like)
                    ->orWhere('sr.english_name', 'LIKE', $like)
                    ->orWhere('sr.arabic_name', 'LIKE', $like);
            });
        }

        // The five fields every record must have. SQL for "this one is empty":
        $empty = [
            'date'             => "(dh.displacement_date IS NULL OR dh.displacement_date = '0000-00-00')",
            'area'             => "(dh.area IS NULL OR dh.area = '')",
            'region'           => '(dh.sub_region_id IS NULL OR dh.sub_region_id = 0)',
            'system retrieved' => "(dh.system_retrieved IS NULL OR dh.system_retrieved = '')",
            'status'           => '(dh.displaced_household_status_id IS NULL)',
        ];

        // ?incomplete=1       -> any of the five is empty
        // ?incomplete=minimal -> only the old community and the date are filled in
        $incomplete = $request->input('incomplete');
        if ($incomplete === '1') {
            $query->whereRaw('(' . implode(' OR ', $empty) . ')');
        } elseif ($incomplete === 'minimal') {
            $query->whereRaw('NOT ' . $empty['date'])
                ->whereRaw(implode(' AND ', [$empty['area'], $empty['region'], $empty['system retrieved'], $empty['status']]))
                ->whereNull('dh.new_community_id');
        }

        $hasFilters = $search !== '' || $incomplete
            || $request->filled('filter') || $request->filled('second_filter') || $request->filled('third_filter');

        // Names of the empty fields, shown in the "Missing information" column.
        $missingSql = 'CONCAT_WS(\', \', ' . implode(', ', array_map(
            fn ($label, $sql) => "IF({$sql}, '{$label}', NULL)",
            array_keys($empty),
            $empty
        )) . ') as missing_fields';

        $totalRecords    = DB::table('displaced_households')->where('is_archived', 0)->count();
        $filteredRecords = $hasFilters ? (clone $query)->count() : $totalRecords;

        // Sorting: only these columns, in the same order as the table headers.
        $sortable = [
            0 => 'h.english_name',
            1 => 'oc.english_name',
            2 => 'sr.english_name',
            3 => 'nc.english_name',
        ];
        $orderIndex = (int) $request->input('order.0.column', -1);
        $direction  = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';

        if (isset($sortable[$orderIndex])) {
            $query->orderBy($sortable[$orderIndex], $direction)->orderByDesc('dh.id');
        } else {
            $query->orderByDesc('dh.id');
        }

        $length = (int) $request->input('length', 25);
        $length = $length > 0 ? min($length, 100) : 25;

        $data = $query->select(
                'h.english_name as english_name',
                'dh.id as id',
                'dh.created_at as created_at',
                'dh.updated_at as updated_at',
                'oc.english_name as old_community',
                'nc.english_name as new_community',
                'sr.english_name as region',
                DB::raw($missingSql),
                DB::raw("(SELECT MAX(m.id) FROM all_energy_meters m
                          WHERE m.household_id = dh.household_id
                            AND m.is_archived = 0 AND m.is_main = 'Yes') as energy_holder_id")
            )
            ->offset((int) $request->input('start', 0))
            ->limit($length)
            ->get();

        foreach ($data as $row) {
            $row->action = $this->generateActionButtons($row, $canEdit);
        }

        return response()->json([
            'draw'            => (int) $request->input('draw'),
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data'            => $data,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        // dd($request->households[0]);

        // Must exist. The community status (Active / Displaced) is set at the end, from its households.
        Community::findOrFail($request->old_community_id);

        if($request->households) {

            if($request->households[0] == "all") {

                $households = Household::where("community_id", $request->old_community_id)
                    ->where("is_archived", 0)
                    ->get();

                $communityDisplacedYear = DisplacedCommunity::firstOrCreate(

                    ['community_id' =>  $request->old_community_id, 'year' => now()->year]
                );

                foreach($households as $household) {

                    $householdStatus = HouseholdStatus::where('status', "Displaced")->first();
                    $householdFamily = Household::findOrFail($household->id);
                    if($householdStatus) {

                        $householdFamily->household_status_id = $householdStatus->id;
                        $householdFamily->save();
                    }

                    $displacedHousehold = new DisplacedHousehold();
                    $displacedHousehold->household_id = $household->id;

                    $energyUser = AllEnergyMeter::where("is_archived", 0)
                        ->where("household_id", $household->id)
                        ->first();

                    if($energyUser) {

                        $displacedHousehold->old_meter_number = $energyUser->meter_number;
                        $displacedHousehold->old_energy_system_id = $energyUser->energy_system_id;
                        $displacedHousehold->new_energy_system_id = null;
                        $meterStatus = MeterCase::where('meter_case_name_english', "Displaced")->first();

                        if($meterStatus) {

                            $energyUser->meter_case_id = $meterStatus->id;
                            $energyUser->save();
                        }
                    }

                    $sharedHousehold = HouseholdMeter::where("is_archived", 0)
                        ->where("household_id", $household->id)
                        ->first();

                    if($sharedHousehold) {

                        $mainUser = AllEnergyMeter::findOrFail($sharedHousehold->energy_user_id);
                        $displacedHousehold->old_meter_number = $mainUser->meter_number;
                        $displacedHousehold->old_energy_system_id = $mainUser->energy_system_id;
                    }

                    $displacedHousehold->old_community_id = $request->old_community_id;

                    if($request->new_community_id) {

                        $displacedHousehold->new_community_id = $request->new_community_id;

                        $household = Household::findOrFail($household->id);

                        $household->community_id = $request->new_community_id;

                        $household->save();


                        $allEnergyMeter = AllEnergyMeter::where("household_id",
                            $household->id)
                            ->first();
                        if($allEnergyMeter) {

                            $allEnergyMeter->community_id = $request->new_community_id;
                            if($allEnergyMeter->energy_system_type != 2) {

                                $energySystem = EnergySystem::where("community_id", $request->new_community_id)->first();
                                if($energySystem) {

                                    $allEnergyMeter->energy_system_id = $energySystem->id;
                                }
                            }

                            $allEnergyMeter->save();

                            $allEnergyMeterDonors = AllEnergyMeterDonor::where("all_energy_meter_id",
                                $allEnergyMeter->id)
                                ->get();

                            if($allEnergyMeterDonors) {

                                foreach($allEnergyMeterDonors as $allEnergyMeterDonor) {

                                    $allEnergyMeterDonor->community_id = $request->new_community_id;
                                    $allEnergyMeterDonor->save();
                                }
                            }

                            $userIncidents = FbsUserIncident::where("energy_user_id", $allEnergyMeter->id)->get();

                            if($userIncidents) {

                                foreach($userIncidents as $userIncident) {

                                    $userIncident->community_id = $request->new_community_id;
                                    $userIncident->save();
                                }
                            }
                        }
                    }

                    $displacedHousehold->area = $request->area;
                    $displacedHousehold->sub_region_id = $request->sub_region_id;
                    $displacedHousehold->displacement_date = $request->displacement_date;
                    $displacedHousehold->system_retrieved = $request->system_retrieved;
                    $displacedHousehold->notes = $request->notes;

                    if($request->displaced_household_status_id)

                    $displacedHousehold->displaced_household_status_id = $request->displaced_household_status_id;

                    $displacedHousehold->save();
                }

            } else {

                for($i=0; $i < count($request->households); $i++) {

                    $householdStatus = HouseholdStatus::where('status', "Displaced")->first();

                    $displacedHousehold = new DisplacedHousehold();
                    $householdFamily = Household::findOrFail($request->households[$i]);

                    if($householdStatus) {

                        $householdFamily->household_status_id = $householdStatus->id;
                        $householdFamily->save();
                    }
                    $displacedHousehold->household_id = $request->households[$i];

                    $energyUser = AllEnergyMeter::where("is_archived", 0)
                        ->where("household_id", $request->households[$i])
                        ->first();

                    if($energyUser) {

                        $displacedHousehold->old_meter_number = $energyUser->meter_number;
                        $displacedHousehold->old_energy_system_id = $energyUser->energy_system_id;

                        $meterStatus = MeterCase::where('meter_case_name_english', "Displaced")->first();

                        if($meterStatus) {

                            $energyUser->meter_case_id = $meterStatus->id;
                            $energyUser->save();
                        }
                    }

                    $sharedHousehold = HouseholdMeter::where("is_archived", 0)
                        ->where("household_id", $request->households[$i])
                        ->first();

                    if($sharedHousehold) {

                        $mainUser = AllEnergyMeter::findOrFail($sharedHousehold->energy_user_id);
                        $displacedHousehold->old_meter_number = $mainUser->meter_number;
                        $displacedHousehold->old_energy_system_id = $mainUser->energy_system_id;
                    }

                    $displacedHousehold->old_community_id = $request->old_community_id;

                    if($request->new_community_id) {

                        $displacedHousehold->new_community_id = $request->new_community_id;

                        $household = Household::findOrFail($request->households[$i]);
                        $household->community_id = $request->new_community_id;
                        $household->save();

                        $allEnergyMeter = AllEnergyMeter::where("household_id",
                            $request->households[$i])
                            ->first();

                        if($allEnergyMeter) {

                            $allEnergyMeter->community_id = $request->new_community_id;

                            if($allEnergyMeter->energy_system_type != 2) {

                                $energySystem = EnergySystem::where("community_id", $request->new_community_id)->first();

                                if($energySystem) {

                                    $allEnergyMeter->energy_system_id = $energySystem->id;
                                }
                            }
                            $allEnergyMeter->save();

                            $allEnergyMeterDonors = AllEnergyMeterDonor::where("all_energy_meter_id",
                                $allEnergyMeter->id)
                                ->get();

                            if($allEnergyMeterDonors) {

                                foreach($allEnergyMeterDonors as $allEnergyMeterDonor) {

                                    $allEnergyMeterDonor->community_id = $request->new_community_id;
                                    $allEnergyMeterDonor->save();
                                }
                            }

                            $userIncidents = FbsUserIncident::where("energy_user_id", $allEnergyMeter->id)->get();

                            if($userIncidents) {

                                foreach($userIncidents as $userIncident) {

                                    $userIncident->community_id = $request->new_community_id;
                                    $userIncident->save();
                                }
                            }
                        }
                    }

                    $displacedHousehold->area = $request->area;
                    $displacedHousehold->sub_region_id = $request->sub_region_id;
                    $displacedHousehold->displacement_date = $request->displacement_date;
                    $displacedHousehold->system_retrieved = $request->system_retrieved;
                    $displacedHousehold->notes = $request->notes;

                    if($request->displaced_household_status_id)

                    $displacedHousehold->displaced_household_status_id = $request->displaced_household_status_id;

                    $displacedHousehold->save();
                }
            }
        }

        // Displaced only when no active household is left; Active when at least one is.
        app(CommunityStatusSync::class)->syncMany([$request->old_community_id, $request->new_community_id]);

        return redirect()->back()->with('message', 'New Displaced Households Inserted Successfully!');
    }

    /**
     * Show the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $sharedHouseholds = [];
        $displacedHousehold = DisplacedHousehold::findOrFail($id);
        $energyUser = AllEnergyMeter::where("household_id", $displacedHousehold->household_id)->first();

        if($energyUser) {

            $sharedHouseholds = DB::table("household_meters")
                ->join("households", "household_meters.household_id", "households.id")
                ->where("household_meters.energy_user_id", $energyUser->id)
                ->select("households.english_name")
                ->get();
        }

        return view('employee.household.displaced.show', compact('displacedHousehold',
            'sharedHouseholds'));
    }


    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function editPage($id)
    {
        $displacedHousehold = DisplacedHousehold::findOrFail($id);

        return response()->json($displacedHousehold);
    }

    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit(Request $request, $id)
    {
        $displacedHousehold = DisplacedHousehold::with(['Household', 'OldCommunity', 'NewCommunity', 'DisplacedHouseholdStatus'])
            ->findOrFail($id);

        $householdId = $displacedHousehold->household_id;

        // The household's own meters, plus the main meter it shares (household_meters).
        $sharedMainIds = HouseholdMeter::where('is_archived', 0)
            ->where('household_id', $householdId)
            ->pluck('energy_user_id');

        $meters = DB::table('all_energy_meters as m')
            ->leftJoin('energy_systems as es', 'es.id', '=', 'm.energy_system_id')
            ->leftJoin('meter_cases as mc', 'mc.id', '=', 'm.meter_case_id')
            ->where('m.is_archived', 0)
            ->where(function ($q) use ($householdId, $sharedMainIds) {
                $q->where('m.household_id', $householdId)->orWhereIn('m.id', $sharedMainIds);
            })
            ->select(
                'm.id', 'm.meter_number', 'm.community_id', 'm.energy_system_id',
                'm.meter_case_id', 'm.meter_active', 'm.updated_at',
                'es.name as system_name', 'mc.meter_case_name_english as case_name'
            )
            ->get();

        $dates = DB::table('all_energy_meter_history_cases')
            ->whereIn('all_energy_meter', $meters->pluck('id'))
            ->select('all_energy_meter', DB::raw("MAX(NULLIF(last_update_date, '0000-00-00')) as d"))
            ->groupBy('all_energy_meter')
            ->pluck('d', 'all_energy_meter');

        $meters->each(function ($m) use ($dates) {
            $m->suggested_date = $dates[$m->id] ?? ($m->updated_at ? substr($m->updated_at, 0, 10) : null);
        });

        // Other active displacement records of the same household (duplicates / repeat displacement).
        $siblings = DB::table('displaced_households as d')
            ->join('communities as oc', 'oc.id', '=', 'd.old_community_id')
            ->leftJoin('communities as nc', 'nc.id', '=', 'd.new_community_id')
            ->leftJoin('displaced_household_statuses as st', 'st.id', '=', 'd.displaced_household_status_id')
            ->where('d.household_id', $householdId)
            ->where('d.is_archived', 0)
            ->where('d.id', '!=', $displacedHousehold->id)
            ->orderBy('d.displacement_date')
            ->select(
                'd.id', 'd.displacement_date', 'd.area',
                'oc.english_name as old_community', 'nc.english_name as new_community', 'st.name as status',
                DB::raw('(d.old_community_id = ' . (int) $displacedHousehold->old_community_id . ') as same_old'),
                DB::raw('(d.new_community_id IS NOT NULL AND d.new_community_id <=> '
                    . ($displacedHousehold->new_community_id ? (int) $displacedHousehold->new_community_id : 'NULL') . ') as same_new')
            )
            ->get();

        // ?issue=... comes from the Excel links and the dashboard work list.
        $issueKey = $request->query('issue');
        $issue    = isset(DisplacedHouseholdInsights::ISSUES[$issueKey])
            ? DisplacedHouseholdInsights::ISSUES[$issueKey] + ['key' => $issueKey]
            : null;

        $currentMeter = $meters->first();

        $householdStatuses = HouseholdStatus::where('is_archived', 0)->get();

        // ---- shared / main information ------------------------------------------------------
        $service   = app(SharedMeterService::class);
        $mainMeter = $service->mainMeterFor($householdId);
        $isShared  = (bool) $mainMeter;

        $mainName         = null;
        $mainSystemName   = null;
        $sharedHouseholds = collect();

        if ($isShared) {
            $mainName = $mainMeter->household_id
                ? Household::where('id', $mainMeter->household_id)->value('english_name')
                : DB::table('public_structures')->where('id', $mainMeter->public_structure_id)->value('english_name');
            $mainName = $mainName ?: 'the main user';
            $mainSystemName = EnergySystem::where('id', $mainMeter->energy_system_id)->value('name');
        } else {
            // Households sharing this user's meter (can be several), with their displaced status.
            $ownMeterIds = AllEnergyMeter::where('household_id', $householdId)
                ->where('is_archived', 0)->pluck('id');

            $sharedHouseholds = DB::table('household_meters as hm')
                ->join('households as h', 'h.id', '=', 'hm.household_id')
                ->whereIn('hm.energy_user_id', $ownMeterIds)
                ->where('hm.is_archived', 0)
                ->select(
                    'h.id', 'h.english_name',
                    DB::raw("(SELECT d.id FROM displaced_households d
                              WHERE d.household_id = h.id AND d.is_archived = 0
                              ORDER BY d.id DESC LIMIT 1) as displaced_id"),
                    DB::raw("(SELECT st.name FROM displaced_households d
                              JOIN displaced_household_statuses st ON st.id = d.displaced_household_status_id
                              WHERE d.household_id = h.id AND d.is_archived = 0
                              ORDER BY d.id DESC LIMIT 1) as displaced_status")
                )
                ->get();
        }

        return view('employee.household.displaced.edit', [
            'displacedHousehold' => $displacedHousehold,
            'household'          => $displacedHousehold->Household,
            'communities'        => Community::where('is_archived', 0)->orderBy('english_name', 'ASC')->get(),
            'subRegions'         => SubRegion::where('is_archived', 0)->get(),
            'energySystems'      => EnergySystem::where('is_archived', 0)->get(),
            'displacedStatuses'  => DisplacedHouseholdStatus::all(),
            'meterCases'         => MeterCase::orderBy('id')->get(),
            'meters'             => $meters,
            'meter'              => $currentMeter,
            'siblings'           => $siblings,
            'issue'              => $issue,
            'householdStatuses'  => $householdStatuses,
            'isShared'           => $isShared,
            'mainMeter'          => $mainMeter,
            'mainName'           => $mainName,
            'mainSystemName'     => $mainSystemName,
            'sharedHouseholds'   => $sharedHouseholds,
        ]);
    }

    public function update(Request $request, $id)
    {
        $displacedHousehold = DisplacedHousehold::findOrFail($id);
        $service     = app(SharedMeterService::class);
        $householdId = $displacedHousehold->household_id;

        $mainMeter = $service->mainMeterFor($householdId);
        $isShared  = (bool) $mainMeter;

        // Only the newest active record of a household drives its meter and community.
        // Editing an older displacement must not move the household back.
        $isCurrent = !DisplacedHousehold::where('household_id', $householdId)
            ->where('is_archived', 0)->where('id', '>', $displacedHousehold->id)->exists();

        // The main user's meter is edited from any of his displacement records (he may have been
        // displaced twice). Shared households have no meter of their own: they follow the main user.
        // $isCurrent only decides whether the household/meter community moves (see below).
        $touchesMeter = !$isShared;

        $statusId    = (int) $request->displaced_household_status_id;
        $reconnected = $statusId === DisplacedHouseholdInsights::STATUS_RECONNECTED;

        // Reconnected, and "Reconnection Pending (Needs New System)": the new system is given once
        // they know where the family went, so the new community can't be empty for either.
        $needsCommunity = $reconnected || $statusId === DisplacedHouseholdInsights::STATUS_PENDING_NEW;
        $needsOwnMeter  = $reconnected && $touchesMeter;

        $reconnectionRule = [
            'nullable', 'date', 'before_or_equal:today',
            Rule::requiredIf($reconnected && !$isShared && !($touchesMeter && $request->filled('meter_id'))),
        ];
        if ($request->filled('displacement_date')) {
            $reconnectionRule[] = 'after_or_equal:displacement_date';
        }

        // Unique meter number, but not for an empty / placeholder 0 (many meters can have 0).
        $meterNumberRules = [Rule::requiredIf($needsOwnMeter), 'nullable', 'string', 'max:11'];
        if ($request->filled('meter_number') && (string) $request->meter_number !== '0') {
            // Two active meters must not share a number: the reports match records to meters by it.
            $meterNumberRules[] = Rule::unique('all_energy_meters', 'meter_number')
                ->ignore($request->meter_id)
                ->where('is_archived', 0);
        }

        $request->validate([
            'displaced_household_status_id' => ['required', 'exists:displaced_household_statuses,id'],
            'new_community_id'              => ['nullable', 'exists:communities,id', Rule::requiredIf($needsCommunity)],
            'new_energy_system_id'          => ['nullable', 'exists:energy_systems,id'],
            'area'                          => ['nullable', 'in:A,B,C'],
            'sub_region_id'                 => ['nullable', 'exists:sub_regions,id'],
            'displacement_date'             => ['nullable', 'date', 'before_or_equal:today'],
            'reconnection_date'             => $reconnectionRule,
            'system_retrieved'              => ['nullable', 'in:Yes,No,Destroyed'],
            'meter_id'                      => [Rule::requiredIf($needsOwnMeter), 'nullable', 'exists:all_energy_meters,id'],
            'meter_number'                  => $meterNumberRules,
            'meter_case_id'                 => ['nullable', 'exists:meter_cases,id'],
            'meter_active'                  => ['nullable', 'in:Yes,No'],
            'meter_energy_system_id'        => ['nullable', 'exists:energy_systems,id'],
            'number_of_male'                => ['nullable', 'integer', 'min:0', 'max:99'],
            'number_of_female'              => ['nullable', 'integer', 'min:0', 'max:99'],
            'number_of_adults'              => ['nullable', 'integer', 'min:0', 'max:99'],
            'number_of_children'            => ['nullable', 'integer', 'min:0', 'max:99'],
            'phone_number'                  => ['nullable', 'string', 'max:30'],
            'household_status_id'           => ['nullable', 'exists:household_statuses,id'],
            'notes'                         => ['nullable', 'string', 'max:5000'],
        ], [
            'meter_id.required'          => 'Choose the meter from all_energy_meters. A household can only be Reconnected with a meter record.',
            'meter_number.required'      => 'Enter the meter number. A Reconnected household needs one.',
            'meter_number.unique'        => 'Another active meter already has this meter number.',
            'new_community_id.required'  => 'Choose the new community. It is required when the status is Reconnected or Reconnection Pending (Needs New System).',
            'reconnection_date.required' => 'Enter the reconnection date when the status is Reconnected.',
        ]);

        // Communities whose Active / Displaced status can change with this save.
        $communityIds = [
            $displacedHousehold->old_community_id,
            $displacedHousehold->new_community_id,
            $request->new_community_id,
            Household::where('id', $householdId)->value('community_id'),
        ];
        if (!$isShared) {
            $sharedIds = HouseholdMeter::where('is_archived', 0)
                ->whereIn('energy_user_id', AllEnergyMeter::where('household_id', $householdId)->where('is_archived', 0)->pluck('id'))
                ->pluck('household_id');
            $communityIds = array_merge($communityIds, Household::whereIn('id', $sharedIds)->pluck('community_id')->all());
        }

        DB::transaction(function () use (
            $request, $displacedHousehold, $statusId, $reconnected,
            $isCurrent, $touchesMeter, $isShared, $mainMeter, $service, $householdId
        ) {

            $household      = Household::findOrFail($householdId);
            $newCommunityId = $request->new_community_id ?: null;

            // Read before the status is overwritten below.
            $wasReconnected = (int) $displacedHousehold->displaced_household_status_id
                === DisplacedHouseholdInsights::STATUS_RECONNECTED;

            // All three records (displaced record, household, meters) use the same current community.
            $targetCommunityId = $newCommunityId ?: $displacedHousehold->old_community_id;
            $hasDateColumn     = Schema::hasColumn('all_energy_meters', 'reconnection_date');

            // 1. Displaced household
            $displacedHousehold->area                          = $request->area ?: null;
            $displacedHousehold->sub_region_id                 = $request->sub_region_id ?: null;
            $displacedHousehold->displacement_date             = $request->displacement_date ?: null;
            $displacedHousehold->system_retrieved              = $request->system_retrieved ?: null;
            $displacedHousehold->notes                         = $request->notes;
            $displacedHousehold->displaced_household_status_id = $statusId;
            $displacedHousehold->new_community_id              = $newCommunityId;

            // 2. Household + meters follow the record, only when it is the current one
            if ($isCurrent) {
                $this->moveHousehold($householdId, $targetCommunityId);
                $household->community_id = $targetCommunityId;
            }

            // 3. Meter / system
            $meter = null;

            if ($reconnected) {

                if ($touchesMeter) {
                    // Main (own meter) user: edit the meter.
                    $meter = AllEnergyMeter::findOrFail($request->meter_id);

                    if ((int) $meter->household_id !== (int) $householdId) {
                        throw ValidationException::withMessages([
                            'meter_id' => 'This meter does not belong to the household.',
                        ]);
                    }

                    $meter->meter_number  = $request->meter_number;
                    $meter->meter_case_id = $request->meter_case_id ?: null;
                    $meter->meter_active  = $request->meter_active ?: null;

                    if ((int) $request->meter_energy_system_id !== (int) $meter->energy_system_id) {
                        if ($request->filled('meter_energy_system_id')) {
                            $system = EnergySystem::findOrFail($request->meter_energy_system_id);
                            $meter->energy_system_id      = $system->id;
                            $meter->energy_system_type_id = $system->energy_system_type_id;
                        } else {
                            $meter->energy_system_id      = null;
                            $meter->energy_system_type_id = null;
                        }
                    }

                    $date = $request->reconnection_date ?: $this->meterDate($meter);

                    if ($isCurrent) {
                        $meter->community_id = $targetCommunityId;
                    }
                    if ($hasDateColumn) {
                        $meter->reconnection_date = $date;
                    }
                    $meter->save();

                    // The displaced record mirrors the meter.
                    $displacedHousehold->new_meter_number     = $meter->meter_number;
                    $displacedHousehold->new_energy_system_id = $meter->energy_system_id;
                    $displacedHousehold->reconnection_date    = $date;

                } elseif ($isShared) {
                    // Shared household: system and date come from the main user. No meter fields.
                    $mainDisplaced = $service->currentDisplaced($mainMeter->household_id, $mainMeter->community_id);
                    $date = ($mainDisplaced && $mainDisplaced->reconnection_date
                                && !str_starts_with((string) $mainDisplaced->reconnection_date, '0000'))
                        ? $mainDisplaced->reconnection_date
                        : $this->meterDate($mainMeter);

                    $displacedHousehold->new_energy_system_id = $mainMeter->energy_system_id;
                    $displacedHousehold->reconnection_date    = $date;

                    $own = AllEnergyMeter::where('household_id', $householdId)->where('is_archived', 0)->first();
                    if ($own) {
                        $own->energy_system_id      = $mainMeter->energy_system_id;
                        $own->energy_system_type_id = $mainMeter->energy_system_type_id;
                        if ($hasDateColumn) {
                            $own->reconnection_date = $date;
                        }
                        $own->save();
                    }

                } else {
                    // Older record of the household: the meter belongs to the newest one.
                    $displacedHousehold->reconnection_date = $request->reconnection_date ?: null;
                }

            } elseif ($wasReconnected) {
                // The record is leaving "Reconnected": the meter-based values no longer apply.
                $displacedHousehold->new_meter_number     = null;
                $displacedHousehold->new_energy_system_id = null;
                $displacedHousehold->reconnection_date    = null;
            }
            // Any other status that was already not Reconnected: leave those three fields as they are.

            // 4. Household information
            $household->number_of_male     = $request->number_of_male;
            $household->number_of_female   = $request->number_of_female;
            $household->number_of_adults   = $request->number_of_adults;
            $household->number_of_children = $request->number_of_children;
            $household->phone_number       = $request->phone_number;

            // Only changed when a value is chosen, so an empty box never blanks the status.
            if ($request->filled('household_status_id')) {
                $household->household_status_id = $request->household_status_id;
            }
            $household->save();

            // 5. Save the displaced household, then push the main user's values
            //    to the households sharing the meter.
            $displacedHousehold->save();

            if ($touchesMeter) {
                $mainOwn = $meter ?: AllEnergyMeter::where('household_id', $householdId)
                    ->where('is_archived', 0)->first();

                if ($mainOwn) {
                    $service->syncDisplaced($mainOwn, null, $displacedHousehold);
                }
            }
        });

        app(CommunityStatusSync::class)->syncMany($communityIds);

        return redirect('/displaced-summary')->with('message', 'Displaced Household Updated Successfully!');
    }

    /** Moves the household, its meters and what hangs off them to a community. */
    private function moveHousehold($householdId, $communityId): void
    {
        Household::where('id', $householdId)->update(['community_id' => $communityId]);

        $meterIds = AllEnergyMeter::where('household_id', $householdId)->pluck('id');
        if ($meterIds->isEmpty()) {
            return;
        }

        AllEnergyMeter::whereIn('id', $meterIds)->update(['community_id' => $communityId]);
        AllEnergyMeterDonor::whereIn('all_energy_meter_id', $meterIds)->update(['community_id' => $communityId]);
    }

    /** The meter's latest update date: last history entry, else the meter's own updated_at. */
    private function meterDate(AllEnergyMeter $meter): ?string
    {
        $date = DB::table('all_energy_meter_history_cases')
            ->where('all_energy_meter', $meter->id)
            ->selectRaw("MAX(NULLIF(last_update_date, '0000-00-00')) as d")
            ->value('d');

        return $date ?: optional($meter->updated_at)->format('Y-m-d');
    }


    /**
     * Get households by community_id.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getHouseholdByCommunity(Request $request)
    {
        $households = Household::where('community_id', $request->community_id)
            ->where('is_archived', 0)
            ->orderBy('english_name', 'ASC')
            ->get();

        if (!$request->community_id) {

            $html = '<option disabled selected>Choose One...</option>';
        } else {

            $html = '<option selected disabled>Choose One...</option><option class="text-success" value="all">All Households</option>';
            $households = Household::where('community_id', $request->community_id)
                ->where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();

            foreach ($households as $household) {

                $html .= '<option value="'.$household->id.'">'.$household->english_name.'</option>';
            }
        }

        return response()->json(['html' => $html]);
    }


    /**
     * Get system by community_id.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getSystemsByCommunity(Request $request)
    {
        if (!$request->community_id) {

            $html = '<option value="">Choose One...</option>';

        } else {

            $html = '<option selected>Choose One...</option>';

            $systems = DB::table("all_energy_meters")
                ->join("energy_systems", "all_energy_meters.energy_system_id", "energy_systems.id")
                ->where("all_energy_meters.community_id", $request->community_id)
                ->select("energy_systems.id", "energy_systems.name")
                ->distinct()
                ->get();

            foreach ($systems as $system) {

                $html .= '<option value="'.$system->id.'">'.$system->name.'</option>';
            }
        }

        return response()->json(['html' => $html]);
    }


    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteDisplacedHousehold(Request $request)
    {
        $id = $request->id;

        $displacedHousehold = DisplacedHousehold::find($id);

        if($displacedHousehold) {

            $displacedHousehold->is_archived = 1;
            $displacedHousehold->save();

            app(CommunityStatusSync::class)->syncMany([
                $displacedHousehold->old_community_id,
                $displacedHousehold->new_community_id,
            ]);

            $response['success'] = 1;
            $response['msg'] = 'Displaced Household Deleted successfully';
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
        set_time_limit(0);
        ini_set('memory_limit', '1024M');

        return Excel::download(
            new DisplacedHouseholdExport($request),
            'displaced_families_' . now()->format('Y-m-d') . '.xlsx'
        );
    }
}