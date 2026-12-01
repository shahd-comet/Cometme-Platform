<?php



namespace App\Http\Controllers;



use Illuminate\Http\Request;

use App\Http\Controllers\Controller;

use App\Providers\RouteServiceProvider;

use Illuminate\Foundation\Auth\AuthenticatesUsers;

use App\Models\User;

use App\Models\AllEnergyMeter;

use App\Models\AllWaterHolder;

use App\Models\AllWaterHolderDonor;

use App\Models\BsfStatus;

use App\Models\Donor;

use App\Models\Community;

use App\Models\CommunityService;

use App\Models\CommunityWaterSource;

use App\Models\GridUser;

use App\Models\GridUserDonor;

use App\Models\GridPublicStructure;

use App\Models\H2oSharedUser;

use App\Models\H2oStatus;

use App\Models\H2oUser;

use App\Models\H2oSystemIncident;

use App\Models\H2oPublicStructure;

use App\Models\H2oSharedPublicStructure;

use App\Models\H2oUserDonor;

use App\Models\Household; 

use App\Models\WaterUser;

use App\Models\PublicStructure;

use App\Exports\WaterUserExport;

use App\Models\EnergySystemType;

use App\Models\WaterNetworkUser;

use App\Models\WaterSystem;

use Auth;

use DB;

use Route;

use DataTables;

use Excel;



class WaterUserController extends Controller

{ 

    /**

     * Display a listing of the resource.

     *

     * @return \Illuminate\Http\Response

     */

    public function index(Request $request)
{
    if (!Auth::guard('user')->check()) {
        return view('errors.not-found');
    }

    $communities = Community::where('is_archived', 0)
        ->orderBy('english_name')
        ->get();

    $bsfStatus = BsfStatus::all();
    $households = Household::all();
    $h2oStatus = H2oStatus::all();
    $donors = Donor::all();
    $energySystemTypes = EnergySystemType::all();

    if ($request->ajax()) {
        /*
         * Each SELECT returns the same columns.
         * This allows all water-system types to appear in one table.
         */
        $systemsQuery = "

            /*
             * Regular H2O users
             */
            SELECT
                h2o.id AS record_id,
                'household' AS user_type,
                households.english_name AS user_name,
                communities.english_name AS community_name,
                'H2O' AS system_type,
                h2o.number_of_h20 AS quantity,
                h2o_statuses.status AS system_status,
                h2o.h2o_request_date AS request_date,
                h2o.h2o_installation_date AS installation_date,
                h2o.is_delivery,
                h2o.is_paid,
                h2o.is_complete,
                h2o.number_of_bsf,
                h2o.notes,
                h2o.id AS details_id,
                'h2o' AS details_type

            FROM h2o_users AS h2o

            INNER JOIN households
                ON households.id = h2o.household_id

            INNER JOIN communities
                ON communities.id = h2o.community_id

            LEFT JOIN h2o_statuses
                ON h2o_statuses.id = h2o.h2o_status_id

            WHERE COALESCE(h2o.is_archived, 0) = 0


            UNION ALL


            /*
             * Grid Large household users
             */
            SELECT
                grid_users.id AS record_id,
                'household' AS user_type,
                households.english_name AS user_name,
                communities.english_name AS community_name,
                'Grid Large' AS system_type,
                grid_users.grid_integration_large AS quantity,
                grid_users.is_complete AS system_status,
                grid_users.request_date AS request_date,
                grid_users.large_date AS installation_date,
                grid_users.is_delivery,
                grid_users.is_paid,
                grid_users.is_complete,
                NULL AS number_of_bsf,
                grid_users.notes,
                grid_users.id AS details_id,
                'grid_large' AS details_type

            FROM grid_users

            INNER JOIN households
                ON households.id = grid_users.household_id

            INNER JOIN communities
                ON communities.id = grid_users.community_id

            WHERE COALESCE(grid_users.is_archived, 0) = 0
            AND COALESCE(grid_users.grid_integration_large, 0) > 0


            UNION ALL


            /*
             * Grid Small household users
             */
            SELECT
                grid_users.id AS record_id,
                'household' AS user_type,
                households.english_name AS user_name,
                communities.english_name AS community_name,
                'Grid Small' AS system_type,
                grid_users.grid_integration_small AS quantity,
                grid_users.is_complete AS system_status,
                grid_users.request_date AS request_date,
                grid_users.small_date AS installation_date,
                grid_users.is_delivery,
                grid_users.is_paid,
                grid_users.is_complete,
                NULL AS number_of_bsf,
                grid_users.notes,
                grid_users.id AS details_id,
                'grid_small' AS details_type

            FROM grid_users

            INNER JOIN households
                ON households.id = grid_users.household_id

            INNER JOIN communities
                ON communities.id = grid_users.community_id

            WHERE COALESCE(grid_users.is_archived, 0) = 0
            AND COALESCE(grid_users.grid_integration_small, 0) > 0


            UNION ALL


            /*
             * Water Network users:
             * household or public structure
             */
            SELECT
                network_users.id AS record_id,

                CASE
                    WHEN network_users.household_id IS NOT NULL
                        THEN 'household'
                    ELSE 'public_structure'
                END AS user_type,

                COALESCE(
                    households.english_name,
                    public_structures.english_name,
                    'Unknown user'
                ) AS user_name,

                communities.english_name AS community_name,
                'Water Network' AS system_type,
                1 AS quantity,

                CASE
                    WHEN network_users.is_complete IS NOT NULL
                        THEN network_users.is_complete
                    ELSE 'Not specified'
                END AS system_status,

                NULL AS request_date,
                network_users.date AS installation_date,
                network_users.is_delivery,
                network_users.is_paid,
                network_users.is_complete,
                NULL AS number_of_bsf,
                network_users.notes,
                network_users.id AS details_id,
                'network' AS details_type

            FROM water_network_users AS network_users

            LEFT JOIN households
                ON households.id = network_users.household_id

            LEFT JOIN public_structures
                ON public_structures.id =
                    network_users.public_structure_id

            INNER JOIN communities
                ON communities.id = network_users.community_id

            WHERE COALESCE(network_users.is_archived, 0) = 0


            UNION ALL


            /*
             * H2O public structures
             */
            SELECT
                h2o_public.id AS record_id,
                'public_structure' AS user_type,

                COALESCE(
                    public_structures.english_name,
                    h2o_public.public_structure_name,
                    'Unknown public structure'
                ) AS user_name,

                communities.english_name AS community_name,
                'H2O Public Structure' AS system_type,
                h2o_public.number_of_h20 AS quantity,
                h2o_statuses.status AS system_status,
                h2o_public.h2o_request_date AS request_date,
                h2o_public.h2o_installation_date AS installation_date,
                h2o_public.is_delivery,
                h2o_public.is_paid,
                h2o_public.is_complete,
                h2o_public.number_of_bsf,
                h2o_public.notes,
                h2o_public.id AS details_id,
                'h2o_public' AS details_type

            FROM h2o_public_structures AS h2o_public

            LEFT JOIN public_structures
                ON public_structures.id =
                    h2o_public.public_structure_id

            INNER JOIN communities
                ON communities.id = h2o_public.community_id

            LEFT JOIN h2o_statuses
                ON h2o_statuses.id = h2o_public.h2o_status_id

            WHERE COALESCE(h2o_public.is_archived, 0) = 0


            UNION ALL


            /*
             * Grid Large public structures
             */
            SELECT
                grid_public.id AS record_id,
                'public_structure' AS user_type,
                public_structures.english_name AS user_name,
                communities.english_name AS community_name,
                'Grid Large Public Structure' AS system_type,
                grid_public.grid_integration_large AS quantity,
                grid_public.is_complete AS system_status,
                grid_public.request_date AS request_date,
                grid_public.large_date AS installation_date,
                grid_public.is_delivery,
                grid_public.is_paid,
                grid_public.is_complete,
                NULL AS number_of_bsf,
                grid_public.notes,
                grid_public.id AS details_id,
                'grid_large_public' AS details_type

            FROM grid_public_structures AS grid_public

            INNER JOIN public_structures
                ON public_structures.id =
                    grid_public.public_structure_id

            INNER JOIN communities
                ON communities.id = grid_public.community_id

            WHERE COALESCE(grid_public.is_archived, 0) = 0
            AND COALESCE(
                grid_public.grid_integration_large,
                0
            ) > 0


            UNION ALL


            /*
             * Grid Small public structures
             */
            SELECT
                grid_public.id AS record_id,
                'public_structure' AS user_type,
                public_structures.english_name AS user_name,
                communities.english_name AS community_name,
                'Grid Small Public Structure' AS system_type,
                grid_public.grid_integration_small AS quantity,
                grid_public.is_complete AS system_status,
                grid_public.request_date AS request_date,
                grid_public.small_date AS installation_date,
                grid_public.is_delivery,
                grid_public.is_paid,
                grid_public.is_complete,
                NULL AS number_of_bsf,
                grid_public.notes,
                grid_public.id AS details_id,
                'grid_small_public' AS details_type

            FROM grid_public_structures AS grid_public

            INNER JOIN public_structures
                ON public_structures.id =
                    grid_public.public_structure_id

            INNER JOIN communities
                ON communities.id = grid_public.community_id

            WHERE COALESCE(grid_public.is_archived, 0) = 0
            AND COALESCE(
                grid_public.grid_integration_small,
                0
            ) > 0


            UNION ALL


            /*
             * Shared H2O household users.
             * System information is inherited from the main H2O user.
             */
            SELECT
                shared_h2o.id AS record_id,
                'shared_household' AS user_type,
                households.english_name AS user_name,
                communities.english_name AS community_name,
                'Shared H2O' AS system_type,
                main_h2o.number_of_h20 AS quantity,
                h2o_statuses.status AS system_status,
                main_h2o.h2o_request_date AS request_date,
                main_h2o.h2o_installation_date AS installation_date,
                main_h2o.is_delivery,
                main_h2o.is_paid,
                main_h2o.is_complete,
                main_h2o.number_of_bsf,
                main_h2o.notes,
                main_h2o.id AS details_id,
                'shared_h2o' AS details_type

            FROM h2o_shared_users AS shared_h2o

            INNER JOIN households
                ON households.id = shared_h2o.household_id

            INNER JOIN communities
                ON communities.id = households.community_id

            INNER JOIN h2o_users AS main_h2o
                ON main_h2o.id = shared_h2o.h2o_user_id
                AND COALESCE(main_h2o.is_archived, 0) = 0

            LEFT JOIN h2o_statuses
                ON h2o_statuses.id = main_h2o.h2o_status_id

            WHERE COALESCE(shared_h2o.is_archived, 0) = 0


            UNION ALL


            /*
             * Shared H2O public structures.
             * System information is inherited from the main public structure.
             */
            SELECT
                shared_public.id AS record_id,
                'shared_public_structure' AS user_type,

                COALESCE(
                    public_structures.english_name,
                    shared_public.public_structure_name,
                    'Unknown public structure'
                ) AS user_name,

                communities.english_name AS community_name,
                'Shared H2O Public Structure' AS system_type,
                main_public.number_of_h20 AS quantity,
                h2o_statuses.status AS system_status,
                main_public.h2o_request_date AS request_date,
                main_public.h2o_installation_date AS installation_date,
                main_public.is_delivery,
                main_public.is_paid,
                main_public.is_complete,
                main_public.number_of_bsf,
                main_public.notes,
                main_public.id AS details_id,
                'shared_h2o_public' AS details_type

            FROM h2o_shared_public_structures AS shared_public

            INNER JOIN public_structures
                ON public_structures.id =
                    shared_public.public_structure_id

            INNER JOIN h2o_public_structures AS main_public
                ON main_public.id =
                    shared_public.h2o_public_structure_id
                AND COALESCE(main_public.is_archived, 0) = 0

            INNER JOIN communities
                ON communities.id = main_public.community_id

            LEFT JOIN h2o_statuses
                ON h2o_statuses.id = main_public.h2o_status_id

            WHERE COALESCE(shared_public.is_archived, 0) = 0

        ";

        $data = DB::table(
            DB::raw("({$systemsQuery}) AS water_system_records")
        );

        return DataTables::of($data)
            ->addIndexColumn()

            ->editColumn('user_type', function ($row) {
                $types = [
                    'household' => [
                        'title' => 'Household',
                        'color' => 'secondary',
                    ],
                    'public_structure' => [
                        'title' => 'Public Structure',
                        'color' => 'warning',
                    ],
                    'shared_household' => [
                        'title' => 'Shared Household',
                        'color' => 'info',
                    ],
                    'shared_public_structure' => [
                        'title' => 'Shared Public Structure',
                        'color' => 'dark',
                    ],
                ];

                $type = $types[$row->user_type] ?? [
                    'title' => $row->user_type,
                    'color' => 'secondary',
                ];

                return "
                    <span class='badge bg-label-{$type['color']}'>
                        {$type['title']}
                    </span>
                ";
            })

            ->editColumn('system_type', function ($row) {
                $colors = [
                    'H2O' => 'info',
                    'Grid Large' => 'success',
                    'Grid Small' => 'primary',
                    'Water Network' => 'warning',
                    'H2O Public Structure' => 'info',
                    'Grid Large Public Structure' => 'success',
                    'Grid Small Public Structure' => 'primary',
                    'Shared H2O' => 'secondary',
                    'Shared H2O Public Structure' => 'dark',
                ];

                $color = $colors[$row->system_type] ?? 'secondary';

                return "
                    <span class='badge bg-label-{$color}'>
                        {$row->system_type}
                    </span>
                ";
            })

            ->addColumn('system_information', function ($row) {
                $information = [];

                /*
                 * H2O information
                 */
                if (
                    in_array($row->details_type, [
                        'h2o',
                        'h2o_public',
                        'shared_h2o',
                        'shared_h2o_public',
                    ])
                ) {
                    $information[] =
                        'Number of H2O: <strong>' .
                        (int) ($row->quantity ?? 0) .
                        '</strong>';

                    $information[] =
                        'Number of BSF: <strong>' .
                        (int) ($row->number_of_bsf ?? 0) .
                        '</strong>';
                }

                /*
                 * Grid information
                 */
                if (
                    in_array($row->details_type, [
                        'grid_large',
                        'grid_small',
                        'grid_large_public',
                        'grid_small_public',
                    ])
                ) {
                    $information[] =
                        'Quantity: <strong>' .
                        (int) ($row->quantity ?? 0) .
                        '</strong>';
                }

                /*
                 * Network information
                 */
                if ($row->details_type === 'network') {
                    $information[] =
                        'Network connection: <strong>Yes</strong>';
                }

                if (!empty($row->system_status)) {
                    $information[] =
                        'Status: <strong>' .
                        e($row->system_status) .
                        '</strong>';
                }

                if (!empty($row->request_date)) {
                    $information[] =
                        'Request date: <strong>' .
                        e($row->request_date) .
                        '</strong>';
                }

                if (!empty($row->installation_date)) {
                    $information[] =
                        'Installation date: <strong>' .
                        e($row->installation_date) .
                        '</strong>';
                }

                if (!empty($row->is_delivery)) {
                    $information[] =
                        'Delivered: <strong>' .
                        e($row->is_delivery) .
                        '</strong>';
                }

                if (!empty($row->is_paid)) {
                    $information[] =
                        'Paid: <strong>' .
                        e($row->is_paid) .
                        '</strong>';
                }

                if (!empty($row->is_complete)) {
                    $information[] =
                        'Complete: <strong>' .
                        e($row->is_complete) .
                        '</strong>';
                }

                if (!empty($row->notes)) {
                    $information[] =
                        'Notes: <strong>' .
                        e($row->notes) .
                        '</strong>';
                }

                return implode('<br>', $information);
            })

            ->filter(function ($query) use ($request) {
                $search = trim(
                    (string) $request->input('search.value')
                );

                if ($search === '') {
                    return;
                }

                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where(
                            'water_system_records.user_name',
                            'LIKE',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'water_system_records.community_name',
                            'LIKE',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'water_system_records.user_type',
                            'LIKE',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'water_system_records.system_type',
                            'LIKE',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'water_system_records.system_status',
                            'LIKE',
                            "%{$search}%"
                        );
                });
            })

            ->rawColumns([
                'user_type',
                'system_type',
                'system_information',
            ])

            ->make(true);
    }

    /*
     * H2O chart
     */
    $h2oStatuses = DB::table('h2o_users')
        ->join(
            'h2o_statuses',
            'h2o_users.h2o_status_id',
            '=',
            'h2o_statuses.id'
        )
        ->where(function ($query) {
            $query
                ->whereNull('h2o_users.is_archived')
                ->orWhere('h2o_users.is_archived', 0);
        })
        ->select(
            'h2o_statuses.status as name',
            DB::raw('COUNT(*) as number')
        )
        ->groupBy('h2o_statuses.status')
        ->get();

    $h2oChartData = [
        ['H2O Status', 'Total'],
    ];

    foreach ($h2oStatuses as $status) {
        $h2oChartData[] = [
            $status->name,
            (int) $status->number,
        ];
    }

    /*
     * Grid chart
     */
    $gridLarge = (int) GridUser::where(
        'is_archived',
        0
    )->sum('grid_integration_large');

    $gridSmall = (int) GridUser::where(
        'is_archived',
        0
    )->sum('grid_integration_small');

    $gridChartData = [
        ['Grid Integration', 'Total'],
        ['Grid Large', $gridLarge],
        ['Grid Small', $gridSmall],
    ];

    /*
     * Beneficiary statistics
     */
    $waterStatistics = Household::where(
        'water_system_status',
        'Served'
    )
        ->where('is_archived', 0)
        ->selectRaw('
            COALESCE(SUM(number_of_people), 0)
                AS total_people,
            COALESCE(SUM(number_of_male), 0)
                AS total_male,
            COALESCE(SUM(number_of_female), 0)
                AS total_female,
            COALESCE(SUM(number_of_adults), 0)
                AS total_adults,
            COALESCE(SUM(number_of_children), 0)
                AS total_children
        ')
        ->first();

    return view('users.water.index', [
        'communities' => $communities,
        'bsfStatus' => $bsfStatus,
        'households' => $households,
        'h2oStatus' => $h2oStatus,
        'donors' => $donors,
        'energySystemTypes' => $energySystemTypes,

        'totalWaterHouseholds' =>
            (int) ($waterStatistics->total_people ?? 0),

        'totalWaterMale' =>
            (int) ($waterStatistics->total_male ?? 0),

        'totalWaterFemale' =>
            (int) ($waterStatistics->total_female ?? 0),

        'totalWaterAdults' =>
            (int) ($waterStatistics->total_adults ?? 0),

        'totalWaterChildren' =>
            (int) ($waterStatistics->total_children ?? 0),

        'h2oChartStatus' => json_encode($h2oChartData),
        'gridChartStatus' => json_encode($gridChartData),
    ]);
}

    /**

     * Show the form for creating a new resource.

     *

     * @return \Illuminate\Http\Response

     */

    public function create()

    {

        

    }





    /** 

     * Store a newly created resource in storage.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return \Illuminate\Http\Response

     */

    public function store(Request $request)

    {

        $communityService = CommunityService::firstOrCreate(

            ['community_id' => $request->community_id[0], 'service_id' => 2]

        );



        $community = Community::FindOrFail($household->community_id);

        $community->water_service = "Yes";

        $community->ewater_service_beginning_year = now()->year;

        $community->save();



        $exist = AllWaterHolder::where("household_id", $request->household_id)->first();



        if($request->public_user == "user") {



            if($request->number_of_h20) {



                $existH2oUser = H2oUser::where("household_id", $request->household_id)->first();



                if($existH2oUser) {



                    $existH2oUser->h2o_status_id = $request->h2o_status_id;

                    $existH2oUser->bsf_status_id = $request->bsf_status_id;

                    $existH2oUser->number_of_bsf = $request->number_of_bsf;

                    $existH2oUser->number_of_h20 = $request->number_of_h20; 

                    $existH2oUser->h2o_request_date = $request->h2o_request_date; 

                    $existH2oUser->installation_year = $request->installation_year;

                    $existH2oUser->h2o_installation_date = $request->h2o_installation_date;

                    $existH2oUser->save();

                } else {



                    $h2oUser = new H2oUser();

                    $h2oUser->community_id = $request->community_id[0];

                    $h2oUser->household_id = $request->household_id;

                    $h2oUser->h2o_status_id = $request->h2o_status_id;

                    $h2oUser->bsf_status_id = $request->bsf_status_id;

                    $h2oUser->number_of_bsf = $request->number_of_bsf;

                    $h2oUser->number_of_h20 = $request->number_of_h20; 

                    $h2oUser->h2o_request_date = $request->h2o_request_date; 

                    $h2oUser->installation_year = $request->installation_year;

                    $h2oUser->h2o_installation_date = $request->h2o_installation_date;

                    $h2oUser->save();

                }

            }

          

            $existGridUser = GridUser::where("household_id", $request->household_id)->first();



            if($existGridUser) {



            } else {



                $gridUser = new GridUser();

                $gridUser->community_id = $request->community_id[0];

                $gridUser->household_id = $request->household_id;

                $gridUser->request_date = $request->request_date; 

                $gridUser->grid_integration_large = $request->grid_integration_large;

                $gridUser->large_date = $request->large_date;

                $gridUser->grid_integration_small = $request->grid_integration_small;

                $gridUser->small_date = $request->small_date;

                $gridUser->grid_access = $request->grid_access;

                $gridUser->is_delivery = $request->is_delivery;

                $gridUser->is_paid = $request->is_paid;

                $gridUser->is_complete = $request->is_complete;

                $gridUser->save();

            }

            

            if($request->request_date) {

     

                if($request->grid_integration_large) {



                    if($existGridUser) {



                        $existGridUser->grid_integration_large = $request->grid_integration_large;

                        $existGridUser->large_date = $request->large_date;

                        $existGridUser->request_date = $request->request_date;

                        $existGridUser->grid_access = $request->grid_access;

                        $existGridUser->is_delivery = $request->is_delivery;

                        $existGridUser->is_paid = $request->is_paid;

                        $existGridUser->is_complete = $request->is_complete;

                        $existGridUser->save();

                    }

                } 



                if($request->grid_integration_small) {



                    if($existGridUser) {



                        $existGridUser->grid_integration_small = $request->grid_integration_small;

                        $existGridUser->small_date = $request->small_date;

                        $existGridUser->request_date = $request->request_date;

                        $existGridUser->grid_access = $request->grid_access;

                        $existGridUser->is_delivery = $request->is_delivery;

                        $existGridUser->is_paid = $request->is_paid;

                        $existGridUser->is_complete = $request->is_complete;

                        $existGridUser->save();

                    }

                } 

            }

    

            if($exist) {

  

            } else {



                $allWaterHolder = new AllWaterHolder();

                $allWaterHolder->is_main = "Yes";

                $allWaterHolder->household_id = $request->household_id;

                $allWaterHolder->community_id = $request->community_id[0];

                $allWaterHolder->notes = $request->notes;

                $allWaterHolder->save();

            }



            $household = Household::findOrFail($request->household_id);

            $household->water_service = "Yes";

            $household->water_system_status = "Served";

            $household->save();



        }  else if($request->public_user == "public") {



            $allWaterHolder = new AllWaterHolder();

            $allWaterHolder->is_main = "Yes";

            $allWaterHolder->public_structure_id = $request->household_id;

            $allWaterHolder->community_id = $request->community_id[0];

            $allWaterHolder->notes = $request->notes;

            $allWaterHolder->save();



            if($request->number_of_h20) {

      

                $h2oPublicStructure = new H2oPublicStructure();

                $h2oPublicStructure->community_id = $request->community_id[0];

                $h2oPublicStructure->public_structure_id = $request->household_id;

                $h2oPublicStructure->h2o_status_id = $request->h2o_status_id;

                $h2oPublicStructure->bsf_status_id = $request->bsf_status_id;

                $h2oPublicStructure->number_of_bsf = $request->number_of_bsf;

                $h2oPublicStructure->number_of_h20 = $request->number_of_h20; 

                $h2oPublicStructure->h2o_request_date = $request->h2o_request_date; 

                $h2oPublicStructure->installation_year = $request->h2o_installation_date;

                $h2oPublicStructure->save();

    

                $exist = AllWaterHolder::where("public_structure_id", $request->household_id)->first();

    

                if($exist) {

    

                    $exist->water_system_id = 1;

                    $exist->request_date = $request->h2o_request_date; 

                    $exist->installation_year = $request->installation_year;

                    $exist->installation_date = $request->h2o_installation_date;

                    $exist->save();

                } else {

    

                    $allWaterHolder = new AllWaterHolder();

                    $allWaterHolder->is_main = "Yes";

                    $allWaterHolder->public_structure_id = $request->household_id;

                    $allWaterHolder->community_id = $request->community_id[0];

                    $allWaterHolder->water_system_id = 1;

                    $allWaterHolder->request_date = $request->h2o_request_date; 

                    $allWaterHolder->installation_year = $request->installation_year;

                    $allWaterHolder->installation_date = $request->h2o_installation_date;

                    $allWaterHolder->notes = $request->notes;

                    $allWaterHolder->save();

                }

            }



            $gridPublicStructure = new GridPublicStructure();

            $gridPublicStructure->community_id = $request->community_id[0];

            $gridPublicStructure->public_structure_id = $request->household_id;

            $gridPublicStructure->request_date = $request->request_date;

            $gridPublicStructure->grid_access = $request->grid_access;



    

            if($request->grid_integration_large) {

    

                $gridPublicStructure->grid_integration_large = $request->grid_integration_large;

                $gridPublicStructure->large_date = $request->large_date;

    

                $exist = AllWaterHolder::where("public_structure_id", $request->household_id)->first();

    

                if($exist) {

    

                    $exist->water_system_id1 = 2;

                    $exist->save();

                } else {

    

                    $allWaterHolder = new AllWaterHolder();

                    $allWaterHolder->is_main = "Yes";

                    $allWaterHolder->public_structure_id = $request->household_id;

                    $allWaterHolder->community_id = $request->community_id[0];

                    $allWaterHolder->water_system_id1 = 2;

                    $allWaterHolder->request_date = $request->request_date; 

                    $allWaterHolder->installation_date = $request->large_date;

                    $allWaterHolder->notes = $request->notes;

                    $allWaterHolder->save();

                }

    

                $gridPublicStructure->save();

            }

    

            if($request->grid_integration_small) {

    

                $gridPublicStructure->grid_integration_small = $request->grid_integration_small;

                $gridPublicStructure->small_date = $request->small_date;

    

                $exist = AllWaterHolder::where("public_structure_id", $request->household_id)->first();

    

                if($exist) {

    

                    $exist->water_system_id2 = 3;

                    $exist->save();

                } else {

    

                    $allWaterHolder = new AllWaterHolder();

                    $allWaterHolder->is_main = "Yes";

                    $allWaterHolder->public_structure_id = $request->household_id;

                    $allWaterHolder->community_id = $request->community_id[0];

                    $allWaterHolder->water_system_id2 = 3;

                    $allWaterHolder->request_date = $request->request_date; 

                    $allWaterHolder->installation_date = $request->large_date;

                    $allWaterHolder->notes = $request->notes;

                    $allWaterHolder->save();

                }

            }

            

            $gridPublicStructure->is_delivery = $request->is_delivery;

            $gridPublicStructure->is_paid = $request->is_paid;

            $gridPublicStructure->is_complete = $request->is_complete;

            $gridPublicStructure->save();

        } 

        

        return redirect()->back()->with('message', 'New User Added Successfully!');

    }



    /**

     * Get grid access by community_id.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return \Illuminate\Http\Response

     */

    public function getGridSource(Request $request)

    {

        $community = CommunityWaterSource::where('community_id', $request->community_id)

            ->where('water_source_id', 1)

            ->get();

 

        if (!$request->community_id || $community->count() ==0) {

            $val = "New";

            $html = '<option disabled selected>Choose One...</option> <option value="Yes">Yes</option><option value="No">No</option>';

        } else {

            $val = "Yes";

            $html = '<option value="Yes">Yes</option><option value="No">No</option>';

        }



        return response()->json([

            'html' => $html, 

            'val' => $val

        ]);

    }



    /**

     * Change resource.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return \Illuminate\Http\Response

     */

    public function chartWater(Request $request)

    {

        $gridLarge = 0;

        $gridSmall = 0;

        

        $arrayGrid[] = ['Grid Integration', 'Total'];



        if($request->water_status == "0") {



            $gridLarge = GridUser::where("is_complete", "Yes")

                ->selectRaw('SUM(grid_integration_large) AS sumLarge')

                ->first();

            $gridSmall = GridUser::where("is_complete", "Yes")

                ->selectRaw('SUM(grid_integration_small) AS sumSmall')

                ->first();

        } else if($request->water_status == "1") {



            $gridLarge = GridUser::where("is_complete", "No")

                ->selectRaw('SUM(grid_integration_large) AS sumLarge')

                ->first();

            $gridSmall = GridUser::where("is_complete", "No")

                ->selectRaw('SUM(grid_integration_small) AS sumSmall')

                ->first();

        } else if($request->water_status == "2") {



            $gridLarge = GridUser::where("is_delivery", "Yes")

                ->selectRaw('SUM(grid_integration_large) AS sumLarge')

                ->first();

            $gridSmall = GridUser::where("is_delivery", "Yes")

                ->selectRaw('SUM(grid_integration_small) AS sumSmall')

                ->first();

        } else if($request->water_status == "3") {



            $gridLarge = GridUser::where("is_delivery", "No")

                ->selectRaw('SUM(grid_integration_large) AS sumLarge')

                ->first();

            $gridSmall = GridUser::where("is_delivery", "No")

                ->selectRaw('SUM(grid_integration_small) AS sumSmall')

                ->first();

        }



        for($key=0; $key <=2; $key++) {

            if($key == 1) $arrayGrid[$key] = ["Grid Large", $gridLarge->sumLarge];

            if($key == 2) $arrayGrid[$key] = ["Grid Small", $gridSmall->sumSmall];

        }

      

        return response()->json($arrayGrid); 

    }



     /**

     * Change resource.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return \Illuminate\Http\Response

     */

    public function waterChartDetails(Request $request)

    {

        $h2oStatus = $request->selected_data;



        $users = DB::table('h2o_users')

            ->join('households', 'h2o_users.household_id', 'households.id')

            ->join('communities', 'h2o_users.community_id', 'communities.id')

            ->join('h2o_statuses', 'h2o_users.h2o_status_id', '=', 'h2o_statuses.id')

            ->where("h2o_statuses.status", $h2oStatus)

            ->select('h2o_users.id as id', 'households.english_name', 'number_of_h20',

                'number_of_bsf', 'communities.english_name as community_name',

                'h2o_users.created_at as created_at',

                'h2o_users.updated_at as updated_at', 'h2o_statuses.status')

            ->get();



        $response = $users;  

      

        return response()->json($response); 

    }



    /**

     * Delete a resource from storage.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return \Illuminate\Http\Response

     */

    public function deleteWaterUser(Request $request)

    {

        $id = $request->id;

        $type = $request->type;



        $allWaterHolder = AllWaterHolder::findOrFail($id);

        $h2oUser = H2oUser::where("household_id", $allWaterHolder->household_id)->first();

        $gridUser = GridUser::where('household_id', $allWaterHolder->household_id)->first();

        $h2oPublic = H2oPublicStructure::where("public_structure_id", $allWaterHolder->public_structure_id)->first();

        $gridPublic = GridPublicStructure::where('public_structure_id', $allWaterHolder->public_structure_id)->first();

        $networkUser = WaterNetworkUser::where('household_id', $allWaterHolder->household_id)->first();



        $h2oSharedPublic = H2oSharedPublicStructure::where("public_structure_id", $allWaterHolder->public_structure_id)->first();

        $h2oSharedUser = H2oSharedUser::where("household_id", $allWaterHolder->household_id)->first();;

        

     

        if($h2oUser && $type == "h2o") {

            $h2oUser->is_archived = 1;

            $h2oUser->save();

        }

        if($gridUser && $type == "grid") {

            $gridUser->is_archived = 1; 

            $gridUser->save();

        }

        if($h2oPublic && $type == "h2o") {

            $h2oPublic->is_archived = 1;

            $h2oPublic->save();

        }

        if($gridPublic && $type == "grid") {

            $gridPublic->is_archived = 1;

            $gridPublic->save();

        }

        if($networkUser && $type == "network") {

            $networkUser->is_archived = 1;

            $networkUser->save();

        }

        if($h2oSharedUser && $type == "h2o") {

            $h2oSharedUser->is_archived = 1;

            $h2oSharedUser->save();

        }

        if($h2oSharedPublic && $type == "h2o") {

            $h2oSharedPublic->is_archived = 1;

            $h2oSharedPublic->save();

        }



        $response['success'] = 1;

        $response['msg'] = 'Water Holder Deleted successfully'; 



        return response()->json($response); 

    }



    /**

     * Get resources from storage.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return \Illuminate\Http\Response

     */

    public function getWaterUserByCommunity($community_id)

    { 

        $households = DB::table('all_water_holders')

            ->join('households', 'all_water_holders.household_id', 'households.id')

            ->where("households.community_id", $community_id)

            ->select('households.id as id', 'households.english_name')

            ->get();

 

        if (!$community_id) {



            $html = '<option value="">Choose One...</option>';

        } else {



            $html = '<option value="">Select...</option>';

            $households = DB::table('all_water_holders')

                ->join('households', 'all_water_holders.household_id', 'households.id')

                ->where("households.community_id", $community_id)

                ->select('households.id as id', 'households.english_name')

                ->get();



            foreach ($households as $household) {

                $html .= '<option value="'.$household->id.'">'.$household->english_name.'</option>';

            }

        }



        return response()->json(['html' => $html]);

    }



     /**

     * Get resources from storage.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return \Illuminate\Http\Response

     */

    public function getAllPublic($community_id)

    {

        $publics = DB::table('public_structures')

            ->where("public_structures.community_id", $community_id)

            ->select('public_structures.id', 'public_structures.english_name')

            ->get();

      

        if (!$community_id) {



            $html = '<option disabled selected>Choose One...</option>';

        } else {



            $html = '<option disabled selected>Select...</option>';

            $publics = DB::table('public_structures')

                ->where("public_structures.community_id", $community_id)

                ->select('public_structures.id', 'public_structures.english_name')

                ->get();



            foreach ($publics as $public) {

                $html .= '<option value="'.$public->id.'">'.$public->english_name.'</option>';

            }

        }



        return response()->json(['html' => $html]);

    }





    /**

     * Get resources from storage.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return \Illuminate\Http\Response

     */

    public function getPublicByCommunity($community_id)

    {

        $publics = DB::table('all_water_holders')

            ->join('public_structures', 'all_water_holders.public_structure_id', 'public_structures.id')

            ->where("all_water_holders.community_id", $community_id)

            ->select('public_structures.id', 'public_structures.english_name')

            ->get();

      

        if (!$community_id) {



            $html = '<option value="">Choose One...</option>';

        } else {



            $html = '<option value="">Select...</option>';

            $publics = DB::table('all_water_holders')

                ->join('public_structures', 'all_water_holders.public_structure_id', 'public_structures.id')

                ->where("all_water_holders.community_id", $community_id)

                ->select('public_structures.id', 'public_structures.english_name')

                ->get();



            foreach ($publics as $public) {

                $html .= '<option value="'.$public->id.'">'.$public->english_name.'</option>';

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

            'file_type' => 'required|in:all,requested'

        ]);



        return Excel::download(new WaterUserExport($request), 'Water Holder Report.xlsx');

    }



    

}
