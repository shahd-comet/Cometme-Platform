<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use App\Models\AllEnergyMeter;
use App\Models\AllWaterHolder;
use App\Models\AllWaterHolderDonor;
use App\Models\User;
use App\Models\BsfStatus;
use App\Models\Donor;
use App\Models\Community;
use App\Models\Region;
use App\Models\CommunityWaterSource;
use App\Models\CommunityService;
use App\Models\GridUser;
use App\Models\GridUserDonor;
use App\Models\GridPublicStructure;
use App\Models\GridSharedUser;
use App\Models\H2oSharedUser;
use App\Models\H2oStatus;
use App\Models\H2oPublicStructure;
use App\Models\H2oUser;  
use App\Models\H2oUserDonor;
use App\Models\H2oSharedPublicStructure;
use App\Models\Household;
use App\Models\PublicStructure; 
use App\Models\WaterRequestSystem;
use App\Models\WaterUser;
use App\Models\WaterNetworkUser;
use App\Models\EnergySystemType;
use App\Models\WaterSystemType;
use App\Models\WaterRequestStatus;
use App\Models\WaterSystemStatus;
use App\Exports\WaterUserExport; 
use Auth;
use DB;
use Route;
use DataTables;
use Excel;
use Illuminate\Support\Facades\Schema;

class AllWaterController extends Controller
{

    // This method for generating the action buttons
    private function generateActionButtons($row)
    {
        $moveButton = "<a type='button' title='Start Working' class='moveWaterRequest' data-id='".$row->id."'><i class='fa-solid fa-arrow-right text-warning'></i></a>";
        $viewButton = "<a type='button' class='viewWaterRequest' data-id='".$row->id."' data-bs-toggle='modal' data-bs-target='#viewWaterRequestModal' ><i class='fa-solid fa-eye text-info'></i></a>";
        $updateButton = "<a type='button' class='updateWaterRequest' data-id='".$row->id."' data-bs-toggle='modal' data-bs-target='#updateWaterUserModal' ><i class='fa-solid fa-pen-to-square text-success'></i></a>";
        $deleteButton = "<a type='button' class='deleteWaterRequest' data-id='".$row->id."'><i class='fa-solid fa-trash text-danger'></i></a>";

        if(Auth::guard('user')->user()->user_type_id == 1 || 
            Auth::guard('user')->user()->user_type_id == 2 ||
            Auth::guard('user')->user()->user_type_id == 5 ||
            Auth::guard('user')->user()->user_type_id == 11) 
        {
                
            return $moveButton." ". $viewButton." ". $updateButton." ".$deleteButton;
        } else return $viewButton;
    }


    public function index(Request $request)
    {	
        // run this code once
        // $h2oUsers = H2oUser::all();

        // foreach($h2oUsers as $h2oUser) {

        //     $h2oUser->is_delivery = "Yes";
        //     $h2oUser->is_complete = "Yes";
        //     $h2oUser->is_paid = "Yes";
        //     $h2oUser->save();
        // }

        // $h2oPublics = H2oPublicStructure::all();

        // foreach($h2oPublics as $h2oPublic) {

        //     $h2oPublic->is_delivery = "Yes";
        //     $h2oPublic->is_complete = "Yes";
        //     $h2oPublic->is_paid = "Yes";
        //     $h2oPublic->save();
        // }

        if (Auth::guard('user')->user() != null) {
 
            $filterValue = $request->input('filter');
            $secondFilterValue = $request->input('second_filter'); 
 
            if ($request->ajax()) {

                $data = DB::table('all_water_holders') 
                    ->join('communities', 'all_water_holders.community_id', 'communities.id')
                    ->LeftJoin('public_structures', 'all_water_holders.public_structure_id', 
                        'public_structures.id')
                    ->LeftJoin('households', 'all_water_holders.household_id', 'households.id')
                    ->LeftJoin('water_holder_statuses', 'households.water_holder_status_id', 'water_holder_statuses.id')
                    ->LeftJoin('h2o_users', 'h2o_users.household_id', 'households.id')
                    ->LeftJoin('grid_users', 'h2o_users.household_id', 'grid_users.household_id')
                    ->leftJoin('water_network_users', 'households.id', 'water_network_users.household_id')
                    ->LeftJoin('h2o_statuses', 'h2o_users.h2o_status_id', 'h2o_statuses.id')
                    ->leftJoin('h2o_shared_users', 'h2o_shared_users.h2o_user_id', 
                        'h2o_users.id')
                    ->leftJoin('households as shared_households', 'shared_households.id', 
                        'h2o_shared_users.household_id')
                    ->leftJoin('grid_shared_users', 'grid_shared_users.grid_user_id', 
                        'grid_users.id')
                    ->leftJoin('households as shared_grid_households', 'shared_grid_households.id', 
                        'grid_shared_users.household_id')
                    ->where('all_water_holders.is_archived', 0);
                
                if($filterValue != null) {

                    $data->where('communities.id', $filterValue);
                }
                if ($secondFilterValue != null) {

                    $data->where('all_water_holders.installation_year', $secondFilterValue);
                }

                $data->select(
                    'all_water_holders.id as id', 'households.english_name as household_name', 
                    'h2o_users.number_of_h20', 'grid_users.grid_integration_large', 
                    'grid_users.large_date', 'grid_users.grid_integration_small', 
                    'grid_users.small_date', 'h2o_users.number_of_bsf', 
                    'communities.english_name as community_name', 
                    'all_water_holders.created_at as created_at',
                    'all_water_holders.installation_year', 'h2o_statuses.status',
                    'all_water_holders.updated_at as updated_at', 'all_water_holders.is_main',
                    'public_structures.english_name as public_name',

                    DB::raw('IFNULL(grid_users.is_delivery, IFNULL(water_network_users.is_delivery,
                        h2o_users.is_delivery)) as delivery'),
                    DB::raw('IFNULL(grid_users.is_complete, IFNULL(water_network_users.is_complete,
                        h2o_users.is_complete)) as complete'),
                    DB::raw('IFNULL(grid_users.is_paid, IFNULL(water_network_users.is_paid,
                        h2o_users.is_paid)) as paid'),

                    'water_holder_statuses.status as water_status')
                ->latest();
              
                return Datatables::of($data)
                    ->addIndexColumn()
                    ->addColumn('action', function($row) {
    
                        $updateButton = "<a type='button' class='updateWaterUser' data-id='".$row->id."' data-bs-toggle='modal' data-bs-target='#updateWaterUserModal' ><i class='fa-solid fa-pen-to-square text-success'></i></a>";
                        $deleteButton = "<a type='button' class='deleteWaterUser' data-id='".$row->id."'><i class='fa-solid fa-trash text-danger'></i></a>";
                        $viewButton = "<a type='button' class='viewWaterUser' data-id='".$row->id."' ><i class='fa-solid fa-eye text-info'></i></a>";
    
                        if(Auth::guard('user')->user()->user_type_id == 1 || 
                            Auth::guard('user')->user()->user_type_id == 2 ||
                            Auth::guard('user')->user()->user_type_id == 5 ||
                            Auth::guard('user')->user()->user_type_id == 11) 
                        {
                                
                            return $viewButton." ". $updateButton." ".$deleteButton;
                        } else return $viewButton;
                    })
                    ->addColumn('holder', function($row) {

                        if($row->household_name != null) $holder = $row->household_name;
                        else if($row->public_name != null) $holder = $row->public_name;

                        return $holder;
                    })
                    ->addColumn('icon', function($row) {

                        $icon = "<i class='fa-solid fa-check text-success'></i>";

                        if($row->is_main == "Yes") $icon = "<i class='fa-solid fa-check text-success'></i>";
                        else if($row->is_main == "No") $icon = "<i class='fa-solid fa-close text-danger'></i>";

                        return $icon;
                    })
                    ->addColumn('delivered', function($row) {

                        $delivered = "";

                        if($row->delivery == "Yes") $delivered = "<input type='checkbox' class='checkboxDelivered' data-id='".$row->id."' checked>";
                        else $delivered = "<input type='checkbox' class='checkboxDelivered' data-id='".$row->id."'>";

                        return $delivered;
                    })
                    ->addColumn('completed', function($row) {

                        $completed = "";

                        if($row->complete == "Yes") $completed = "<input type='checkbox' class='checkboxCompleted' data-id='".$row->id."' checked='checked'>";
                        else $completed = "<input type='checkbox' class='checkboxCompleted' data-id='".$row->id."'>";

                        return $completed;
                    })
                    ->addColumn('paid', function($row) {

                        $paid = "";

                        if($row->paid == "Yes") $paid = "<input type='checkbox' class='checkboxPaid' data-id='".$row->id."' checked>";
                        else $paid = "<input type='checkbox' class='checkboxPaid' data-id='".$row->id."'>";

                        return $paid;
                    })
                    ->filter(function ($instance) use ($request) {
                        if (!empty($request->get('search'))) {
                                $instance->where(function($w) use($request){
                                $search = $request->get('search');
                                $w->orWhere('communities.english_name', 'LIKE', "%$search%")
                                ->orWhere('communities.arabic_name', 'LIKE', "%$search%")
                                ->orWhere('households.english_name', 'LIKE', "%$search%")
                                ->orWhere('households.arabic_name', 'LIKE', "%$search%")
                                ->orWhere('shared_households.english_name', 'LIKE', "%$search%")
                                ->orWhere('shared_households.arabic_name', 'LIKE', "%$search%")
                                ->orWhere('shared_grid_households.english_name', 'LIKE', "%$search%")
                                ->orWhere('shared_grid_households.arabic_name', 'LIKE', "%$search%")
                                ->orWhere('public_structures.english_name', 'LIKE', "%$search%")
                                ->orWhere('public_structures.arabic_name', 'LIKE', "%$search%")
                                ->orWhere('h2o_statuses.status', 'LIKE', "%$search%")
                                ->orWhere('grid_users.grid_integration_large', 'LIKE', "%$search%")
                                ->orWhere('grid_users.grid_integration_small', 'LIKE', "%$search%");
                            });
                        }
                    })
                ->rawColumns(['action', 'icon', 'holder', 'delivered', 'paid', 'completed'])
                ->make(true);
            }
    
            $regions = Region::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $communities = Community::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $bsfStatus = BsfStatus::where('is_archived', 0)->get();
            $households = Household::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $h2oStatus = H2oStatus::where('is_archived', 0)->get();
    
            $data = DB::table('h2o_users')
                ->join('h2o_statuses', 'h2o_users.h2o_status_id', '=', 'h2o_statuses.id')
                ->where('h2o_users.is_archived', 0)
                ->select(
                        DB::raw('h2o_statuses.status as name'),
                        DB::raw('count(*) as number'))
                ->groupBy('h2o_statuses.status')
                ->get();
            
            $array[] = ['H2O Status', 'Total'];
            
            foreach($data as $key => $value) {
    
                $array[++$key] = [$value->name, $value->number];
            }
    
            $gridLarge = GridUser::where('grid_integration_large', '!=', 0)
                ->where('is_archived', 0)
                ->where('is_delivery', 'Yes')
                ->where('is_complete', 'Yes')
                ->selectRaw('SUM(grid_integration_large) AS sumLarge')
                ->first();
            $gridSmall = GridUser::where('grid_integration_small', '!=', 0)
                ->where('is_archived', 0)
                ->where('is_delivery', 'Yes')
                ->where('is_complete', 'Yes')
                ->selectRaw('SUM(grid_integration_small) AS sumSmall')
                ->first();
            
            $arrayGrid[] = ['Grid Integration', 'Total']; 
            
            for($key=0; $key <=2; $key++) {
                if($key == 1) $arrayGrid[$key] = ["Grid Large", $gridLarge->sumLarge];
                if($key == 2) $arrayGrid[$key] = ["Grid Small", $gridSmall->sumSmall];
            }

            $totalWaterHouseholds = Household::where("water_system_status", "Served")
                ->where('is_archived', 0)
                ->selectRaw('SUM(number_of_people) AS number_of_people')
                ->first();
 

            $totalWaterStats = Household::where("water_system_status", "Served")
                ->where('is_archived', 0)
                ->selectRaw('
                    SUM(number_of_male) AS number_of_male,
                    SUM(number_of_female) AS number_of_female,
                    SUM(number_of_adults) AS number_of_adults,
                    SUM(number_of_children) AS number_of_children
                ')
                ->first();

            // Extract the values or default to 0 if null
            $totalWaterMale = $totalWaterStats->number_of_male ?? 0;
            $totalWaterFemale = $totalWaterStats->number_of_female ?? 0;
            $totalWaterAdults = $totalWaterStats->number_of_adults ?? 0;
            $totalWaterChildren = $totalWaterStats->number_of_children ?? 0;

    
            $donors = Donor::where('is_archived', 0)->get();
            $energySystemTypes = EnergySystemType::where('is_archived', 0)->get();

            $h2oUsers = H2oUser::where('is_archived', 0)->count();
            $h2oSharedUsers = H2oSharedUser::where('is_archived', 0)->count();
            $gridUsers = GridUser::where('grid_integration_large', '!=', 0)
                ->orWhere('grid_integration_small', '!=', 0)
                ->where('is_archived', 0)
                ->where('is_delivery', 'Yes')
                ->where('is_complete', 'Yes')
                ->count();
            $networkUsers = WaterNetworkUser::where('is_archived', 0)->count();
            $waterSystemTypes = WaterSystemType::get();


            $waterStatuses = WaterSystemStatus::where('is_archived', 0)->get();
            $requestStatuses = WaterRequestStatus::where('is_archived', 0)
                ->orderBy('name', 'ASC')
                ->get();


            return view('users.water.all.index', compact('communities', 'bsfStatus', 'households', 
                'h2oStatus', 'totalWaterHouseholds', 'totalWaterMale', 'totalWaterFemale',
                'totalWaterChildren', 'totalWaterAdults', 'donors', 'energySystemTypes',
                'h2oUsers', 'gridUsers', 'networkUsers', 'h2oSharedUsers', 'waterSystemTypes', 
                'waterStatuses', 'regions', 'requestStatuses'))
            ->with('h2oChartStatus', json_encode($array))
            ->with('gridChartStatus', json_encode($arrayGrid));
        } else {

            return view('errors.not-found');
        }
    }


    public function getCounts()
    {
        $requestedWaterCount = WaterRequestSystem::where("is_archived", 0)
            ->where("water_holder_status_id", 1)
            ->count();

        $h2oWaterCountHousehold = AllWaterHolder::where('is_archived', 0)
            ->where('is_main', 'Yes')         
            ->whereHas('h2oUser', function ($q) {
                $q->where('is_archived', 0);
            })->count();

        $h2oWaterCountPublic = AllWaterHolder::where('is_archived', 0)
            ->where('is_main', 'Yes')          
            ->whereHas('h2oPublic', function ($q) {
                $q->where('is_archived', 0);
            })->count();

        $h2oWaterCount = $h2oWaterCountHousehold + $h2oWaterCountPublic;

        $gridWaterCountHousehold = AllWaterHolder::where('is_archived', 0)
            ->where('is_main', 'Yes')
            ->whereHas('gridUser', function($q) {
                $q->where('is_archived', 0)
                ->where('is_main', 'Yes');
            })
            ->count();

        $gridWaterCountPublic = AllWaterHolder::where('is_archived', 0)
            ->where('is_main', 'Yes')
            ->whereHas('gridPublic', function($q) {
                $q->where('is_archived', 0)
                ->where('is_main', 'Yes');
            })
            ->count();

        $gridWaterCount = $gridWaterCountHousehold + $gridWaterCountPublic;

       $networkWaterCount = AllWaterHolder::withCount([
            'networkUser as network_user_count' => function ($q) {
                $q->where('is_archived', 0)->where("is_main", "Yes");    
            }
        ])->get()->sum('network_user_count');


        $confirmedWaterCount = DB::table('all_water_holders')
            ->leftJoin('water_request_systems as requested_households', function ($join) {
                $join->on('all_water_holders.household_id', '=', 'requested_households.household_id')
                    ->where('requested_households.is_archived', 0);
            })
            ->leftJoin('water_request_systems as requested_publics', function ($join) {
                $join->on('all_water_holders.public_structure_id', '=', 'requested_publics.public_structure_id')
                    ->where('requested_publics.is_archived', 0);
            })
            ->where('all_water_holders.is_archived', 0)
            ->where(function ($q) {
                $q->where('requested_households.water_holder_status_id', 2)
                ->orWhere('requested_publics.water_holder_status_id', 2);
            })
            ->distinct()
            ->count('all_water_holders.id');

        return response()->json([
            'requested' => $requestedWaterCount,
            'h2o'       => $h2oWaterCount,
            'grid'      => $gridWaterCount,
            'network'   => $networkWaterCount,
            'confirmed' => $confirmedWaterCount
        ]);
    }

    /**
     * One row per completed water holder (main or shared), with all installed
     * systems combined in a single column.
     */
    public function completedUsers(Request $request)
    {
        if (!Auth::guard('user')->user()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $this->completedHoldersDataTable($request, $this->completedHoldersQuery($request));
    }

    /**
     * One row per completed water holder (also used by the Summary tab).
     * Columns: id, holder_key, holder, community_id, community_name,
     * holder_type, systems, delivered, completed.
     */
    private function completedHoldersQuery(Request $request)
    {
        $query = DB::table('all_water_holders')
            ->join('communities', 'all_water_holders.community_id', '=', 'communities.id')
            ->leftJoin('households', 'all_water_holders.household_id', '=', 'households.id')
            ->leftJoin('public_structures', 'all_water_holders.public_structure_id', '=', 'public_structures.id')
            ->where('all_water_holders.is_archived', 0)
            ->where(function ($query) {
                $query->whereExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))->from('h2o_users')
                            ->whereColumn('h2o_users.household_id', 'all_water_holders.household_id')
                            ->where('h2o_users.is_archived', 0)
                            ->where('h2o_users.number_of_h20', '>', 0);
                    })
                    ->orWhereExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))->from('h2o_shared_users')
                            ->join('h2o_users', 'h2o_users.id', '=', 'h2o_shared_users.h2o_user_id')
                            ->whereColumn('h2o_shared_users.household_id', 'all_water_holders.household_id')
                            ->where('h2o_shared_users.is_archived', 0)
                            ->where('h2o_users.is_archived', 0)
                            ->where('h2o_users.number_of_h20', '>', 0);
                    })
                    ->orWhereExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))->from('h2o_public_structures')
                            ->whereColumn('h2o_public_structures.public_structure_id', 'all_water_holders.public_structure_id')
                            ->where('h2o_public_structures.is_archived', 0)
                            ->where('h2o_public_structures.number_of_h20', '>', 0);
                    })
                    ->orWhereExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))->from('h2o_shared_public_structures')
                            ->join('h2o_public_structures', 'h2o_public_structures.id', '=', 'h2o_shared_public_structures.h2o_public_structure_id')
                            ->whereColumn('h2o_shared_public_structures.public_structure_id', 'all_water_holders.public_structure_id')
                            ->where('h2o_shared_public_structures.is_archived', 0)
                            ->where('h2o_public_structures.is_archived', 0)
                            ->where('h2o_public_structures.number_of_h20', '>', 0);
                    })
                    ->orWhereExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))->from('grid_users')
                            ->whereColumn('grid_users.household_id', 'all_water_holders.household_id')
                            ->where('grid_users.is_archived', 0)
                            ->where(function ($gridQuery) {
                                $gridQuery->where('grid_users.grid_integration_small', '>', 0)
                                    ->orWhere('grid_users.grid_integration_large', '>', 0);
                            });
                    })
                    ->orWhereExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))->from('grid_shared_users')
                            ->join('grid_users', 'grid_users.id', '=', 'grid_shared_users.grid_user_id')
                            ->whereColumn('grid_shared_users.household_id', 'all_water_holders.household_id')
                            ->where('grid_shared_users.is_archived', 0)
                            ->where('grid_users.is_archived', 0)
                            ->where(function ($gridQuery) {
                                $gridQuery->where('grid_users.grid_integration_small', '>', 0)
                                    ->orWhere('grid_users.grid_integration_large', '>', 0);
                            });
                    })
                    ->orWhereExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))->from('grid_public_structures')
                            ->whereColumn('grid_public_structures.public_structure_id', 'all_water_holders.public_structure_id')
                            ->where('grid_public_structures.is_archived', 0)
                            ->where(function ($gridQuery) {
                                $gridQuery->where('grid_public_structures.grid_integration_small', '>', 0)
                                    ->orWhere('grid_public_structures.grid_integration_large', '>', 0);
                            });
                    })
                    ->orWhereExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))->from('water_network_users')
                            ->where(function ($networkQuery) {
                                $networkQuery->whereColumn('water_network_users.household_id', 'all_water_holders.household_id')
                                    ->orWhereColumn('water_network_users.public_structure_id', 'all_water_holders.public_structure_id');
                            })
                            ->where('water_network_users.is_archived', 0);
                    });
            })
            ->select(
                'all_water_holders.id',
                DB::raw("CASE
                    WHEN all_water_holders.household_id IS NOT NULL THEN CONCAT('H-', all_water_holders.household_id)
                    ELSE CONCAT('P-', all_water_holders.public_structure_id)
                END as holder_key"),
                DB::raw('COALESCE(households.english_name, public_structures.english_name) as holder'),
                'communities.id as community_id',
                'communities.english_name as community_name',
                DB::raw("CONCAT_WS(', ',
                    IF(
                        EXISTS(SELECT 1 FROM grid_users role_gu WHERE role_gu.household_id = all_water_holders.household_id AND role_gu.is_archived = 0 AND (COALESCE(role_gu.grid_integration_small, 0) > 0 OR COALESCE(role_gu.grid_integration_large, 0) > 0))
                        OR EXISTS(SELECT 1 FROM grid_public_structures role_gp WHERE role_gp.public_structure_id = all_water_holders.public_structure_id AND role_gp.is_archived = 0 AND (COALESCE(role_gp.grid_integration_small, 0) > 0 OR COALESCE(role_gp.grid_integration_large, 0) > 0)),
                        'Main', NULL
                    ),
                    IF(
                        EXISTS(SELECT 1 FROM h2o_users role_hu WHERE role_hu.household_id = all_water_holders.household_id AND role_hu.is_archived = 0 AND COALESCE(role_hu.number_of_h20, 0) > 0)
                        OR EXISTS(SELECT 1 FROM h2o_public_structures role_hp WHERE role_hp.public_structure_id = all_water_holders.public_structure_id AND role_hp.is_archived = 0 AND COALESCE(role_hp.number_of_h20, 0) > 0),
                        'Main', NULL
                    ),
                    IF(
                        EXISTS(SELECT 1 FROM grid_shared_users role_gsu JOIN grid_users role_gu2 ON role_gu2.id = role_gsu.grid_user_id WHERE role_gsu.household_id = all_water_holders.household_id AND role_gsu.is_archived = 0 AND role_gu2.is_archived = 0 AND (COALESCE(role_gu2.grid_integration_small, 0) > 0 OR COALESCE(role_gu2.grid_integration_large, 0) > 0)),
                        'Shared', NULL
                    ),
                    IF(
                        EXISTS(SELECT 1 FROM h2o_shared_users role_hsu JOIN h2o_users role_hu2 ON role_hu2.id = role_hsu.h2o_user_id WHERE role_hsu.household_id = all_water_holders.household_id AND role_hsu.is_archived = 0 AND role_hu2.is_archived = 0 AND COALESCE(role_hu2.number_of_h20, 0) > 0)
                        OR EXISTS(SELECT 1 FROM h2o_shared_public_structures role_hsp JOIN h2o_public_structures role_hp2 ON role_hp2.id = role_hsp.h2o_public_structure_id WHERE role_hsp.public_structure_id = all_water_holders.public_structure_id AND role_hsp.is_archived = 0 AND role_hp2.is_archived = 0 AND COALESCE(role_hp2.number_of_h20, 0) > 0),
                        'Shared', NULL
                    )
                ) as holder_type"),
                DB::raw("CONCAT_WS(', ',
                    IF(
                        EXISTS(SELECT 1 FROM h2o_users hu WHERE hu.household_id = all_water_holders.household_id AND hu.is_archived = 0 AND COALESCE(hu.number_of_h20, 0) > 0)
                        OR EXISTS(SELECT 1 FROM h2o_shared_users hsu JOIN h2o_users hu2 ON hu2.id = hsu.h2o_user_id WHERE hsu.household_id = all_water_holders.household_id AND hsu.is_archived = 0 AND hu2.is_archived = 0 AND COALESCE(hu2.number_of_h20, 0) > 0)
                        OR EXISTS(SELECT 1 FROM h2o_public_structures hp WHERE hp.public_structure_id = all_water_holders.public_structure_id AND hp.is_archived = 0 AND COALESCE(hp.number_of_h20, 0) > 0)
                        OR EXISTS(SELECT 1 FROM h2o_shared_public_structures hsp JOIN h2o_public_structures hp2 ON hp2.id = hsp.h2o_public_structure_id WHERE hsp.public_structure_id = all_water_holders.public_structure_id AND hsp.is_archived = 0 AND hp2.is_archived = 0 AND COALESCE(hp2.number_of_h20, 0) > 0),
                        'H2O', NULL
                    ),
                    IF(
                        EXISTS(SELECT 1 FROM grid_users gu WHERE gu.household_id = all_water_holders.household_id AND gu.is_archived = 0 AND COALESCE(gu.grid_integration_large, 0) > 0)
                        OR EXISTS(SELECT 1 FROM grid_shared_users gsu JOIN grid_users gu2 ON gu2.id = gsu.grid_user_id WHERE gsu.household_id = all_water_holders.household_id AND gsu.is_archived = 0 AND COALESCE(gu2.grid_integration_large, 0) > 0)
                        OR EXISTS(SELECT 1 FROM grid_public_structures gp WHERE gp.public_structure_id = all_water_holders.public_structure_id AND gp.is_archived = 0 AND COALESCE(gp.grid_integration_large, 0) > 0),
                        'Grid Large', NULL
                    ),
                    IF(
                        EXISTS(SELECT 1 FROM grid_users gu WHERE gu.household_id = all_water_holders.household_id AND gu.is_archived = 0 AND COALESCE(gu.grid_integration_small, 0) > 0)
                        OR EXISTS(SELECT 1 FROM grid_shared_users gsu JOIN grid_users gu2 ON gu2.id = gsu.grid_user_id WHERE gsu.household_id = all_water_holders.household_id AND gsu.is_archived = 0 AND COALESCE(gu2.grid_integration_small, 0) > 0)
                        OR EXISTS(SELECT 1 FROM grid_public_structures gp WHERE gp.public_structure_id = all_water_holders.public_structure_id AND gp.is_archived = 0 AND COALESCE(gp.grid_integration_small, 0) > 0),
                        'Grid Small', NULL
                    ),
                    IF(
                        EXISTS(SELECT 1 FROM water_network_users wnu WHERE wnu.is_archived = 0 AND (wnu.household_id = all_water_holders.household_id OR wnu.public_structure_id = all_water_holders.public_structure_id)),
                        'Network', NULL
                    )
                ) as systems")
            );

        // 1 when at least one of the holder's systems (own, or the main holder's
        // system for shared holders) is not marked "Yes" for delivery / completion.
        $pendingSql = function (string $column) {
            $notYes = fn ($alias) => "COALESCE($alias.$column, '') <> 'Yes'";

            return "(
                EXISTS(SELECT 1 FROM h2o_users p WHERE p.household_id = all_water_holders.household_id AND p.is_archived = 0 AND COALESCE(p.number_of_h20, 0) > 0 AND {$notYes('p')})
                OR EXISTS(SELECT 1 FROM h2o_public_structures p WHERE p.public_structure_id = all_water_holders.public_structure_id AND p.is_archived = 0 AND COALESCE(p.number_of_h20, 0) > 0 AND {$notYes('p')})
                OR EXISTS(SELECT 1 FROM grid_users p WHERE p.household_id = all_water_holders.household_id AND p.is_archived = 0 AND (COALESCE(p.grid_integration_small, 0) > 0 OR COALESCE(p.grid_integration_large, 0) > 0) AND {$notYes('p')})
                OR EXISTS(SELECT 1 FROM grid_public_structures p WHERE p.public_structure_id = all_water_holders.public_structure_id AND p.is_archived = 0 AND (COALESCE(p.grid_integration_small, 0) > 0 OR COALESCE(p.grid_integration_large, 0) > 0) AND {$notYes('p')})
                OR EXISTS(SELECT 1 FROM water_network_users p WHERE p.is_archived = 0 AND (p.household_id = all_water_holders.household_id OR p.public_structure_id = all_water_holders.public_structure_id) AND {$notYes('p')})
                OR EXISTS(SELECT 1 FROM h2o_shared_users s JOIN h2o_users p ON p.id = s.h2o_user_id WHERE s.household_id = all_water_holders.household_id AND s.is_archived = 0 AND p.is_archived = 0 AND COALESCE(p.number_of_h20, 0) > 0 AND {$notYes('p')})
                OR EXISTS(SELECT 1 FROM grid_shared_users s JOIN grid_users p ON p.id = s.grid_user_id WHERE s.household_id = all_water_holders.household_id AND s.is_archived = 0 AND p.is_archived = 0 AND {$notYes('p')})
                OR EXISTS(SELECT 1 FROM h2o_shared_public_structures s JOIN h2o_public_structures p ON p.id = s.h2o_public_structure_id WHERE s.public_structure_id = all_water_holders.public_structure_id AND s.is_archived = 0 AND p.is_archived = 0 AND {$notYes('p')})
            )";
        };

        $query->addSelect(
            DB::raw($pendingSql('is_delivery').' as delivery_pending'),
            DB::raw($pendingSql('is_complete').' as complete_pending')
        );

        if ($request->filled('region_filter')) {
            $query->where('communities.region_id', $request->region_filter);
        }

        if ($request->filled('community_filter')) {
            $query->where('communities.id', $request->community_filter);
        }

        // Network subscribers are authoritative in water_network_users. Add
        // them directly so a missing/inconsistent holder link cannot hide
        // them from the completed users list.
        $networkQuery = DB::table('water_network_users')
            ->join('households', 'water_network_users.household_id', '=', 'households.id')
            ->join('communities', 'water_network_users.community_id', '=', 'communities.id')
            ->leftJoin('all_water_holders', function ($join) {
                $join->on('all_water_holders.household_id', '=', 'water_network_users.household_id')
                    ->where('all_water_holders.is_archived', 0);
            })
            ->where('water_network_users.is_archived', 0)
            ->select(
                'all_water_holders.id',
                DB::raw("CONCAT('H-', water_network_users.household_id) as holder_key"),
                'households.english_name as holder',
                'communities.id as community_id',
                'communities.english_name as community_name',
                DB::raw("NULL as holder_type"),
                DB::raw("'Network' as systems"),
                DB::raw("(COALESCE(water_network_users.is_delivery, '') <> 'Yes') as delivery_pending"),
                DB::raw("(COALESCE(water_network_users.is_complete, '') <> 'Yes') as complete_pending")
            );

        if ($request->filled('region_filter')) {
            $networkQuery->where('communities.region_id', $request->region_filter);
        }

        if ($request->filled('community_filter')) {
            $networkQuery->where('communities.id', $request->community_filter);
        }

        $query = DB::query()
            ->fromSub($query->unionAll($networkQuery), 'completed_water_users')
            ->select(
                DB::raw('MAX(id) as id'),
                'holder_key',
                'holder',
                'community_id',
                'community_name',
                DB::raw("GROUP_CONCAT(DISTINCT NULLIF(holder_type, '') ORDER BY holder_type SEPARATOR ', ') as holder_type"),
                DB::raw("GROUP_CONCAT(DISTINCT systems SEPARATOR ', ') as systems"),
                DB::raw("IF(MAX(delivery_pending) = 1, 'No', 'Yes') as delivered"),
                DB::raw("IF(MAX(complete_pending) = 1, 'No', 'Yes') as completed")
            )
            ->groupBy('holder_key', 'holder', 'community_id', 'community_name');

        // Wrap once more so the delivery / completion filters work on the grouped values
        $query = DB::query()->fromSub($query, 'completed_holders');

        if (in_array($request->input('delivery_filter'), ['Yes', 'No'], true)) {
            $query->where('delivered', $request->input('delivery_filter'));
        }

        if (in_array($request->input('completion_filter'), ['Yes', 'No'], true)) {
            $query->where('completed', $request->input('completion_filter'));
        }

        return $query;
    }

    /**
     * DataTables response for the All Completed tab.
     */
    private function completedHoldersDataTable(Request $request, $query)
    {
        return DataTables::of($query)
            ->filter(function ($query) use ($request) {
                $search = data_get($request->input('search'), 'value', $request->input('search'));

                if ($search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery->where('holder', 'LIKE', "%{$search}%")
                            ->orWhere('community_name', 'LIKE', "%{$search}%")
                            ->orWhere('holder_type', 'LIKE', "%{$search}%");
                    });
                }
            })
            ->editColumn('holder_type', function ($row) {
                if (!$row->holder_type) {
                    return "<span class='text-muted'>—</span>";
                }

                return collect(explode(',', $row->holder_type))
                    ->map(fn ($type) => trim($type))
                    ->filter()
                    ->unique()
                    ->map(function ($type) {
                        $class = $type === 'Main'
                            ? 'bg-label-primary'
                            : 'bg-label-info';

                        return "<span class='badge {$class} me-1'>{$type}</span>";
                    })
                    ->implode(' ');
            })
            ->editColumn('systems', function ($row) {
                return collect(explode(', ', $row->systems))
                    ->map(fn ($system) => trim($system))
                    ->filter()
                    ->unique()
                    ->map(fn ($system) => "<span class='badge bg-label-success me-1'>{$system}</span>")
                    ->implode(' ');
            })
            ->editColumn('delivered', fn ($row) => $row->delivered === 'Yes'
                ? "<span class='badge bg-label-success'>Yes</span>"
                : "<span class='badge bg-label-warning'>No</span>")
            ->editColumn('completed', fn ($row) => $row->completed === 'Yes'
                ? "<span class='badge bg-label-success'>Yes</span>"
                : "<span class='badge bg-label-warning'>No</span>")
            ->addColumn('action', function ($row) {
                // Network-only rows may have no all_water_holders record yet (empty id);
                // the page then creates it from holder_key before opening View/Edit.
                $viewButton = "<a type='button' class='viewCompletedWaterUser' data-id='{$row->id}' data-key='{$row->holder_key}' title='View'><i class='fa-solid fa-eye text-info'></i></a>";

                if (!in_array(Auth::guard('user')->user()->user_type_id, [1, 2, 5, 11])) {
                    return $viewButton;
                }

                $updateButton = "<a type='button' class='updateCompletedWaterUser ms-2' data-id='{$row->id}' data-key='{$row->holder_key}' title='Edit'><i class='fa-solid fa-pen-to-square text-success'></i></a>";
                // holder_key (H-<household> / P-<public>) is always set, even for
                // network-only rows that have no all_water_holders id.
                $deleteButton = "<a type='button' class='deleteCompletedWaterUser ms-2' data-key='{$row->holder_key}' title='Delete'><i class='fa-solid fa-trash text-danger'></i></a>";

                return $viewButton.' '.$updateButton.' '.$deleteButton;
            })
            ->rawColumns(['holder_type', 'systems', 'delivered', 'completed', 'action'])
            ->make(true);
    }

    /**
     * Return the all_water_holders id for a completed holder, creating the record
     * when it is missing (e.g. Network subscribers added without a holder record),
     * so View / Edit work for every row of the All Completed tab.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function ensureCompletedHolder(Request $request)
    {
        if (!Auth::guard('user')->user()) {
            return response()->json(['success' => 0, 'msg' => 'Unauthenticated.'], 401);
        }

        if (!preg_match('/^(H|P)-(\d+)$/', (string) $request->input('holder_key'), $match)) {
            return response()->json(['success' => 0, 'msg' => 'Invalid water holder.'], 422);
        }

        $column = $match[1] === 'H' ? 'household_id' : 'public_structure_id';
        $holderId = (int) $match[2];

        $holder = DB::transaction(function () use ($column, $holderId) {
            $holder = AllWaterHolder::where($column, $holderId)
                ->orderBy('is_archived')
                ->lockForUpdate()
                ->first();

            if ($holder && !$holder->is_archived) {
                return $holder;
            }

            // Only for holders that really have an active water system
            $system = collect($column === 'household_id'
                ? ['water_network_users', 'h2o_users', 'grid_users']
                : ['water_network_users', 'h2o_public_structures', 'grid_public_structures'])
                ->map(fn ($table) => DB::table($table)->where($column, $holderId)->where('is_archived', 0)->first())
                ->filter()
                ->first();

            if (!$system) {
                return null;
            }

            if ($holder) {
                $holder->is_archived = 0;
                $holder->save();

                return $holder;
            }

            $holder = new AllWaterHolder();
            $holder->{$column} = $holderId;
            $holder->community_id = $system->community_id;
            $holder->is_main = 'Yes';
            $holder->save();

            return $holder;
        });

        if (!$holder) {
            return response()->json(['success' => 0, 'msg' => 'This holder has no active water system.'], 404);
        }

        return response()->json(['success' => 1, 'id' => $holder->id]);
    }

    /**
     * Water service summary (cards + by region / community), using the same
     * Region / Community filters as the rest of the page.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function summary(Request $request)
    {
        if (!Auth::guard('user')->user()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Communities in scope (null = all)
        $communityIds = null;
        if ($request->filled('region_filter') || $request->filled('community_filter')) {
            $communityIds = Community::query()
                ->when($request->filled('region_filter'), fn ($q) => $q->where('region_id', $request->region_filter))
                ->when($request->filled('community_filter'), fn ($q) => $q->where('id', $request->community_filter))
                ->pluck('id')
                ->all();
        }

        $scoped = fn ($query, $column) => $communityIds === null ? $query : $query->whereIn($column, $communityIds);

        // Each metric is collected per community: [community_id => [metric => value]]
        $metrics = [];
        $collect = function ($rows, array $fields) use (&$metrics) {
            foreach ($rows as $row) {
                foreach ($fields as $field) {
                    $metrics[$row->community_id][$field] = ($metrics[$row->community_id][$field] ?? 0) + (float) $row->{$field};
                }
            }
        };

        // Requested / Confirmed requests
        $collect($scoped(DB::table('water_request_systems'), 'community_id')
            ->where('is_archived', 0)
            ->whereIn('water_holder_status_id', [1, 2])
            ->groupBy('community_id')
            ->select('community_id',
                DB::raw('SUM(water_holder_status_id = 1) as requested'),
                DB::raw('SUM(water_holder_status_id = 2) as confirmed'))
            ->get(), ['requested', 'confirmed']);

        // H2O (households + public structures)
        foreach (['h2o_users', 'h2o_public_structures'] as $table) {
            $collect($scoped(DB::table($table), 'community_id')
                ->where('is_archived', 0)
                ->where('number_of_h20', '>', 0)
                ->groupBy('community_id')
                ->select('community_id',
                    DB::raw('COUNT(*) as h2o_holders'),
                    DB::raw('SUM(number_of_h20) as h2o_units'),
                    DB::raw('SUM(COALESCE(number_of_bsf, 0)) as bsf_units'))
                ->get(), ['h2o_holders', 'h2o_units', 'bsf_units']);
        }

        // Grid integration (households + public structures)
        foreach (['grid_users', 'grid_public_structures'] as $table) {
            $collect($scoped(DB::table($table), 'community_id')
                ->where('is_archived', 0)
                ->where(fn ($q) => $q->where('grid_integration_small', '>', 0)->orWhere('grid_integration_large', '>', 0))
                ->groupBy('community_id')
                ->select('community_id',
                    DB::raw('COUNT(*) as grid_holders'),
                    DB::raw('SUM(COALESCE(grid_integration_large, 0)) as grid_large'),
                    DB::raw('SUM(COALESCE(grid_integration_small, 0)) as grid_small'))
                ->get(), ['grid_holders', 'grid_large', 'grid_small']);
        }

        // Water network
        $collect($scoped(DB::table('water_network_users'), 'community_id')
            ->where('is_archived', 0)
            ->groupBy('community_id')
            ->select('community_id', DB::raw('COUNT(*) as network_holders'))
            ->get(), ['network_holders']);

        // Shared holders
        $collect($scoped(DB::table('h2o_shared_users')
            ->join('households', 'h2o_shared_users.household_id', 'households.id'), 'households.community_id')
            ->where('h2o_shared_users.is_archived', 0)
            ->groupBy('households.community_id')
            ->select('households.community_id', DB::raw('COUNT(*) as shared_holders'))
            ->get(), ['shared_holders']);
        $collect($scoped(DB::table('grid_shared_users')
            ->join('households', 'grid_shared_users.household_id', 'households.id'), 'households.community_id')
            ->where('grid_shared_users.is_archived', 0)
            ->groupBy('households.community_id')
            ->select('households.community_id', DB::raw('COUNT(*) as shared_holders'))
            ->get(), ['shared_holders']);
        $collect($scoped(DB::table('h2o_shared_public_structures')
            ->join('h2o_public_structures', 'h2o_shared_public_structures.h2o_public_structure_id', 'h2o_public_structures.id'), 'h2o_public_structures.community_id')
            ->where('h2o_shared_public_structures.is_archived', 0)
            ->groupBy('h2o_public_structures.community_id')
            ->select('h2o_public_structures.community_id', DB::raw('COUNT(*) as shared_holders'))
            ->get(), ['shared_holders']);

        // Completed holders: same list as the All Completed tab
        $completedRequest = new Request($request->only('region_filter', 'community_filter'));
        $collect(DB::query()
            ->fromSub($this->completedHoldersQuery($completedRequest), 'c')
            ->leftJoin('households', function ($join) {
                $join->whereRaw("c.holder_key LIKE 'H-%'")
                    ->whereRaw('households.id = CAST(SUBSTRING(c.holder_key, 3) AS UNSIGNED)');
            })
            ->groupBy('c.community_id')
            ->select('c.community_id',
                DB::raw('COUNT(*) as completed_holders'),
                DB::raw("SUM(c.holder_key LIKE 'H-%') as households_served"),
                DB::raw("SUM(c.holder_key LIKE 'P-%') as publics_served"),
                DB::raw('SUM(COALESCE(households.number_of_people, 0)) as people_served'),
                DB::raw("SUM(c.delivered = 'No') as not_delivered"),
                DB::raw("SUM(c.completed = 'No') as not_completed"))
            ->get(), ['completed_holders', 'households_served', 'publics_served', 'people_served', 'not_delivered', 'not_completed']);

        $fields = ['completed_holders', 'households_served', 'publics_served', 'people_served',
            'requested', 'confirmed', 'h2o_holders', 'h2o_units', 'bsf_units', 'grid_holders',
            'grid_large', 'grid_small', 'network_holders', 'shared_holders', 'not_delivered', 'not_completed'];
        $empty = array_fill_keys($fields, 0);

        $communities = DB::table('communities')
            ->leftJoin('regions', 'communities.region_id', 'regions.id')
            ->whereIn('communities.id', array_keys($metrics))
            ->select('communities.id', 'communities.english_name as community',
                'communities.region_id', 'regions.english_name as region')
            ->orderBy('communities.english_name')
            ->get();

        $totals = $empty + ['communities_served' => 0];
        $regions = [];

        foreach ($communities as $community) {
            $row = array_merge($empty, array_map('intval', $metrics[$community->id] ?? []));
            $regionKey = $community->region_id ?? 0;

            $regions[$regionKey] ??= $empty + [
                'region_id' => $community->region_id,
                'region' => $community->region ?? 'No Region',
                'communities_served' => 0,
                'communities' => [],
            ];

            foreach ($fields as $field) {
                $regions[$regionKey][$field] += $row[$field];
                $totals[$field] += $row[$field];
            }

            if ($row['completed_holders'] > 0) {
                $regions[$regionKey]['communities_served']++;
                $totals['communities_served']++;
            }

            $regions[$regionKey]['communities'][] = ['community' => $community->community] + $row;
        }

        $regions = collect($regions)->sortBy('region')->values();

        return response()->json(['totals' => $totals, 'regions' => $regions]);
    }

    /**
     * Delete (archive) a completed water holder and all of its water systems.
     * The holder is identified by holder_key: "H-<household_id>" or "P-<public_structure_id>".
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteCompletedHolder(Request $request)
    {
        $user = Auth::guard('user')->user();

        if (!$user || !in_array($user->user_type_id, [1, 2, 5, 11])) {
            return response()->json(['success' => 0, 'msg' => 'You are not allowed to delete water holders.'], 403);
        }

        if (!preg_match('/^(H|P)-(\d+)$/', (string) $request->input('holder_key'), $match)) {
            return response()->json(['success' => 0, 'msg' => 'Invalid water holder.'], 422);
        }

        $column = $match[1] === 'H' ? 'household_id' : 'public_structure_id';
        $holderId = (int) $match[2];

        $tables = $column === 'household_id'
            ? ['h2o_users', 'grid_users', 'water_network_users', 'h2o_shared_users', 'grid_shared_users']
            : ['h2o_public_structures', 'grid_public_structures', 'water_network_users', 'h2o_shared_public_structures'];

        $archived = DB::transaction(function () use ($tables, $column, $holderId) {
            $count = 0;

            foreach ($tables as $table) {
                $count += DB::table($table)
                    ->where($column, $holderId)
                    ->where('is_archived', 0)
                    ->update(['is_archived' => 1]);
            }

            $count += DB::table('all_water_holders')
                ->where($column, $holderId)
                ->where('is_archived', 0)
                ->update(['is_archived' => 1]);

            return $count;
        });

        if ($archived === 0) {
            return response()->json(['success' => 0, 'msg' => 'Water holder not found or already deleted.'], 404);
        }

        return response()->json(['success' => 1, 'msg' => 'Water Holder Deleted successfully']);
    }

    /**
     * All shared water holders in one list: shared H2O users,
     * shared H2O public structures and shared grid holders.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function sharedHolders(Request $request)
    {
        if (!Auth::guard('user')->user()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $applyFilters = function ($query) use ($request) {
            if ($request->filled('region_filter')) {
                $query->where('communities.region_id', $request->region_filter);
            }
            if ($request->filled('community_filter')) {
                $query->where('communities.id', $request->community_filter);
            }
            return $query;
        };

        // Shared H2O households
        $h2oShared = $applyFilters(DB::table('h2o_shared_users')
            ->join('households', 'h2o_shared_users.household_id', 'households.id')
            ->join('communities', 'households.community_id', 'communities.id')
            ->where('h2o_shared_users.is_archived', 0)
            ->select(
                'h2o_shared_users.id as id',
                DB::raw("'h2o' as shared_key"),
                DB::raw("'Shared H2O User' as shared_type"),
                'households.english_name as shared_holder',
                'h2o_shared_users.user_english_name as main_holder',
                'communities.english_name as community_name'
            ));

        // Shared H2O public structures
        $publicShared = $applyFilters(DB::table('h2o_shared_public_structures')
            ->join('h2o_public_structures', 'h2o_shared_public_structures.h2o_public_structure_id',
                'h2o_public_structures.id')
            ->join('public_structures', 'h2o_public_structures.public_structure_id', 'public_structures.id')
            ->join('communities', 'h2o_public_structures.community_id', 'communities.id')
            ->where('h2o_shared_public_structures.is_archived', 0)
            ->select(
                'h2o_shared_public_structures.id as id',
                DB::raw("'public' as shared_key"),
                DB::raw("'Shared H2O Public Structure' as shared_type"),
                'h2o_shared_public_structures.public_structure_name as shared_holder',
                'public_structures.english_name as main_holder',
                'communities.english_name as community_name'
            ));

        // Shared grid households
        $gridShared = $applyFilters(DB::table('grid_shared_users')
            ->join('households', 'grid_shared_users.household_id', 'households.id')
            ->join('communities', 'households.community_id', 'communities.id')
            ->where('grid_shared_users.is_archived', 0)
            ->select(
                'grid_shared_users.id as id',
                DB::raw("'grid' as shared_key"),
                DB::raw("'Shared Grid Holder' as shared_type"),
                'households.english_name as shared_holder',
                'grid_shared_users.grid_user_english_name as main_holder',
                'communities.english_name as community_name'
            ));

        $sources = ['h2o' => $h2oShared, 'public' => $publicShared, 'grid' => $gridShared];

        if ($request->filled('shared_type_filter') && isset($sources[$request->shared_type_filter])) {
            $union = $sources[$request->shared_type_filter];
        } else {
            $union = $h2oShared->unionAll($publicShared)->unionAll($gridShared);
        }

        $query = DB::query()->fromSub($union, 'shared_water_holders');

        return DataTables::of($query)
            ->filter(function ($query) use ($request) {
                $search = data_get($request->input('search'), 'value', $request->input('search'));

                if ($search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery->where('shared_holder', 'LIKE', "%{$search}%")
                            ->orWhere('main_holder', 'LIKE', "%{$search}%")
                            ->orWhere('community_name', 'LIKE', "%{$search}%")
                            ->orWhere('shared_type', 'LIKE', "%{$search}%");
                    });
                }
            })
            ->editColumn('shared_type', function ($row) {
                $classes = [
                    'h2o' => 'bg-label-info',
                    'public' => 'bg-label-warning',
                    'grid' => 'bg-label-primary',
                ];
                $class = $classes[$row->shared_key] ?? 'bg-label-secondary';

                return "<span class='badge {$class}'>{$row->shared_type}</span>";
            })
            ->addColumn('action', function ($row) {
                if (!in_array(Auth::guard('user')->user()->user_type_id, [1, 2, 5, 11])) {
                    return '';
                }

                return "<a type='button' class='deleteSharedWaterHolder' data-id='{$row->id}' data-type='{$row->shared_key}' title='Delete'><i class='fa-solid fa-trash text-danger'></i></a>";
            })
            ->rawColumns(['shared_type', 'action'])
            ->make(true);
    }



    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function editPage($id)
    {
        $allWaterHolder = AllWaterHolder::findOrFail($id);

        return response()->json($allWaterHolder);
    }

    /**
     * View Edit page.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $allWaterHolder = AllWaterHolder::findOrFail($id);
 
        $allWaterHolderDonors = AllWaterHolderDonor::where("all_water_holder_id", $id)
            ->where('is_archived', 0)->get();
   
        $h2oUser = H2oUser::where("is_archived", 0)->where("household_id", $allWaterHolder->household_id)->first();
        $gridUser = GridUser::where("is_archived", 0)->where('household_id', $allWaterHolder->household_id)->first();
        $h2oPublic = H2oPublicStructure::where("is_archived", 0)->where("public_structure_id", $allWaterHolder->public_structure_id)->first();
        $gridPublic = GridPublicStructure::where("is_archived", 0)->where('public_structure_id', $allWaterHolder->public_structure_id)->first();
        $networkUser = WaterNetworkUser::where("is_archived", 0)->where('household_id', $allWaterHolder->household_id)->first();
        $h2oSharedPublic = H2oSharedPublicStructure::where("is_archived", 0)->where("public_structure_id", $allWaterHolder->public_structure_id)->first();
        $h2oSharedUser = H2oSharedUser::where("is_archived", 0)->where("household_id", $allWaterHolder->household_id)->first();;
         
        $communities =  Community::where('is_archived', 0)
            ->orderBy('english_name', 'ASC')
            ->get();
        $h2oStatuses = H2oStatus::where('is_archived', 0)->get();
        $bsfStatuses = BsfStatus::where('is_archived', 0)->get();
        $households = Household::where('community_id', $allWaterHolder->community_id)
            ->orderBy('english_name', 'ASC')
            ->get();
        $donors = Donor::where('is_archived', 0)->get();
        $waterDonorsId = AllWaterHolderDonor::where("all_water_holder_id", $id)
            ->where("is_archived", 0)
            ->pluck('donor_id'); 

        $moreDonors = Donor::where('is_archived', 0)
            ->whereNotIn('id', $waterDonorsId) 
            ->get();

        $waterRequestSystems = WaterRequestSystem::where("is_archived", 0)
            ->where("household_id", $allWaterHolder->household_id)
            ->get();

          
        // if($waterRequestSystems) {

        //     foreach($waterRequestSystems as $waterRequestSystem) {

        //         if($waterRequestSystem->water_system_type_id == 1) {
                    
        //             if($h2oUser) {

        //                 $h2oUser->h2o_request_date = $waterRequestSystem->date;
        //                 $h2oUser->save();
        //             }
        //             if($h2oPublic) {

        //                 $h2oPublic->h2o_request_date = $waterRequestSystem->date;
        //                 $h2oPublic->save();
        //             }
        //         }
        //         else if($waterRequestSystem->water_system_type_id == 2) {
                    
        //             if($gridUser) {

        //                 $gridUser->request_date = $waterRequestSystem->date;
        //                 $gridUser->save();
        //             }
        //             if($gridPublic) {

        //                 $gridPublic->request_date = $waterRequestSystem->date;
        //                 $gridPublic->save();
        //             }
        //         }
        //     }
        // }

        return view('users.water.all.edit', compact('allWaterHolder', 'allWaterHolderDonors',
            'h2oPublic', 'gridPublic', 'households', 'h2oStatuses', 'communities', 'h2oUser',
            'networkUser', 'h2oSharedPublic', 'h2oSharedUser', 'gridUser', 'bsfStatuses', 
            'donors', 'moreDonors'));
    }

    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'community_id' => ['nullable', 'integer', 'exists:communities,id'],
            'notes' => ['nullable', 'string'],
            'donors' => ['nullable', 'array'],
            'donors.*' => ['integer', 'exists:donors,id'],
            'new_donors' => ['nullable', 'array'],
            'new_donors.*' => ['integer', 'exists:donors,id'],
        ]);

        // Returns a summary of which confirmed requests were completed / kept
        $completion = DB::transaction(function () use ($request, $id) {
            $waterHolder = AllWaterHolder::lockForUpdate()->findOrFail($id);

            if ($request->filled('community_id')) {
                $waterHolder->community_id = $request->integer('community_id');
            }

            if ($request->exists('notes')) {
                $waterHolder->notes = $request->input('notes');
            }

            $waterHolder->save();

            $holderColumn = $waterHolder->household_id
                ? 'household_id'
                : 'public_structure_id';
            $holderId = $waterHolder->{$holderColumn};

            abort_if(!$holderId, 422, 'The water holder is not linked to a household or public structure.');

            $confirmedRequests = WaterRequestSystem::where('is_archived', 0)
                ->where('water_holder_status_id', 2)
                ->where($holderColumn, $holderId)
                ->latest('id')
                ->lockForUpdate()
                ->get();

            $requestTypeNames = WaterSystemType::whereIn(
                'id',
                $confirmedRequests->pluck('water_system_type_id')->filter()
            )->pluck('type', 'id');

            $requestForSystem = static function (string $system) use (
                $confirmedRequests,
                $requestTypeNames
            ) {
                return $confirmedRequests->first(function ($waterRequest) use (
                    $system,
                    $requestTypeNames
                ) {
                    $typeId = (int) $waterRequest->water_system_type_id;
                    $typeName = strtolower((string) $requestTypeNames->get($typeId));

                    if ($system === 'h2o') {
                        return $typeId === 1 || str_contains($typeName, 'h2o');
                    }

                    if ($system === 'grid') {
                        return $typeId === 2 || str_contains($typeName, 'grid');
                    }

                    return str_contains($typeName, 'network');
                });
            };

            $h2oRequest = $requestForSystem('h2o');
            $gridRequest = $requestForSystem('grid');
            $networkRequest = $requestForSystem('network');

            $hasValue = static function (Request $request, string $field): bool {
                if (!$request->exists($field)) {
                    return false;
                }

                $value = $request->input($field);

                return $value !== null && $value !== '';
            };

            $sectionHasData = static function (
                Request $request,
                array $requestFields
            ) use ($hasValue): bool {
                foreach ($requestFields as $field) {
                    if ($hasValue($request, $field)) {
                        return true;
                    }
                }

                return false;
            };

            $fillSubmitted = static function (
                $model,
                Request $request,
                array $fieldMap
            ) use ($hasValue): void {
                foreach ($fieldMap as $modelField => $requestField) {
                    if ($hasValue($request, $requestField)) {
                        $model->{$modelField} = $request->input($requestField);
                    }
                }
            };

            $isMainHolder = strtolower((string) $waterHolder->is_main) !== 'no';
            $requestedSystemChanged = [
                'h2o' => false,
                'grid' => false,
                'network' => false,
            ];

            /*
             * H2O is saved only in h2o_users / h2o_public_structures.
             * An empty section never creates an H2O record.
             */
            $h2oModel = $waterHolder->household_id
                ? H2oUser::where('is_archived', 0)
                    ->where('household_id', $holderId)
                    ->lockForUpdate()
                    ->first()
                : H2oPublicStructure::where('is_archived', 0)
                    ->where('public_structure_id', $holderId)
                    ->lockForUpdate()
                    ->first();

            $h2oMap = [
                'number_of_h20' => 'number_of_h20',
                'h2o_status_id' => 'h2o_status_id',
                'number_of_bsf' => 'number_of_bsf',
                'bsf_status_id' => 'bsf_status_id',
                'installation_year' => 'installation_year',
                'h2o_installation_date' => 'h2o_installation_date',
                'is_delivery' => 'is_delivery_h2o',
                'is_paid' => 'is_paid_h2o',
                'is_complete' => 'is_complete_h2o',
            ];
            $h2oSubmitted = $sectionHasData($request, array_values($h2oMap));

            if ($h2oModel || ($isMainHolder && $h2oRequest && $h2oSubmitted)) {
                $h2oWasNew = !$h2oModel;

                if (!$h2oModel) {
                    $h2oModel = $waterHolder->household_id
                        ? new H2oUser()
                        : new H2oPublicStructure();

                    $h2oModel->{$holderColumn} = $holderId;
                    $h2oModel->community_id = $waterHolder->community_id;
                    $h2oModel->is_archived = 0;
                }

                $fillSubmitted($h2oModel, $request, $h2oMap);

                if ($h2oRequest) {
                    $h2oModel->h2o_request_date = $h2oRequest->date;
                }

                $h2oChanged = $h2oWasNew || $h2oModel->isDirty(array_keys($h2oMap));
                $h2oModel->save();

                if ($h2oRequest && $h2oChanged) {
                    $requestedSystemChanged['h2o'] = true;
                }
            }

            /*
             * Grid is saved only in grid_users / grid_public_structures.
             * Small and Large may coexist in the same Grid record.
             */
            $gridModel = $waterHolder->household_id
                ? GridUser::where('is_archived', 0)
                    ->where('household_id', $holderId)
                    ->lockForUpdate()
                    ->first()
                : GridPublicStructure::where('is_archived', 0)
                    ->where('public_structure_id', $holderId)
                    ->lockForUpdate()
                    ->first();

            $gridMap = [
                'grid_integration_large' => 'grid_integration_large',
                'large_date' => 'large_date',
                'grid_integration_small' => 'grid_integration_small',
                'small_date' => 'small_date',
                'is_delivery' => 'is_delivery_grid',
                'is_paid' => 'is_paid_grid',
                'is_complete' => 'is_complete_grid',
            ];
            $gridSubmitted = $sectionHasData($request, array_values($gridMap));

            if ($gridModel || ($isMainHolder && $gridRequest && $gridSubmitted)) {
                $gridWasNew = !$gridModel;

                if (!$gridModel) {
                    $gridModel = $waterHolder->household_id
                        ? new GridUser()
                        : new GridPublicStructure();

                    $gridModel->{$holderColumn} = $holderId;
                    $gridModel->community_id = $waterHolder->community_id;
                    $gridModel->is_archived = 0;
                }

                $fillSubmitted($gridModel, $request, $gridMap);

                if ($gridRequest) {
                    $gridModel->request_date = $gridRequest->date;
                }

                $gridChanged = $gridWasNew || $gridModel->isDirty(array_keys($gridMap));
                $gridModel->save();

                if ($gridRequest && $gridChanged) {
                    $requestedSystemChanged['grid'] = true;
                }
            }

            /*
             * Network is saved only in water_network_users.
             * It supports households and public structures.
             */
            $networkModel = WaterNetworkUser::where('is_archived', 0)
                ->where($holderColumn, $holderId)
                ->lockForUpdate()
                ->first();

            $networkMap = [
                'is_delivery' => 'is_delivery_network',
                'is_paid' => 'is_paid_network',
                'is_complete' => 'is_complete_network',
                'date' => 'network_date',
                'notes' => 'network_notes',
            ];
            $networkSubmitted = $sectionHasData(
                $request,
                array_values($networkMap)
            );

            if ($networkModel || ($isMainHolder && $networkRequest && $networkSubmitted)) {
                $networkWasNew = !$networkModel;

                if (!$networkModel) {
                    $networkModel = new WaterNetworkUser();
                    $networkModel->{$holderColumn} = $holderId;
                    $networkModel->community_id = $waterHolder->community_id;
                    $networkModel->is_archived = 0;
                }

                $fillSubmitted($networkModel, $request, $networkMap);
                $networkChanged = $networkWasNew
                    || $networkModel->isDirty(array_keys($networkMap));
                $networkModel->save();

                if ($networkRequest && $networkChanged) {
                    $requestedSystemChanged['network'] = true;
                }
            }

            /*
             * These flags describe real main-system records only.
             * Shared holders remain linked through their shared-user tables.
             */
            if ($isMainHolder) {
                $waterHolder->is_h2o = $h2oModel
                    && ((float) $h2oModel->number_of_h20 > 0
                        || (float) $h2oModel->number_of_bsf > 0);

                $waterHolder->is_small_grid = $gridModel
                    && (float) $gridModel->grid_integration_small > 0;

                $waterHolder->is_large_grid = $gridModel
                    && (float) $gridModel->grid_integration_large > 0;

                $waterHolder->is_network = (bool) $networkModel;
                $waterHolder->save();
            }

            /*
             * Saving the Edit page of a Confirmed holder moves its Confirmed
             * requests to Completed/Served - whether or not a field changed -
             * as long as the requested system has its details (otherwise the
             * holder would disappear from both Confirmed and Completed).
             */
            $systemHasDetails = [
                'h2o' => $h2oModel && (float) $h2oModel->number_of_h20 > 0,
                'grid' => $gridModel && ((float) $gridModel->grid_integration_small > 0
                    || (float) $gridModel->grid_integration_large > 0),
                'network' => (bool) $networkModel,
            ];
            $systemLabels = ['h2o' => 'H2O', 'grid' => 'Grid Integration', 'network' => 'Water Network'];

            $completedRequests = collect();
            $missingDetails = [];

            foreach (['h2o' => $h2oRequest, 'grid' => $gridRequest, 'network' => $networkRequest] as $system => $waterRequest) {
                if (!$waterRequest) continue;

                if ($systemHasDetails[$system]) {
                    $completedRequests->push($waterRequest);
                } else {
                    $missingDetails[] = $systemLabels[$system];
                }
            }

            // Other request types (e.g. Community Supply Tanks) have no system
            // section on this page, so they are completed on save.
            $matchedIds = collect([$h2oRequest, $gridRequest, $networkRequest])->filter()->pluck('id');
            $confirmedRequests
                ->reject(fn ($waterRequest) => $matchedIds->contains($waterRequest->id))
                ->each(fn ($waterRequest) => $completedRequests->push($waterRequest));

            foreach ($completedRequests as $waterRequest) {
                $waterRequest->water_holder_status_id = 5;
                $waterRequest->save();
            }

            if ($completedRequests->isNotEmpty()) {

                if ($waterHolder->household_id) {
                    Household::whereKey($waterHolder->household_id)
                        ->update(['water_system_status' => 'Served']);
                } elseif (
                    Schema::hasColumn(
                        'public_structures',
                        'water_system_status'
                    )
                ) {
                    PublicStructure::whereKey($waterHolder->public_structure_id)
                        ->update(['water_system_status' => 'Served']);
                }
            }

            $donorIds = collect($request->input('donors', []))
                ->merge($request->input('new_donors', []))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($donorIds) {
                $waterHolder->donors()->syncWithoutDetaching($donorIds);
            }

            return [
                'completed' => $completedRequests->count(),
                'missing' => $missingDetails,
            ];
        });

        $redirect = redirect('/all-water');

        if ($completion['completed'] > 0) {
            $redirect->with('message', 'User Updated Successfully! The holder was moved to Completed.');
        } else {
            $redirect->with('message', 'User Updated Successfully!');
        }

        if (!empty($completion['missing'])) {
            $redirect->with('warning', 'Still in Confirmed: please add the '
                .implode(' / ', $completion['missing'])
                .' system details (e.g. number of H2O units or grid integration) to move it to Completed.');
        }

        return $redirect;
    }

    /**
     * Display the selected water holder and all of their systems.
     */
    public function show($id)
    {
        $allWaterHolder = AllWaterHolder::findOrFail($id);
      
        $allWaterHolderDonors = DB::table('all_water_holder_donors')
            ->where('all_water_holder_donors.is_archived', 0)
            ->where('all_water_holder_donors.all_water_holder_id', $id)
            ->join('donors', 'all_water_holder_donors.donor_id', '=', 'donors.id')
            ->select('donors.donor_name', 'all_water_holder_donors.all_water_holder_id')
            ->get();

        $h2oUser = null;
        $h2oStatus = null;
        $bsfStatus = null;
        $h2oPublic = null;
        $public = null;
        $gridUser = null;
        $energyUser = null; 
        $energyPublic = null;
        $sharedH2oUsers = [];
        $sharedGridUsers = [];
        $sharedH2oPublics = [];
        $mainUser = null;
        $mainGridUser = null;
        $mainH2oPublic = null;
        $networkUser = null;

        if($allWaterHolder->household_id && $allWaterHolder->is_main == "Yes") {

            $h2oUser = H2oUser::where("is_archived", 0)->where('household_id', $allWaterHolder->household_id)->first();

            if($h2oUser) {
                $h2oStatus = H2oStatus::where('id', $h2oUser->h2o_status_id)->first();
                $bsfStatus = BsfStatus::where('id', $h2oUser->bsf_status_id)->first();
                $sharedH2oUsers = H2oSharedUser::where('h2o_user_id', $h2oUser->id)
                    ->where('is_archived', 0)->get();
            }

            $gridUser = GridUser::where("is_archived", 0)->where('household_id', $allWaterHolder->household_id)->first();
            if($gridUser) {
                $sharedGridUsers = GridSharedUser::where('grid_user_id', $gridUser->id)
                    ->where('is_archived', 0)->get();
            }

            $networkUser = WaterNetworkUser::where("is_archived", 0)->where('household_id', $allWaterHolder->household_id)->first();

            $energyUser = AllEnergyMeter::where("household_id", $allWaterHolder->household_id)->get();
        } 

        if($allWaterHolder->household_id && $allWaterHolder->is_main == "No") {
            
            $household = Household::where('id', $allWaterHolder->household_id)->first();
            $energyUser = AllEnergyMeter::where("household_id", $allWaterHolder->household_id)->get();
            $mainUser = H2oSharedUser::where("household_id", $allWaterHolder->household_id)->first();
            $mainGridUser = GridSharedUser::where("household_id", $allWaterHolder->household_id)->first();
        } 

        if($allWaterHolder->public_structure_id && $allWaterHolder->is_main == "Yes") {
 
            $h2oUser = H2oPublicStructure::where("is_archived", 0)->where('public_structure_id', 
                $allWaterHolder->public_structure_id)->first();
            $public = PublicStructure::where('id', $allWaterHolder->public_structure_id)->first();
            
            $gridUser = GridPublicStructure::where("is_archived", 0)->where('public_structure_id', 
                $allWaterHolder->public_structure_id)->first();

            if($h2oUser) {

                $h2oStatus = H2oStatus::where('id', $h2oUser->h2o_status_id)->first();
                $bsfStatus = BsfStatus::where('id', $h2oUser->bsf_status_id)->first();
                $sharedH2oPublics = H2oSharedPublicStructure::where('h2o_public_structure_id', $h2oUser->id)
                    ->where('is_archived', 0)->get();
            }

            $networkUser = WaterNetworkUser::where("is_archived", 0)->where('public_structure_id', 
                $allWaterHolder->public_structure_id)->first();

            $energyUser = AllEnergyMeter::where("public_structure_id", $allWaterHolder->public_structure_id)->get();
        }
 
        if($allWaterHolder->public_structure_id && $allWaterHolder->is_main == "No") {

            $h2oUser = null;
            $public = PublicStructure::where('id', $allWaterHolder->public_structure_id)->first();
            $energyUser = AllEnergyMeter::where("public_structure_id", $allWaterHolder->public_structure_id)->get();
            $mainH2oPublic = H2oSharedPublicStructure::where("public_structure_id", $allWaterHolder->public_structure_id)->first();
        }

        $community = Community::where('id', $allWaterHolder->community_id)->first();
        $household = Household::where('id', $allWaterHolder->household_id)->first();

        $waterIncident = DB::table('h2o_system_incidents')
            ->join('all_water_holders', 'h2o_system_incidents.all_water_holder_id', 
                '=', 'all_water_holders.id')
            ->join('incidents', 'h2o_system_incidents.incident_id', '=', 'incidents.id')
            ->leftJoin('h2o_incident_statuses', 'h2o_system_incidents.id', 
                'h2o_incident_statuses.h2o_system_incident_id')
            ->leftJoin('incident_statuses', 
                'h2o_incident_statuses.incident_status_id', 
                '=', 'incident_statuses.id')
            ->where('h2o_system_incidents.is_archived', 0)
            ->where('h2o_system_incidents.all_water_holder_id', $id)
            ->select('h2o_system_incidents.date as incident_date',
                'incidents.english_name as incident', 
                'incident_statuses.name as incident_status',
                'h2o_system_incidents.response_date')
            ->get(); 

        return view('users.water.show', compact('allWaterHolder', 'allWaterHolderDonors', 
            'h2oStatus', 'bsfStatus', 'community', 'household', 'public', 'mainUser',
            'networkUser', 'waterIncident', 'h2oUser', 'gridUser', 'sharedH2oPublics',
            'energyUser', 'energyPublic', 'sharedH2oUsers', 'sharedGridUsers', 'mainGridUser',
            'mainH2oPublic'));
    }

    /**
     * Chnage the delivery status
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function checkboxDelivered(Request $request)
    {
        $id = $request->id;
        $status = $request->status;
        $waterHolder = AllWaterHolder::findOrFail($id);

        $response = ['success' => 1, 'msg' => ''];

        // Default warning message
        $warningMsg = "";
        $household = Household::findOrFail($waterHolder->household_id);

        $warningMsg = 'The user<span style="color: orange;"> ' . $household->english_name . '</span> must has system details before proceeding!';

        $hasError = false; 

        if ($waterHolder) {
            // List of users to check
            $users = [
                'h2o' => H2oUser::where("household_id", $waterHolder->household_id)->first(),
                'grid' => GridUser::where("household_id", $waterHolder->household_id)->first(),
                'network' => WaterNetworkUser::where("household_id", $waterHolder->household_id)->first()
            ];

            foreach ($users as $userType => $user) {

                if (!$user) {

                    $hasError = true;
                    break; 
                } else {

                    if ($user->is_delivery == null) {

                        $hasError = true; 
                        break;
                    } 
                    // if ($user->is_delivery == "No") {

                    //     $user->is_delivery = $status;
                    //     $user->save();
                    //     $hasError = false;
                    //     break; 
                    // } 
                    else { 

                        $user->is_delivery = $status;
                        $user->save();
                        $hasError = false;
                        break; 
                    }
                }
            }

    
            if ($hasError) {
                $response['success'] = 0;
                $response['msg'] = $warningMsg;
            } else {
                $response['success'] = 1;
                $response['msg'] = 'Delivery status updated successfully.';
            }
        } else {
            // Handle case if waterHolder is not found
            $response['success'] = 0;
            $response['msg'] = 'Water holder not found.';
        }

        // Return response as JSON
        return response()->json($response);
    }


    /**
     * Chnage the delivery status
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function checkboxCompleted(Request $request)
    {
        $id = $request->id;
        $status = $request->status;
        $waterHolder = AllWaterHolder::findOrFail($id);

        $response = ['success' => 1, 'msg' => ''];

        $warningMsg = "";
        $household = Household::findOrFail($waterHolder->household_id);
        if ($household) {
            $warningMsg = 'The user<span style="color: orange;"> ' . $household->english_name . '</span> must deliver the system before proceeding!';
        }

        $hasError = false;

        if ($waterHolder) {

            $users = [
                'h2o' => H2oUser::where("household_id", $waterHolder->household_id)->first(),
                'grid' => GridUser::where("household_id", $waterHolder->household_id)->first(),
                'network' => WaterNetworkUser::where("household_id", $waterHolder->household_id)->first()
            ];

            foreach ($users as $userType => $user) {
                // Check if user exists and if the system is complete
                if ($user) {
                    if ($user->is_delivery == "Yes") {
                        $user->is_complete = $status;
                        $user->save();
                    } else {
                        $hasError = true;
                    }
                } else {
                    $hasError = true;
                }
            }

            // If there are any errors, set success to 0 and append the warning message
            if ($hasError) {
                $response['success'] = 0;
                $response['msg'] = $warningMsg;
            }
        } else {
            $response['success'] = 0;
            $response['msg'] = $warningMsg;
        }

        // Return response as JSON
        return response()->json($response);
    }


    /**
     * Chnage the delivery status
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function checkboxPaid(Request $request)
    {
        $id = $request->id;
        $status = $request->status;
        $waterHolder = AllWaterHolder::findOrFail($id);

        // Initialize response with default success
        $response = ['success' => 1, 'msg' => ''];

        // Default warning message
        $warningMsg = "";
        $household = Household::findOrFail($waterHolder->household_id);
        if ($household) {
            $warningMsg = 'You must complete the system installation for <span style="color: orange;">' . $household->english_name . '</span> before proceeding!';
        }

        // Flag to track if there are any errors
        $hasError = false;

        if ($waterHolder) {
            // List of user types to check
            $users = [
                'h2o' => H2oUser::where("household_id", $waterHolder->household_id)->first(),
                'grid' => GridUser::where("household_id", $waterHolder->household_id)->first(),
                'network' => WaterNetworkUser::where("household_id", $waterHolder->household_id)->first()
            ];

            foreach ($users as $userType => $user) {
                // Check if user exists and if the system is complete
                if ($user) {
                    if ($user->is_complete == "Yes") {
                        $user->is_paid = $status;
                        $user->save();
                    } else {
                        $hasError = true;
                    }
                } else {
                    $hasError = true;
                }
            }

            // If there are any errors, set success to 0 and append the warning message
            if ($hasError) {
                $response['success'] = 0;
                $response['msg'] = $warningMsg;
            }
        } else {
            $response['success'] = 0;
            $response['msg'] = $warningMsg;
        }

        // Return the response as JSON
        return response()->json($response);
    }


    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteWaterDonor(Request $request)
    {
        $id = $request->id;
        $mainWaterDonor = AllWaterHolderDonor::findOrFail($id);
        $mainWaterHolder = AllWaterHolder::findOrFail($mainWaterDonor->all_water_holder_id);

        $h2oMainUser = H2oUser::where("household_id", $mainWaterHolder->household_id)->first();
        
        if($mainWaterDonor) {

            $mainWaterDonor->delete();

            if($h2oMainUser) {

                $sharedWaterUsers = H2oSharedUser::where('h2o_user_id', $h2oMainUser->id)
                    ->where('is_archived', 0)->get();
    
                if($sharedWaterUsers) {
    
                    foreach($sharedWaterUsers as $sharedWaterUser) {
    
                        $allWaterHolder = AllWaterHolder::where('household_id', $sharedWaterUser->household_id)->first();
                        $sharedDonor = AllWaterHolderDonor::where("all_water_holder_id", $allWaterHolder->id)
                            ->where('donor_id', $mainWaterDonor->donor_id)
                            ->first();
                        if($sharedDonor) {
                            $sharedDonor->delete();
                        }
                    }
                }
            }

            $response['success'] = 1;
            $response['msg'] = 'Water Donor Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }
}
