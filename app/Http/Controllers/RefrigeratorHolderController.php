<?php

namespace App\Http\Controllers;
 
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Auth;
use DB;
use Route;
use App\Models\User;
use App\Models\Community;
use App\Models\EnergyUser;
use App\Models\Household;
use App\Models\PublicStructure;
use App\Models\PublicStructureCategory;
use App\Models\RefrigeratorHolder;
use App\Models\RefrigeratorHolderReceiveNumber;
use App\Exports\RefrigeratorExport;
use App\Imports\ImportRefrigerator;
use App\Models\RefrigeratorModel;
use Carbon\Carbon; 
use Image;
use DataTables;
use Excel;

class RefrigeratorHolderController extends Controller
{
    // This method for generating the action buttons
    private function generateActionButtons($row)
    {
        $viewButton = "<a type='button' class='viewRefrigeratorHolder' data-id='".$row->id."' data-bs-toggle='modal' data-bs-target='#viewRefrigeratorHolderModal'><i class='fa-solid fa-eye text-info'></i></a>";
        $updateButton = "<a type='button' class='updateRefrigeratorHolder' data-id='".$row->id."'><i class='fa-solid fa-pen-to-square text-success'></i></a>";
        $deleteButton = "<a type='button' class='deleteRefrigeratorHolder' data-id='".$row->id."'><i class='fa-solid fa-trash text-danger'></i></a>";
        
        if(Auth::guard('user')->user()->user_type_id == 1 || 
            Auth::guard('user')->user()->user_type_id == 2 ||
            Auth::guard('user')->user()->user_type_id == 3 ||
            Auth::guard('user')->user()->user_type_id == 5 ||
            Auth::guard('user')->user()->user_type_id == 7) 
        {
                
            return $viewButton." ". $updateButton." ".$deleteButton;
        } else return $viewButton;
    }

    /** 
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    
public function index(Request $request)
{
    $rgs = RefrigeratorHolder::where("is_archived", 0)->get();
    foreach($rgs as $rg) {
        $rg->refrigerator_model_id = 1;
        $rg->save();
    }
    if (!Auth::guard('user')->check()) {
        return view('errors.not-found');
    }

    if (!$request->ajax()) {
        return view('your-view-name');
    }

    // Get filters
    $communityFilter = $request->input('community_filter');
    $typeFilter = $request->input('type_filter');
    $dateFilter = $request->input('date_filter');
    $yearFilter = $request->input('year_filter');
    $meterFilter = $request->input('meter_filter');
    $regionFilter = $request->input('region_filter');
    $energyTypeFilter = $request->input('system_type_filter');
    $cycleFilter = $request->input('cycle_filter');

    $search = $request->input('search.value');

    // Base query
    $query = DB::table('refrigerator_holders as rh')
        ->join('communities as c', 'rh.community_id', '=', 'c.id')
        ->leftJoin('households as h', 'rh.household_id', '=', 'h.id')
        ->leftJoin('public_structures as ps', 'rh.public_structure_id', '=', 'ps.id')
        ->where('rh.is_archived', 0);

    // Apply filters
    $query->when($regionFilter, function ($q) use ($regionFilter) {
        $q->where('c.region_id', $regionFilter);
    });

    $query->when($communityFilter, function ($q) use ($communityFilter) {
        $q->where('c.id', $communityFilter);
    });

    $query->when($dateFilter, function ($q) use ($dateFilter) {
        $q->whereDate('rh.date', '>=', $dateFilter);
    });

    $query->when($yearFilter, function ($q) use ($yearFilter) {
        $q->where('rh.year', $yearFilter);
    });

    // Energy meter filters
    $hasMeterFilters = $typeFilter || $energyTypeFilter || $meterFilter || $cycleFilter;

    if ($hasMeterFilters) {

        $query->where(function ($q) use (
            $typeFilter,
            $energyTypeFilter,
            $meterFilter,
            $cycleFilter
        ) {

            // Household energy meters
            $q->whereExists(function ($sub) use (
                $typeFilter,
                $energyTypeFilter,
                $meterFilter,
                $cycleFilter
            ) {
                $sub->select(DB::raw(1))
                    ->from('all_energy_meters as em')
                    ->whereColumn('em.household_id', 'rh.household_id');

                $sub->when($typeFilter, fn($q) =>
                    $q->where('em.installation_type_id', $typeFilter)
                );

                $sub->when($energyTypeFilter, fn($q) =>
                    $q->where('em.energy_system_type_id', $energyTypeFilter)
                );

                $sub->when($meterFilter, fn($q) =>
                    $q->where('em.meter_case_id', $meterFilter)
                );

                $sub->when($cycleFilter, fn($q) =>
                    $q->where('em.energy_system_cycle_id', $cycleFilter)
                );
            })

            // Public structure energy meters
            ->orWhereExists(function ($sub) use (
                $typeFilter,
                $energyTypeFilter,
                $meterFilter,
                $cycleFilter
            ) {
                $sub->select(DB::raw(1))
                    ->from('all_energy_meters as em')
                    ->whereColumn('em.public_structure_id', 'rh.public_structure_id');

                $sub->when($typeFilter, fn($q) =>
                    $q->where('em.installation_type_id', $typeFilter)
                );

                $sub->when($energyTypeFilter, fn($q) =>
                    $q->where('em.energy_system_type_id', $energyTypeFilter)
                );

                $sub->when($meterFilter, fn($q) =>
                    $q->where('em.meter_case_id', $meterFilter)
                );

                $sub->when($cycleFilter, fn($q) =>
                    $q->where('em.energy_system_cycle_id', $cycleFilter)
                );
            });
        });
    }

    // Global search
    if (!empty($search)) {
        $query->where(function ($q) use ($search) {
            $searchTerm = '%' . $search . '%';

            $q->where('c.english_name', 'LIKE', $searchTerm)
                ->orWhere('c.arabic_name', 'LIKE', $searchTerm)
                ->orWhere('h.english_name', 'LIKE', $searchTerm)
                ->orWhere('h.arabic_name', 'LIKE', $searchTerm)
                ->orWhere('ps.english_name', 'LIKE', $searchTerm)
                ->orWhere('ps.arabic_name', 'LIKE', $searchTerm)

                ->orWhereExists(function ($sub) use ($searchTerm) {
                    $sub->select(DB::raw(1))
                        ->from('all_energy_meters as em')
                        ->where(function ($q) {
                            $q->whereColumn('em.household_id', 'rh.household_id')
                                ->orWhereColumn('em.public_structure_id', 'rh.public_structure_id');
                        })
                        ->where('em.meter_number', 'LIKE', $searchTerm);
                });
        });
    }

    // Total records (without filters)
    $totalRecords = DB::table('refrigerator_holders')
        ->where('is_archived', 0)
        ->count();

    // Filtered records
    $filteredRecords = (clone $query)->count('rh.id');

    // Pagination
    $start = max(0, (int) $request->input('start', 0));

    $length = (int) $request->input('length', 10);
    $length = $length > 0 ? min($length, 100) : 10;

    // Retrieve data
    $data = $query->select(
        'rh.refrigerator_type_id',
        'rh.date',
        'rh.id',
        'rh.created_at',
        'rh.updated_at',
        'c.english_name as community_name',

        DB::raw('COALESCE(h.english_name, ps.english_name) as holder'),

        DB::raw("COALESCE(
            (
                SELECT em.meter_number
                FROM all_energy_meters em
                WHERE em.household_id = rh.household_id
                ORDER BY em.id DESC
                LIMIT 1
            ),
            (
                SELECT em.meter_number
                FROM all_energy_meters em
                WHERE em.public_structure_id = rh.public_structure_id
                ORDER BY em.id DESC
                LIMIT 1
            )
        ) as meter_number"),

        'rh.payment',
        'rh.is_paid',
        'rh.status',
        'rh.year'
    )
    ->orderByDesc('rh.created_at')
    ->orderByDesc('rh.id')
    ->offset($start)
    ->limit($length)
    ->get();

    // Generate action buttons
    foreach ($data as $row) {
        $row->action = $this->generateActionButtons($row);
    }

    return response()->json([
        'draw' => (int) $request->input('draw', 0),
        'recordsTotal' => $totalRecords,
        'recordsFiltered' => $filteredRecords,
        'data' => $data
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
        $this->validate($request, [
            'community_id' => 'required',
        ]); 

        $refrigeratorHolder = new RefrigeratorHolder(); 
        if($request->is_household == "no") {

            $refrigeratorHolder->public_structure_id = $request->public_structure_id;
        } else {

            $refrigeratorHolder->household_id = $request->household_id;

            if($request->phone_number) {

                $household = Household::findOrFail($request->household_id);
                $household->phone_number = $request->phone_number;
                $household->save();
            }
        }

        $refrigeratorHolder->refrigerator_type_id = $request->refrigerator_type_id;
        $refrigeratorHolder->community_id = $request->community_id;
        $refrigeratorHolder->refrigerator_model_id = $request->refrigerator_model_id;
        $refrigeratorHolder->number_of_fridge = $request->number_of_fridge;
        $refrigeratorHolder->date = $request->date;
        $refrigeratorHolder->year = $request->year;
        $refrigeratorHolder->is_paid = $request->is_paid;
        $refrigeratorHolder->payment = $request->payment;
        $refrigeratorHolder->notes = $request->notes;
        $refrigeratorHolder->save();
        $id = $refrigeratorHolder->id;

        if($request->receive_number) {

            $newRefrigeratorHolderNumber = new RefrigeratorHolderReceiveNumber();
            $newRefrigeratorHolderNumber->receive_number = $request->receive_number;
            $newRefrigeratorHolderNumber->refrigerator_holder_id = $id;
            $newRefrigeratorHolderNumber->year = $refrigeratorHolder->year;
            $newRefrigeratorHolderNumber->maintenance_year = $refrigeratorHolder->maintenance_year;
            $newRefrigeratorHolderNumber->save();
        }
        
        return redirect()->back()->with('message', 'New Refrigerator Holder Added Successfully!');
    }

    /**
     * Get households by community_id.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getPhoneNumber(Request $request)
    {
        $household = Household::where('id', $request->household_id)->get();

        return response()->json(['household' => $household]);
    }

    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id) 
    {
        $refrigeratorHolder = RefrigeratorHolder::findOrFail($id);
        $refrigeratorUsers = [];

        if($refrigeratorHolder->household_id) $refrigeratorUsers = Household::where('is_archived', 0)
            ->where('community_id', $refrigeratorHolder->community_id)
            ->get();

        if($refrigeratorHolder->public_structure_id) $refrigeratorUsers = PublicStructure::where('is_archived', 0)
            ->where('community_id', $refrigeratorHolder->community_id)
            ->where('comet_meter', 0)
            ->get();

        $refrigeratorHolderNumber = RefrigeratorHolderReceiveNumber::where("refrigerator_holder_id", 
            $id)->get(); 

        $refrigeratorModels = RefrigeratorModel::all();

        return view('users.refrigerator.edit', compact('refrigeratorHolder', 'refrigeratorHolderNumber', 
            'refrigeratorModels', 'refrigeratorUsers'));
    }

    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $refrigeratorHolder = RefrigeratorHolder::findOrFail($id);
        $refrigeratorHolderNumber = RefrigeratorHolderReceiveNumber::where("refrigerator_holder_id", 
            $id)->get();

        if($request->household_id) $refrigeratorHolder->household_id = $request->household_id;
        if($request->public_structure_id) $refrigeratorHolder->public_structure_id = $request->public_structure_id;
        $refrigeratorHolder->refrigerator_type_id = $request->refrigerator_type_id;
        $refrigeratorHolder->refrigerator_model_id = $request->refrigerator_model_id;
        $refrigeratorHolder->number_of_fridge = $request->number_of_fridge;
        $refrigeratorHolder->date = $request->date;
        $refrigeratorHolder->year = $request->year;
        $refrigeratorHolder->is_paid = $request->is_paid;
        $refrigeratorHolder->payment = $request->payment;

        if($request->receive_number) {

            if(count($refrigeratorHolderNumber) > 0) {

                $refrigeratorHolderNumber[0]->receive_number = $request->receive_number;
                $refrigeratorHolderNumber[0]->save();
            } else {

                $newRefrigeratorHolderNumber = new RefrigeratorHolderReceiveNumber();
                $newRefrigeratorHolderNumber->receive_number = $request->receive_number;
                $newRefrigeratorHolderNumber->refrigerator_holder_id = $id;
                $newRefrigeratorHolderNumber->year = $refrigeratorHolder->year;
                $newRefrigeratorHolderNumber->maintenance_year = $refrigeratorHolder->maintenance_year;
                $newRefrigeratorHolderNumber->save();
            } 
        }

        if($refrigeratorHolder->household_id) {

            if($request->phone_number) {

                $household = Household::findOrFail($refrigeratorHolder->household_id);
                $household->phone_number = $request->phone_number;
                $household->save();
            }
        }

        $refrigeratorHolder->notes = $request->notes;
        $refrigeratorHolder->save();

        return redirect('/all-meter')->with('message', 'Refrigerator Holder Updated Successfully!');
    }

    /**
     * Show the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $refrigeratorModel = null;
        
        $refrigeratorHolder = RefrigeratorHolder::findOrFail($id);
        $refrigeratorHolderNumber = RefrigeratorHolderReceiveNumber::where("refrigerator_holder_id", 
            $id)->get();
        $community = Community::where('id', $refrigeratorHolder->community_id)->first();
        $household = Household::where('id', $refrigeratorHolder->household_id)->first();
        $public = PublicStructure::where('id', $refrigeratorHolder->public_structure_id)->first();
        $refrigeratorModel = RefrigeratorModel::where('id', $refrigeratorHolder->refrigerator_model_id)->first();

        $response['refrigerator'] = $refrigeratorHolder; 
        $response['community'] = $community;
        $response['household'] = $household;
        $response['public'] = $public;
        $response['refrigeratorHolderNumber'] = $refrigeratorHolderNumber;
        $response['refrigeratorModel'] = $refrigeratorModel;

        return response()->json($response);
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteRefrigeratorHolder(Request $request)
    {
        $id = $request->id;

        $refrigeratorHolder = RefrigeratorHolder::find($id);

        if($refrigeratorHolder) {

            $refrigeratorHolder->is_archived = 1;
            $refrigeratorHolder->save();

            $response['success'] = 1;
            $response['msg'] = 'Refrigerator Holder Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * Get resources from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getHouseholdByCommunity($community_id, $flag)
    {
        $html = "<option disabled selected>Choose one...</option>";

        if($flag == "user") {

            $households = DB::table('refrigerator_holders')
                ->join('households', 'refrigerator_holders.household_id', 'households.id')
                ->where("refrigerator_holders.community_id", $community_id)
                ->where('refrigerator_holders.is_archived', 0)
                ->orderBy('households.english_name', 'ASC')
                ->select('households.id', 'households.english_name')
                ->get();
        } else if($flag == "public") {
 
            $households = DB::table('refrigerator_holders')
                ->join('public_structures', 'refrigerator_holders.public_structure_id', 'public_structures.id')
                ->where('refrigerator_holders.community_id', $community_id)
                ->where('refrigerator_holders.is_archived', 0)
                ->orderBy('public_structures.english_name', 'ASC')
                ->select('public_structures.id as id', 'public_structures.english_name')
                ->get();
        } 

        foreach ($households as $household) {
            $html .= '<option value="'.$household->id.'">'.$household->english_name.'</option>';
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
        $html = "<option disabled selected>Choose one...</option>";

        if (!$community_id) {

            $html = "<option disabled selected>Choose one...</option>";
        } else {

            $publics = DB::table('refrigerator_holders')
                ->join('public_structures', 'refrigerator_holders.public_structure_id', 
                    '=', 'public_structures.id')
                ->where("refrigerator_holders.community_id", $community_id)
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
                
        return Excel::download(new RefrigeratorExport($request), 'rfrigerators.xlsx');
    }

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function import(Request $request)
    {
        Excel::import(new ImportRefrigerator, $request->file('file')); 
            
        return back()->with('success', 'Excel Data Imported successfully.');
    }
}