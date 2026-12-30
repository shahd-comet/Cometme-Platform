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
use App\Services\EnergyActivityContext;
use App\Services\EnergyStatusPlanner;
use App\Models\AllMissingMeter; 
use App\Models\AllEnergyPurchaseMeter; 
use App\Models\AllEnergyMeterHistoryCase; 
use App\Models\AllEnergyMeterDonor;
use App\Models\AllEnergyMeterNewDonor;
use App\Models\AllEnergyVendingMeter;
use App\Models\AllEnergyMeterPhase;
use App\Models\ElectricityCollectionBox;
use App\Models\ElectricityPhase;
use App\Models\User;
use App\Models\Community;
use App\Models\CommunityDonor;
use App\Models\CompoundHousehold;
use App\Models\CommunityVendor; 
use App\Models\CommunityService;
use App\Models\Donor;
use App\Models\DisplacedHousehold;
use App\Models\DisplacedHouseholdStatus;
use App\Models\EnergyDonor;
use App\Models\EnergySystem;
use App\Models\EnergySystemType;
use App\Models\EnergyRequestSystem;
use App\Models\EnergyUser;
use App\Models\EnergyHolder;
use App\Models\EnergyPublicStructure;
use App\Models\EnergyPublicStructureDonor;
use App\Models\Household;
use App\Models\HouseholdMeter;
use App\Models\InstallationType;
use App\Models\MeterCase;
use App\Models\ServiceType;
use App\Models\PublicStructure;
use App\Models\PublicStructureCategory;
use App\Models\Region;
use App\Models\VendorUserName;
use App\Models\EnergySystemCycle;
use App\Models\RefrigeratorHolder;
use App\Models\CometMeter;
use App\Models\EnergySystemStatus;
use App\Models\RefrigeratorModel;

use App\Models\CameraCommunityDonor; 

use App\Exports\EnergyHolder\AllEnergyExport;
use App\Exports\EnergyHolder\CometMetresExport;
use App\Exports\EnergyHolder\RefrigeratorExport;
use App\Exports\EnergyHolder\ReactivatedEnergyExport;
use App\Exports\PurchaseEnergyExport;
use App\Exports\Purchase\PurchaseEnergyExport1;
use App\Imports\PurchaseEnergyImport;
use App\Imports\PurchaseEnergyImport1;
Use App\Http\Controllers\ConfirmedHousehold;
use App\Helpers\SequenceHelper;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Services\SharedMeterService;
use App\Services\CommunityStatusSync;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Image;
use DataTables;
use Excel;

class AllEnergyController extends Controller
{

    public function getOtherValues()
    {
        return EnergyActivityContext::run('automatic', function () {

            $energySystems = EnergySystem::where('is_archived', 0)
                ->whereNotNull('energy_system_status_id')
                ->pluck('energy_system_status_id', 'id')->all();

            $meters = AllEnergyMeter::where('is_archived', 0)->get();
            $links = HouseholdMeter::where('is_archived', 0)->get();
            $plan = EnergyStatusPlanner::build(
                $meters->map(function ($meter) { return $meter->getAttributes(); })->all(),
                $energySystems,
                $links->map(function ($link) { return $link->getAttributes(); })->all()
            );

            // Persist only the final effective status, once per changed meter.
            foreach ($meters as $meter) {
                $meter->energy_system_status_id = $plan[$meter->id];
                if ($meter->isDirty('energy_system_status_id')) {
                    $meter->save();
                }
            }

            // $allEnergyDonors = AllEnergyMeterDonor::all();

            // foreach($allEnergyDonors as $allEnergyDonor) {

            //     $allEnergyMeter = AllEnergyMeter::findOrFail($allEnergyDonor->all_energy_meter_id);

            //     if($allEnergyMeter) {

            //         $dupliatedDonors = AllEnergyMeterDonor::where("all_energy_meter_id", $allEnergyMeter->id)
            //             ->where("community_id", $allEnergyMeter->community_id)
            //             ->get();

            //         $uniqueDonors = [];

            //         foreach ($dupliatedDonors as $dupliatedDonor) {
                    
            //             if (in_array($dupliatedDonor->donor_id, $uniqueDonors)) {

            //                 $dupliatedDonor->delete();
            //             } else {

            //                 $uniqueDonors[] = $dupliatedDonor->donor_id;
            //             }
            //         }
            //         // $wrongEnergyDonors = AllEnergyMeterDonor::where("all_energy_meter_id", $allEnergyMeter->id)
            //         //     ->where("community_id", "!=", $allEnergyMeter->community_id)
            //         //     ->get();
            //         // foreach($wrongEnergyDonors as $wrongEnergyDonor) {

            //         //     $wrongEnergyDonor->delete();
            //         // }
            //     }
            // }

            // $allEnergyMeters = AllEnergyMeter::where('is_archived', 0)
            //     ->whereNotNull('household_id')
            //     ->where('community_id', 187) // 179
            //     ->get();

            // foreach($allEnergyMeters as $allEnergyMeter) {

            //     $allEnergyMeter->energy_system_cycle_id = 1;
            //     $allEnergyMeter->save();

            //     $household = Household::where('id', $allEnergyMeter->household_id)->first();

            //     if($household) {

            //         $household->energy_system_cycle_id = 1;
            //         $household->save();
            //     }
            // }

          //  /* Comparasion between platform and vending software
            // $allEnergyMeters = AllEnergyMeter::where("is_archived", 0)->get();
            // $allVendingMeters = AllEnergyVendingMeter::get();

            // foreach($allEnergyMeters as $allEnergyMeter) {

            //     foreach($allVendingMeters as $allVendingMeter)  {

                
            //         if($allEnergyMeter->meter_number == $allVendingMeter->meter_number) {

            //             // $allVendingMeter->community_id = $allEnergyMeter->community_id;

            //             if($allEnergyMeter->household_id) {

            //                 $allVendingMeter->household_id = $allEnergyMeter->household_id;
            //             }
            //             if($allEnergyMeter->public_structure_id) {

            //                 $allVendingMeter->public_structure_id = $allEnergyMeter->public_structure_id;
            //             }

            //             $allVendingMeter->save();

            //             // $allEnergyMeter->last_purchase_date = $allVendingMeter->last_purchase_date;
            //             // $allEnergyMeter->meter_case_id = $allVendingMeter->meter_case_id;
            //             // $allEnergyMeter->meter_notes = $allVendingMeter->notes;
            //             // $allEnergyMeter->save();

            //         }
            //     }
            // }
           // End comparasion*/

            // $allMeters = AllEnergyMeter::get();
            // $allDuplicatedMeters = DB::table('all_energy_meters')
            //     ->select('meter_number', DB::raw('COUNT(*) as `count`'))
            //     ->groupBy('meter_number', )
            //     ->havingRaw('COUNT(*) > 1')
            //     ->get();

            // die($allDuplicatedMeters);

            // $allUsers = AllEnergyMeter::where("installation_type_id", 2)->get();
        

            // foreach($allUsers as $allUser) {

            //     $sharedUser = HouseholdMeter::where('household_id', $allUser->household_id)->first();
            
            //     if($sharedUser) {

            //         $sharedEnergy = AllEnergyMeter::where("household_id", $sharedUser)->first();
            //         $sharedEnergy->installation_type_id = 2;
            //         $sharedEnergy->save();
            //     }
            // }


            // $subUsers = AllEnergyMeter::where("is_main", "No")->get();
        
            // foreach($subUsers as $subUser) {

            //     $mainUser = HouseholdMeter::where('household_id', $subUser->household_id)->first();
            
            //     $energyUser = AllEnergyMeter::where('id', $mainUser->energy_user_id)->first();
            
            //     $subUser->installation_type_id = $energyUser->installation_type_id;
            //     $subUser->save();
            // }

            // $energyUsers = AllEnergyMeter::where("energy_system_type_id", 2)->get();

            // foreach($energyUsers as $energyUser) {

            //     $energyUser->ground_connected = "No";
            //     $energyUser->save();
            // }

            // $energyUsers = AllEnergyMeter::where("energy_system_type_id", 1)
            //     ->orWhere("energy_system_type_id", 3)
            //     ->orWhere("energy_system_type_id", 4)
            //     ->get();

            // foreach($energyUsers as $energyUser) {

            //     $energyUser->ground_connected = "Yes";
            //     $energyUser->save();
            // }

            // add the donors for users if it's exist in community-donors 
            $missingUserEnergDonors = DB::table('all_energy_meters')
                ->join('communities', 'all_energy_meters.community_id', 'communities.id')
                ->join('energy_systems', 'all_energy_meters.energy_system_id', 'energy_systems.id')
                ->leftJoin('energy_system_types', 'all_energy_meters.energy_system_type_id', 
                    'energy_system_types.id')
                ->leftJoin('all_energy_meter_donors', 'all_energy_meters.id', 
                    'all_energy_meter_donors.all_energy_meter_id')
                ->join('households', 'households.id', 'all_energy_meters.household_id')
                ->join('household_statuses', 'households.household_status_id', 'household_statuses.id')
                ->whereNull('all_energy_meter_donors.all_energy_meter_id')
                ->where('all_energy_meters.energy_system_id', '!=', 100)
                ->select(
                    'communities.english_name as community', 'all_energy_meters.meter_number',
                    'households.english_name as household_name', 'household_statuses.status',
                    'energy_systems.name as energy_name', 'energy_system_types.name as type',
                    'households.id as id', 'all_energy_meters.id as all_energy_meter_id',
                    'communities.id as community_id'
                    )
                ->get();

            if(count($missingUserEnergDonors) > 0) {

                foreach($missingUserEnergDonors as $missingUserEnergDonor) {

                    $compoundHousehold = CompoundHousehold::where('household_id', $missingUserEnergDonor->id)->first();
                    if($compoundHousehold) {

                        $compoundDonors = CommunityDonor::where('compound_id', $compoundHousehold->compound_id)
                            ->where('service_id', 1)
                            ->get();

                        if($compoundDonors) {

                            foreach($compoundDonors as $compoundDonor) {
                                
                                $newAllEnergyCompoundMeterDonor = new AllEnergyMeterDonor();
                                $newAllEnergyCompoundMeterDonor->compound_id = $compoundDonor->compound_id;
                                $newAllEnergyCompoundMeterDonor->all_energy_meter_id = $missingUserEnergDonor->all_energy_meter_id;
                                $newAllEnergyCompoundMeterDonor->donor_id = $compoundDonor->donor_id;
                                $newAllEnergyCompoundMeterDonor->save();
                            }
                        }
                    }
                    $communityDonors = CommunityDonor::where('community_id', $missingUserEnergDonor->community_id)
                        ->where('service_id', 1)
                        ->get();

                    if($communityDonors) {

                        foreach($communityDonors as $communityDonor) {
                                
                            $newAllEnergyCommunityMeterDonor = new AllEnergyMeterDonor();
                            $newAllEnergyCommunityMeterDonor->community_id = $communityDonor->community_id;
                            $newAllEnergyCommunityMeterDonor->all_energy_meter_id = $missingUserEnergDonor->all_energy_meter_id;
                            $newAllEnergyCommunityMeterDonor->donor_id = $communityDonor->donor_id;
                            $newAllEnergyCommunityMeterDonor->save();
                        }
                    } 
                }
            }
            });
    }

    // This method for generating the action buttons
    private function generateActionButtons($row)
    {
        $viewButton = "<a type='button' class='viewEnergyUser' data-id='".$row->id."' data-bs-toggle='modal' data-bs-target='#viewEnergyUserModal' ><i class='fa-solid fa-eye text-info'></i></a>";
        $updateButton = "<a type='button' class='updateAllEnergyUser' data-id='".$row->id."' ><i class='fa-solid fa-pen-to-square text-success'></i></a>";
        $deleteButton = "<a type='button' class='deleteAllEnergyUser' data-id='".$row->id."'><i class='fa-solid fa-trash text-danger'></i></a>";
        
        if(Auth::guard('user')->user()->user_type_id == 1 || 
            Auth::guard('user')->user()->user_type_id == 2 ||
            Auth::guard('user')->user()->user_type_id == 3 ||
            Auth::guard('user')->user()->user_type_id == 4 ||
            Auth::guard('user')->user()->user_type_id == 7 ||
            Auth::guard('user')->user()->user_type_id == 12 ||
            Auth::guard('user')->user()->role_id == 21||
                
                Auth::guard('user')->user()->user_role_type_id == 8) 
        {
                
            return $viewButton." ". $updateButton." ".$deleteButton;
        } else return $viewButton;
    }

    /**
     * Getting the total for different agents
     *
     * @return \Illuminate\Http\Response
     */
    public function getCounts()
    {
        $allEnergyCount = DB::table('all_energy_meters')
            ->leftJoin('households', function ($join) {
                $join->on('all_energy_meters.household_id', 'households.id')
                    ->where('households.is_archived', 0);
            })
            ->leftJoin('public_structures', function ($join) {
                $join->on('all_energy_meters.public_structure_id', 'public_structures.id')
                    ->where('public_structures.is_archived', 0);
            })
            ->where("all_energy_meters.is_archived", 0)
            ->where(function ($q) {
                $q->whereNotNull('all_energy_meters.meter_number')
                    ->orWhere('all_energy_meters.meter_number', 0);
                })
            ->distinct('all_energy_meters.id')
            ->count();

        $sharedCount = HouseholdMeter::where("is_archived", 0)->count();
        $deactivatedCount = DB::table('deactivated_energy_holders')
            ->where('deactivated_energy_holders.is_archived', 0)
            ->count();
        $refrigeratorCount = DB::table('refrigerator_holders')
            ->join('communities', 'refrigerator_holders.community_id', 'communities.id')
            ->leftJoin('households', 'refrigerator_holders.household_id', 'households.id')
            ->leftJoin('public_structures', 'refrigerator_holders.public_structure_id', 
                'public_structures.id')
            ->leftJoin('all_energy_meters as energy_users', 'energy_users.household_id', 'households.id')
            ->leftJoin('all_energy_meters as energy_publics', 'energy_publics.public_structure_id', 'public_structures.id')
            ->where('refrigerator_holders.is_archived', 0)
            ->count();
        $cometCount = DB::table('all_energy_meters')
            ->join('public_structures', 'all_energy_meters.public_structure_id', 'public_structures.id')
            ->where('all_energy_meters.is_archived', 0)
            ->where('public_structures.comet_meter', 1)
            ->count();

        return response()->json([
            'allEnergyCount' => $allEnergyCount,
            'sharedCount'       => $sharedCount,
            'deactivatedCount'      => $deactivatedCount,
            'refrigeratorCount'   => $refrigeratorCount,
            'cometCount' => $cometCount
        ]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // $this->getOtherValues(); 

        $communityFilter = $request->input('community_filter');
        $typeFilter = $request->input('type_filter');
        $dateFilter = $request->input('date_filter');
        $yearFilter = $request->input('year_filter');
        $meterFilter = $request->input('meter_filter');
        $regionFilter = $request->input('region_filter');
        $energyTypeFilter = $request->input('system_type_filter'); 
        $cycleFilter = $request->input('cycle_filter');

        if (Auth::guard('user')->user() != null) {
 
            if ($request->ajax()) {

                $mainData = DB::table('all_energy_meters')
                    ->join(
                        'communities',
                        'all_energy_meters.community_id',
                        '=',
                        'communities.id'
                    )
                    ->leftJoin('households', function ($join) {
                        $join->on(
                            'all_energy_meters.household_id',
                            '=',
                            'households.id'
                        )->where('households.is_archived', 0);
                    })
                    ->leftJoin('public_structures', function ($join) {
                        $join->on(
                            'all_energy_meters.public_structure_id',
                            '=',
                            'public_structures.id'
                        )->where('public_structures.is_archived', 0);
                    })
                    ->join(
                        'energy_systems',
                        'all_energy_meters.energy_system_id',
                        '=',
                        'energy_systems.id'
                    )
                    ->join(
                        'energy_system_types',
                        'all_energy_meters.energy_system_type_id',
                        '=',
                        'energy_system_types.id'
                    )
                    ->join(
                        'meter_cases',
                        'all_energy_meters.meter_case_id',
                        '=',
                        'meter_cases.id'
                    )
                    ->where('all_energy_meters.is_archived', 0)
                    ->where(function ($q) {
                        $q->whereNotNull('all_energy_meters.meter_number')
                            ->orWhere('all_energy_meters.meter_number', 0);
                    })
                    ->select(
                        'all_energy_meters.id as id', DB::raw('NULL as shared_id'),
                        'all_energy_meters.meter_number',
                        'all_energy_meters.meter_active',
                        'all_energy_meters.created_at',
                        'all_energy_meters.updated_at',
                        'communities.english_name as community_name',
                        DB::raw('
                            IFNULL(
                                households.english_name,
                                public_structures.english_name
                            ) as holder
                        '),
                        DB::raw('
                            IFNULL(
                                households.english_name,
                                public_structures.english_name
                            ) as main_holder
                        '),
                        'energy_systems.name as energy_name',
                        'energy_system_types.name as energy_type_name',
                        'meter_cases.meter_case_name_english',
                        DB::raw("'Main' as main_shared"),
                        DB::raw("'action' as action")
                    );

                $sharedData = DB::table('all_energy_meters')
                    ->join(
                        'household_meters',
                        'household_meters.energy_user_id',
                        '=',
                        'all_energy_meters.id'
                    )
                    ->join(
                        'communities',
                        'all_energy_meters.community_id',
                        '=',
                        'communities.id'
                    )
                    ->leftJoin('households as main_households', function ($join) {
                        $join->on(
                            'all_energy_meters.household_id',
                            '=',
                            'main_households.id'
                        )->where('main_households.is_archived', 0);
                    })
                    ->leftJoin('public_structures as main_publics', function ($join) {
                        $join->on(
                            'all_energy_meters.public_structure_id',
                            '=',
                            'main_publics.id'
                        )->where('main_publics.is_archived', 0);
                    })
                    ->leftJoin('households as shared_households', function ($join) {
                        $join->on(
                            'shared_households.id',
                            '=',
                            'household_meters.household_id'
                        )->where('shared_households.is_archived', 0);
                    })
                    ->leftJoin('public_structures as shared_publics', function ($join) {
                        $join->on(
                            'shared_publics.id',
                            '=',
                            'household_meters.public_structure_id'
                        )->where('shared_publics.is_archived', 0);
                    })
                    ->join(
                        'energy_systems',
                        'all_energy_meters.energy_system_id',
                        '=',
                        'energy_systems.id'
                    )
                    ->join(
                        'energy_system_types',
                        'all_energy_meters.energy_system_type_id',
                        '=',
                        'energy_system_types.id'
                    )
                    ->join(
                        'meter_cases',
                        'all_energy_meters.meter_case_id',
                        '=',
                        'meter_cases.id'
                    )
                    ->where('all_energy_meters.is_archived', 0)
                    ->where('household_meters.is_archived', 0)

                    ->where(function ($q) {
                        $q->whereNotNull('all_energy_meters.meter_number')
                            ->orWhere('all_energy_meters.meter_number', 0);
                    })
                    ->where(function ($q) {
                        $q->whereNotNull('shared_households.id')
                            ->orWhereNotNull('shared_publics.id');
                    })
                    ->select(
                        'all_energy_meters.id as id', 'household_meters.id as shared_id',
                        'all_energy_meters.meter_number',
                        'all_energy_meters.meter_active',
                        'all_energy_meters.created_at',
                        'all_energy_meters.updated_at',
                        'communities.english_name as community_name',
                        DB::raw('
                            IFNULL(
                                shared_households.english_name,
                                shared_publics.english_name
                            ) as holder
                        '),
                        DB::raw('
                            IFNULL(
                                main_households.english_name,
                                main_publics.english_name
                            ) as main_holder
                        '),
                        'energy_systems.name as energy_name',
                        'energy_system_types.name as energy_type_name',
                        'meter_cases.meter_case_name_english',
                        DB::raw("'Shared' as main_shared"),
                        DB::raw("'action' as action")
                    );

                // Region
                if ($regionFilter) {

                    $mainData->where('communities.region_id', $regionFilter);
                    $sharedData->where('communities.region_id', $regionFilter);
                }

                // Community
                if ($communityFilter) {

                    $mainData->where('communities.id', $communityFilter);
                    $sharedData->where('communities.id', $communityFilter);
                }


                // Installation type
                if ($typeFilter) {

                    $mainData->where('all_energy_meters.installation_type_id', $typeFilter);
                    $sharedData->where('all_energy_meters.installation_type_id', $typeFilter);
                }

                // Energy type
                if ($energyTypeFilter) {

                    $mainData->where('energy_system_types.id', $energyTypeFilter);
                    $sharedData->where('energy_system_types.id', $energyTypeFilter);
                }

                // Meter case
                if ($meterFilter) {

                    $mainData->where('meter_cases.id', $meterFilter);
                    $sharedData->where('meter_cases.id', $meterFilter);
                }

                // Cycle
                if ($cycleFilter) {

                    $mainData->where('all_energy_meters.energy_system_cycle_id', $cycleFilter);
                    $sharedData->where('all_energy_meters.energy_system_cycle_id', $cycleFilter);
                }

                // Year
                if ($yearFilter) {

                    $mainData->where('all_energy_meters.installation_date', $yearFilter);
                    $sharedData->where('all_energy_meters.installation_date', $yearFilter);
                }

                // Date from
                if ($dateFilter) {

                    $mainData->where('all_energy_meters.installation_date', '>=', $dateFilter);
                    $sharedData->where('all_energy_meters.installation_date', '>=', $dateFilter);
                }

                $totalMainData = clone $mainData;
                $totalSharedData = clone $sharedData;

                $totalUnion = $totalMainData->unionAll($totalSharedData);

                $recordsTotal = DB::query()
                    ->fromSub(
                        $totalUnion,
                        'meter_rows'
                    )
                    ->count();

                $search = trim(
                    $request->input('search.value', '')
                );

                if ($search !== '') {

                    if (strtolower($search) === 'shared') {

                        $mainData->whereRaw('1 = 0');
                    }

                    elseif (strtolower($search) === 'main') {

                        $sharedData->whereRaw('1 = 0');
                    }

                    else {

                        $mainData->where(function ($q) use ($search) {

                            $q->where(
                                'communities.english_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'households.english_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'households.arabic_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'public_structures.english_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'public_structures.arabic_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'energy_systems.name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'energy_system_types.name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'meter_cases.meter_case_name_english',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'all_energy_meters.meter_number',
                                'LIKE',
                                "%{$search}%"
                            );
                        });


                        $sharedData->where(function ($q) use ($search) {

                            $q->where(
                                'communities.english_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            // Shared holder
                            ->orWhere(
                                'shared_households.english_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'shared_households.arabic_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'shared_publics.english_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'shared_publics.arabic_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            // Main holder
                            ->orWhere(
                                'main_households.english_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'main_households.arabic_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'main_publics.english_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'main_publics.arabic_name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'energy_systems.name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'energy_system_types.name',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'meter_cases.meter_case_name_english',
                                'LIKE',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'all_energy_meters.meter_number',
                                'LIKE',
                                "%{$search}%"
                            );
                        });
                    }
                }

                $filteredMainData = clone $mainData;
                $filteredSharedData = clone $sharedData;

                $filteredUnion = $filteredMainData->unionAll(
                    $filteredSharedData
                );

                $filteredData = DB::query()
                    ->fromSub(
                        $filteredUnion,
                        'meter_rows'
                    );


                $filteredRecords = (clone $filteredData)->count();

                $data = $filteredData

                    ->select(
                        'id',
                        'shared_id',
                        'meter_number',
                        'meter_active',
                        'created_at',
                        'updated_at',
                        'community_name',
                        'holder',
                        'main_holder',
                        'energy_name',
                        'energy_type_name',
                        'meter_case_name_english',
                        'main_shared'
                    )
                    ->orderByDesc('created_at')
                    ->orderByRaw("
                        CASE
                            WHEN main_shared = 'Main' THEN 0
                            ELSE 1
                        END
                    ")

                    ->skip($request->start)
                    ->take($request->length)

                    ->get();


                foreach ($data as $row) {

                    if ($row->main_shared === 'Main') {

                        $row->action = $this->generateActionButtons($row);

                    } else {

                        $row->action = '
                            <button
                                type="button"
                                class="btn btn-sm btn-info viewHouseholdMeterUser"
                                data-bs-toggle="modal" data-bs-target="#energySharedUserModal"
                                data-id="' . $row->shared_id . '"
                                title="View shared holder details"
                            >
                                <i class="fas fa-eye"></i>
                                View
                            </button>
                        ';
                    }
                }

                return response()->json([
                    'draw'            => intval($request->draw),
                    'recordsTotal'    => $recordsTotal,
                    'recordsFiltered' => $filteredRecords,
                    'data'            => $data
                ]);
            }
    
            $data = DB::table('all_energy_meters')
                ->join('meter_cases', 'all_energy_meters.meter_case_id', '=', 'meter_cases.id')
                ->where('meter_cases.meter_case_name_english', '!=', "Used")
                ->where('household_id', '!=', 0)
                ->where('all_energy_meters.is_archived', 0)
                ->select(
                    DB::raw('meter_cases.meter_case_name_english as name'),
                    DB::raw('count(*) as number')
                )
                ->groupBy('meter_cases.meter_case_name_english')
                ->get();
    
              
            $array[] = ['Meter Case', 'Total'];
            
            foreach($data as $key => $value) {
    
                $array[++$key] = [$value->name, $value->number];
            }
    
            $communities = Community::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $regions = Region::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $meterCases = MeterCase::where('is_archived', 0)->get();
            $energySystemTypes = EnergySystemType::where('is_archived', 0)->get();
            $energySystems = EnergySystem::where('is_archived', 0)->get();
            $installationTypes = InstallationType::where('is_archived', 0)->get();
            $cycleYears = EnergySystemCycle::all();
 
            $totalMeters = AllEnergyMeter::where("is_archived", 0)
                ->where('meter_number', '!=', 0)
                ->count();

            $totalHouseholdMeters = DB::table('all_energy_meters')
                ->join('households', 'all_energy_meters.household_id', 'households.id')
                ->where('all_energy_meters.is_archived', 0)
                ->where('meter_number', '!=', 0)
                ->count();

            $totalHouseholdPublicMeters = DB::table('all_energy_meters')
                ->join('public_structures', 'all_energy_meters.public_structure_id', 'public_structures.id')
                ->where('all_energy_meters.is_archived', 0)
                ->where('public_structures.comet_meter', 0)
                ->where('meter_number', '!=', 0)
                ->count();

            $refrigeratorModels = RefrigeratorModel::all();

            return view('users.energy.index', compact('communities', 'energySystemTypes', 
                'meterCases', 'installationTypes', 'regions', 'totalMeters', 'totalHouseholdMeters',
                'totalHouseholdPublicMeters', 'cycleYears', 'energySystems', 'refrigeratorModels'))
                ->with('energy_users', json_encode($array)
            );
        } else {

            return view('errors.not-found');
        }
    }

    /**
     * Get a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getEnergyUserData(int $id)
    {
        $energy = AllEnergyMeter::find($id);
        $meterCase = MeterCase::where("id", $energy->meter_case_id)->first();
        $response = array();

        if(!empty($energy)) {

            $response['meter_number'] = $energy->meter_number;
            $response['daily_limit'] = $energy->daily_limit;
            $response['installation_date'] = $energy->installation_date;
            $response['notes'] = $energy->notes;
            $response['meter_active'] = $energy->meter_active;
            $response['meter_case_id'] = $meterCase->meter_case_name_english;
            $response['id'] = $energy->id;

            $response['success'] = 1;
        } else {

            $response['success'] = 0;
        }

        return response()->json($response);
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
        $energyUser = AllEnergyMeter::findOrFail($id);
        
        $energyDonors = AllEnergyMeterDonor::where("all_energy_meter_id", $id)
            ->where("is_archived", 0)
            ->get();
        $energyNewDonors = AllEnergyMeterNewDonor::where("all_energy_meter_id", $id)
            ->where("is_archived", 0)
            ->get();

        $community_id = Community::findOrFail($energyUser->community_id);
        $communities = Community::where('is_archived', 0)
            ->orderBy('english_name', 'ASC')
            ->get();
        $communityVendors = DB::table('community_vendors')
            //->where('community_id', $community_id->id)
            ->where('community_vendors.is_archived', 0)
            ->join('vendor_user_names', 'community_vendors.vendor_username_id', 
                '=', 'vendor_user_names.id')
            ->select('vendor_user_names.name', 'community_vendors.id as id',
                'vendor_user_names.id as vendor_username_id')
            ->groupBy('vendor_user_names.id')
            ->get();
        
        $energySystems = EnergySystem::where('is_archived', 0)->get();

        // ---- displaced / shared information --------------------------------------------------
        $shared = app(SharedMeterService::class);
        $household = null;
        $displacedHousehold = null;
        $displacedCount = 0;
        $mainMeter = null;

        if ($energyUser->household_id) {
            $household = Household::findOrFail($energyUser->household_id);

            // The current record: matches the meter's community, the latest displacement wins.
            $displacedHousehold = $shared->currentDisplaced($energyUser->household_id, $energyUser->community_id);
            $displacedCount = DisplacedHousehold::where('household_id', $energyUser->household_id)
                ->where('is_archived', 0)->count();
            $mainMeter = $shared->mainMeterFor($energyUser->household_id);
        }
        $meterCases = MeterCase::where('is_archived', 0)->get();
        $vendor = VendorUserName::where('id', $energyUser->vendor_username_id)->first();
        $donors = Donor::where('is_archived', 0)->get();

        $energyDonorsId = AllEnergyMeterDonor::where("all_energy_meter_id", $id)
            ->where("is_archived", 0)
            ->pluck('donor_id'); 

        $moreDonors = Donor::where('is_archived', 0)
            ->whereNotIn('id', $energyDonorsId) 
            ->get();

        $energyNewDonorsId = AllEnergyMeterNewDonor::where("all_energy_meter_id", $id)
            ->where("is_archived", 0)
            ->pluck('donor_id'); 

        $moreNewDonors = Donor::where('is_archived', 0)
            ->whereNotIn('id', $energyNewDonorsId) 
            ->get();

        $installationTypes = InstallationType::where('is_archived', 0)->get();
        $energyCycles = EnergySystemCycle::get();

        $energySystemTypes = EnergySystemType::where('is_archived', 0)->get();

        $electricityCollectionBoxes = ElectricityCollectionBox::where('is_archived', 0)->get();
        $electricityPhases = ElectricityPhase::where('is_archived', 0)->get();
        $allEnergyMeterPhase = AllEnergyMeterPhase::where('is_archived', 0)
            ->where('all_energy_meter_id', $id)
            ->first();

        $sharedHouseholdIds = HouseholdMeter::where('energy_user_id', $id)
            ->where('is_archived', 0)
            ->pluck('household_id')
            ->toArray();

        $sharedHouseholdMap = [];
        if (count($sharedHouseholdIds) > 0) {
            $sharedHouseholdMap = Household::whereIn('id', $sharedHouseholdIds)
                ->pluck('english_name', 'id')
                ->toArray();
        }
            
        $energyStatuses = EnergySystemStatus::where('is_archived', 0)
            ->orderBy('name', 'ASC')
            ->get();

        return view('users.energy.not_active.edit_energy', compact('household', 'displacedHousehold', 'communities',
            'meterCases', 'energyUser', 'communityVendors', 'vendor', 'energySystems', 'electricityPhases',
            'energyDonors', 'donors', 'installationTypes', 'energyCycles', 'electricityCollectionBoxes',
            'allEnergyMeterPhase', 'moreDonors', 'energySystemTypes', 'sharedHouseholdIds', 'sharedHouseholdMap',
            'energyNewDonors', 'moreNewDonors', 'energyStatuses', 'mainMeter', 'displacedCount'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function updateEnergyDonorData(Request $request) 
    {
        $energyDonors = DB::table('energy_donors')
            ->join('communities', 'energy_donors.community_id', 'communities.id')
            ->join('households', 'energy_donors.household_id', 'households.id')
            ->join('donors', 'energy_donors.donor_id', 'donors.id')
            ->where('energy_donors.household_id', $energyUser->household_id)
            ->select('energy_donors.id as id', 'communities.english_name as community_name',
                'households.english_name as household_name',
                'donors.donor_name as donor_name', 'energy_donors.household_id',
                'donors.id as donor_id', 'energy_donors.community_id')
            ->get();
        
        // if($request->donor_id) {
        //     foreach($request->donor_id as $donorId) {
        //         $donorUser = EnergyDonor::findOrFail($energyDonor->id);
        //         $donorUser->donor_id = $donorId;
        //         $donorUser->save();
        //     }
        // }

        if($request->donors) {
            foreach($request->donors as $donorId) {
                EnergyDonor::create([
                    'donor_id' => $donorId,
                    'community_id' => $energyUser->community_id,
                    'household_id' => $energyUser->household_id,
                ]);
            }
        }

        return response()->json(['success'=> 'Energy User updated successfully!']);
    }

    /**
     * Get a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getEnergyUserDonors(int $id)
    {
        $energyDonors = AllEnergyMeterDonor::where("all_energy_meter_id", $id)->get();

        return response()->json($energyDonors);
    }

    /** 
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function editDonor($id)
    {
        $energyDonors = AllEnergyMeterDonor::where("all_energy_meter_id", $id);

        return view('users.energy.not_active.donor_edit', compact('energyDonors'));
    }
 
    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        // Unique meter number, but not for empty / placeholder 0 values.
        $meterRules = ['nullable', 'string', 'max:11'];
        if ($request->filled('meter_number') && (string) $request->meter_number !== '0') {
            $meterRules[] = Rule::unique('all_energy_meters', 'meter_number')->ignore($id)->where('is_archived', 0);
        }

        $request->validate([
            'reconnection_date' => ['nullable', 'date'],
            'community_id'      => ['nullable', 'exists:communities,id'],
            'meter_number'      => $meterRules,
        ]);

        $shared = app(SharedMeterService::class);

        // Communities whose Active / Displaced status can change with this save.
        $communityIds = [];

        DB::transaction(function () use ($request, $id, $shared, &$communityIds) {

            $energyUser = AllEnergyMeter::findOrFail($id);

            $oldMeterCase = $energyUser->meter_case_id;
            $before = [
                'meter_number'     => $energyUser->meter_number,
                'energy_system_id' => $energyUser->energy_system_id,
                'community_id'     => $energyUser->community_id,
            ];

            // The meter's community before the save, and the communities of the households on this meter.
            $communityIds[] = $energyUser->community_id;
            $communityIds[] = $request->community_id;
            if ($energyUser->household_id) {
                $communityIds[] = Household::where('id', $energyUser->household_id)->value('community_id');
            }
            $linkedIds = HouseholdMeter::where('energy_user_id', $energyUser->id)->where('is_archived', 0)
                ->whereNotNull('household_id')->pluck('household_id');
            $communityIds = array_merge($communityIds, Household::whereIn('id', $linkedIds)->pluck('community_id')->all());

            // ---- cycle year and system status ----------------------------------------------
            if ($request->energy_system_cycle_id) {
                $energyUser->energy_system_cycle_id = $request->energy_system_cycle_id;

                if ($energyUser->household_id) {
                    Household::where('id', $energyUser->household_id)
                        ->update(['energy_system_cycle_id' => $request->energy_system_cycle_id]);
                }
            }
            if ($request->energy_system_status_id) {
                $energyUser->energy_system_status_id = $request->energy_system_status_id;
            }

            // ---- 1. the displaced record that is current for this household ------------------
            // Matched by community (new community, or old community when the family has not moved)
            // and the latest displacement wins, so a second displacement beats the first.
            $mainOfRow = $shared->mainMeterFor($energyUser->household_id);
            $displaced = $shared->currentDisplaced($energyUser->household_id, $energyUser->community_id);

            // A shared household never has its own reconnection date: it follows the main user.
            if ($mainOfRow) {
                $request->request->remove('reconnection_date');
            }

            // ---- meter number (shared rows keep a fake number built from it) ------------------
            if ($request->has('meter_number') && $request->meter_number !== $energyUser->meter_number) {
                $energyUser->meter_number = $request->meter_number;

                if (filled($request->meter_number)) {
                    $shared->renumberSharedFakeMeters($energyUser);
                }
            }

            // ---- plain fields ------------------------------------------------------------------
            $energyUser->daily_limit       = $request->daily_limit;
            $energyUser->notes             = $request->notes;
            $energyUser->installation_date = $request->installation_date;

            if ($request->installation_type_id)   $energyUser->installation_type_id = $request->installation_type_id;
            if ($request->ground_connected)       $energyUser->ground_connected = $request->ground_connected;
            if ($request->meter_active)           $energyUser->meter_active = $request->meter_active;
            if ($request->vendor_username_id)     $energyUser->vendor_username_id = $request->vendor_username_id;
            if ($request->energy_system_id)       $energyUser->energy_system_id = $request->energy_system_id;
            if ($request->energy_system_type_id)  $energyUser->energy_system_type_id = $request->energy_system_type_id;
            if ($request->community_id)           $energyUser->community_id = $request->community_id;

            // reconnection date lives on all_energy_meters too (when the column exists)
            if ($request->filled('reconnection_date') && Schema::hasColumn('all_energy_meters', 'reconnection_date')) {
                $energyUser->reconnection_date = $request->reconnection_date;
            }

            // ---- meter case + history ----------------------------------------------------------
            $caseChanged = $request->filled('meter_case_id') && (int) $request->meter_case_id !== (int) $oldMeterCase;

            if ($request->meter_case_id) {
                $energyUser->meter_case_id = $request->meter_case_id;
            }
            if ($caseChanged) {
                $history = new AllEnergyMeterHistoryCase();
                $history->old_meter_case_id = $oldMeterCase;
                $history->new_meter_case_id = $request->meter_case_id;
                $history->all_energy_meter  = $id;
                if ($request->last_update_date) $history->last_update_date = $request->last_update_date;
                $history->save();
            }
            if ($request->last_update_date) {
                $history = new AllEnergyMeterHistoryCase();
                $history->old_meter_case_id = $oldMeterCase;
                $history->new_meter_case_id = $oldMeterCase;
                $history->all_energy_meter  = $id;
                $history->last_update_date  = $request->last_update_date;
                $history->save();
            }

            // A real meter case (1-14) means the household is served. Only when the case CHANGED.
            if ($caseChanged && in_array((int) $request->meter_case_id, range(1, 14), true) && $energyUser->household_id) {
                Household::where('id', $energyUser->household_id)->update([
                    'household_status_id'  => 4,
                    'energy_service'       => 'Yes',
                    'energy_system_status' => 'Served',
                    'energy_meter'         => 'Yes',
                ]);
            }

            $energyUser->save();

            // ---- 2. the same values on the displaced record -------------------------------------
            if ($displaced) {
                $this->syncDisplaced($displaced, $energyUser, $request, $before);
            }
            $shared->syncDisplaced($energyUser, null, $displaced); // displaced households sharing this meter

            // ---- 3. shared households (household_meters) ------------------------------------------
            foreach ((array) $request->input('remove_shared_fbs', []) as $removeId) {
                if ($removeId) {
                    $shared->detachHousehold($energyUser, (int) $removeId);
                }
            }
            foreach ((array) $request->input('shared_users_fbs', []) as $sharedHouseholdId) {
                if ($sharedHouseholdId) {
                    $shared->attachHousehold($energyUser, (int) $sharedHouseholdId, true);
                }
            }

            // ---- active meter / case 1: every household on this meter is served ------------------
            if ($energyUser->meter_active == 'Yes' || $energyUser->meter_case_id == 1) {
                $sharedIds = HouseholdMeter::where('energy_user_id', $energyUser->id)
                    ->where('is_archived', 0)->whereNotNull('household_id')->pluck('household_id');

                Household::whereIn('id', $sharedIds)->update([
                    'household_status_id'  => 4,
                    'energy_system_status' => 'Served',
                ]);
            }

            // ---- donors ----------------------------------------------------------------------------
            $this->addDonors($energyUser, array_merge((array) $request->donors, (array) $request->new_donors), AllEnergyMeterDonor::class);
            $this->addDonors($energyUser, array_merge((array) $request->ndonors, (array) $request->new_ndonors), AllEnergyMeterNewDonor::class);

            // ---- CI & PH ---------------------------------------------------------------------------
            if ($request->electricity_collection_box_id || $request->electricity_phase_id) {
                AllEnergyMeterPhase::updateOrCreate(
                    ['all_energy_meter_id' => $id],
                    [
                        'electricity_collection_box_id' => $request->electricity_collection_box_id,
                        'electricity_phase_id'          => $request->electricity_phase_id,
                    ]
                );
            }
        });

        // Served households (meter case changed) can make a displaced community Active again.
        app(CommunityStatusSync::class)->syncMany($communityIds);

        return redirect('/all-meter')->with('message', 'Energy Holder Updated Successfully!');
    }

    /**
     * Stores what changed on the meter in the displaced record of the same household.
     * A value is written when it changed in this save, or when the displaced record has none yet.
     */
    private function syncDisplaced(DisplacedHousehold $displaced, AllEnergyMeter $meter, Request $request, array $before): void 
    {
        $hasNumber = filled($meter->meter_number)
            && (string) $meter->meter_number !== '0';

        // Update the main household's meter number only.
        if (
            $hasNumber &&
            (
                $meter->meter_number != $before['meter_number'] ||
                empty($displaced->new_meter_number)
            )
        ) {
            $displaced->new_meter_number = $meter->meter_number;
        }

        // Update energy system.
        if (
            $meter->energy_system_id &&
            (
                $meter->energy_system_id != $before['energy_system_id'] ||
                empty($displaced->new_energy_system_id)
            )
        ) {
            $displaced->new_energy_system_id = $meter->energy_system_id;
        }

        // Update the community when it changes.
        if ((int) $meter->community_id !== (int) $before['community_id']) {
            $community = Community::find($meter->community_id);

            if ($community) {
                $displaced->new_community_id = $community->id;
                $displaced->sub_region_id = $community->sub_region_id;
            }
        }

        // A reconnection date reconnects this specific displaced record.
        if ($request->filled('reconnection_date')) {
            $displaced->reconnection_date = $request->reconnection_date;
            $displaced->displaced_household_status_id = 4;
            $displaced->system_retrieved = 'Yes';
        }

        $displaced->save();
    }


    /** Adds donors to the main meter and to every meter that shares it, without duplicates. */
    private function addDonors(AllEnergyMeter $energyUser, array $donorIds, string $model): void
    {
        $donorIds = array_values(array_unique(array_filter($donorIds)));
        if (!$donorIds) {
            return;
        }

        $meterIds = HouseholdMeter::where('energy_user_id', $energyUser->id)
            ->where('is_archived', 0)
            ->get()
            ->toBase()
            ->map(fn ($hm) => $hm->household_id
                ? AllEnergyMeter::where('household_id', $hm->household_id)->value('id')
                : AllEnergyMeter::where('public_structure_id', $hm->public_structure_id)->value('id'))
            ->filter()
            ->push($energyUser->id)
            ->unique();

        foreach ($meterIds as $meterId) {
            foreach ($donorIds as $donorId) {
                $model::firstOrCreate(
                    ['donor_id' => $donorId, 'all_energy_meter_id' => $meterId],
                    ['community_id' => $energyUser->community_id]
                );
            }
        }
    } 

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteEnergyUser(Request $request)
    {
        $id = $request->id;

        $user = AllEnergyMeter::find($id);
        $sharedMeters = HouseholdMeter::where("energy_user_id", $id)->get();

        if($sharedMeters) {
            foreach($sharedMeters as $sharedMeter) {
                $sharedMeter->is_archived = 1;
                $sharedMeter->save();
            }
        }

        if($user) {

            $user->is_archived = 1;
            $user->save();

            $response['success'] = 1;
            $response['msg'] = 'Energy Holder Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Check the meter number 
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function checkMeterNumber(Request $request)
    {
        //die($request);
        // Validate the input
        $request->validate([

            'meter_number' => 'required|digits:11|unique:all_energy_meters,meter_number',
        ], [

            'meter_number.digits' => 'The meter number must be exactly 11 digits.',
            'meter_number.unique' => 'This meter number already exists in the database.',
        ]);

        // Return a JSON response with success message
        return response()->json([
            'success' => true,
            'message' => 'Meter number updated successfully.'
        ]);
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteEnergyDonor(Request $request)
    {
        $id = $request->id;
        $mainEnergyDonor = AllEnergyMeterDonor::findOrFail($id);

        $user = AllEnergyMeterDonor::find($id);
        $sharedMeters = HouseholdMeter::where("energy_user_id", $user->all_energy_meter_id)->get();
        
        if($user) {

            $user->delete(); 

            if($sharedMeters) {
                foreach($sharedMeters as $sharedMeter) {

                    $sharedEnergyMeter = AllEnergyMeter::where("household_id", $sharedMeter->household_id)->first();
                    $sharedDonor = AllEnergyMeterDonor::where("all_energy_meter_id", $sharedEnergyMeter->id)
                        ->where('donor_id', $mainEnergyDonor->donor_id)
                        ->first();
        
                    $sharedDonor->delete();
                }
            }
            
            $response['success'] = 1;
            $response['msg'] = 'Energy Donor Deleted successfully'; 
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
    public function deleteEnergyNewDonor(Request $request)
    {
        $id = $request->id;
        $mainEnergyDonor = AllEnergyMeterNewDonor::findOrFail($id);

        $user = AllEnergyMeterNewDonor::find($id);
        $sharedMeters = HouseholdMeter::where("energy_user_id", $user->all_energy_meter_id)->get();
        
        if($user) {

            $user->delete(); 

            if($sharedMeters) {
                foreach($sharedMeters as $sharedMeter) {

                    $sharedEnergyMeter = AllEnergyMeter::where("household_id", $sharedMeter->household_id)->first();
                    $sharedDonor = AllEnergyMeterNewDonor::where("all_energy_meter_id", $sharedEnergyMeter->id)
                        ->where('donor_id', $mainEnergyDonor->donor_id)
                        ->first();
        
                    $sharedDonor->delete();
                }
            }
            
            $response['success'] = 1;
            $response['msg'] = 'Energy Donor Deleted successfully'; 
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
            'file_type' => 'required|in:all,comet,refrigerator,deactivated'
        ]);

        if($request->file_type == "all") return Excel::download(new AllEnergyExport($request), 'All Energy Meters.xlsx');
        else if($request->file_type == "comet") return Excel::download(new CometMetresExport($request), 'Comet Meters.xlsx');
        else if($request->file_type == "refrigerator") return Excel::download(new RefrigeratorExport($request), 'Refrigerator Holders.xlsx');
        else if($request->file_type == "deactivated") return Excel::download(new ReactivatedEnergyExport($request), 'Reactivated Holders.xlsx');
    } 
    
    
    public function exportConfirmedHousehold(Request $request) 
    {
                
        return Excel::download(new ConfirmedHousehold($request), 'MISC Confirmed.xlsx');
    }

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function import(Request $request) 
    {
        // $allEnergyMeters = AllEnergyMeter::where("is_archived", 0)
        //     ->where("meter_number", "!=", 0)
        //     ->get();

        $allPurchaseMeters = AllEnergyPurchaseMeter::get();

        // // First, get all the IDs from the AllEnergyPurchaseMeter
        // $usedMeterIds = AllEnergyPurchaseMeter::pluck('all_energy_meter_id');

        // // Now get all energy meters that are not in the usedMeterIds
        // $unusedEnergyMeters = AllEnergyMeter::where("is_archived", 0)
        //     ->where("meter_number", "!=", 0)
        //     ->whereNotIn('id', $usedMeterIds)
        //     ->select("meter_number", "id", "community_id")
        //     ->get();

        // foreach($allPurchaseMeters as $allPurchaseMeter) {

        //     if($allPurchaseMeter->purchase_date2 ==  $allPurchaseMeter->purchase_date3 ) {

        //         $allPurchaseMeter->purchase_date3 = NULL;
        //         $allPurchaseMeter->days3 = NULL;
        //         $allPurchaseMeter->payment3 = NULL;
        //         $allPurchaseMeter->save();
        //     }
        // }

        
       // die($unusedEnergyMeters);

        // try {
        //     if (DB::transactionLevel() > 0) {
        //         DB::commit();
        //     }
            
        //     AllEnergyVendingMeter::truncate();
    
        // } catch (\Exception $e) {
            
        //     DB::rollBack();
        // }

        try {
 
            //Excel::import(new PurchaseEnergyImport1(1), $request->file('first_file'));

            //return Excel::download(new PurchaseEnergyExport($request), 'Purchase Report.xlsx');

            return Excel::download(new PurchaseEnergyExport1($request), 'Purchase Report.xlsx');

            return back()->with('success', 'Purchase Report Exported successfully!');
        } catch (\Exception $e) {
           
            return back()->with('error', 'Error occurred during import: ' . $e->getMessage());
        }
    }
}