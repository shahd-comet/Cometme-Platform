<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Auth;
use DB; 
use Route;
use App\Models\AllEnergyMeter;
use App\Models\Donor;
use App\Models\Community;
use App\Models\Town;
use Illuminate\Validation\Rule;
use App\Models\Compound;
use App\Models\CommunityService;
use App\Models\CameraCommunityType;
use App\Models\CameraCommunity;
use App\Models\CameraCommunityDonor;
use App\Models\CameraReplacementIncident;
use App\Models\NvrCommunityType;
use App\Models\CameraCommunityPhoto;
use App\Models\Camera;
use App\Models\NvrCamera;
use App\Models\Region; 
use App\Models\Household; 
use App\Models\SubRegion;
use App\Models\GreenHouse;
use App\Models\Repository;
use App\Exports\CameraCommunityExport;
use Carbon\Carbon;
use DataTables;
use Excel;
use Illuminate\Support\Facades\URL;
use App\Services\CameraStatisticsService;





class CameraCommunityController extends Controller
{
    
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */



    //inject the CameraStatisticsService into the controller
    protected CameraStatisticsService $cameraStatistics;

    public function __construct(CameraStatisticsService $cameraStatistics)
    {
        $this->cameraStatistics = $cameraStatistics;
    }    public function index(Request $request)
    {	
        // $cameraCommunities = CameraCommunity::where('is_archived', 0)->get();

        // foreach($cameraCommunities as $cameraCommunity) {

        //     $cameraCommunityDonor = new CameraCommunityDonor();
        //     $cameraCommunityDonor->camera_community_id = $cameraCommunity->id;
        //     $cameraCommunityDonor->donor_id = 2;
        //     $cameraCommunityDonor->save();

        // }

        // die( $cameraCommunities );
        $towns = Town::where('is_archived', 0)
            ->orderBy('english_name')
            ->get();
        $greenHouses = GreenHouse::where('is_archived', 0)
            ->orderBy('english_name')
            ->get();
        $energySystems = DB::table('energy_systems')
            ->where('is_archived', 0)
            ->orderBy('name')
            ->get();
        $cameraReplacementIncidents = CameraReplacementIncident::all();
        $allCommunityCameras = CameraCommunity::where('is_archived', 0)
            ->where('community_id', '!=', NULL)
            ->get();

        // Only update community service info when not responding to DataTables AJAX
        if (! $request->ajax()) {
            foreach($allCommunityCameras as $allCommunityCamera) {
                try {
                    $communityService = CommunityService::firstOrCreate(
                        ['community_id' => $allCommunityCamera->community_id, 'service_id' => 4]
                    );

                    if ($allCommunityCamera->date) {
                        $dateTime = Carbon::createFromFormat('Y-m-d', $allCommunityCamera->date);
                        $year = $dateTime->year;
                        $community = Community::findOrFail($allCommunityCamera->community_id);
                        $community->camera_service = "Yes";
                        $community->camera_service_beginning_year = $year;
                        $community->save();
                    }
                } catch (\Exception $e) {
                    // swallow conversion/format errors during background processing
                    continue;
                }
            }
        }

        if (Auth::guard('user')->user() != null) {

            $communities = Community::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();

            $communityFilter = $request->input('community_filter');
            $regionFilter = $request->input('region_filter');
            $dateFilter = $request->input('date_filter');

            if ($request->ajax()) {
                $data = DB::table('camera_communities')
                    ->leftJoin('communities', 'camera_communities.community_id', 'communities.id')
                    ->leftJoin('regions', 'communities.region_id', 'regions.id')
                    ->leftJoin('sub_regions', 'communities.region_id', 'regions.id')
                    ->leftJoin('households', 'camera_communities.household_id', 'households.id')
                    ->leftJoin('repositories', 'camera_communities.repository_id', 'repositories.id')
                    ->leftJoin('regions as repository_regions', 'repositories.region_id', 
                        'repository_regions.id')
                    ->leftJoin( 'towns', 'camera_communities.town_id', 'towns.id')
                    ->leftJoin('regions as town_regions', 'towns.region_id', 'town_regions.id')
                    ->leftJoin('greenhouses', 'camera_communities.greenhouse_id', 'greenhouses.id')
                    ->leftJoin('energy_systems', 'camera_communities.energy_system_id', 'energy_systems.id')
                    ->leftJoin('communities as energy_communities', 'energy_systems.community_id', 'energy_communities.id')
                    ->leftJoin('regions as energy_regions', 'energy_communities.region_id', 'energy_regions.id')
                    ->leftJoin('camera_community_types', 'camera_communities.id', 
                        'camera_community_types.camera_community_id')
                    ->leftJoin('nvr_community_types', 'camera_communities.id', 
                        'nvr_community_types.camera_community_id')
                    ->leftJoin('compounds', 'camera_communities.compound_id', 'compounds.id')
                    ->where('camera_communities.is_archived', 0);

                $requestedData = DB::table('requested_cameras')
                    ->join('communities', 'requested_cameras.community_id', 'communities.id')
                    ->join('regions', 'communities.region_id', 'regions.id')
                    ->join('camera_request_statuses', 'requested_cameras.camera_request_status_id', 'camera_request_statuses.id')
                    ->where('requested_cameras.is_archived', 0);

                if ($communityFilter != null) {
                    $data->where('communities.id', $communityFilter);
                    $requestedData->where('communities.id', $communityFilter);
                }
                if ($regionFilter != null) {
                    $data->where('regions.id', $regionFilter);
                    $requestedData->where('regions.id', $regionFilter);
                }
                if ($dateFilter != null) {
                    $data->where('camera_communities.date', '>=', $dateFilter);
                }

            $data->select([
                DB::raw('
                    COALESCE(
                        communities.english_name,
                        repositories.name,
                        towns.english_name,
                        greenhouses.english_name,
                        energy_systems.name
                    ) as name
                '),
                DB::raw("
                    CASE
                        WHEN camera_communities.community_id IS NOT NULL
                            THEN 'community'
                        WHEN camera_communities.repository_id IS NOT NULL
                            THEN 'repository'
                        WHEN camera_communities.town_id IS NOT NULL
                            THEN 'town'
                        WHEN camera_communities.greenhouse_id IS NOT NULL
                            THEN 'greenhouse'
                        WHEN camera_communities.energy_system_id IS NOT NULL
                            THEN 'energy_system'
                        ELSE NULL
                    END AS location_type
                "),
                'households.english_name',
                'camera_communities.id',
                'camera_communities.created_at',
                'camera_communities.updated_at',
                'camera_communities.date as installation_date',
                DB::raw('
                    COALESCE(
                        regions.english_name,
                        repository_regions.english_name,
                        town_regions.english_name,
                        energy_regions.english_name
                    ) as region
                '),
                DB::raw('SUM(DISTINCT nvr_community_types.number) as nvr_number'),
                'compounds.english_name as compound',
            ]);

            $data->addSelect($this->cameraStatistics->installedSelects());

            $data->groupBy('camera_communities.id')->latest();
                try {
                    return Datatables::of($data)
                    ->addIndexColumn()

                    ->addColumn('total_current', function ($row) {
                        $totals = $this->cameraStatistics->calculateTotals($row);
                    
                        return $totals['total_current'];
                    })
                    
                    ->addColumn('total_ever', function ($row) {
                        $totals = $this->cameraStatistics->calculateTotals($row);
                    
                        return $totals['total_ever'];
                    })

                    ->addColumn('action', function ($row) {
                        $detailsButton = "<a type='button' class='viewCameraCommunityButton' data-id='{$row->id}'>
                            <i class='fa-solid fa-eye text-primary'></i>
                        </a>";

                        $updateButton = "<a type='button' class='updateCameraCommunity' data-id='{$row->id}'>
                            <i class='fa-solid fa-pen-to-square text-success'></i>
                        </a>";

                        $deleteButton = "<a type='button' class='deleteCameraCommunity' data-id='{$row->id}'>
                            <i class='fa-solid fa-trash text-danger'></i>
                        </a>";

                        if (
                            Auth::guard('user')->user()->user_type_id != 7 &&
                            Auth::guard('user')->user()->user_type_id != 11 &&
                            Auth::guard('user')->user()->user_type_id != 8
                        ) {
                            return $detailsButton . ' ' . $updateButton . ' ' . $deleteButton;
                        }

                        return $detailsButton;
                    })
                    ->filter(function ($instance) use ($request) {
                        $search = $request->input('search.value');

                        if (!empty($search)) {
                            $instance->where(function ($query) use ($search) {
                                $query->where('households.english_name', 'LIKE', "%{$search}%")
                                    ->orWhere('households.arabic_name', 'LIKE', "%{$search}%")
                                    ->orWhere('communities.english_name', 'LIKE', "%{$search}%")
                                    ->orWhere('communities.arabic_name', 'LIKE', "%{$search}%")
                                    ->orWhere('regions.english_name', 'LIKE', "%{$search}%")
                                    ->orWhere('regions.arabic_name', 'LIKE', "%{$search}%")
                                    ->orWhere('energy_regions.english_name', 'LIKE', "%{$search}%")
                                    ->orWhere('energy_regions.arabic_name', 'LIKE', "%{$search}%")
                                    ->orWhere('repositories.name', 'LIKE', "%{$search}%")
                                    ->orWhere('towns.english_name', 'LIKE', "%{$search}%")
                                    ->orWhere('towns.arabic_name', 'LIKE', "%{$search}%")
                                    ->orWhere('greenhouses.english_name', 'LIKE', "%{$search}%")
                                    ->orWhere('energy_systems.name', 'LIKE', "%{$search}%")
                                    ->orWhere('compounds.english_name', 'LIKE', "%{$search}%")
                                    ->orWhere('camera_communities.date', 'LIKE', "%{$search}%");
                            });
                        }
                    })
                    ->rawColumns(['action'])
                    ->make(true);
                } catch (\Exception $e) {
                    $msg = $e->getMessage();
                    return response()->json([
                        'error' => 'DataTables processing error',
                        'message' => $msg,
                        'trace' => $e->getTraceAsString()
                    ], 500);
                }
            }

            $donors = Donor::where('is_archived', 0)->get();
            $regions = Region::where('is_archived', 0)->get();
            $subRegions = SubRegion::where('is_archived', 0)->get();
            $cameras = Camera::all();
            $nvrCameras = NvrCamera::all();
            $nvrs = NvrCamera::all();
            $repositories = Repository::all();
            $compounds = Compound::where('is_archived', 0)->get();
                
            return view('services.camera.index', compact('communities', 'cameras', 'subRegions',
                'nvrCameras', 'repositories','towns','greenHouses', 'energySystems', 'regions', 'compounds'));

        } else {

            return view('errors.not-found');
        }
    }

    /**
     * Aggregated view showing Installed, Replacements and Additions tables.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function all(Request $request)
    {
        if (Auth::guard('user')->user() != null) {
            $communities = Community::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();

            $donors = Donor::where('is_archived', 0)->get();
            $regions = Region::where('is_archived', 0)->get();
            $subRegions = SubRegion::where('is_archived', 0)->get();
            $cameras = Camera::all();
            $nvrCameras = NvrCamera::all();
            $nvrs = NvrCamera::all();
            $repositories = Repository::all();
            $towns = Town::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $greenHouses = GreenHouse::where('is_archived', 0)
            ->orderBy('english_name')
            ->get();
            $energySystems = DB::table('energy_systems')
                ->where('is_archived', 0)
                ->where('energy_systems.energy_system_type_id', '!=', 2)
                ->orderBy('name')
                ->get();
            $compounds = Compound::where('is_archived', 0)->get();
            $cameraReplacementIncidents = CameraReplacementIncident::all();
            $cameraCommunities = CameraCommunity::with([
                'community',
                'repository',
                'town',
                'compound',
            ])
                ->where('is_archived', 0)
                ->get();

            $greenhouseNames = DB::table('greenhouses')
                ->pluck('english_name', 'id');

            $energySystemNames = DB::table('energy_systems')
                ->pluck('name', 'id');

            $cameraCommunities->each(function ($cameraCommunity) use ($greenhouseNames, $energySystemNames) {
                $cameraCommunity->setAttribute(
                    'greenhouse_name',
                    $greenhouseNames->get($cameraCommunity->greenhouse_id)
                );

                $cameraCommunity->setAttribute(
                    'energy_system_name',
                    $energySystemNames->get($cameraCommunity->energy_system_id)
                );
            });

            // Summary totals are calculated inside CameraStatisticsService
            $cameraTotals = $this->cameraStatistics->getSummaryTotals();
            
            $total_installed = $cameraTotals['installed'];
            $total_added = $cameraTotals['added'];
            $total_damaged = $cameraTotals['damaged'];
            $total_replaced = $cameraTotals['replaced'];
            $total_returned = $cameraTotals['removed'];
            $total_returned_to_comet = $cameraTotals['returned_to_comet'];
            $total_current = $cameraTotals['total_current'];
            $total_ever = $cameraTotals['total_ever'];
            
            $total_served_communities = DB::table('camera_communities')
                ->where('is_archived', 0)
                ->whereNotNull('community_id')
                ->distinct()
                ->count('community_id');
            
            $total_repository_cameras = DB::table('camera_community_types')
                ->join(
                    'camera_communities',
                    'camera_community_types.camera_community_id',
                    '=',
                    'camera_communities.id'
                )
                ->whereNotNull('camera_communities.repository_id')
                ->where('camera_communities.is_archived', 0)
                ->sum(
                    DB::raw(
                        'COALESCE(camera_community_types.number, 0)'
                    )
                );
            
            $total_served_repositories = DB::table('camera_communities')
                ->where('is_archived', 0)
                ->whereNotNull('repository_id')
                ->distinct()
                ->count('repository_id');
            $summaryData = [
                'total_installed' => (int) $total_installed,
                'total_added' => (int) $total_added,
                'total_damaged' => (int) $total_damaged,
                'total_replaced' => (int) $total_replaced,
            
                'total_returned' => (int) $total_returned,
                'total_returned_to_comet' => (int) $total_returned_to_comet,
            
                'total_current' => (int) $total_current,
                'total_ever' => (int) $total_ever,
            
                'total_served_communities' => (int) $total_served_communities,
                'total_repository_cameras' => (int) $total_repository_cameras,
                'total_served_repositories' => (int) $total_served_repositories,
                'total_served_towns' => (int) $cameraTotals['total_served_towns'],
                'total_town_cameras' => (int) $cameraTotals['total_town_cameras']

            ];

            // Per-region and per-community breakdowns
            $installedByCommunity = DB::table('camera_community_types')
                ->join('camera_communities', 'camera_community_types.camera_community_id', '=', 'camera_communities.id')
                ->leftJoin('communities', 'camera_communities.community_id', '=', 'communities.id')
                ->leftJoin('regions', 'communities.region_id', '=', 'regions.id')
                ->where('camera_communities.is_archived', 0)
                ->select('regions.english_name as region', 'communities.english_name as community', DB::raw('COALESCE(SUM(camera_community_types.number),0) as installed'))
                ->groupBy('regions.english_name', 'communities.english_name')
                ->get();

            $replacedByCommunity = DB::table('camera_community_replacements')
                ->leftJoin('camera_communities', 'camera_community_replacements.camera_community_id', '=', 'camera_communities.id')
                ->leftJoin('communities', 'camera_communities.community_id', '=', 'communities.id')
                ->leftJoin('regions', 'communities.region_id', '=', 'regions.id')
                ->select('regions.english_name as region', 'communities.english_name as community', DB::raw('COALESCE(SUM(camera_community_replacements.new_camera_count),0) as replaced'))
                ->groupBy('regions.english_name', 'communities.english_name')
                ->get();

            $addedByCommunity = DB::table('camera_community_additions')
                ->leftJoin('camera_communities', 'camera_community_additions.camera_community_id', '=', 'camera_communities.id')
                ->leftJoin('communities', 'camera_communities.community_id', '=', 'communities.id')
                ->leftJoin('regions', 'communities.region_id', '=', 'regions.id')
                ->select('regions.english_name as region', 'communities.english_name as community', DB::raw('COALESCE(SUM(camera_community_additions.number_of_cameras),0) as added'))
                ->groupBy('regions.english_name', 'communities.english_name')
                ->get();

            $returnedByCommunity =
                  $this->cameraStatistics->returnedByCommunity();
            // Repository-level aggregations (repositories act like communities when repository_id is set)
            $installedByRepository = DB::table('camera_community_types')
                ->join('camera_communities', 'camera_community_types.camera_community_id', '=', 'camera_communities.id')
                ->leftJoin('repositories', 'camera_communities.repository_id', '=', 'repositories.id')
                ->leftJoin('regions', 'repositories.region_id', '=', 'regions.id')
                ->where('camera_communities.is_archived', 0)
                ->whereNotNull('camera_communities.repository_id')
                ->select('regions.english_name as region', 'repositories.name as community', DB::raw('COALESCE(SUM(camera_community_types.number),0) as installed'))
                ->groupBy('regions.english_name', 'repositories.name')
                ->get();


            
            $replacedByRepository = DB::table('camera_community_replacements')
                ->leftJoin('camera_communities', 'camera_community_replacements.camera_community_id', '=', 'camera_communities.id')
                ->leftJoin('repositories', 'camera_communities.repository_id', '=', 'repositories.id')
                ->leftJoin('regions', 'repositories.region_id', '=', 'regions.id')
                ->whereNotNull('camera_communities.repository_id')
                ->select('regions.english_name as region', 'repositories.name as community', DB::raw('COALESCE(SUM(camera_community_replacements.new_camera_count),0) as replaced'))
                ->groupBy('regions.english_name', 'repositories.name')
                ->get();

            $addedByRepository = DB::table('camera_community_additions')
                ->leftJoin('camera_communities', 'camera_community_additions.camera_community_id', '=', 'camera_communities.id')
                ->leftJoin('repositories', 'camera_communities.repository_id', '=', 'repositories.id')
                ->leftJoin('regions', 'repositories.region_id', '=', 'regions.id')
                ->whereNotNull('camera_communities.repository_id')
                ->select('regions.english_name as region', 'repositories.name as community', DB::raw('COALESCE(SUM(camera_community_additions.number_of_cameras),0) as added'))
                ->groupBy('regions.english_name', 'repositories.name')
                ->get();

            $returnedByRepository =
                $this->cameraStatistics->returnedByRepository();
$installedByTown = DB::table('camera_community_types')
    ->join(
        'camera_communities',
        'camera_community_types.camera_community_id',
        '=',
        'camera_communities.id'
    )
    ->join(
        'towns',
        'camera_communities.town_id',
        '=',
        'towns.id'
    )
    ->leftJoin(
        'regions',
        'towns.region_id',
        '=',
        'regions.id'
    )
    ->leftJoin(
        'greenhouses',
        'camera_communities.greenhouse_id',
        '=',
        'greenhouses.id'
    )
    ->where('camera_communities.is_archived', 0)
    ->whereNotNull('camera_communities.town_id')
    ->select(
        'regions.english_name as region',
        'towns.english_name as community',
        DB::raw(
            'COALESCE(SUM(camera_community_types.number), 0) as installed'
        )
    )
    ->groupBy(
        'regions.english_name',
        'towns.english_name'
    )
    ->get();
            // Merge results into a structure keyed by region, with nested communities
            $byRegion = [];

            // Helper to ensure region exists
            $ensureRegion = function ($regionName) use (&$byRegion) {
                $key = $regionName ?? 'Unspecified';
                if (!isset($byRegion[$key])) {
                    $byRegion[$key] = [
                        'region' => $key,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0,
                        'total_damaged' => 0,
                        'total_current' => 0,
                        'communities' => []
                    ];
                }
                return $key;
            };

            foreach ($installedByCommunity as $r) {
                $regionKey = $ensureRegion($r->region);
                $communityName = $r->community ?? 'Unspecified';
                if (!isset($byRegion[$regionKey]['communities'][$communityName])) {
                    $byRegion[$regionKey]['communities'][$communityName] = [
                        'community' => $communityName,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0,
                        'total_damaged' => 0,
                        'total_current' => 0
                    ];
                }
                $byRegion[$regionKey]['communities'][$communityName]['total_installed'] = (int) $r->installed;
                $byRegion[$regionKey]['total_installed'] += (int) $r->installed;
            }

            foreach ($replacedByCommunity as $r) {
                $regionKey = $ensureRegion($r->region);
                $communityName = $r->community ?? 'Unspecified';
                if (!isset($byRegion[$regionKey]['communities'][$communityName])) {
                    $byRegion[$regionKey]['communities'][$communityName] = [
                        'community' => $communityName,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0
                    ];
                }
                $byRegion[$regionKey]['communities'][$communityName]['total_replaced'] = (int) $r->replaced;
                $byRegion[$regionKey]['total_replaced'] += (int) $r->replaced;
            }

            foreach ($addedByCommunity as $r) {
                $regionKey = $ensureRegion($r->region);
                $communityName = $r->community ?? 'Unspecified';
                if (!isset($byRegion[$regionKey]['communities'][$communityName])) {
                    $byRegion[$regionKey]['communities'][$communityName] = [
                        'community' => $communityName,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0,
                        'total_damaged' => 0,
                        'total_current' => 0
                    ];
                }
                $byRegion[$regionKey]['communities'][$communityName]['total_added'] = (int) $r->added;
                $byRegion[$regionKey]['total_added'] += (int) $r->added;
            }

            // Merge repository-level aggregates into the same structure
            foreach ($installedByRepository as $r) {
                $regionKey = $ensureRegion($r->region);
                $communityName = $r->community ?? 'Unspecified';
                if (!isset($byRegion[$regionKey]['communities'][$communityName])) {
                    $byRegion[$regionKey]['communities'][$communityName] = [
                        'community' => $communityName,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0,
                        'total_damaged' => 0,
                        'total_current' => 0
                    ];
                }
                $byRegion[$regionKey]['communities'][$communityName]['total_installed'] = (int) $r->installed;
                $byRegion[$regionKey]['total_installed'] += (int) $r->installed;
            }

            foreach ($replacedByRepository as $r) {
                $regionKey = $ensureRegion($r->region);
                $communityName = $r->community ?? 'Unspecified';
                if (!isset($byRegion[$regionKey]['communities'][$communityName])) {
                    $byRegion[$regionKey]['communities'][$communityName] = [
                        'community' => $communityName,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0,
                        'total_damaged' => 0,
                        'total_current' => 0
                    ];
                }
                $byRegion[$regionKey]['communities'][$communityName]['total_replaced'] = (int) $r->replaced;
                $byRegion[$regionKey]['total_replaced'] += (int) $r->replaced;
            }

            foreach ($addedByRepository as $r) {
                $regionKey = $ensureRegion($r->region);
                $communityName = $r->community ?? 'Unspecified';
                if (!isset($byRegion[$regionKey]['communities'][$communityName])) {
                    $byRegion[$regionKey]['communities'][$communityName] = [
                        'community' => $communityName,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0,
                        'total_damaged' => 0,
                        'total_current' => 0
                    ];
                }
                $byRegion[$regionKey]['communities'][$communityName]['total_added'] = (int) $r->added;
                $byRegion[$regionKey]['total_added'] += (int) $r->added;
            }

            foreach ($returnedByRepository as $r) {
                $regionKey = $ensureRegion($r->region);
                $communityName = $r->community ?? 'Unspecified';
                if (!isset($byRegion[$regionKey]['communities'][$communityName])) {
                    $byRegion[$regionKey]['communities'][$communityName] = [
                        'community' => $communityName,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0,
                        'total_damaged' => 0,
                        'total_current' => 0
                    ];
                }
                $byRegion[$regionKey]['communities'][$communityName]['total_returned'] = (int) $r->returned;
                $byRegion[$regionKey]['total_returned'] += (int) $r->returned;
            }

            foreach ($returnedByCommunity as $r) {
                $regionKey = $ensureRegion($r->region);
                $communityName = $r->community ?? 'Unspecified';
                if (!isset($byRegion[$regionKey]['communities'][$communityName])) {
                    $byRegion[$regionKey]['communities'][$communityName] = [
                        'community' => $communityName,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0
                    ];
                }
                $byRegion[$regionKey]['communities'][$communityName]['total_returned'] = (int) $r->returned;
                $byRegion[$regionKey]['total_returned'] += (int) $r->returned;
            }
            foreach ($installedByTown as $townRow) {
    $regionKey = $ensureRegion($townRow->region);
    $townName = $townRow->community ?? 'Unspecified';
    $townKey = 'town_' . $townName;

    if (!isset($byRegion[$regionKey]['communities'][$townKey])) {
        $byRegion[$regionKey]['communities'][$townKey] = [
            'community' => $townName,
            'location_type' => 'Town',
            'total_installed' => 0,
            'total_replaced' => 0,
            'total_added' => 0,
            'total_returned' => 0,
            'total_damaged' => 0,
            'total_current' => 0,
        ];
    }

    $byRegion[$regionKey]['communities'][$townKey]['total_installed'] =
        (int) $townRow->installed;

    $byRegion[$regionKey]['total_installed'] +=
        (int) $townRow->installed;
}
            // Damaged by community comes from incident damaged equipment records
            // Join incident damaged equipment -> all_camera_incidents -> communities/regions
            $damagedByCommunity = DB::table('all_camera_incident_damaged_equipment')
                ->leftJoin('all_camera_incidents', 'all_camera_incident_damaged_equipment.all_camera_incident_id', '=', 'all_camera_incidents.id')
                ->leftJoin('communities', 'all_camera_incidents.community_id', '=', 'communities.id')
                ->leftJoin('regions', 'communities.region_id', '=', 'regions.id')
                ->where('all_camera_incident_damaged_equipment.incident_equipment_id', 31)
                ->select('regions.english_name as region', 'communities.english_name as community', DB::raw('COALESCE(SUM(all_camera_incident_damaged_equipment.count),0) as damaged'))
                ->groupBy('regions.english_name', 'communities.english_name')
                ->get();

            // Damaged by repository (incident records linked to repositories)
            $damagedByRepository = DB::table('all_camera_incident_damaged_equipment')
                ->leftJoin('all_camera_incidents', 'all_camera_incident_damaged_equipment.all_camera_incident_id', '=', 'all_camera_incidents.id')
                ->leftJoin('repositories', 'all_camera_incidents.repository_id', '=', 'repositories.id')
                ->leftJoin('regions', 'repositories.region_id', '=', 'regions.id')
                ->where('all_camera_incident_damaged_equipment.incident_equipment_id', 31)
                ->select('regions.english_name as region', 'repositories.name as community', DB::raw('COALESCE(SUM(all_camera_incident_damaged_equipment.count),0) as damaged'))
                ->groupBy('regions.english_name', 'repositories.name')
                ->get();

            foreach ($damagedByCommunity as $r) {
                $regionKey = $ensureRegion($r->region);
                $communityName = $r->community ?? 'Unspecified';
                if (!isset($byRegion[$regionKey]['communities'][$communityName])) {
                    $byRegion[$regionKey]['communities'][$communityName] = [
                        'community' => $communityName,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0,
                        'total_damaged' => 0,
                        'total_current' => 0
                    ];
                }
                $byRegion[$regionKey]['communities'][$communityName]['total_damaged'] = (int) $r->damaged;
                $byRegion[$regionKey]['total_damaged'] += (int) $r->damaged;
            }

            // Merge damaged counts from repositories into the structure
            foreach ($damagedByRepository as $r) {
                $regionKey = $ensureRegion($r->region);
                $communityName = $r->community ?? 'Unspecified';
                if (!isset($byRegion[$regionKey]['communities'][$communityName])) {
                    $byRegion[$regionKey]['communities'][$communityName] = [
                        'community' => $communityName,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0,
                        'total_damaged' => 0,
                        'total_current' => 0
                    ];
                }
                $byRegion[$regionKey]['communities'][$communityName]['total_damaged'] = (int) $r->damaged;
                $byRegion[$regionKey]['total_damaged'] += (int) $r->damaged;
            }

            // Ensure every community appears under its region (even with zero counts)
            $regionNamesById = [];
            foreach ($regions as $r) {
                $regionNamesById[$r->id] = $r->english_name;
            }

            foreach ($communities as $comm) {
                $regionName = $regionNamesById[$comm->region_id] ?? 'Unspecified';
                $regionKey = $ensureRegion($regionName);
                $communityName = $comm->english_name ?? 'Unspecified';
                if (!isset($byRegion[$regionKey]['communities'][$communityName])) {
                    $byRegion[$regionKey]['communities'][$communityName] = [
                        'community' => $communityName,
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_returned' => 0
                    ];
                }
            }

            // Ensure each community entry has all expected numeric keys (including damaged/current)
            foreach ($byRegion as $regionKey => $regionData) {
                foreach ($regionData['communities'] as $commKey => $commData) {
                    $byRegion[$regionKey]['communities'][$commKey] = array_merge([
                        'community' => $commData['community'] ?? 'Unspecified',
                        'total_installed' => 0,
                        'total_replaced' => 0,
                        'total_added' => 0,
                        'total_damaged' => 0,
                        'total_returned' => 0,
                        'total_current' => 0
                    ], $commData);
                }
            }

            // Convert communities from associative to indexed arrays for JSON friendliness
            // Compute per-community and per-region 'current' totals
            foreach ($byRegion as $regionKey => $regionData) {
                foreach ($regionData['communities'] as $commKey => $commData) {
                    $installed = $commData['total_installed'] ?? 0;
                    $added = $commData['total_added'] ?? 0;
                    $damaged = $commData['total_damaged'] ?? 0;
                    $replaced = $commData['total_replaced'] ?? 0;
                    $returned = $commData['total_returned'] ?? 0;
                    $current = ((int)$installed) + ((int)$added) - ((int)$damaged) + ((int)$replaced) - ((int)$returned);
                    $byRegion[$regionKey]['communities'][$commKey]['total_current'] = (int)$current;
                }

                // region current is sum of community currents
                $regionCurrent = 0;
                foreach ($byRegion[$regionKey]['communities'] as $c) {
                    $regionCurrent += (int) ($c['total_current'] ?? 0);
                }
                $byRegion[$regionKey]['total_current'] = (int) $regionCurrent;
            }

            foreach ($byRegion as $k => $v) {
                $byRegion[$k]['communities'] = array_values($v['communities']);
            }

            // Remove entries for 'Unspecified' region — not needed in summary output
            if (isset($byRegion['Unspecified'])) {
                unset($byRegion['Unspecified']);
            }

            $summaryByRegion = array_values($byRegion);

            return view('services.camera.all_cameras', compact(
                'communities', 'donors', 'regions', 'subRegions', 'cameras',
                'nvrCameras', 'nvrs', 'repositories','towns', 'greenHouses', 'energySystems', 'compounds', 'cameraReplacementIncidents', 'cameraCommunities',
                'summaryData', 'summaryByRegion'
            ));
        }

        return view('errors.not-found');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {  
        $validatedData = $request->validate([
        'location_type' => ['required', Rule::in([
        'community',
        'repository',
        'town',
        'greenhouse',
        'energy_system'
    ])],

    'community_id' => [
        'nullable',
        'exists:communities,id',
        Rule::requiredIf(
            fn () => $request->location_type === 'community'
        ),
    ],

    'repository_id' => [
        'nullable',
        'exists:repositories,id',
        Rule::requiredIf(
            fn () => $request->location_type === 'repository'
        ),
    ],

    'town_id' => [
        'nullable',
        'exists:towns,id',
        Rule::requiredIf(
            fn () => $request->location_type === 'town'
        ),
    ],

    'greenhouse_id' => [
        'nullable',
        'exists:greenhouses,id',
        Rule::requiredIf(
            fn () => $request->location_type === 'greenhouse'
        ),
    ],

    'energy_system_id' => [
        'nullable',
        'exists:energy_systems,id',
        Rule::requiredIf(
            fn () => $request->location_type === 'energy_system'
        ),
    ],

    'compound_id' => [
        'nullable',
        'exists:compounds,id',
    ],

    'household_id' => [
        'nullable',
        'exists:households,id',
    ],

    'date' => ['required', 'date'],

    'camera_id' => ['required', 'array', 'min:1'],
    'camera_id.*' => ['required', 'exists:cameras,id'],

    'addMoreInputFieldsCameraNumber.*.subject' =>
        ['required', 'numeric', 'min:1'],

    'addMoreInputFieldsSdCard.*.subject' => ['nullable'],
    'addMoreInputFieldsCameraBaseNumber.*.subject' => ['nullable'],
    'addMoreInputFieldsInternetCableNumber.*.subject' =>
        ['nullable', 'numeric', 'min:0'],

    'addMoreInputFieldsNvrNumber.*.subject' => ['nullable'],
    'addMoreInputFieldsNvrIpAddress.*.subject' => ['nullable'],

    'ci4' => ['nullable', 'numeric', 'min:0'],
    'camera_accessories_number' => ['nullable', 'string', 'max:255'],
    'electricity_cable_number' => ['nullable', 'numeric', 'min:0'],
]);

        // If a '# of Camera' is provided for a row, require the corresponding camera model
        $numbers = $request->input('addMoreInputFieldsCameraNumber', []);
        $cameraIds = $request->input('camera_id', []);
        foreach ($numbers as $index => $numArr) {
            $num = isset($numArr['subject']) ? trim($numArr['subject']) : '';
            if ($num !== '' && (empty($cameraIds[$index]) || $cameraIds[$index] == null)) {
                return redirect()->back()->withInput()->withErrors(['camera_id.' . $index => 'Camera Model is required when # of Camera is provided.']);
            }
        }

        $cameraCommunity = new CameraCommunity();

        $cameraCommunity->community_id = null;
        $cameraCommunity->compound_id = null;
        $cameraCommunity->repository_id = null;
        $cameraCommunity->town_id = null;
        $cameraCommunity->household_id = null;
        $cameraCommunity->comet_internal = 0;
        $cameraCommunity->greenhouse_id = null;
        $cameraCommunity->energy_system_id = null;
        if ($validatedData['location_type'] === 'community') {
            $cameraCommunity->community_id =
                $validatedData['community_id'];

            $cameraCommunity->compound_id =
                $validatedData['compound_id'] ?? null;

            $cameraCommunity->household_id =
                $validatedData['household_id'] ?? null;

            $community = Community::findOrFail(
                $validatedData['community_id']
            );

            $community->camera_service = 'Yes';
            $community->camera_service_beginning_year =
                Carbon::parse($validatedData['date'])->year;

            $community->save();

            CommunityService::firstOrCreate([
                'community_id' => $validatedData['community_id'],
                'service_id' => 4,
            ]);
        } elseif ($validatedData['location_type'] === 'repository') {
            $cameraCommunity->repository_id =
                $validatedData['repository_id'];

            $cameraCommunity->comet_internal = 1;
        } elseif ($validatedData['location_type'] === 'town') {
            $cameraCommunity->town_id =
                $validatedData['town_id'];
        } elseif ($validatedData['location_type'] === 'greenhouse') {
            $cameraCommunity->greenhouse_id =
                $validatedData['greenhouse_id'];
        } elseif ($validatedData['location_type'] === 'energy_system') {
            $cameraCommunity->energy_system_id =
                $validatedData['energy_system_id'];
        }

        $cameraCommunity->date = $validatedData['date'];
        $cameraCommunity->notes = $request->input('notes');
        $cameraCommunity->ci4 = $validatedData['ci4'] ?? null;
        $cameraCommunity->camera_accessories_number =
            $validatedData['camera_accessories_number'] ?? null;
        $cameraCommunity->electricity_cable_number =
            $validatedData['electricity_cable_number'] ?? null;

        $cameraCommunity->save();

        foreach ($validatedData['camera_id'] as $index => $cameraId) {
            $cameraCommunityType = new CameraCommunityType(); 
            $cameraCommunityType->camera_id = $cameraId;
            $cameraCommunityType->camera_community_id = $cameraCommunity->id;
            $cameraCommunityType->number = $validatedData['addMoreInputFieldsCameraNumber'][$index]['subject'];
            $cameraCommunityType->sd_card_number = isset($validatedData['addMoreInputFieldsSdCard'][$index]['subject']) ? $validatedData['addMoreInputFieldsSdCard'][$index]['subject'] : null;
            $cameraCommunityType->camera_base_number = isset($validatedData['addMoreInputFieldsCameraBaseNumber'][$index]['subject']) ? $validatedData['addMoreInputFieldsCameraBaseNumber'][$index]['subject'] : null;
            $cameraCommunityType->internet_cable_number = isset($validatedData['addMoreInputFieldsInternetCableNumber'][$index]['subject']) ? $validatedData['addMoreInputFieldsInternetCableNumber'][$index]['subject'] : null;
            $cameraCommunityType->save();
        }

        // Handle optional NVR entries if provided by the frontend. Use the explicit
        // `nvr_id` input (if present) and corresponding number/ip arrays. If no
        // NVRs were submitted, this loop will be skipped and storing still succeeds.
        $nvrIds = $request->input('nvr_id', []);
        $nvrNumbers = $request->input('addMoreInputFieldsNvrNumber', []);
        $nvrIps = $request->input('addMoreInputFieldsNvrIpAddress', []);

        if (!empty($nvrIds) && is_array($nvrIds)) {
            foreach ($nvrIds as $index => $nvrId) {
                if (empty($nvrId)) continue;

                $nvrCommunityType = new NvrCommunityType();
                $nvrCommunityType->nvr_camera_id = $nvrId;
                $nvrCommunityType->camera_community_id = $cameraCommunity->id;
                $nvrCommunityType->ip_address = isset($nvrIps[$index]['subject']) ? $nvrIps[$index]['subject'] : null;
                $nvrCommunityType->number = isset($nvrNumbers[$index]['subject']) ? $nvrNumbers[$index]['subject'] : null;
                $nvrCommunityType->save();
            }
        }

        if ($request->file('photos')) { 

            foreach($request->photos as $photo) {

                $original_name = $photo->getClientOriginalName();
                $extra_name  = uniqid().'_'.time().'_'.uniqid().'.'.$photo->extension();
                $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                $destinationPath = public_path().'/cameras/community/' ;
                $photo->move($destinationPath, $extra_name);
    
                $cameraCommunityPhoto = new CameraCommunityPhoto();
                $cameraCommunityPhoto->slug = $extra_name;
                $cameraCommunityPhoto->camera_community_id = $cameraCommunity->id;
                $cameraCommunityPhoto->save();
            }
        }

        return redirect()->back()->with('message', 'New Installed Cameras Inserted Successfully!');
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
        $cameraCommunity = CameraCommunity::findOrFail($id);

        $community = null;
        $repository = null;
        $town = null;
        $compound = null;
        $greenhouse = null;
        $responsibleHousehold = null;
        $locationRegion = null;
        $locationType = 'Unknown';
        $locationName = 'Unknown';

        if (!empty($cameraCommunity->community_id)) {
            $locationType = 'Community';
            $community = Community::find($cameraCommunity->community_id);
            $locationName = $community->english_name ?? 'Unknown Community';

            if ($community && !empty($community->region_id)) {
                $locationRegion = Region::find($community->region_id);
            }

            if (!empty($cameraCommunity->compound_id)) {
                $compound = Compound::find($cameraCommunity->compound_id);
            }

            if (!empty($cameraCommunity->household_id)) {
                $responsibleHousehold = Household::find(
                    $cameraCommunity->household_id
                );
            }
        } elseif (!empty($cameraCommunity->repository_id)) {
            $locationType = 'Repository';
            $repository = Repository::find($cameraCommunity->repository_id);
            $locationName = $repository->name ?? 'Unknown Repository';

            if ($repository && !empty($repository->region_id)) {
                $locationRegion = Region::find($repository->region_id);
            }
        } elseif (!empty($cameraCommunity->town_id)) {
            $locationType = 'Town';
            $town = Town::find($cameraCommunity->town_id);
            $locationName = $town->english_name ?? 'Unknown Town';

            if ($town && !empty($town->region_id)) {
                $locationRegion = Region::find($town->region_id);
            }
            
        } elseif (!empty($cameraCommunity->greenhouse_id)) {
            $locationType = 'Greenhouse';
            $greenhouse = GreenHouse::find($cameraCommunity->greenhouse_id);
            $locationName = $greenhouse->english_name ?? 'Unknown Greenhouse';

            if ($greenhouse && !empty($greenhouse->region_id)) {
                $locationRegion = Region::find($greenhouse->region_id);
            }
        } elseif (!empty($cameraCommunity->energy_system_id)) {
            $locationType = 'Energy Room';
            $energySystem = DB::table('energy_systems')
                ->where('id', $cameraCommunity->energy_system_id)
                ->first();
            $locationName = $energySystem->name ?? 'Unknown Energy Room';

            if ($energySystem && !empty($energySystem->community_id)) {
                $energyCommunity = Community::find($energySystem->community_id);
                if ($energyCommunity && !empty($energyCommunity->region_id)) {
                    $locationRegion = Region::find($energyCommunity->region_id);
                }
            }
        }
// dd([
//     'camera_community_id' => $cameraCommunity->id,
//     'community_name' => $cameraCommunity->community ? $cameraCommunity->community->english_name : null,

//     'installed_count' => DB::table('camera_community_types')
//         ->where('camera_community_id', $cameraCommunity->id)
//         ->sum('number'),

//     'added_count' => DB::table('camera_community_additions')
//         ->where('camera_community_id', $cameraCommunity->id)
//         ->sum('number_of_cameras'),

//     'replaced_count' => DB::table('camera_community_replacements')
//         ->where('camera_community_id', $cameraCommunity->id)
//         ->sum('new_camera_count'),

//     'returned_count' => DB::table('camera_community_returned')
//         ->where('camera_community_id', $cameraCommunity->id)
//         ->where('status',2)
//         ->sum('number_of_cameras'),

//     'damaged_count' => DB::table('all_camera_incident_damaged_equipment as acide')
//         ->join('all_camera_incidents as aci', 'acide.all_camera_incident_id', '=', 'aci.id')
//         ->where('acide.incident_equipment_id', 31)
//         ->where(function ($q) use ($cameraCommunity) {
//             if (!empty($cameraCommunity->community_id)) {
//                 $q->where('aci.community_id', $cameraCommunity->community_id);
//             } elseif (!empty($cameraCommunity->repository_id)) {
//                 $q->where('aci.repository_id', $cameraCommunity->repository_id);
//             } else {
//                 $q->whereRaw('1 = 0');
//             }
//         })
//         ->sum('acide.count'),



// ]);



        $cameraCommunityTypes = CameraCommunityType::where("camera_community_id", $id)->get();

        $nvrCommunityTypes = NvrCommunityType::where("camera_community_id", $id)->get();

        $cameraPhotos = CameraCommunityPhoto::where('camera_community_id', $id)
            ->get();

        $cameraDonors = CameraCommunityDonor::where("camera_community_id", $id)
            ->where("is_archived", 0)
            ->get();

        // load additions (history of added cameras) for this community
        $cameraAdditions = \App\Models\CameraCommunityAddition::where('camera_community_id', $id)
            ->with(['donors.donor', 'camera', 'nvrCamera'])
            ->orderBy('date_of_addition', 'DESC')
            ->get();

        // One donor list for the whole card: the installation's donors plus the
        // donors of every addition, so donors entered only on an addition show too.
        $donorSummary = [];
        foreach ($cameraDonors as $cameraDonor) {
            $name = optional($cameraDonor->Donor)->donor_name;
            if (!$name) continue;
            $donorSummary[$cameraDonor->donor_id] = ['name' => $name, 'installed' => true, 'added' => false];
        }
        foreach ($cameraAdditions as $addition) {
            foreach ($addition->donors as $additionDonor) {
                $name = optional($additionDonor->donor)->donor_name;
                if (!$name) continue;
                if (isset($donorSummary[$additionDonor->donor_id])) {
                    $donorSummary[$additionDonor->donor_id]['added'] = true;
                } else {
                    $donorSummary[$additionDonor->donor_id] = ['name' => $name, 'installed' => false, 'added' => true];
                }
            }
        }

        // compute per-community totals for details view
        $installedCount = 0;
        if(isset($cameraCommunityTypes) && count($cameraCommunityTypes) > 0) {
            foreach($cameraCommunityTypes as $ct) {
                $installedCount += intval($ct->number ?? 0);
            }
        }

        $addedCount = $cameraAdditions->sum('number_of_cameras');

        $replacedCount = DB::table('camera_community_replacements')
            ->where('camera_community_id', $id)
            ->sum('new_camera_count');
        $returnedCount= DB::table('camera_community_returned')
            ->where('camera_community_id', $id)
            ->where('status',2)
            ->sum('number_of_cameras');
        $removedCount = DB::table('camera_community_returned')
            ->where('camera_community_id', $id)
            ->sum('number_of_cameras');     

        // damaged from incidents table
        $damagedQuery = DB::table('all_camera_incident_damaged_equipment')
            ->leftJoin('all_camera_incidents', 'all_camera_incident_damaged_equipment.all_camera_incident_id', '=', 'all_camera_incidents.id')
            ->where('all_camera_incident_damaged_equipment.incident_equipment_id', 31);

        // all_camera_incidents references community_id and repository_id (not camera_community_id)
        if (!empty($cameraCommunity->community_id)) {
            $damagedQuery->where('all_camera_incidents.community_id', $cameraCommunity->community_id);
        } elseif (!empty($cameraCommunity->repository_id)) {
            $damagedQuery->where('all_camera_incidents.repository_id', $cameraCommunity->repository_id);
        } else {
            // no link to community or repository; no damaged incidents can be associated
            $damagedCount = 0;
        }

        if (!isset($damagedCount)) {
            $damagedCount = $damagedQuery->sum('all_camera_incident_damaged_equipment.count');
        }

        $totalCurrentDetails = ($installedCount + $addedCount - $damagedCount+ $replacedCount - $removedCount);

//     dd([
//     'camera_types' => $cameraCommunityTypes->map(function ($cameraType) {
//         return [
//             'camera_type' => $cameraType->Camera->camera_type ?? $cameraType->Camera->name ?? null,
//             'number' => $cameraType->number,
//             'created_at' => $cameraType->created_at,
//             'updated_at' => $cameraType->updated_at,
//         ];
//     }),

//     'added_cameras' => $cameraAdditions->map(function ($addition) {
//         return [
//             'number_of_cameras' => $addition->number_of_cameras,
//             'date_of_addition' => $addition->date_of_addition,
//             'created_at' => $addition->created_at,
//             'updated_at' => $addition->updated_at,
//         ];
//     }),

//     'replaced_cameras' => DB::table('camera_community_replacements')
//         ->where('camera_community_id', $id)
//         ->get(),

//     'returned_cameras' => DB::table('camera_community_returned')
//         ->where('camera_community_id', $id)
//         ->get(),

//     'damaged_cameras' => DB::table('all_camera_incident_damaged_equipment as acide')
//         ->join('all_camera_incidents as aci', 'acide.all_camera_incident_id', '=', 'aci.id')
//         ->join('all_incidents as ai', 'ai.id', '=', 'aci.all_incident_id')
//         ->where('acide.incident_equipment_id', 31)
//         ->where('ai.service_type_id', 4)
//         ->where('ai.is_archived', 0)
//         ->where('aci.community_id', $cameraCommunity->community_id)
//         ->select(
//             'acide.count',
//             'acide.created_at',
//             'acide.updated_at'
//         )
//         ->get(),
// ]);
    
        [$cameraAdditionRows, $additionDonors] = $this->additionsForPage($cameraAdditions);
        $canEdit = $this->canEditCameras();
        $cameras = Camera::all();
        $nvrCameras = NvrCamera::all();

        return view('services.camera.show', compact(
            'cameraAdditionRows',
            'additionDonors',
            'canEdit',
            'cameras',
            'nvrCameras',
            'removedCount',
            'cameraCommunity',
            'nvrCommunityTypes',
            'sharedHouseholds',
            'cameraPhotos',
            'cameraCommunityTypes',
            'cameraDonors',
            'donorSummary',
            'cameraAdditions',
            'installedCount',
            'addedCount',
            'replacedCount',
            'returnedCount',
            'damagedCount',
            'totalCurrentDetails',
            'community',
            'repository',
            'greenhouse',
            'town',
            'compound',
            'responsibleHousehold',
            'locationRegion',
            'locationType',
            'locationName'
        ));
    }


     /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function editPage($id)
    {
        $cameraCommunity = CameraCommunity::findOrFail($id);

        return response()->json($cameraCommunity);
    } 

    /** 
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $communities = Community::where('is_archived', 0)
            ->orderBy('english_name', 'ASC')
            ->get();
        $cameraCommunity = CameraCommunity::findOrFail($id);
        $households = Household::where('is_archived', 0)
            ->orderBy('english_name', 'ASC')
            ->where("community_id", $cameraCommunity->community_id)
            ->get();

        $cameras = Camera::all();
        $nvrCameras = NvrCamera::all();
        $donors = Donor::where('is_archived', 0)->get();

        $cameraDonorsId = CameraCommunityDonor::where("camera_community_id", $id)
            ->where("is_archived", 0)
            ->pluck('donor_id'); 

        $moreDonors = Donor::where('is_archived', 0)
            ->whereNotIn('id', $cameraDonorsId) 
            ->get();

        $cameraDonors = CameraCommunityDonor::where("camera_community_id", $id)
            ->where("is_archived", 0)
            ->get();
        $communityCameraTypes = CameraCommunityType::where("camera_community_id", $id)->get();
        $communityNvrTypes = NvrCommunityType::where("camera_community_id", $id)->get();
        $cameraCommunityPhotos = CameraCommunityPhoto::where("camera_community_id", $id)->get();
        $compounds = Compound::where('is_archived', 0)->get();
        $repositories = Repository::orderBy('name')->get();

        $towns = Town::where('is_archived', 0)
            ->orderBy('english_name')
            ->get();
        $greenHouses = GreenHouse::where('is_archived', 0)
            ->orderBy('english_name')
            ->get();

        $energySystems = DB::table('energy_systems')
            ->where('is_archived', 0)
            ->orderBy('name')
            ->get();

        if ($cameraCommunity->community_id) {
            $locationType = 'community';
        } elseif ($cameraCommunity->repository_id) {
            $locationType = 'repository';
        } elseif ($cameraCommunity->town_id) {
            $locationType = 'town';
        } elseif ($cameraCommunity->greenhouse_id) {
            $locationType = 'greenhouse';
        } elseif ($cameraCommunity->energy_system_id) {
            $locationType = 'energy_system';
        } else {
            $locationType = null;
        }

        $cameraAdditions = \App\Models\CameraCommunityAddition::where('camera_community_id', $id)
            ->with(['donors.donor', 'camera', 'nvrCamera'])
            ->orderBy('date_of_addition', 'DESC')
            ->get();
        [$cameraAdditionRows, $additionDonors] = $this->additionsForPage($cameraAdditions);
        $canEdit = $this->canEditCameras();

        return view('services.camera.edit', compact('communities', 'cameras', 'donors',
            'cameraCommunity', 'nvrCameras', 'households', 'communityCameraTypes', 'compounds',
            'communityNvrTypes', 'cameraCommunityPhotos','towns','locationType','greenHouses','energySystems','repositories', 'cameraDonors', 'moreDonors',
            'cameraAdditionRows', 'additionDonors', 'canEdit'));
    }

    /**
     * Rows for the "Added cameras" card, and the donors its window offers: active
     * donors plus any archived donor already on an addition, so editing that
     * addition does not silently drop it.
     */
    private function additionsForPage($cameraAdditions): array
    {
        $rows = $cameraAdditions
            ->map(fn ($addition) => CameraCommunityAdditionController::rowData($addition))
            ->values();

        $attachedDonorIds = $cameraAdditions
            ->flatMap(fn ($addition) => $addition->donors->pluck('donor_id'))
            ->unique()
            ->values();

        $donors = Donor::where('is_archived', 0)
            ->orWhereIn('id', $attachedDonorIds)
            ->orderBy('donor_name')
            ->get();

        return [$rows, $donors];
    }

    /**
     * Same rule as the edit/delete buttons in the installed-cameras list:
     * user types 7, 8 and 11 can only view.
     */
    private function canEditCameras(): bool
    {
        $user = Auth::guard('user')->user();

        return $user && !in_array((int) $user->user_type_id, [7, 8, 11], true);
    }

    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        // validate optional numeric/text fields
        $request->validate([
            'location_type' => 'required|in:community,repository,town,greenhouse,energy_system',
            'community_id' => 'nullable|required_if:location_type,community|exists:communities,id',
            'repository_id' => 'nullable|required_if:location_type,repository|exists:repositories,id',
            'town_id' => 'nullable|required_if:location_type,town|exists:towns,id',
            'greenhouse_id' => 'nullable|required_if:location_type,greenhouse|exists:greenhouses,id',
            'energy_system_id' => 'nullable|required_if:location_type,energy_system|exists:energy_systems,id',
            'compound_id' => 'nullable|exists:compounds,id',
            'ci4' => 'nullable|numeric|min:0',
            'camera_accessories_number' => 'nullable|string|max:255',
            'electricity_cable_number' => 'nullable|numeric|min:0',
            
        ]);

        $cameraCommunity = CameraCommunity::findOrFail($id);

        $cameraCommunity->community_id = null;
        $cameraCommunity->repository_id = null;
        $cameraCommunity->town_id = null;
        $cameraCommunity->greenhouse_id = null;
        $cameraCommunity->energy_system_id = null;
        $cameraCommunity->compound_id = null;
        $cameraCommunity->household_id = null;

        if ($request->location_type === 'community') {
            $cameraCommunity->community_id = $request->community_id;
            $cameraCommunity->compound_id = $request->compound_id;
            $cameraCommunity->household_id = $request->household_id;
        } elseif ($request->location_type === 'repository') {
            $cameraCommunity->repository_id = $request->repository_id;
        } elseif ($request->location_type === 'town') {
            $cameraCommunity->town_id = $request->town_id;
        } elseif ($request->location_type === 'greenhouse') {
            $cameraCommunity->greenhouse_id = $request->greenhouse_id;
        } elseif ($request->location_type === 'energy_system') {
            $cameraCommunity->energy_system_id = $request->energy_system_id;
        }

        // New camera / NVR rows: empty rows are ignored, half-filled rows are refused.
        $newCameraRows = [];
        $cameraNumbers = $request->input('addMoreInputFieldsCameraNumber', []);
        foreach ((array) $request->input('camera_id', []) as $index => $cameraId) {
            $number = trim((string) ($cameraNumbers[$index]['subject'] ?? ''));
            if (!$cameraId && $number === '') continue;
            if (!$cameraId || $number === '') {
                return redirect()->back()->withInput()->withErrors([
                    'camera_id' => 'Each new camera row needs both a camera model and a # of cameras.',
                ]);
            }
            $newCameraRows[$index] = $cameraId;
        }

        $newNvrRows = [];
        $nvrNumbers = $request->input('addMoreInputFieldsNvrNumber', []);
        foreach ((array) $request->input('nvr_id', []) as $index => $nvrId) {
            $number = trim((string) ($nvrNumbers[$index]['subject'] ?? ''));
            if (!$nvrId && $number === '') continue;
            if (!$nvrId || $number === '') {
                return redirect()->back()->withInput()->withErrors([
                    'nvr_id' => 'Each new NVR row needs both an NVR model and a # of NVRs.',
                ]);
            }
            $newNvrRows[$index] = $nvrId;
        }

        if($request->date == null) $cameraCommunity->date = null;
        if($request->date) $cameraCommunity->date = $request->date;
        if($request->has('comet_internal')) $cameraCommunity->comet_internal = $request->comet_internal ? 1 : 0;
        if($request->has('notes')) $cameraCommunity->notes = $request->notes;
        // save compound and additional camera fields if provided
        if($request->has('ci4')) $cameraCommunity->ci4 = $request->input('ci4');
        if($request->has('camera_accessories_number')) $cameraCommunity->camera_accessories_number = $request->input('camera_accessories_number');
        if($request->has('electricity_cable_number')) $cameraCommunity->electricity_cable_number = $request->input('electricity_cable_number');
        $cameraCommunity->save();

        $sdCards = $request->input('addMoreInputFieldsSdCard', []);
        $cameraBases = $request->input('addMoreInputFieldsCameraBaseNumber', []);
        $internetCables = $request->input('addMoreInputFieldsInternetCableNumber', []);
        foreach ($newCameraRows as $index => $cameraId) {
            $cameraCommunityType = new CameraCommunityType();
            $cameraCommunityType->camera_id = $cameraId;
            $cameraCommunityType->camera_community_id = $cameraCommunity->id;
            $cameraCommunityType->number = $cameraNumbers[$index]['subject'];
            $cameraCommunityType->sd_card_number = $sdCards[$index]['subject'] ?? null;
            $cameraCommunityType->camera_base_number = $cameraBases[$index]['subject'] ?? null;
            $cameraCommunityType->internet_cable_number = $internetCables[$index]['subject'] ?? null;
            $cameraCommunityType->save();
        }

        $nvrIps = $request->input('addMoreInputFieldsNvrIpAddress', []);
        foreach ($newNvrRows as $index => $nvrId) {
            $nvrCommunityType = new NvrCommunityType();
            $nvrCommunityType->nvr_camera_id = $nvrId;
            $nvrCommunityType->camera_community_id = $cameraCommunity->id;
            $nvrCommunityType->ip_address = $nvrIps[$index]['subject'] ?? null;
            $nvrCommunityType->number = $nvrNumbers[$index]['subject'];
            $nvrCommunityType->save();
        }

        if ($request->file('more_photos')) {

            foreach($request->more_photos as $photo) {

                $original_name = $photo->getClientOriginalName();
                $extra_name  = uniqid().'_'.time().'_'.uniqid().'.'.$photo->extension();
                $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                $destinationPath = public_path().'/cameras/community/' ;
                $photo->move($destinationPath, $extra_name);
    
                $cameraCommunityPhoto = new CameraCommunityPhoto();
                $cameraCommunityPhoto->slug = $extra_name;
                $cameraCommunityPhoto->camera_community_id = $id;
                $cameraCommunityPhoto->save();
            }
        }

        if ($request->file('new_photos')) {

            foreach($request->new_photos as $photo) {

                $original_name = $photo->getClientOriginalName();
                $extra_name  = uniqid().'_'.time().'_'.uniqid().'.'.$photo->extension();
                $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                $destinationPath = public_path().'/cameras/community/' ;
                $photo->move($destinationPath, $extra_name);
    
                $cameraCommunityPhoto = new CameraCommunityPhoto();
                $cameraCommunityPhoto->slug = $extra_name;
                $cameraCommunityPhoto->camera_community_id = $id;
                $cameraCommunityPhoto->save();
            }
        }

        // update new/more donors
        if($request->donors) {

            for($i=0; $i < count($request->donors); $i++) {

                $cameraDonor = new CameraCommunityDonor();
                $cameraDonor->donor_id = $request->donors[$i];
                $cameraDonor->camera_community_id = $id;
                $cameraDonor->save();
            }
        }

        if($request->new_donors) {

            for($i=0; $i < count($request->new_donors); $i++) {

                $cameraDonor = new CameraCommunityDonor();
                $cameraDonor->donor_id = $request->new_donors[$i];
                $cameraDonor->camera_community_id = $id;
                $cameraDonor->save();
            }
        }
        

        return redirect(URL::route('camera.all') . '#installed')->with('message', 'Installed Camera Updated Successfully!');
    }

    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */
    public function updateIpAddress(Request $request)
    {
        $id = $request->input('id');
        $ip_address = $request->input('ip_address');

        $nvrCommunityType = NvrCommunityType::findOrFail($id);
        $nvrCommunityType->ip_address = $ip_address;
        $nvrCommunityType->save();

        return response()->json(['success' => true]);
    }
    
    //Update Camera Components
    public function updateCommunityCamera(Request $request)
    {
        $id = $request->input('id');

        $cameraType = CameraCommunityType::find($id);

        if(!$cameraType) {
            return response()->json(['success' => 0, 'msg' => 'Invalid ID.']);
        }

        if($request->has('number')) $cameraType->number = $request->input('number');
        if($request->has('sd_card_number')) $cameraType->sd_card_number = $request->input('sd_card_number');
        if($request->has('camera_base_number')) $cameraType->camera_base_number = $request->input('camera_base_number');
        if($request->has('internet_cable_number')) $cameraType->internet_cable_number = $request->input('internet_cable_number');

        $cameraType->save();

        return response()->json(['success' => 1, 'msg' => 'Camera updated successfully']);
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteCameraCommunity(Request $request)
    {
        $id = $request->id;

        $cameraCommunity = CameraCommunity::find($id);

        if($cameraCommunity) {

            $cameraCommunity->is_archived = 1;
            $cameraCommunity->save();

            $response['success'] = 1;
            $response['msg'] = 'Installed Camera in community Deleted successfully'; 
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
    public function deleteCameraDonor(Request $request)
    {
        $id = $request->id;

        $cameraCommunityDonor = CameraCommunityDonor::find($id);

        if($cameraCommunityDonor) {

            $cameraCommunityDonor->is_archived = 1;
            $cameraCommunityDonor->save();

            $response['success'] = 1;
            $response['msg'] = 'Donor Deleted successfully'; 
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
    public function deleteCommunityCamera(Request $request)
    {
        $id = $request->id;

        $cameraCommunityType = CameraCommunityType::find($id);

        if($cameraCommunityType) {

            $cameraCommunityType->delete();

            $response['success'] = 1;
            $response['msg'] = 'Installed Camera in community Deleted successfully'; 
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
    public function deleteCommunityNvrCamera(Request $request)
    {
        $id = $request->id;

        $cameraNvrCommunityType = NvrCommunityType::find($id);

        if($cameraNvrCommunityType) {

            $cameraNvrCommunityType->delete();

            $response['success'] = 1;
            $response['msg'] = 'Installed NVR in community Deleted successfully'; 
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
    public function deleteCommunityCameraPhoto(Request $request)
    {
        $id = $request->id;

        $cameraCommunityPhoto = CameraCommunityPhoto::find($id);

        if($cameraCommunityPhoto) {

            $cameraCommunityPhoto->delete();

            $response['success'] = 1;
            $response['msg'] = 'Photo Deleted successfully'; 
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
        return Excel::download(
            new \App\Exports\CameraCommunityExport5($request),
            'All Cameras Report.xlsx'
        );
    }
}