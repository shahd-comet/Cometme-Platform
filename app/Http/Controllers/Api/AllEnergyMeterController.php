<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\AllEnergyMeter;
use App\Models\PublicStructure;
use App\Models\User;
use App\Models\EnergyTurbineCommunity;
use App\Models\EnergyGeneratorCommunity;
use App\Models\EnergySystem;
use App\Models\WaterSystem;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\Helpers\SequenceHelper;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Cache;
use Auth;
use DB;
use Route; 

class AllEnergyMeterController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $incrementalNumber = 1;
        $outOfCometPublic = 10000;
        $turbineIndex = 70000;
        $generatorIndex = 40000;
        $energySystemIndex = 50000;
        $waterSystemIndex = 60000;

        Cache::forget('energy_turbine_communities');
        Cache::forget('energy_generator_communities');
        Cache::forget('energy_systems');

        /*
        |--------------------------------------------------------------------------
        | Town Holders
        |--------------------------------------------------------------------------
        */

        $townHolders = DB::table('town_holders')
            ->leftJoin('towns', 'town_holders.town_id', 'towns.id')
            ->leftJoin('regions', 'towns.region_id', 'regions.id')
            ->leftJoin('communities', 'town_holders.community_id', 'communities.id')
            ->leftJoin(
                'regions as community_regions',
                'communities.region_id',
                'community_regions.id'
            )
            ->leftJoin(
                'internet_users as internet_holders',
                'town_holders.id',
                'internet_holders.town_holder_id'
            )
            ->where('town_holders.is_archived', 0)
            ->select(
                DB::raw('IFNULL(towns.english_name, communities.english_name) 
                    as english_community_name'),

                DB::raw('IFNULL(towns.english_name, communities.english_name) 
                    as arabic_community_name'),

                DB::raw('false as community_status'),

                DB::raw('IFNULL(regions.english_name, community_regions.english_name) 
                    as region_name'),

                'regions.english_name as region_name',

                DB::raw('false as sub_region_name'),
                DB::raw('false as english_compound_name'),
                DB::raw('false as arabic_compound_name'),

                'town_holders.english_name as holder_name_english',
                'town_holders.arabic_name as holder_name_arabic',
                'town_holders.comet_id as comet_id',

                DB::raw('false as fake_meter_number'),

                'town_holders.phone_number',

                DB::raw('false as energy_system_status'),
                DB::raw('false as meter_number'),
                DB::raw('false as energy_type'),
                DB::raw('false as meter_case'),
                DB::raw('false as is_main'),
                DB::raw('false as is_archived'),

                DB::raw('false as water_system_status'),

                DB::raw("
                    CASE 
                        WHEN town_holders.has_internet = 1 
                        THEN 'Served' 
                        ELSE 'Not Served' 
                    END as internet_system_status
                "),

                DB::raw('false as agriculture_system_status'),

                DB::raw('IFNULL(internet_holders.is_ppp, 0) as is_ppp'),
                DB::raw('IFNULL(internet_holders.is_hotspot, 0) as is_hotspot'),

                DB::raw('false as main_holder'),
                DB::raw('false as daily_limit'),

                DB::raw('false as is_surveyed'),
                DB::raw('false as last_surveyed_date'),

                DB::raw('"Town holder" as holder_type')
            )
            ->distinct()
            ->groupBy('town_holders.id')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Households
        |--------------------------------------------------------------------------
        */

        $households = DB::table('households')
            ->join(
                'communities',
                'households.community_id',
                'communities.id'
            )
            ->join(
                'community_statuses',
                'communities.community_status_id',
                'community_statuses.id'
            )
            ->leftJoin(
                'household_statuses',
                'households.household_status_id',
                'household_statuses.id'
            )
            ->join(
                'regions',
                'communities.region_id',
                'regions.id'
            )
            ->join(
                'sub_regions',
                'communities.sub_region_id',
                'sub_regions.id'
            )

            ->leftJoin('all_energy_meters', function ($join) {
                $join->on(
                    'all_energy_meters.household_id',
                    '=',
                    'households.id'
                )
                ->where(
                    'all_energy_meters.is_archived',
                    0
                );
            })

            ->leftJoin(
                'energy_systems',
                'all_energy_meters.energy_system_id',
                'energy_systems.id'
            )

            ->leftJoin(
                'energy_system_types',
                'all_energy_meters.energy_system_type_id',
                'energy_system_types.id'
            )

            ->leftJoin(
                'meter_cases',
                'all_energy_meters.meter_case_id',
                'meter_cases.id'
            )

            ->leftJoin(
                'internet_users as internet_household',
                'households.id',
                'internet_household.household_id'
            )

            /*
            |--------------------------------------------------------------------------
            | Water System
            |--------------------------------------------------------------------------
            | all_water_holders.water_system_id
            |          ↓
            | water_systems.id
            |          ↓
            | water_systems.water_system_type_id
            |          ↓
            | water_system_types.id
            |--------------------------------------------------------------------------
            */

            ->leftJoin(
                'all_water_holders',
                'all_water_holders.household_id',
                'households.id'
            )

            ->leftJoin(
                'water_systems as household_water_system',
                'all_water_holders.water_system_id',
                '=',
                'household_water_system.id'
            )

            ->leftJoin(
                'water_system_types as household_water_system_types',
                'household_water_system.water_system_type_id',
                '=',
                'household_water_system_types.id'
            )

            ->leftJoin(
                'household_meters',
                'household_meters.household_id',
                'households.id'
            )

            ->leftJoin('all_energy_meters as main_energy', function ($join) {
                $join->on(
                    'main_energy.id',
                    '=',
                    'household_meters.energy_user_id'
                )
                ->where(
                    'main_energy.is_archived',
                    0
                );
            })

            ->leftJoin(
                'energy_system_types as main_energy_system_types',
                'main_energy.energy_system_type_id',
                '=',
                'main_energy_system_types.id'
            )

            ->leftJoin(
                'meter_cases as main_meter_cases',
                'main_energy.meter_case_id',
                '=',
                'main_meter_cases.id'
            )

            ->leftJoin(
                'households as main_users',
                'main_energy.household_id',
                'main_users.id'
            )

            ->leftJoin(
                'young_holders',
                'young_holders.household_id',
                'households.id'
            )

            ->leftJoin(
                'compound_households',
                'households.id',
                'compound_households.household_id'
            )

            ->leftJoin(
                'compounds',
                'compound_households.compound_id',
                'compounds.id'
            )

            ->leftJoin('agriculture_holders', function ($join) {
                $join->on(
                    'agriculture_holders.household_id',
                    '=',
                    'households.id'
                )
                ->where(
                    'agriculture_holders.agriculture_holder_status_id',
                    '!=',
                    0
                );
            })

            // ->leftJoin('refrigerator_holders', 'households.id', 'refrigerator_holders.household_id')
            // ->leftJoin('refrigerator_holder_receive_numbers', 'refrigerator_holders.id', 
            //     'refrigerator_holder_receive_numbers.refrigerator_holder_id')

            ->where(
                'households.is_archived',
                0
            )

            ->select(

                'communities.english_name as english_community_name',
                'communities.arabic_name as arabic_community_name',

                'community_statuses.name as community_status',

                'regions.english_name as region_name',
                'sub_regions.english_name as sub_region_name',

                'compounds.english_name as english_compound_name',
                'compounds.arabic_name as arabic_compound_name',

                'households.english_name as holder_name_english',
                'households.arabic_name as holder_name_arabic',

                'households.comet_id as comet_id',

                'households.fake_meter_number',
                'households.phone_number',

                'household_statuses.status as energy_system_status',

                DB::raw('COALESCE(
                    all_energy_meters.meter_number,
                    all_energy_meters.fake_meter_number,
                    main_energy.meter_number,
                    main_energy.fake_meter_number,
                    households.fake_meter_number
                ) as meter_number'),

                DB::raw('COALESCE(
                    energy_system_types.name,
                    main_energy_system_types.name
                ) as energy_type'),

                DB::raw('COALESCE(
                    meter_cases.meter_case_name_english,
                    main_meter_cases.meter_case_name_english
                ) as meter_case'),

                DB::raw('
                    COALESCE(
                        all_energy_meters.is_main,
                        main_energy.is_main,
                        0
                    ) as is_main
                '),

                DB::raw('
                    COALESCE(
                        all_energy_meters.is_archived,
                        main_energy.is_archived,
                        0
                    ) as is_archived
                '),

                /*
                |--------------------------------------------------------------------------
                | Water System Status
                |--------------------------------------------------------------------------
                */

                DB::raw("
                    CASE
                        WHEN all_water_holders.water_system_id IS NOT NULL
                             AND household_water_system_types.type IS NOT NULL
                        THEN CONCAT(
                            'Served - ',
                            household_water_system_types.type
                        )
                        ELSE 'Not Served'
                    END AS water_system_status
                "),

                'households.internet_system_status',

                DB::raw("
                    CASE MAX(
                        agriculture_holders.agriculture_holder_status_id
                    )
                        WHEN 4 THEN 'Served'
                        WHEN 1 THEN 'Requested'
                        WHEN 2 THEN 'Confirmed'
                        WHEN 3 THEN 'In Progress'
                        ELSE 'Not Served'
                    END AS agriculture_system_status
                "),

                DB::raw(
                    'IFNULL(
                        internet_household.is_ppp,
                        0
                    ) as is_ppp'
                ),

                DB::raw(
                    'IFNULL(
                        internet_household.is_hotspot,
                        0
                    ) as is_hotspot'
                ),

                'main_users.english_name as main_holder',

                DB::raw(
                    'COALESCE(
                        all_energy_meters.daily_limit,
                        main_energy.daily_limit
                    ) as daily_limit'
                ),

                'households.is_surveyed',
                'households.last_surveyed_date',

                DB::raw('"Comet holder" as holder_type')
            )

            ->distinct()
            ->groupBy('households.id')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Public Structures
        |--------------------------------------------------------------------------
        */

        $publics = DB::table('public_structures')

            ->join(
                'communities',
                'public_structures.community_id',
                'communities.id'
            )

            ->join(
                'regions',
                'communities.region_id',
                'regions.id'
            )

            ->join(
                'sub_regions',
                'communities.sub_region_id',
                'sub_regions.id'
            )

            ->join(
                'community_statuses',
                'communities.community_status_id',
                'community_statuses.id'
            )

            ->leftJoin(
                'public_structure_statuses',
                'public_structures.public_structure_status_id',
                'public_structure_statuses.id'
            )

            ->leftJoin(
                'all_energy_meters',
                'all_energy_meters.public_structure_id',
                'public_structures.id'
            )

            ->leftJoin(
                'energy_systems',
                'all_energy_meters.energy_system_id',
                'energy_systems.id'
            )

            ->leftJoin(
                'energy_system_types',
                'all_energy_meters.energy_system_type_id',
                'energy_system_types.id'
            )

            ->leftJoin(
                'meter_cases',
                'all_energy_meters.meter_case_id',
                'meter_cases.id'
            )

            ->leftJoin(
                'internet_users as internet_public',
                'public_structures.id',
                'internet_public.public_structure_id'
            )

            ->leftJoin(
                'all_water_holders',
                'all_water_holders.public_structure_id',
                'public_structures.id'
            )

            /*
            |--------------------------------------------------------------------------
            | Water System
            |--------------------------------------------------------------------------
            */

            ->leftJoin(
                'water_systems as public_water_system',
                'all_water_holders.water_system_id',
                '=',
                'public_water_system.id'
            )

            ->leftJoin(
                'water_system_types as public_water_system_types',
                'public_water_system.water_system_type_id',
                '=',
                'public_water_system_types.id'
            )

            ->leftJoin(
                'household_meters',
                'household_meters.public_structure_id',
                'public_structures.id'
            )

            ->leftJoin(
                'all_energy_meters as main_energy',
                'main_energy.id',
                'household_meters.energy_user_id'
            )

            ->leftJoin(
                'households as main_users',
                'main_energy.household_id',
                'main_users.id'
            )

            ->leftJoin(
                'public_structures as main_public',
                'main_energy.public_structure_id',
                'main_public.id'
            )

            // ->leftJoin('refrigerator_holders', 'public_structures.id', 'refrigerator_holders.public_structure_id')
            // ->leftJoin('refrigerator_holder_receive_numbers', 'refrigerator_holders.id', 
            //     'refrigerator_holder_receive_numbers.refrigerator_holder_id')

            ->where(
                'public_structures.is_archived',
                0
            )

            ->where(function ($query) {
                $query->where(
                    'all_energy_meters.is_archived',
                    0
                );
            })

            ->select(

                'communities.english_name as english_community_name',
                'communities.arabic_name as arabic_community_name',

                'community_statuses.name as community_status',

                'regions.english_name as region_name',
                'sub_regions.english_name as sub_region_name',

                DB::raw('false as english_compound_name'),
                DB::raw('false as arabic_compound_name'),

                'public_structures.english_name as holder_name_english',
                'public_structures.arabic_name as holder_name_arabic',

                'public_structures.comet_id as comet_id',

                'public_structures.phone_number',

                'public_structure_statuses.status as energy_system_status',

                DB::raw('COALESCE(
                    all_energy_meters.meter_number,
                    all_energy_meters.fake_meter_number,
                    public_structures.fake_meter_number
                ) as meter_number'),

                'energy_system_types.name as energy_type',

                'meter_cases.meter_case_name_english as meter_case',

                'all_energy_meters.is_main',
                'all_energy_meters.is_archived',

                /*
                |--------------------------------------------------------------------------
                | Water System Status
                |--------------------------------------------------------------------------
                */

                DB::raw("
                    CASE
                        WHEN all_water_holders.water_system_id IS NOT NULL
                             AND public_water_system_types.type IS NOT NULL
                        THEN CONCAT(
                            'Served - ',
                            public_water_system_types.type
                        )
                        ELSE 'Not Served'
                    END AS water_system_status
                "),

                DB::raw("
                    CASE
                        WHEN internet_public.public_structure_id IS NOT NULL
                        THEN 'Served'
                        ELSE 'Not Served'
                    END AS internet_system_status
                "),

                DB::raw(
                    'false as agriculture_system_status'
                ),

                DB::raw(
                    'IFNULL(
                        internet_public.is_ppp,
                        0
                    ) as is_ppp'
                ),

                DB::raw(
                    'IFNULL(
                        internet_public.is_hotspot,
                        0
                    ) as is_hotspot'
                ),

                DB::raw(
                    'IFNULL(
                        main_users.english_name,
                        main_public.english_name
                    ) as main_holder'
                ),

                'all_energy_meters.daily_limit',

                DB::raw('false as is_surveyed'),
                DB::raw('false as last_surveyed_date'),

                DB::raw('"Comet holder" as holder_type')
            )

            ->distinct()
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Turbines
        |--------------------------------------------------------------------------
        */

        $turbines = DB::table('energy_turbine_communities')
            ->join(
                'communities',
                'energy_turbine_communities.community_id',
                'communities.id'
            )
            ->join(
                'community_statuses',
                'communities.community_status_id',
                'community_statuses.id'
            )
            ->join(
                'regions',
                'communities.region_id',
                'regions.id'
            )
            ->join(
                'sub_regions',
                'communities.sub_region_id',
                'sub_regions.id'
            )
            ->select(

                'communities.english_name as english_community_name',
                'communities.arabic_name as arabic_community_name',

                'community_statuses.name as community_status',

                'regions.english_name as region_name',
                'sub_regions.english_name as sub_region_name',

                DB::raw('false as english_compound_name'),
                DB::raw('false as arabic_compound_name'),

                'energy_turbine_communities.comet_id as comet_id',

                'energy_turbine_communities.name as holder_name_english',
                'energy_turbine_communities.name as holder_name_arabic',

                DB::raw('false as phone_number'),

                'energy_turbine_communities.fake_meter_number as meter_number',

                DB::raw('false as energy_type'),
                DB::raw('false as meter_case'),

                DB::raw('false as is_main'),
                DB::raw('false as is_archived'),

                DB::raw('false as water_system_status'),
                DB::raw('false as internet_system_status'),

                DB::raw('false as agriculture_system_status'),

                DB::raw('false as is_ppp'),
                DB::raw('false as is_hotspot'),

                DB::raw('false as main_holder'),

                DB::raw('false as daily_limit'),

                DB::raw('false as is_surveyed'),
                DB::raw('false as last_surveyed_date'),

                DB::raw('"Turbine" as holder_type')
            )
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Energy Systems
        |--------------------------------------------------------------------------
        */

        $energySystems = DB::table('energy_systems')

            ->leftJoin(
                'communities',
                'energy_systems.community_id',
                'communities.id'
            )

            ->join(
                'community_statuses',
                'communities.community_status_id',
                'community_statuses.id'
            )

            ->join(
                'regions',
                'communities.region_id',
                'regions.id'
            )

            ->join(
                'sub_regions',
                'communities.sub_region_id',
                'sub_regions.id'
            )

            ->where(
                'energy_systems.is_archived',
                0
            )

            ->select(

                'communities.english_name as english_community_name',
                'communities.arabic_name as arabic_community_name',

                'community_statuses.name as community_status',

                'regions.english_name as region_name',
                'sub_regions.english_name as sub_region_name',

                DB::raw('false as english_compound_name'),
                DB::raw('false as arabic_compound_name'),

                'energy_systems.comet_id as comet_id',

                'energy_systems.name as holder_name_english',
                'energy_systems.name as holder_name_arabic',

                DB::raw('false as phone_number'),

                'energy_systems.fake_meter_number as meter_number',

                DB::raw('false as energy_type'),
                DB::raw('false as meter_case'),

                DB::raw('false as is_main'),
                DB::raw('false as is_archived'),

                DB::raw('false as water_system_status'),
                DB::raw('false as internet_system_status'),

                DB::raw('false as agriculture_system_status'),

                DB::raw('false as is_ppp'),
                DB::raw('false as is_hotspot'),

                DB::raw('false as main_holder'),

                DB::raw('false as daily_limit'),

                DB::raw('false as is_surveyed'),
                DB::raw('false as last_surveyed_date'),

                DB::raw('"System" as holder_type')
            )
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Water Systems
        |--------------------------------------------------------------------------
        */

        $waterSystems = DB::table('water_systems')

            ->leftJoin(
                'water_system_types',
                'water_systems.water_system_type_id',
                'water_system_types.id'
            )

            ->leftJoin(
                'communities',
                'water_systems.community_id',
                'communities.id'
            )

            ->leftJoin(
                'community_statuses',
                'communities.community_status_id',
                'community_statuses.id'
            )

            ->leftJoin(
                'regions',
                'communities.region_id',
                'regions.id'
            )

            ->leftJoin(
                'sub_regions',
                'communities.sub_region_id',
                'sub_regions.id'
            )

            ->select(

                DB::raw("'water_system' as source_type"),

                'communities.english_name as english_community_name',
                'communities.arabic_name as arabic_community_name',

                'community_statuses.name as community_status',

                'regions.english_name as region_name',
                'sub_regions.english_name as sub_region_name',

                DB::raw('false as english_compound_name'),
                DB::raw('false as arabic_compound_name'),

                'water_systems.comet_id as comet_id',

                'water_systems.name as holder_name_english',
                'water_systems.name as holder_name_arabic',

                DB::raw('false as phone_number'),

                'water_systems.fake_meter_number as meter_number',

                DB::raw('false as energy_type'),
                DB::raw('false as meter_case'),

                DB::raw('false as is_main'),
                DB::raw('false as is_archived'),

                DB::raw('false as water_system_status'),
                DB::raw('false as internet_system_status'),

                DB::raw('false as agriculture_system_status'),

                DB::raw('false as is_ppp'),
                DB::raw('false as is_hotspot'),

                DB::raw('false as main_holder'),

                DB::raw('false as daily_limit'),

                DB::raw('false as is_surveyed'),
                DB::raw('false as last_surveyed_date'),

                DB::raw('"System" as holder_type')
            )
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Internet Systems
        |--------------------------------------------------------------------------
        */

        $internetSystems = DB::table('internet_systems')

            ->leftJoin(
                'internet_system_communities',
                'internet_systems.id',
                'internet_system_communities.internet_system_id'
            )

            ->leftJoin(
                'communities',
                'internet_system_communities.community_id',
                'communities.id'
            )

            ->leftJoin(
                'community_statuses',
                'communities.community_status_id',
                'community_statuses.id'
            )

            ->leftJoin(
                'regions',
                'communities.region_id',
                'regions.id'
            )

            ->leftJoin(
                'sub_regions',
                'communities.sub_region_id',
                'sub_regions.id'
            )

            ->select(

                'communities.english_name as english_community_name',
                'communities.arabic_name as arabic_community_name',

                'community_statuses.name as community_status',

                'regions.english_name as region_name',
                'sub_regions.english_name as sub_region_name',

                DB::raw('false as english_compound_name'),
                DB::raw('false as arabic_compound_name'),

                'internet_systems.comet_id as comet_id',

                'internet_systems.system_name as holder_name_english',
                'internet_systems.system_name as holder_name_arabic',

                DB::raw('false as phone_number'),

                'internet_systems.fake_meter_number as meter_number',

                DB::raw('false as energy_type'),
                DB::raw('false as meter_case'),

                DB::raw('false as is_main'),
                DB::raw('false as is_archived'),

                DB::raw('false as internet_system_status'),
                DB::raw('false as internet_system_status'),

                DB::raw('false as agriculture_system_status'),

                DB::raw('false as is_ppp'),
                DB::raw('false as is_hotspot'),

                DB::raw('false as main_holder'),

                DB::raw('false as daily_limit'),

                DB::raw('false as is_surveyed'),
                DB::raw('false as last_surveyed_date'),

                DB::raw('"System" as holder_type')
            )
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Generators
        |--------------------------------------------------------------------------
        */

        $generators = DB::table('energy_generator_communities')

            ->join(
                'communities',
                'energy_generator_communities.community_id',
                'communities.id'
            )

            ->leftJoin(
                'community_statuses',
                'communities.community_status_id',
                'community_statuses.id'
            )

            ->join(
                'regions',
                'communities.region_id',
                'regions.id'
            )

            ->join(
                'sub_regions',
                'communities.sub_region_id',
                'sub_regions.id'
            )

            ->select(

                'communities.english_name as english_community_name',
                'communities.arabic_name as arabic_community_name',

                'community_statuses.name as community_status',

                'regions.english_name as region_name',
                'sub_regions.english_name as sub_region_name',

                DB::raw('false as english_compound_name'),
                DB::raw('false as arabic_compound_name'),

                'energy_generator_communities.comet_id as comet_id',

                'energy_generator_communities.name as holder_name_english',
                'energy_generator_communities.name as holder_name_arabic',

                DB::raw('false as phone_number'),

                'energy_generator_communities.fake_meter_number as meter_number',

                DB::raw('false as energy_type'),
                DB::raw('false as meter_case'),

                DB::raw('false as is_main'),
                DB::raw('false as is_archived'),

                DB::raw('false as water_system_status'),
                DB::raw('false as internet_system_status'),

                DB::raw('false as agriculture_system_status'),

                DB::raw('false as is_ppp'),
                DB::raw('false as is_hotspot'),

                DB::raw('false as main_holder'),

                DB::raw('false as daily_limit'),

                DB::raw('false as is_surveyed'),
                DB::raw('false as last_surveyed_date'),

                DB::raw('"Generator" as holder_type')
            )
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Combine All Data
        |--------------------------------------------------------------------------
        */

        $data = collect([
            $households,
            $publics,
            $turbines,
            $generators,
            $energySystems,
            $waterSystems,
            $internetSystems,
            $townHolders
        ])->flatten();
        
        
        //to be deleted
        if ($request->boolean('compare_internet')) {
    $response = \Illuminate\Support\Facades\Http::timeout(60)
        ->get('http://185.190.140.86/api/users/');

    if (!$response->successful()) {
        return response()->json([
            'message' => 'Internet API unavailable',
        ], 502);
    }

    $rawInternet = $response->json();

    if (!is_array($rawInternet) || !array_is_list($rawInternet)) {
        return response()->json([
            'message' => 'Unexpected Internet API response format',
        ], 502);
    }

    $normalizeId = fn ($id) => trim((string) $id);

    $internetUsers = collect($rawInternet)
        ->filter(fn ($row) =>
            ($row['user_group_name'] ?? '') !== 'Comet Employee'
            && (int) ($row['is_deleted'] ?? 0) === 0
        )
        ->map(fn ($row) => [
            'comet_id' => $normalizeId($row['comet_id'] ?? ''),
            'name' => $row['holder_full_name'] ?? null,
            'community' => $row['user_group_name'] ?? null,
            'active' => $row['active'] ?? null,
        ])
        ->values();

    $energyUsers = $data
        ->map(fn ($row) => [
            'comet_id' => $normalizeId($row->comet_id ?? ''),
            'name' => $row->holder_name_arabic
                ?? $row->holder_name_english
                ?? null,
            'community' => $row->english_community_name ?? null,
            'internet_system_status' =>
                $row->internet_system_status ?? null,
            'meter_number' => $row->meter_number ?? null,
            'holder_type' => $row->holder_type ?? null,
        ])
        ->values();

    $servedEnergy = $energyUsers
        ->where('internet_system_status', 'Served')
        ->values();

    $internetIds = $internetUsers->pluck('comet_id')
        ->filter(fn ($id) => $id !== '')
        ->unique()->values();

    $servedEnergyIds = $servedEnergy->pluck('comet_id')
        ->filter(fn ($id) => $id !== '')
        ->unique()->values();

    $allEnergyIds = $energyUsers->pluck('comet_id')
        ->filter(fn ($id) => $id !== '')
        ->unique()->values();

    $duplicates = fn ($rows) => $rows
        ->filter(fn ($row) => $row['comet_id'] !== '')
        ->groupBy('comet_id')
        ->filter(fn ($group) => $group->count() > 1)
        ->map(fn ($group, $id) => [
            'comet_id' => (string) $id,
            'count' => $group->count(),
            'rows' => $group->values(),
        ])
        ->values();

    $internetWithoutServed = $internetUsers
        ->filter(fn ($row) =>
            $row['comet_id'] !== ''
            && !$servedEnergyIds->contains($row['comet_id'])
        )
        ->map(function ($row) use ($energyUsers, $allEnergyIds) {
            $row['reason'] = $allEnergyIds->contains($row['comet_id'])
                ? 'Present in Energy API but not Served'
                : 'Missing entirely from Energy API';

            $row['energy_api_rows'] = $energyUsers
                ->where('comet_id', $row['comet_id'])
                ->values();

            return $row;
        })
        ->values();

    $servedWithoutInternet = $servedEnergy
        ->filter(fn ($row) =>
            $row['comet_id'] !== ''
            && !$internetIds->contains($row['comet_id'])
        )
        ->values();

    return response()->json([
        'counts' => [
            'internet_raw' => count($rawInternet),
            'internet_non_deleted_excluding_employees' =>
                $internetUsers->count(),
            'energy_internet_served_rows' => $servedEnergy->count(),
            'difference_internet_minus_energy' =>
                $internetUsers->count() - $servedEnergy->count(),
            'internet_unique_comet_ids' => $internetIds->count(),
            'energy_served_unique_comet_ids' => $servedEnergyIds->count(),
        ],
        'internet_without_served_in_energy' => $internetWithoutServed,
        'energy_served_without_internet' => $servedWithoutInternet,
        'internet_duplicates' => $duplicates($internetUsers),
        'energy_served_duplicates' => $duplicates($servedEnergy),
        'internet_without_comet_id' => $internetUsers
            ->where('comet_id', '')->values(),
        'energy_served_without_comet_id' => $servedEnergy
            ->where('comet_id', '')->values(),
    ], 200, [], JSON_UNESCAPED_UNICODE);
}

        return response()->json(
            $data,
            200,
            [],
            JSON_UNESCAPED_UNICODE
        );
    }
}