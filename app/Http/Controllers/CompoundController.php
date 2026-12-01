<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Compound;
use App\Models\GridCommunityCompound;
use App\Models\User;
use App\Models\Community;
use App\Models\CommunityDonor;
use App\Models\CommunityStatus;
use App\Models\CompoundHousehold;
use App\Models\CommunityProduct;
use App\Models\CommunityWaterSource;
use App\Models\H2oUser;
use App\Models\GridUser;
use App\Models\InternetUser;
use App\Models\NearbyTown;
use App\Models\NearbySettlement;
use App\Models\Donor;
use App\Models\EnergySystem;
use App\Models\EnergySystemType;
use App\Models\EnergySystemCycle;
use App\Models\Household;
use App\Models\Settlement;
use App\Models\ServiceType;
use App\Models\PublicStructure;
use App\Models\PublicStructureCategory;
use App\Models\ProductType;
use App\Models\Region; 
use App\Models\Town; 
use App\Models\SchoolCommunity;
use App\Models\SubRegion;
use App\Models\WaterSource;
use App\Exports\CompoundHouseholdExport; 
use Carbon\Carbon;
use Auth;
use DB;
use DataTables;
use Route;

class CompoundController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {	
        if (Auth::guard('user')->user() != null) {

            $communityFilter = $request->input('community_filter');
            $regionFilter = $request->input('region_filter');
            $subRegionFilter = $request->input('sub_region_filter');

            if ($request->ajax()) {

                $data = DB::table('compounds')
                    ->join('communities', 'compounds.community_id', 'communities.id')
                    ->join('regions', 'communities.region_id', 'regions.id')
                    ->join('sub_regions', 'communities.sub_region_id', 'sub_regions.id')
                    ->where('compounds.is_archived', 0);
    

                if ($regionFilter) $data->where('communities.region_id', $regionFilter);

                if ($subRegionFilter) $data->where('sub_regions.id', $subRegionFilter);

                if ($communityFilter) $data->where('communities.id', $communityFilter);

                $data->select(
                    'compounds.english_name as english_name',
                    'communities.english_name as community_english_name', 
                    'compounds.id as id', 'compounds.created_at as created_at', 
                    'compounds.updated_at as updated_at',
                    'communities.number_of_people as number_of_people',
                    'communities.number_of_household as number_of_household',
                    'regions.english_name as name',
                    'regions.arabic_name as aname')
                ->latest(); 

                return Datatables::of($data)
                    ->addIndexColumn()
                    ->addColumn('action', function($row) {

                        $empty = "";
                        $detailsButton = "<a type='button' class='detailsCompoundButton' data-id='".$row->id."'><i class='fa-solid fa-eye text-primary'></i></a>";
                        $updateButton = "<a type='button' class='updateCompoundButton' data-id='".$row->id."' ><i class='fa-solid fa-pen-to-square text-success'></i></a>";
                        $deleteButton = "<a type='button' class='deleteCompound' data-id='".$row->id."'><i class='fa-solid fa-trash text-danger'></i></a>";
    
                        if(Auth::guard('user')->user()->user_type_id == 1 || 
                            Auth::guard('user')->user()->user_type_id == 2 || 
                            Auth::guard('user')->user()->user_type_id == 3||
                
                Auth::guard('user')->user()->user_role_type_id == 8 ) 
                        {
                                
                            return  $detailsButton." ". $updateButton." ".$deleteButton;
                        } else return $empty; 
       
                    })
                    ->filter(function ($instance) use ($request) {
                        if (!empty($request->get('search'))) {
                                $instance->where(function($w) use($request) {
                                $search = $request->get('search');
                                $w->orWhere('communities.english_name', 'LIKE', "%$search%")
                                ->orWhere('communities.arabic_name', 'LIKE', "%$search%")
                                ->orWhere('regions.english_name', 'LIKE', "%$search%")
                                ->orWhere('regions.arabic_name', 'LIKE', "%$search%")
                                ->orWhere('compounds.english_name', 'LIKE', "%$search%")
                                ->orWhere('compounds.arabic_name', 'LIKE', "%$search%");
                            });
                        }
                    })
                    ->rawColumns(['action'])
                    ->make(true);
            }
            
            $communities = Community::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $regions = Region::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $subregions = SubRegion::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $compounds = Compound::where('is_archived', 0)->get();
            $households =  Household::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $energySystemTypes = EnergySystemType::where('is_archived', 0)
                ->orderBy('name', 'ASC')
                ->get();
 
            return view('admin.community.compound.index', compact('communities', 'regions', 
                'compounds', 'households', 'energySystemTypes', 'subregions'));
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
        if($request->addMoreInputFieldsCompoundName) {
            foreach($request->addMoreInputFieldsCompoundName as $compoundName) {
                if($compoundName["subject"] != NULL) {

                    $compound = new Compound();
                    $compound->english_name = $compoundName["subject"];
                    $compound->community_id = $request->community_id;
                    $compound->save();

                    $gridCompound = new GridCommunityCompound();
                    $gridCompound->compound_id = $compound->id;
                    $gridCompound->save();
                }
            }
        }

        return redirect()->back()->with('message', 'New Compound Added Successfully!');
    }

    /**
     * Show the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $compound = Compound::findOrFail($id);
        $community = Community::where('id', $compound->community_id)->first();
        $region = Region::where('id', $community->region_id)->first();
        $subRegion = SubRegion::where('id', $community->sub_region_id)->first();
        $status = CommunityStatus::where('id', $compound->community_status_id)->first();
        $publicStructures = PublicStructure::where('compound_id', $compound->id)
            ->where('comet_meter', 0)
            ->get();

        $nearbySettlements = DB::table('nearby_settlements')
            ->where('nearby_settlements.is_archived', 0)
            ->join('compounds', 'nearby_settlements.compound_id', 'compounds.id')
            ->join('settlements', 'nearby_settlements.settlement_id', 'settlements.id')
            ->where('compound_id', $compound->id)
            ->select('settlements.english_name')
            ->get(); 

        $nearbyTowns = DB::table('nearby_towns')
            ->where('nearby_towns.is_archived', 0)
            ->join('compounds', 'nearby_towns.compound_id', 'compounds.id')
            ->join('towns', 'nearby_towns.town_id', 'towns.id')
            ->where('compound_id', $compound->id)
            ->select('towns.english_name')
            ->get();

        $communityWaterSources = DB::table('community_water_sources')
            ->where('community_water_sources.is_archived', 0)
            ->join('compounds', 'community_water_sources.compound_id', 'compounds.id')
            ->join('water_sources', 'community_water_sources.water_source_id', 'water_sources.id')
            ->where('compound_id', $compound->id)
            ->select('water_sources.name')
            ->get();

        $totalMeters = DB::table('compound_households')
            ->join('all_energy_meters', 'all_energy_meters.household_id', 'compound_households.household_id')
            ->where('compound_households.compound_id', $compound->id)
            ->where('all_energy_meters.is_archived', 0)
            ->where('compound_households.is_archived', 0)
            ->groupBy('compound_households.compound_id')
            ->count();

        $energyDonors = DB::table('community_donors')
            ->join('donors', 'community_donors.donor_id', 'donors.id')
            ->join('service_types', 'community_donors.service_id', 'service_types.id')
            ->where('community_donors.is_archived', 0)
            ->where('community_donors.service_id', 1)
            ->where('community_donors.compound_id', $id)
            ->select('donors.donor_name')
            ->get();


        $waterDonors = DB::table('community_donors')
            ->join('donors', 'community_donors.donor_id', 'donors.id')
            ->join('service_types', 'community_donors.service_id', 'service_types.id')
            ->where('community_donors.is_archived', 0)
            ->where('community_donors.service_id', 2)
            ->where('community_donors.compound_id', $id)
            ->select('donors.donor_name')
            ->get();

        $internetDonors = DB::table('community_donors')
            ->join('donors', 'community_donors.donor_id', 'donors.id')
            ->join('service_types', 'community_donors.service_id', 'service_types.id')
            ->where('community_donors.is_archived', 0)
            ->where('community_donors.service_id', 3)
            ->where('community_donors.compound_id', $id)
            ->select('donors.donor_name')
            ->get();

        $totalWaterHolders = H2oUser::where('is_archived', 0)
            ->whereIn('household_id', function ($query) use ($id) {
                $query->select('household_id')
                    ->from('compound_households')
                    ->where('compound_id', $id);
            })
            ->count(); 

        $gridLarge = GridUser::where('is_archived', 0)
            ->where('grid_integration_large', '!=', 0)
            ->whereIn('household_id', function ($query) use ($id) {
                $query->select('household_id')
                    ->from('compound_households')
                    ->where('compound_id', $id);
            })
            ->selectRaw('SUM(grid_integration_large) AS sum')
            ->count();
        
        $gridSmall = GridUser::where('is_archived', 0)
            ->where('grid_integration_small', '!=', 0)
            ->whereIn('household_id', function ($query) use ($id) {
                $query->select('household_id')
                    ->from('compound_households')
                    ->where('compound_id', $id);
            })
            ->selectRaw('SUM(grid_integration_small) AS sum')
            ->count();

        $internetHolders = InternetUser::where('is_archived', 0)
            ->whereIn('household_id', function ($query) use ($id) {
                $query->select('household_id')
                    ->from('compound_households')
                    ->where('compound_id', $id);
            })
            ->count(); 

        $communityProductTypes = DB::table('community_products')
            ->join('compounds', 'community_products.compound_id', 'compounds.id')
            ->join('product_types', 'community_products.product_type_id', 'product_types.id')
            ->where('compound_id', $id)
            ->select('product_types.name')
            ->get();

        $totalSchoolStudents = DB::table('households')
            ->join('compound_households', 'compound_households.household_id', 'households.id')
            ->where('households.is_archived', 0)
            ->where('compound_households.is_archived', 0)
            ->where('compound_households.compound_id', $id)
            ->sum('households.school_students'); 

        $totalUnivesrityStudents = DB::table('households')
            ->join('compound_households', 'compound_households.household_id', 'households.id')
            ->where('households.is_archived', 0)
            ->where('compound_households.is_archived', 0)
            ->where('compound_households.compound_id', $id)
            ->sum('households.university_students'); 

        $totalAdults = DB::table('households')
            ->join('compound_households', 'compound_households.household_id', 'households.id')
            ->where('households.is_archived', 0)
            ->where('compound_households.is_archived', 0)
            ->where('compound_households.compound_id', $id)
            ->sum('households.number_of_adults');  

        $totalChildren = DB::table('households')
            ->join('compound_households', 'compound_households.household_id', 'households.id')
            ->where('households.is_archived', 0)
            ->where('compound_households.is_archived', 0)
            ->where('compound_households.compound_id', $id)
            ->sum('households.number_of_children'); 

        $schools = null;
        $neighboringCommunitySchool1 = null;
        $neighboringCommunitySchool2 = null;
        $neighboringTownSchool = null;


        $schoolCommunity = PublicStructure::where("compound_id", $id)
            ->where('public_structure_category_id1', 1)
            ->orWhere('public_structure_category_id2', 1)
            ->orWhere('public_structure_category_id3', 1)
            ->first();

        if($schoolCommunity) $schools = SchoolPublicStructure::where("public_structure_id", $schoolCommunity->id)->first();
        $neighboringCommunitySchools = SchoolCommunity::where("compound_id", $id)
            ->whereNull("town_id")
            ->get();

       
        if($neighboringCommunitySchools->count() == 1) {

            $neighboringCommunitySchool1 = $neighboringCommunitySchools->first();
            $neighboringCommunitySchool2 = null;
        } else if($neighboringCommunitySchools->count() > 1) {

            $neighboringCommunitySchool1 = $neighboringCommunitySchools->first();
            $neighboringCommunitySchool2 = $neighboringCommunitySchools->get(1);
        } else {

            $neighboringCommunitySchool1 = null;
            $neighboringCommunitySchool2 = null;
        } 

        $neighboringTownSchool = SchoolCommunity::where("compound_id", $id)
            ->where("town_id", "!=", NULL)
            ->first();


        return view('admin.community.compound.show', compact('compound', 'energyDonors', 'waterDonors',
            'internetDonors', 'nearbySettlements', 'totalMeters', 'communityWaterSources',
            'totalWaterHolders', 'gridLarge', 'gridSmall', 'internetHolders', 
            'publicStructures', 'nearbyTowns',
            'communityProductTypes', 'totalSchoolStudents', 'totalUnivesrityStudents', 'totalAdults',
            'totalChildren', 'schools', 'neighboringCommunitySchool1', 'neighboringCommunitySchool2', 
            'neighboringTownSchool', 'schoolCommunity'));
    }


    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function editPage($id)
    {
        $compound = Compound::findOrFail($id);

        return response()->json($compound);
    } 

    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id) 
    {
        $compound = Compound::findOrFail($id); 
        $communityStatuses = CommunityStatus::where('is_archived', 0)->get();
        $communities = Community::where('is_archived', 0)->get();
        $products = ProductType::where('is_archived', 0)->get();
        $compoundWaterSources = CommunityWaterSource::where('compound_id', $id)
            ->where('is_archived', 0)
            ->get();
        $compoundNearbyTowns = NearbyTown::where('compound_id', $id)
            ->where('is_archived', 0)
            ->get();
        $compoundNearbySettlements = NearbySettlement::where('compound_id', $id)
            ->where('is_archived', 0)
            ->get();
        $compoundProductTypes = CommunityProduct::where('compound_id', $id)
            ->get();
        $energySystemTypes = EnergySystemType::where('is_archived', 0)->get();
        $energyCycles = EnergySystemCycle::get();
        $waterSources = WaterSource::where('is_archived', 0)->get();
        $towns = Town::where('is_archived', 0)
            ->orderBy('english_name', 'ASC')
            ->get();
        $settlements = Settlement::where('is_archived', 0)
            ->orderBy('english_name', 'ASC')
            ->get();
        $schoolCommunity = PublicStructure::where("compound_id", $id)
            ->where('public_structure_category_id1', 1)
            ->orWhere('public_structure_category_id2', 1)
            ->orWhere('public_structure_category_id3', 1)
            ->first();

        $schools = null;
        $neighboringCommunitySchool1 = null;
        $neighboringCommunitySchool2 = null;
        $neighboringTownSchool = null;

        $schoolCommunities = PublicStructure::where("is_archived", 0)
            ->where("compound_id", '!=', $id)
            ->where('public_structure_category_id1', 1)
            ->orWhere('public_structure_category_id2', 1)
            ->orWhere('public_structure_category_id3', 1)
            ->get();

        if($schoolCommunity) $schools = SchoolPublicStructure::where("public_structure_id", $schoolCommunity->id)->first();

        $neighboringCommunitySchools = SchoolCommunity::where("compound_id", $id)
            ->whereNull("town_id")
            ->get();

        if($neighboringCommunitySchools->count() == 1) {

            $neighboringCommunitySchool1 = $neighboringCommunitySchools->first();
            $neighboringCommunitySchool2 = null;
        } else if($neighboringCommunitySchools->count() > 1) {

            $neighboringCommunitySchool1 = $neighboringCommunitySchools->first();
            $neighboringCommunitySchool2 = $neighboringCommunitySchools->get(1);
        } else {

            $neighboringCommunitySchool1 = null;
            $neighboringCommunitySchool2 = null;
        }


        $neighboringTownSchool = SchoolCommunity::where("compound_id", $id)
            ->where("town_id", "!=", NULL)
            ->first();


        return view('admin.community.compound.edit', compact('compound', 'products', 'communities',
            'communityStatuses', 'energySystemTypes', 'energyCycles', 'waterSources',
            'compoundWaterSources', 'compoundNearbyTowns', 'towns', 'settlements', 'schoolCommunities',
            'compoundNearbySettlements', 'compoundProductTypes', 'schools', 'schoolCommunity',
            'neighboringTownSchool', 'neighboringCommunitySchool1', 'neighboringCommunitySchool2'));
    }


    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */ 
    public function update(Request $request, $id)
    {
        $compound = Compound::findOrFail($id);
        if($request->english_name) $compound->english_name = $request->english_name;
        if($request->arabic_name) $compound->arabic_name = $request->arabic_name;
        if($request->community_id) $compound->community_id = $request->community_id;
        if($request->energy_system_cycle_id) {

            $compound->energy_system_cycle_id = $request->energy_system_cycle_id;
            $households = CompoundHousehold::where("compound_id", $id)->get();

            if($households) {

                foreach($households as $household) {

                    $household->energy_system_cycle_id = $request->energy_system_cycle_id;
                    $household->save();

                    $energyUser = AllEnergyMeter::where("household_id", $household->household_id)->first();
                    if($energyUser) {

                        $energyUser->energy_system_cycle_id = $request->energy_system_cycle_id;
                        $energyUser->save();
                    }
                }
            }
        }

        if($request->community_status_id) $compound->community_status_id = $request->community_status_id;
        if($request->is_fallah) $compound->is_fallah = $request->is_fallah;
        if($request->is_bedouin) $compound->is_bedouin = $request->is_bedouin;
        if($request->reception) $compound->reception = $request->reception;
        if($request->number_of_household) $compound->number_of_household = $request->number_of_household;
        if($request->number_of_people) $compound->number_of_people = $request->number_of_people;
        if($request->demolition) $compound->demolition = $request->demolition;
        if($request->demolition_number) $compound->demolition_number = $request->demolition_number;
        if($request->demolition_executed) $compound->demolition_executed = $request->demolition_executed;
        if($request->last_demolition) $compound->last_demolition = $request->last_demolition;
        if($request->demolition_legal_status) $compound->demolition_legal_status = $request->demolition_legal_status;
        if($request->land_status) $compound->land_status = $request->land_status;
        if($request->is_surveyed) $compound->is_surveyed = $request->is_surveyed;
        if($request->last_surveyed_date) $compound->last_surveyed_date = $request->last_surveyed_date;
        if($request->description) $compound->description = $request->description;
        if($request->latitude) $compound->latitude = $request->latitude; 
        if($request->longitude) $compound->longitude = $request->longitude;
        if($request->lawyer) $compound->lawyer = $request->lawyer;
        if($request->notes) $compound->notes = $request->notes;
        $compound->save();

        $lastCompound = Compound::findOrFail($id);

        if($request->is_kindergarten == "yes") {

            $publicStructureKindergarten = PublicStructure::where('is_archived', 0)
                ->where('compound_id', $id)
                ->where('public_structure_category_id1', 5)
                ->orWhere('public_structure_category_id2', 5)
                ->orWhere('public_structure_category_id3', 5)
                ->first();
            if($publicStructureKindergarten) {

                $publicStructureKindergarten->kindergarten_students = $request->kindergarten_students; 
                $publicStructureKindergarten->kindergarten_male = $request->kindergarten_male; 
                $publicStructureKindergarten->kindergarten_female = $request->kindergarten_female; 
                $publicStructureKindergarten->save(); 
            }
            if($request->kindergarten_students) $lastCompound->kindergarten_students = $request->kindergarten_students; 
            if($request->kindergarten_male) $lastCompound->kindergarten_male = $request->kindergarten_male; 
            if($request->kindergarten_female) $lastCompound->kindergarten_female = $request->kindergarten_female; 
            $lastCompound->save();

        } else if($request->is_kindergarten == "no") {

            if($request->kindergarten_town_id) $lastCompound->kindergarten_town_id = $request->kindergarten_town_id; 
            if($request->kindergarten_students) $lastCompound->kindergarten_students = $request->kindergarten_students; 
            if($request->kindergarten_male) $lastCompound->kindergarten_male = $request->kindergarten_male; 
            if($request->kindergarten_female) $lastCompound->kindergarten_female = $request->kindergarten_female;
            $lastCompound->save(); 
        }

        $schoolPublic = PublicStructure::where('is_archived', 0)
            ->where("compound_id", $id)
            ->where('public_structure_category_id1', 1)
            ->orWhere('public_structure_category_id2', 1)
            ->orWhere('public_structure_category_id3', 1)
            ->first();

        if($schoolPublic) {

            $school = SchoolPublicStructure::where("public_structure_id", $schoolPublic->id)->first();
            if($request->number_of_students) $school->number_of_students = $request->number_of_students;
            if($request->number_of_boys) $school->number_of_boys = $request->number_of_boys;
            if($request->number_of_girls) $school->number_of_girls = $request->number_of_girls;
            if($request->grade_from_community) $school->grade_from = $request->grade_from_community;
            if($request->grade_to_community) $school->grade_to = $request->grade_to_community;
            $school->save();
        }

        $neighboringCommunitySchool1 = null;
        $neighboringCommunitySchool2 = null;

        $neighboringCommunitySchools = SchoolCommunity::where("compound_id", $id)
            ->whereNull("town_id")
            ->get();

        if($neighboringCommunitySchools->count() == 1) {

            $neighboringCommunitySchool1 = $neighboringCommunitySchools->first();
            $neighboringCommunitySchool2 = null;
        } else if($neighboringCommunitySchools->count() > 1) {

            $neighboringCommunitySchool1 = $neighboringCommunitySchools->first();
            $neighboringCommunitySchool2 = $neighboringCommunitySchools->get(1);
        } else {

            $neighboringCommunitySchool1 = null;
            $neighboringCommunitySchool2 = null;
        }

        if($neighboringCommunitySchool1) {

            if($request->neighboring_school1) $neighboringCommunitySchool1->school_public_structure_id = $request->neighboring_school1;
            if($request->school_students1) $neighboringCommunitySchool1->number_of_student_school = $request->school_students1;
            if($request->school_male1) $neighboringCommunitySchool1->number_of_male = $request->school_male1;
            if($request->school_female1) $neighboringCommunitySchool1->number_of_female = $request->school_female1;
            if($request->grade_from_school1) $neighboringCommunitySchool1->grade_from_school = $request->grade_from_school1;
            if($request->grade_to_school1) $neighboringCommunitySchool1->grade_to_school = $request->grade_to_school1;
            $neighboringCommunitySchool1->save();
        } else {

            $neighboringCommunitySchool1 = new SchoolCommunity();
            $neighboringCommunitySchool1->compound_id = $id;
            if($request->neighboring_school1) {

                $neighboringCommunitySchool1->school_public_structure_id = $request->neighboring_school1;
                if($request->school_students1) $neighboringCommunitySchool1->number_of_student_school = $request->school_students1;
                if($request->school_male1) $neighboringCommunitySchool1->number_of_male = $request->school_male1;
                if($request->school_female1) $neighboringCommunitySchool1->number_of_female = $request->school_female1;
                if($request->grade_from_school1) $neighboringCommunitySchool1->grade_from_school = $request->grade_from_school1;
                if($request->grade_to_school1) $neighboringCommunitySchool1->grade_to_school = $request->grade_to_school1;
                $neighboringCommunitySchool1->save();
            }
        }


        if($neighboringCommunitySchool2) {

            if($request->neighboring_school2) $neighboringCommunitySchool2->school_public_structure_id = $request->neighboring_school2;
            if($request->school_students2) $neighboringCommunitySchool2->number_of_student_school = $request->school_students2;
            if($request->school_male2) $neighboringCommunitySchool2->number_of_male = $request->school_male2;
            if($request->school_female2) $neighboringCommunitySchool2->number_of_female = $request->school_female2;
            if($request->grade_from_school2) $neighboringCommunitySchool2->grade_from_school = $request->grade_from_school2;
            if($request->grade_to_school2) $neighboringCommunitySchool2->grade_to_school = $request->grade_to_school2;
            $neighboringCommunitySchool2->save();
        } else {

            $neighboringCommunitySchool2 = new SchoolCommunity();
            $neighboringCommunitySchool2->compound_id = $id;
            if($request->neighboring_school2) {

                $neighboringCommunitySchool2->school_public_structure_id = $request->neighboring_school2;
                if($request->school_students2) $neighboringCommunitySchool2->number_of_student_school = $request->school_students2;
                if($request->school_male2) $neighboringCommunitySchool2->number_of_male = $request->school_male2;
                if($request->school_female2) $neighboringCommunitySchool2->number_of_female = $request->school_female2;
                if($request->grade_from_school2) $neighboringCommunitySchool2->grade_from_school = $request->grade_from_school2;
                if($request->grade_to_school2) $neighboringCommunitySchool2->grade_to_school = $request->grade_to_school2;
                $neighboringCommunitySchool2->save();
            }
        }

        $neighboringTownSchool = SchoolCommunity::where("compound_id", $id)->where("town_id", "!=", null)->first();
        if($neighboringTownSchool) {

            $neighboringTownSchool->number_of_student_school = $request->school_students_town;
            $neighboringTownSchool->number_of_male = $request->number_of_male;
            $neighboringTownSchool->number_of_female = $request->number_of_female;
            $neighboringTownSchool->grade_from_school = $request->grade_from_school;
            $neighboringTownSchool->grade_to_school = $request->grade_to_school;
            $neighboringTownSchool->save();
        } else {

            $neighboringTown = new SchoolCommunity();
            $neighboringTown->compound_id = $id;
            if($request->school_town_id) {

                $neighboringTown->town_id = $request->school_town_id;
                $neighboringTown->number_of_student_school = $request->school_students_town;
                $neighboringTown->number_of_male = $request->number_of_male;
                $neighboringTown->number_of_female = $request->number_of_female;
                $neighboringTown->grade_from_school = $request->grade_from_school;
                $neighboringTown->grade_to_school = $request->grade_to_school;
                $neighboringTown->save();
            }
        }

        if($request->waters) {

            for($i=0; $i < count($request->waters); $i++) {

                $communityWaterSource = new CommunityWaterSource();
                $communityWaterSource->water_source_id = $request->waters[$i];
                $communityWaterSource->compound_id = $compound->id;
                $communityWaterSource->save();
            }
        }

        if($request->new_waters) {

            for($i=0; $i < count($request->new_waters); $i++) {

                $communityNewWaterSource = new CommunityWaterSource();
                $communityNewWaterSource->water_source_id = $request->new_waters[$i];
                $communityNewWaterSource->compound_id = $compound->id;
                $communityNewWaterSource->save();
            }
        }

        if($request->nearby_towns) {

            for($i=0; $i < count($request->nearby_towns); $i++) {

                $communityNearbyTown = new NearbyTown();
                $communityNearbyTown->town_id = $request->nearby_towns[$i];
                $communityNearbyTown->compound_id = $compound->id;
                $communityNearbyTown->save();
            }
        }

        if($request->new_nearby_towns) {

            for($i=0; $i < count($request->new_nearby_towns); $i++) {

                $communityNearbyTown = new NearbyTown();
                $communityNearbyTown->town_id = $request->new_nearby_towns[$i];
                $communityNearbyTown->compound_id = $compound->id;
                $communityNearbyTown->save();
            }
        }

        if($request->nearby_settlement) {

            for($i=0; $i < count($request->nearby_settlement); $i++) {

                $communityNearbySettlement = new NearbySettlement();
                $communityNearbySettlement->settlement_id = $request->nearby_settlement[$i];
                $communityNearbySettlement->compound_id = $compound->id;
                $communityNearbySettlement->save();
            }
        }

        if($request->new_nearby_settlement) {

            for($i=0; $i < count($request->new_nearby_settlement); $i++) {

                $communityNearbySettlement = new NearbySettlement();
                $communityNearbySettlement->settlement_id = $request->new_nearby_settlement[$i];
                $communityNearbySettlement->compound_id = $compound->id;
                $communityNearbySettlement->save();
            }
        }

        if($request->products) {

            for($i=0; $i < count($request->products); $i++) {

                $communityProduct = new CommunityProduct();
                $communityProduct->product_type_id = $request->products[$i];
                $communityProduct->compound_id = $compound->id;
                $communityProduct->save();
            }
        }

        if($request->new_products) {

            for($i=0; $i < count($request->new_products); $i++) {

                $communityProduct = new CommunityProduct();
                $communityProduct->product_type_id = $request->new_products[$i];
                $communityProduct->compound_id = $compound->id;
                $communityProduct->save();
            }
        }


        return redirect('/compound')->with('message', 'Compound Updated Successfully!');
    }

    /**
     * Get compounds by community (AJAX)
     */
    public function getByCommunity($community_id)
    {
        $compounds = \App\Models\Compound::where('community_id', $community_id)->orderBy('english_name', 'ASC')->get();
        return response()->json($compounds);
    }
    
    /**
     * Remove the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function deleteCompound(Request $request)
    {
        $id = $request->id;

        $compound = Compound::findOrFail($id);
        $compound->is_archived = 1;
        $compound->save();
 
        $response['success'] = 1;
        $response['msg'] = 'Compound Deleted successfully'; 
        
        return response()->json($response); 
    }
}
