<?php



namespace App\Http\Controllers;
 use App\Models\Town;



use Illuminate\Http\Request;

use App\Http\Controllers\Controller;

use App\Providers\RouteServiceProvider;

use Illuminate\Foundation\Auth\AuthenticatesUsers;

use Auth;

use DB; 

use Route;

use App\Models\AllEnergyMeter;

use App\Models\AllWaterHolder;

use App\Models\AllWaterHolderDonor;

use App\Models\AllEnergyMeterDonor;

use App\Models\User;

use App\Models\Community; 

use App\Models\CommunityDonor;

use App\Models\Donor;

use App\Models\Compound;

use App\Models\CompoundHousehold;

use App\Models\InternetUser;

use App\Models\InternetUserDonor;

use App\Models\EnergyDonor;

use App\Models\ServiceType;

use App\Exports\DonorExport;

use Carbon\Carbon;

use Image;

use Excel;

use DataTables;



class DonorController extends Controller

{

    /**
     * Allow administrators and users with donor-management role (role 7).
     */
    private function authorizeDonorManagement(): void
    {
        $user = Auth::guard('user')->user();

        abort_unless(
            $user && (
                in_array($user->user_type_id, [1, 2]) ||
                $user->user_role_type_id == 7
            ),
            403,
            'Unauthorized action.'
        );
    }

    /**

     * Display a listing of the resource.

     *

     * @return \Illuminate\Http\Response

     */

    public function index(Request $request)

    {	

        if (Auth::guard('user')->user() != null) {



            $communities = Community::where('is_archived', 0)

                ->orderBy('english_name', 'ASC')

                ->get();

            $donors = Donor::where("is_archived", 0)->get();

            $services = ServiceType::where('is_archived', 0)->get();

            $towns = Town::where('is_archived', 0)->get();

            $communityFilter = $request->input('community_filter');

            $serviceFilter = $request->input('service_filter');

            $donorFilter = $request->input('donor_filter');



            if ($request->ajax()) {



                $data = DB::table('community_donors')

                    ->leftJoin('communities', 'community_donors.community_id', 'communities.id')

                    ->leftJoin('compounds', 'community_donors.compound_id', 'compounds.id')

                    ->leftJoin('towns', 'community_donors.town_id', 'towns.id')

                    ->leftJoin('donors', 'community_donors.donor_id', 'donors.id')

                    ->leftJoin('service_types', 'community_donors.service_id', 'service_types.id')

                    ->where('community_donors.is_archived', 0);

                    

                if($communityFilter != null) {



                    $data->where('communities.id', $communityFilter);

                }

                if ($serviceFilter != null) {



                    $data->where('service_types.id', $serviceFilter);

                }

                if ($donorFilter != null) {



                    $data->where('donors.id',  $donorFilter);

                }



                $data->select(

                    DB::raw("CASE
                        WHEN towns.id IS NOT NULL
                            THEN CONCAT(towns.english_name, ' (Town)')
                        WHEN compounds.id IS NOT NULL
                            THEN CONCAT(
                                COALESCE(communities.english_name, ''),
                                ' / ',
                                compounds.english_name
                            )
                        WHEN communities.id IS NOT NULL
                            THEN communities.english_name
                        ELSE 'Unknown location'
                    END as value"),

                    'community_donors.town_id as town_id',

                    'towns.english_name as town_name',

                    'community_donors.id as id', 'community_donors.created_at as created_at', 

                    'community_donors.updated_at as updated_at',

                    DB::raw('GROUP_CONCAT(DISTINCT donors.donor_name) as donors'),

                    'service_types.service_name as service_name'

                )->groupBy(
                    'community_donors.community_id',
                    'community_donors.compound_id',
                    'community_donors.town_id',
                    'service_types.id'
                )

                    ->latest(); 



                return Datatables::of($data)

                    ->addIndexColumn()

                    ->addColumn('action', function($row) {



                        $empty = "";

                        $updateButton = "<a type='button' class='updateDonor' data-id='".$row->id."'><i class='fa-solid fa-pen-to-square text-success'></i></a>";

                        $deleteButton = "<a type='button' class='deleteDonor' data-id='".$row->id."'><i class='fa-solid fa-trash text-danger'></i></s>";

                        

                        $user = Auth::guard('user')->user();

                        if($user && (
                            in_array($user->user_type_id, [1, 2]) ||
                            $user->user_role_type_id == 7
                        ))

                        {

                                

                            return $updateButton. " ". $deleteButton;

                        } else return $empty; 

                    })

                

                    ->filter(function ($instance) use ($request) {

                        if (!empty($request->get('search'))) {

                                $instance->where(function($w) use($request){

                                $search = $request->get('search');

                                $w->orWhere('communities.english_name', 'LIKE', "%$search%")

                                ->orWhere('donors.donor_name', 'LIKE', "%$search%")

                                ->orWhere('communities.arabic_name', 'LIKE', "%$search%")

                                ->orWhere('compounds.english_name', 'LIKE', "%$search%")

                                ->orWhere('compounds.arabic_name', 'LIKE', "%$search%")

                                ->orWhere('towns.english_name', 'LIKE', "%$search%")

                                ->orWhere('towns.arabic_name', 'LIKE', "%$search%")

                                ->orWhere('service_types.service_name', 'LIKE', "%$search%");

                            });

                        }

                    })

                    ->rawColumns(['action'])

                    ->make(true);

            }



            $householdDonors = DB::table('all_energy_meter_donors')

                ->join('communities', 'all_energy_meter_donors.community_id', '=', 'communities.id')

                ->join('donors', 'all_energy_meter_donors.donor_id', '=', 'donors.id')

                ->where('all_energy_meter_donors.is_archived', 0)

                ->where('donors.id', 1)

                ->orWhere('donors.id', 2)

                ->orWhere('donors.id', 3)

                ->orWhere('donors.id', 4)

                ->orWhere('donors.id', 5)

                ->orWhere('donors.id', 6)

                ->select(

                        DB::raw('donors.donor_name as donor_name'),

                        DB::raw('count(*) as number'))

                ->groupBy('donors.donor_name')

                ->get();

            $householdDonorsArray[] = ['Donor Name', 'Number'];

            

            $otherDonors = DB::table('all_energy_meter_donors')

                ->join('communities', 'all_energy_meter_donors.community_id', '=', 'communities.id')

                ->join('donors', 'all_energy_meter_donors.donor_id', '=', 'donors.id')

                ->where('all_energy_meter_donors.is_archived', 0)

                ->where('donors.id', '!=', 1)

                ->orWhere('donors.id', '!=', 2)

                ->orWhere('donors.id', '!=', 3)

                ->orWhere('donors.id', '!=', 4)

                ->orWhere('donors.id', '!=', 5)

                ->orWhere('donors.id', '!=', 6)

                ->select(

                        DB::raw('donors.donor_name as donor_name'),

                        DB::raw('count(*) as number'))

                ->groupBy('donors.donor_name')

                ->get();

            $sum = 0;

            $otherDonorsArray[] = ['Donor Name', 'Number'];

            foreach($otherDonors as $key => $value) {



                if($value->donor_name == "0" || $value->donor_name == "DCA/NCA" ||

                    $value->donor_name == "Swiss Olive Oil Campaign" ||

                    $value->donor_name == "EWB Denmark" || 

                    $value->donor_name == "New Zealand Embassy (via IPCRI)" || 

                    $value->donor_name == "ACF" || 

                    $value->donor_name == "New Zealand" || 

                    $value->donor_name == "Swedish Postcode Lottery" || 

                    $value->donor_name == "France") {



                    $sum+=$value->number;



                    $otherDonorsArray[1] = ["Other", $sum];

                }

            }



            foreach($householdDonors as $key => $value) {



                $householdDonorsArray[++$key] = [$value->donor_name, $value->number];

            }



            $householdDonorsArray[++$key] = [$otherDonorsArray[1][0], $otherDonorsArray[1][1]];

        

            $dataWater = DB::table('community_donors')

                ->join('communities', 'community_donors.community_id', '=', 'communities.id')

                ->join('donors', 'community_donors.donor_id', '=', 'donors.id')

                ->join('service_types', 'community_donors.service_id', '=', 'service_types.id')

                ->where('service_types.service_name', 'Water')

                ->where('community_donors.is_archived', 0)

                ->select(

                        DB::raw('donors.donor_name as donor_name'),

                        DB::raw('count(*) as number'))

                ->groupBy('donors.donor_name')

                ->get();

            $arrayWater[] = ['Donor Name', 'Number'];

            

            foreach($dataWater as $key => $value) {



                $arrayWater[++$key] = [$value->donor_name, $value->number];

            }



            $dataInternet = DB::table('community_donors')

                ->join('communities', 'community_donors.community_id', '=', 'communities.id')

                ->join('donors', 'community_donors.donor_id', '=', 'donors.id')

                ->join('service_types', 'community_donors.service_id', '=', 'service_types.id')

                ->where('service_types.service_name', 'Internet')

                ->where('community_donors.is_archived', 0)

                ->select(

                        DB::raw('donors.donor_name as donor_name'),

                        DB::raw('count(*) as number'))

                ->groupBy('donors.donor_name')

                ->get();

            $arrayInternet[] = ['Donor Name', 'Number'];

            

            foreach($dataInternet as $key => $value) {



                $arrayInternet[++$key] = [$value->donor_name, $value->number];

            }



            $dataUserDonors= DB::table('all_water_holder_donors')

                ->join('donors', 'all_water_holder_donors.donor_id', '=', 'donors.id')

                ->join('all_water_holders', 'all_water_holder_donors.all_water_holder_id', 

                    '=', 'all_water_holders.id')

                ->join('h2o_users', 'all_water_holders.household_id', '=', 

                    'h2o_users.household_id')

                ->where('all_water_holder_donors.is_archived', 0)

                ->whereNotNull('h2o_users.number_of_h20')

                ->select(

                    DB::raw('donors.donor_name as donor_name'),

                    DB::raw('count(*) as number'))

                ->groupBy('donors.donor_name')

                ->get();



            $arrayUserDonors[] = ['Donor Name', 'Number'];

            

            foreach($dataUserDonors as $key => $value) {



                $arrayUserDonors[++$key] = [$value->donor_name, $value->number];

            }



            $dataGridDonors= DB::table('all_water_holder_donors')

                ->join('donors', 'all_water_holder_donors.donor_id', '=', 'donors.id')

                ->join('all_water_holders', 'all_water_holder_donors.all_water_holder_id', 

                    '=', 'all_water_holders.id')

                ->join('grid_users', 'all_water_holders.household_id', '=', 

                    'grid_users.household_id')

                ->where('all_water_holder_donors.is_archived', 0)

                ->select(

                    DB::raw('donors.donor_name as donor_name'),

                    DB::raw('count(*) as number'))

                ->groupBy('donors.donor_name')

                ->get();



            $arrayGridDonors[] = ['Donor Name', 'Number'];

            

            foreach($dataGridDonors as $key => $value) {



                $arrayGridDonors[++$key] = [$value->donor_name, $value->number];

            }



            $compounds = Compound::where('is_archived', 0)

                ->orderBy('english_name', 'ASC')

                ->get();



            return view('admin.donor.index', compact('communities', 'donors','towns', 'services', 'compounds'))

                ->with('donorsWaterData', json_encode($arrayWater))

                ->with('donorsInternetData', json_encode($arrayInternet))

                ->with('householdDonorsEnergyData', json_encode($householdDonorsArray))

                ->with('waterUserDonors', json_encode($arrayUserDonors))

                ->with('gridUserDonors', json_encode($arrayGridDonors));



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

        $this->authorizeDonorManagement();

        $donor = new Donor();

        $donor->donor_name = $request->donor_name;

        $donor->save();



        return redirect()->back()->with('message', 'New Donor Inserted Successfully!');

    }



    /**

     * View Edit page.

     *

     * @param  int $id

     * @return \Illuminate\Http\Response

     */

    public function editPage($id)

    {

        $this->authorizeDonorManagement();

        $communityDonor = CommunityDonor::findOrFail($id);



        return response()->json($communityDonor);

    }



    /**

     * View Edit page.

     *

     * @param  int $id

     * @return \Illuminate\Http\Response

     */

    public function edit($id)  

    {

        $this->authorizeDonorManagement();

        $communityDonor = CommunityDonor::findOrFail($id);



        $townId = $communityDonor->town_id;

        $communityId = $communityDonor->community_id;

        $compoundId = $communityDonor->compound_id;



        $donors = Donor::where('is_archived', 0)->get();

        $services = ServiceType::where('is_archived', 0)->get();



        $serviceDonors = DB::table('community_donors')

            ->join('donors', 'community_donors.donor_id', '=', 'donors.id')

            ->where('community_donors.is_archived', 0)

            ->where('community_donors.service_id', $communityDonor->service_id)

            ->select('donors.donor_name', 'community_donors.id');

        if($townId) {

            $serviceDonors->where('community_donors.town_id', $townId);

        } else if($compoundId) {

            $serviceDonors->where('community_donors.compound_id', $compoundId);

        } else if($communityId) {

            $serviceDonors->where('community_donors.community_id', $communityId);

        }

        $serviceDonors = $serviceDonors->get();



        $communityCompoundDonors = DB::table('community_donors')

            ->join('donors', 'community_donors.donor_id', 'donors.id')

            ->where('community_donors.is_archived', 0)

            ->where('community_donors.service_id', $communityDonor->service_id)

            ->select('community_donors.id', 'community_donors.donor_id', 'donors.donor_name');



        if($townId) {

            $communityCompoundDonors->where('community_donors.town_id', $townId);

        } else if($compoundId) {

            $communityCompoundDonors->where('community_donors.compound_id', $compoundId);

        } else if($communityId) {

            $communityCompoundDonors->where('community_donors.community_id', $communityId);

        }



        $communityCompoundDonors = $communityCompoundDonors->get();



        return view('admin.donor.community.edit', compact('communityDonor', 'donors', 

            'services', 'serviceDonors', 'communityCompoundDonors'));

    }



    /**

     * Update an existing resource in storage.

     *

     * @param  \Illuminate\Http\Request  $request, int $id

     * @return \Illuminate\Http\Response

     */

    public function update(Request $request, $id)

    {

        $this->authorizeDonorManagement();

        $communityDonor = CommunityDonor::findOrFail($id);

        $selectedDonors = $request->input(

            'more_donors',

            $request->input('new_donors', [])

        );

        if(!empty($selectedDonors)) {



            for($i = 0; $i < count($selectedDonors); $i++) {



                $existCommunityDonor = null;



                if($communityDonor->town_id) {



                    $existCommunityDonor = CommunityDonor::where('is_archived', 0)

                        ->where('town_id', $communityDonor->town_id)

                        ->where('donor_id', $selectedDonors[$i])

                        ->where('service_id', $communityDonor->service_id)

                        ->first();

                } else if($communityDonor->energy_system_id) {



                    $existCommunityDonor = CommunityDonor::where('is_archived', 0)

                        ->where('energy_system_id', $communityDonor->energy_system_id)

                        ->where('donor_id', $selectedDonors[$i])

                        ->where('service_id', $communityDonor->service_id)

                        ->first();

                } else if($communityDonor->compound_id) {



                    $existCommunityDonor = CommunityDonor::where('is_archived', 0)

                        ->where('compound_id', $communityDonor->compound_id)

                        ->where('donor_id', $selectedDonors[$i])

                        ->where('service_id', $communityDonor->service_id)

                        ->first();

                } else if($communityDonor->community_id) {



                    $existCommunityDonor = CommunityDonor::where('is_archived', 0)

                        ->where('community_id', $communityDonor->community_id)

                        ->where('donor_id', $selectedDonors[$i])

                        ->where('service_id', $communityDonor->service_id)

                        ->first();

                }



                if(!$existCommunityDonor) {



                    $newCommunityDonor = new CommunityDonor();

                    if($communityDonor->town_id) $newCommunityDonor->town_id = $communityDonor->town_id;

                    if($communityDonor->energy_system_id) $newCommunityDonor->energy_system_id = $communityDonor->energy_system_id;

                    if($communityDonor->compound_id) $newCommunityDonor->compound_id = $communityDonor->compound_id;

                    if($communityDonor->community_id && !$communityDonor->town_id) $newCommunityDonor->community_id = $communityDonor->community_id;

                    $newCommunityDonor->service_id = $communityDonor->service_id;

                    $newCommunityDonor->donor_id = $selectedDonors[$i];

                    $newCommunityDonor->save();

                }

            }

        }



   

        if($communityDonor->service_id == 1 && !empty($selectedDonors) && !$communityDonor->town_id) {



            if($communityDonor->compound_id) {



                $compound = Compound::findOrFail($communityDonor->compound_id);



                $allEnergyMeters = DB::table('all_energy_meters')

                    ->join('communities', 'all_energy_meters.community_id', 'communities.id')

                    ->where('communities.id', $compound->community_id)

                    ->join('households', 'all_energy_meters.household_id', 'households.id')

                    ->join('compound_households', 'households.id', 'compound_households.household_id')

                    ->where('all_energy_meters.is_archived', 0)

                    ->where('households.is_archived', 0)

                    ->where('compound_households.compound_id', $communityDonor->compound_id)

                    ->select("all_energy_meters.id", "all_energy_meters.community_id")

                    ->get();



                if($allEnergyMeters) {



                    foreach($allEnergyMeters as $allEnergyMeter) {

    

                        for($i=0; $i < count($selectedDonors); $i++) {

            

                            $exisitAllEnergyMeterDonor = AllEnergyMeterDonor::where('all_energy_meter_id', $allEnergyMeter->id)

                                ->where('donor_id', $selectedDonors[$i])

                                ->where('compound_id', $communityDonor->compound_id)

                                ->first();

                            

                            if(!$exisitAllEnergyMeterDonor) {



                                $allEnergyMeterDonor = new AllEnergyMeterDonor();

                                $allEnergyMeterDonor->all_energy_meter_id = $allEnergyMeter->id;

                                $allEnergyMeterDonor->community_id = $allEnergyMeter->community_id;

                                $allEnergyMeterDonor->compound_id = $communityDonor->compound_id;

                                $allEnergyMeterDonor->donor_id = $selectedDonors[$i];

                                $allEnergyMeterDonor->save();

                            }

                        }

                    }

                }

            } else if($communityDonor->compound_id == null) {



                $allEnergyMeters = AllEnergyMeter::where("community_id", $communityDonor->community_id)->get();



                if($allEnergyMeters) {

                    foreach($allEnergyMeters as $allEnergyMeter) {

    

                        for($i=0; $i < count($selectedDonors); $i++) {

            

                            $exisitAllEnergyMeterDonor = AllEnergyMeterDonor::where('all_energy_meter_id', $allEnergyMeter->id)

                                ->where('donor_id', $selectedDonors[$i])

                                ->first();



                            if(!$exisitAllEnergyMeterDonor) {



                                $allEnergyMeterDonor = new AllEnergyMeterDonor();

                                $allEnergyMeterDonor->all_energy_meter_id = $allEnergyMeter->id;

                                $allEnergyMeterDonor->community_id = $allEnergyMeter->community_id;

                                $allEnergyMeterDonor->donor_id = $selectedDonors[$i];

                                $allEnergyMeterDonor->save();

                            }

                        }

                    }

                }

            }

        }

       

        // Add donors for water users

        if($communityDonor->service_id == 2 && !empty($selectedDonors) && !$communityDonor->town_id) {



            $allWaterHolders = AllWaterHolder::where("community_id", $communityDonor->community_id)->get();



            if($allWaterHolders) {



                foreach($allWaterHolders as $allWaterHolder) {



                    for($i=0; $i < count($selectedDonors); $i++) {

        

                        $exisitWaterDonor = AllWaterHolderDonor::where("is_archived", 0)

                            ->where('all_water_holder_id', $allWaterHolder->id)

                            ->where('donor_id', $selectedDonors[$i])

                            ->first();



                        if(!$exisitWaterDonor) {



                            $allWaterHolderDonor = new AllWaterHolderDonor();

                            $allWaterHolderDonor->all_water_holder_id = $allWaterHolder->id;

                            $allWaterHolderDonor->community_id = $allWaterHolder->community_id;

                            $allWaterHolderDonor->donor_id = $selectedDonors[$i];

                            $allWaterHolderDonor->save();

                        }

                    }

                }

            }

        }



        // Add donors for internet users

        if($communityDonor->service_id == 3 && !empty($selectedDonors)) {



            $internetUsersQuery = InternetUser::where('is_archived', 0);

            if($communityDonor->town_id) {

                $internetUsersQuery->where('town_id', $communityDonor->town_id);

            } else {

                $internetUsersQuery->where('community_id', $communityDonor->community_id);

            }

            $internetUsers = $internetUsersQuery->get();



            foreach($internetUsers as $internetUser) {

                for($i=0; $i < count($selectedDonors); $i++) {

                    $internetUserDonor = InternetUserDonor::where('internet_user_id', $internetUser->id)

                        ->where('donor_id', $selectedDonors[$i])

                        ->first();

                    if(!$internetUserDonor) {

                        $internetUserDonor = new InternetUserDonor();

                        $internetUserDonor->internet_user_id = $internetUser->id;

                    }

                    $internetUserDonor->community_id = $internetUser->community_id;

                    $internetUserDonor->town_id = $internetUser->town_id;

                    $internetUserDonor->donor_id = $selectedDonors[$i];

                    $internetUserDonor->is_archived = 0;

                    $internetUserDonor->save();

                }

            }

        }



        return redirect('/donor')->with('message', 'Donor Updated Successfully!');

    }



    /**

     * Get a resource from storage.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return \Illuminate\Http\Response

     */

    public function getDonorData(int $id)

    {

        $communityDonor = CommunityDonor::findOrFail($id);



        $response = array();



        if(!empty($communityDonor)) {



            $service = ServiceType::findOrFail($communityDonor->service_id);

            $donor = Donor::findOrFail($communityDonor->donor_id);

            if($communityDonor->town_id) {

                $location = Town::find($communityDonor->town_id);

                $locationName = $location ? $location->english_name . ' town' : 'Unknown Town';

            } else if($communityDonor->compound_id) {

                $location = Compound::find($communityDonor->compound_id);

                $locationName = $location ? $location->english_name : 'Unknown Compound';

            } else {

                $location = Community::find($communityDonor->community_id);

                $locationName = $location ? $location->english_name : 'Unknown Community';

            }



            $response['donor_id'] = $communityDonor->donor_id;

            $response['donor'] = $donor->donor_name;

            $response['community'] = $locationName;

            $response['service'] = $service->service_name;

            $response['service_id'] = $service->id;

            $response['id'] = $id;

            $response['success'] = 1;

        } else {



            $response['success'] = 0;

        }



        return response()->json($response);

    }



    /**

     * Remove the specified resource from storage.

     *

     * @param  int $id

     * @return \Illuminate\Http\Response

     */

    public function destroy($id)

    {

        $this->authorizeDonorManagement();

        $donor = Donor::findOrFail($id);

        $donor->is_archived = 1;

        $donor->save();



        return redirect()->back();

    }



    /**

     * 

     * @return \Illuminate\Support\Collection

     */

    public function export(Request $request) 

    {



        return Excel::download(new DonorExport($request), 'donors.xlsx'); 

    }

}
