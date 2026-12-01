<?php



namespace App\Http\Controllers;



use Illuminate\Http\Request;

use App\Http\Controllers\Controller;

use App\Providers\RouteServiceProvider;

use Illuminate\Support\Facades\Http;

use Illuminate\Foundation\Auth\AuthenticatesUsers;

use App\Models\User;

use App\Models\Community;
use App\Models\Town;
use App\Models\Household;
use App\Models\WorkshopType; 
use App\Models\WorkshopCommunity;
use App\Models\WorkshopCommunityCoTrainer;
use App\Models\WorkshopCommunityPhoto;
use App\Models\WorkshopMultipleLocation;
use App\Models\WorkshopIndividualType;
use App\Exports\AllWorkshopsExport;
use App\Imports\ImportWorkshops;

use Intervention\Image\Facades\Image;

use Auth;

use DB;

use Route;

use DataTables;

use Excel;



class AllWorkshopsController extends Controller

{

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {	
        $communityFilter = $request->input('community_filter');
        $townFilter = $request->input('town_filter');
        $coverageFilter = $request->input('coverage_filter');
        $typeFilter = $request->input('type_filter');
        $dateFilter = $request->input('date_filter');


        if (Auth::guard('user')->user() != null) {

            if ($request->ajax()) {

                $data = DB::table('workshop_communities')
                    ->leftJoin('towns', 'workshop_communities.town_id', 'towns.id')
                    ->leftJoin('communities', 'workshop_communities.community_id', 'communities.id')
                    ->leftJoin('compounds', 'workshop_communities.compound_id', 'compounds.id')
                    ->leftJoin('households', 'workshop_communities.household_id', 'households.id')
                    ->leftJoin('workshop_multiple_locations', 'workshop_communities.id', 
                        'workshop_multiple_locations.workshop_community_id')
                    ->leftJoin('communities as group_communities', 'group_communities.id', 
                        'workshop_multiple_locations.community_id')
                    ->leftJoin('towns as group_towns', 'group_towns.id', 
                        'workshop_multiple_locations.town_id')
                    ->join('workshop_types', 'workshop_communities.workshop_type_id', 'workshop_types.id')
                    ->join('users as lead', 'workshop_communities.lead_by', 'lead.id')
                    ->leftJoin('workshop_community_co_trainers', 'workshop_communities.id', 
                        'workshop_community_co_trainers.workshop_community_id')
                    ->leftJoin('workshop_group_households', 'workshop_communities.id', 
                        'workshop_group_households.workshop_community_id')
                    ->leftJoin('households as group_households', 'workshop_group_households.household_id',
                        'group_households.id'
                    )
                    ->leftJoin('users as co_trainers', 'workshop_community_co_trainers.user_id', 'co_trainers.id')
                    ->where('workshop_communities.is_archived', 0);


                    if ($communityFilter != null) {

                        $data->where(function ($query) use ($communityFilter) {

                            $query->where('communities.id', $communityFilter)
                                ->orWhere('group_communities.id', $communityFilter);

                        });
                    }
                    if ($townFilter != null) {

                        $data->where(function ($query) use ($townFilter) {

                            $query->where('towns.id', $townFilter)
                                ->orWhere('group_towns.id', $townFilter);

                        });
                    }
                    if($typeFilter != null) {

                        $data->where('workshop_types.id', $typeFilter);
                    }
                
                    if ($coverageFilter === 'single_community') {

                        $data->whereNotNull('workshop_communities.community_id');

                    } elseif ($coverageFilter === 'single_town') {

                        $data->whereNotNull('workshop_communities.town_id');

                    } elseif ($coverageFilter === 'multiple_communities') {

                        $data->whereNull('workshop_communities.community_id')
                            ->whereNull('workshop_communities.town_id')
                            ->whereExists(function ($query) {

                                $query->select(DB::raw(1))
                                    ->from('workshop_multiple_locations as wml')
                                    ->whereColumn(
                                        'wml.workshop_community_id',
                                        'workshop_communities.id'
                                    )
                                    ->whereNotNull('wml.community_id')
                                    ->where('wml.is_archived', 0)
                                    ->groupBy('wml.workshop_community_id')
                                    ->havingRaw(
                                        'COUNT(DISTINCT wml.community_id) > 1'
                                    );
                            });

                    } elseif ($coverageFilter === 'multiple_towns') {

                        $data->whereExists(function ($query) {
                            $query->select(DB::raw(1))
                                ->from('workshop_multiple_locations as wml')
                                ->whereColumn(
                                    'wml.workshop_community_id',
                                    'workshop_communities.id'
                                )
                                ->whereNotNull('wml.town_id');
                        });

                    }

                    if($dateFilter != null) {

                        $data->where('workshop_communities.date', '>=', $dateFilter);
                    }


                    $data->select(
                            DB::raw('MAX(workshop_communities.id) as id'),                            
                            'workshop_types.english_name as workshop_type',
                            'workshop_communities.date',
                            'workshop_communities.notes',
                            'communities.english_name as community_name',
                            'towns.english_name as town_name',

                            DB::raw('MAX(workshop_communities.created_at) as created_at'),
                            DB::raw('MAX(workshop_communities.updated_at) as updated_at'),

                            'workshop_communities.number_of_male',
                            'workshop_communities.number_of_female',
                            'workshop_communities.number_of_youth',

                            'lead.name as lead_user_name',
                            'compounds.english_name as compound',

                            DB::raw(
                                "GROUP_CONCAT(
                                    DISTINCT co_trainers.name
                                    ORDER BY co_trainers.name
                                    SEPARATOR ', '
                                ) as co_trainer"
                            ),

                            DB::raw(
                                "IF(workshop_communities.household_id IS NOT NULL, 'yes', 'no')
                                as is_household"
                            ),

                            'households.english_name as household',

                            DB::raw(
                                'GROUP_CONCAT(
                                    DISTINCT group_households.english_name
                                    ORDER BY group_households.english_name
                                    SEPARATOR "||"
                                ) as group_households'
                            ),

                            DB::raw("
                                GROUP_CONCAT(
                                    DISTINCT group_communities.english_name
                                    ORDER BY group_communities.english_name
                                    SEPARATOR ', '
                                ) as multiple_community_names
                            "),

                            DB::raw("
                                GROUP_CONCAT(
                                    DISTINCT group_towns.english_name
                                    ORDER BY group_towns.english_name
                                    SEPARATOR ', '
                                ) as multiple_town_names
                            "),

                            DB::raw("
                                CASE
                                    WHEN workshop_communities.community_id IS NOT NULL
                                        THEN 'Single Community'

                                    WHEN workshop_communities.town_id IS NOT NULL
                                        THEN 'Single Town'

                                    WHEN COUNT(DISTINCT group_communities.id) > 0
                                        THEN 'Multiple Communities'

                                    WHEN COUNT(DISTINCT group_towns.id) > 0
                                        THEN 'Multiple Towns'

                                    ELSE 'Unknown'
                                END AS workshop_coverage
                            "),

                        )
                        ->groupBy(
                            'workshop_communities.workshop_type_id',
                            'workshop_communities.community_id',
                            'workshop_communities.compound_id',
                            'workshop_communities.household_id',
                            'workshop_communities.date',
                            'workshop_communities.number_of_hours',
                            'workshop_communities.number_of_male',
                            'workshop_communities.number_of_female',
                            'workshop_communities.number_of_youth',
                            'workshop_communities.lead_by',
                            'workshop_communities.lawyer',
                            'workshop_communities.notes',
                            'workshop_communities.stories',
                            'workshop_types.english_name',
                            'communities.english_name',
                            'compounds.english_name',
                            'households.english_name',
                            'lead.name'
                        )

                        ->orderByDesc('workshop_communities.date')
                        ->orderByRaw('MAX(workshop_communities.id) DESC');
                return Datatables::of($data)

                    ->addIndexColumn()
                    ->editColumn('is_household', function ($row) {

                        if ($row->is_household == 'yes') {
                            return $row->household;
                        }

                        $count = 0;

                        if (!empty($row->group_households)) {

                            $count = count(array_filter(explode('||', $row->group_households)));

                            return '
                                <a href="#"
                                    class="view-households ms-1"
                                    data-households="'.e($row->group_households).'">
                                    <span class="badge bg-primary">
                                        '.$count.' Households
                                    </span>
                                </a>
                            ';
                        }

                        // Fallback: no linked households
                        $participants =
                            (int)($row->number_of_male ?? 0) +
                            (int)($row->number_of_female ?? 0)+
                            (int)($row->number_of_youth ?? 0);

                        return '
                            <span class="badge bg-secondary">
                                Group Workshop
                            </span>
                            <br>
                            <small class="text-muted">
                                '.$participants.' participants
                            </small>
                        ';

                        // if ($row->is_household == 'yes') {
                        //     return $row->household;
                        // } 

                        // $count = 0;

                        // if (!empty($row->group_households)) {

                        //     $count = count(explode('||', $row->group_households));
                        // }

                        // return  '
                        //     <span class="text-muted">No</span>
                        //     <a href="#" class="view-households ms-1">
                        //         <span class="badge bg-primary">
                        //             '.$count.' Households
                        //         </span>
                        //     </a>
                        // ';
                    })

                    ->addColumn('action', function($row) {

                        $viewButton = "<a type='button' class='viewAllWorkshops' data-id='".$row->id."' data-bs-toggle='modal' data-bs-target='#viewAllWorkshopModal' ><i class='fa-solid fa-eye text-info'></i></a>";
                        $updateButton = "<a type='button' class='updateAllWorkshops' data-id='".$row->id."' ><i class='fa-solid fa-pen-to-square text-success'></i></a>";

                        return $viewButton." ". $updateButton;
                    })

                    ->filter(function ($instance) use ($request) {

                        if (!empty($request->get('search'))) {

                                $instance->where(function($w) use($request){

                                $search = $request->get('search');

                                $w->orWhere('communities.english_name', 'LIKE', "%$search%")

                                ->orWhere('communities.arabic_name', 'LIKE', "%$search%")

                                ->orWhere('workshop_types.english_name', 'LIKE', "%$search%")

                                ->orWhere('workshop_types.arabic_name', 'LIKE', "%$search%");

                              //  ->orWhere('lead.name', 'LIKE', "%$search%")
                               // ->orWhere('lead.co_trainer', 'LIKE', "%$search%");
                            });
                        }
                    })

                ->rawColumns(['is_household', 'action'])

                ->make(true);

            }

     

            $communities = Community::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();

            $towns = Town::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();

            $workshopTypes = WorkshopType::where('is_archived', 0)->get();

            $users = User::where('is_archived', 0)->get();





            return view('workshop.index', compact('communities', 'workshopTypes', 'users', 'towns'));

        } else {



            return view('errors.not-found');

        }

    }



    /**

     * Show the specified resource from storage.

     *

     * @param  int $id

     * @return \Illuminate\Http\Response

     */

    public function show($id)
    {
        $allWorkshop = WorkshopCommunity::findOrFail($id);
        $coTrainers = null;
        $household = null;
        $community = null;
        $town = null;
        $communities = null;
        $towns = null;

        $community = Community::where("is_archived", 0)
            ->where('id', $allWorkshop->community_id)
            ->first();
        $town = Town::where("is_archived", 0)
            ->where('id', $allWorkshop->town_id)
            ->first();
        $communities = DB::table('workshop_multiple_locations')
            ->where("workshop_multiple_locations.is_archived", 0)
            ->where('workshop_multiple_locations.workshop_community_id', $id)
            ->join('communities', 'workshop_multiple_locations.community_id', 'communities.id')
            ->select('communities.english_name')
            ->get();

        $towns = DB::table('workshop_multiple_locations')
            ->where("workshop_multiple_locations.is_archived", 0)
            ->where('workshop_multiple_locations.workshop_community_id', $id)
            ->join('towns', 'workshop_multiple_locations.town_id', 'towns.id')
            ->select('towns.english_name')
            ->get();

        $workshopType = WorkshopType::where("is_archived", 0)
            ->where('id', $allWorkshop->workshop_type_id)
            ->first();

        $leadBy = User::where("is_archived", 0)
            ->where('id', $allWorkshop->lead_by)
            ->first();

        $coTrainers = DB::table('workshop_community_co_trainers')
            ->join('workshop_communities', 'workshop_community_co_trainers.workshop_community_id', 'workshop_communities.id')
            ->join('users as co_trainers', 'workshop_community_co_trainers.user_id', 'co_trainers.id')
            ->where('workshop_community_co_trainers.workshop_community_id', $id)
            ->select('co_trainers.name')
            ->get();

        $workshopCommunityPhotos = WorkshopCommunityPhoto::where('workshop_community_id', $id)->get();

        if($allWorkshop->household_id) $household = Household::findOrFail($allWorkshop->household_id);

        $response['allWorkshop'] = $allWorkshop;
        $response['town'] = $town;
        $response['community'] = $community;
        $response['communities'] = $communities;
        $response['towns'] = $towns;
        $response['workshopType'] = $workshopType;
        $response['leadBy'] = $leadBy;
        $response['coTrainers'] = $coTrainers;
        $response['workshopCommunityPhotos'] = $workshopCommunityPhotos;
        $response['household'] = $household;

        return response()->json($response);
    }



     /**

     * View Edit page.

     *

     * @param  int $id

     * @return \Illuminate\Http\Response

     */

    public function edit($id) 
    {
        $workshopIndividualTypes = null; 
        $communities = null;
        $towns = null;

        $workshopCommunity = WorkshopCommunity::findOrFail($id);
        $workshopType = WorkshopType::findOrFail($workshopCommunity->workshop_type_id);
        $workshopCommunityCoTrainers = DB::table('workshop_community_co_trainers')
            ->join('workshop_communities', 'workshop_community_co_trainers.workshop_community_id', 'workshop_communities.id')
            ->join('users as co_trainers', 'workshop_community_co_trainers.user_id', 'co_trainers.id')
            ->where('workshop_community_co_trainers.workshop_community_id', $id)
            ->select(
                'co_trainers.name', 'co_trainers.id as co_trainer_id', 
                'workshop_community_co_trainers.id as id'
            )->get();

        $workshopCommunityPhotos = WorkshopCommunityPhoto::where('workshop_community_id', $id)
            ->get();

        $users = User::where("is_archived", 0)->get();

        $coTrainers = User::where("is_archived", 0)->get();

        $allCommunities = Community::where("is_archived", 0)->get();
        $allTowns = Town::where("is_archived", 0)->get();

        $workshopIndividualTypes = WorkshopIndividualType::where("is_archived", 0)->get();

        $households = Household::where("is_archived", 0)->get();

        $communities = DB::table('workshop_multiple_locations')
            ->where("workshop_multiple_locations.is_archived", 0)
            ->where('workshop_multiple_locations.workshop_community_id', $id)
            ->join('communities', 'workshop_multiple_locations.community_id', 'communities.id')
            ->select('communities.english_name', 'workshop_multiple_locations.id')
            ->get();

        $towns = DB::table('workshop_multiple_locations')
            ->where("workshop_multiple_locations.is_archived", 0)
            ->where('workshop_multiple_locations.workshop_community_id', $id)
            ->join('towns', 'workshop_multiple_locations.town_id', 'towns.id')
            ->select('towns.english_name', 'workshop_multiple_locations.id')
            ->get();

        return view('workshop.edit', compact('workshopCommunity', 'workshopType', 'users', 'households',
            'workshopCommunityPhotos', 'workshopCommunityCoTrainers', 'coTrainers', 'workshopIndividualTypes',
            'communities', 'towns', 'allCommunities', 'allTowns'));

    }



    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $workshopCommunity = WorkshopCommunity::findOrFail($id);

        if($request->number_of_hours) $workshopCommunity->number_of_hours = $request->number_of_hours;
        if($request->number_of_male) $workshopCommunity->number_of_male = $request->number_of_male;
        if($request->number_of_female) $workshopCommunity->number_of_female = $request->number_of_female;
        if($request->number_of_youth) $workshopCommunity->number_of_youth = $request->number_of_youth;
        if($request->workshop_place) $workshopCommunity->workshop_place = $request->workshop_place;
        if($request->lead_by) $workshopCommunity->lead_by = $request->lead_by;
        if($request->notes) $workshopCommunity->notes = $request->notes;
        if($request->stories) $workshopCommunity->stories = $request->stories;
        $workshopCommunity->save();


        if($request->new_co_trainers) {

            for($i=0; $i < count($request->new_co_trainers); $i++) {

                $workshopCoTrainer = new WorkshopCommunityCoTrainer();
                $workshopCoTrainer->user_id = $request->new_co_trainers[$i];
                $workshopCoTrainer->workshop_community_id = $workshopCommunity->id;
                $workshopCoTrainer->save();
            }
        }


        if($request->more_co_trainers) {

            for($i=0; $i < count($request->more_co_trainers); $i++) {

                $workshopCoTrainer = new WorkshopCommunityCoTrainer();
                $workshopCoTrainer->user_id = $request->more_co_trainers[$i];
                $workshopCoTrainer->workshop_community_id = $workshopCommunity->id;
                $workshopCoTrainer->save();
            }
        }

        if($request->more_communities) {

            for($i=0; $i < count($request->more_communities); $i++) {

                $workshopMultipleCommunity = new WorkshopMultipleLocation();
                $workshopMultipleCommunity->community_id = $request->more_communities[$i];
                $workshopMultipleCommunity->workshop_community_id = $workshopCommunity->id;
                $workshopMultipleCommunity->save();
            }
        }

        if($request->more_towns) {

            for($i=0; $i < count($request->more_towns); $i++) {

                $workshopMultipleCommunity = new WorkshopMultipleLocation();
                $workshopMultipleCommunity->town_id = $request->more_towns[$i];
                $workshopMultipleCommunity->workshop_community_id = $workshopCommunity->id;
                $workshopMultipleCommunity->save();
            }
        }

        if ($request->file('new_photos')) {

            foreach($request->new_photos as $photo) {
                $original_name = $photo->getClientOriginalName();
                $extra_name  = uniqid().'_'.time().'_'.uniqid(). '.'. $photo->extension();
                $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                $destinationPath = public_path().'/workshops' ;
                $photo->move($destinationPath, $extra_name);

                $workshopPhoto = new WorkshopCommunityPhoto();
                $workshopPhoto->name = $extra_name;
                $workshopPhoto->workshop_community_id = $id;
                $workshopPhoto->save();
            }
        }


        if ($request->file('more_photos')) {

            foreach($request->more_photos as $photo) {

                $original_name = $photo->getClientOriginalName();
                $extra_name  = uniqid().'_'.time().'_'.uniqid(). '.'. $photo->extension();
                $encoded_base64_image = substr($photo, strpos($photo, ',') + 1); 
                $destinationPath = public_path().'/workshops' ;
                $photo->move($destinationPath, $extra_name);

                $workshopPhoto = new WorkshopCommunityPhoto();
                $workshopPhoto->name = $extra_name;
                $workshopPhoto->workshop_community_id = $id;
                $workshopPhoto->save();
            }
        }

        return redirect('/all-workshop')->with('message', 'Workshop Data Updated Successfully!');
    }



    /**

     * Delete a resource from storage.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return \Illuminate\Http\Response

     */

    public function deleteWorkshopPhoto(Request $request)

    {

        $id = $request->id;



        $workshopPhoto = WorkshopCommunityPhoto::find($id);



        if($workshopPhoto) {



            $workshopPhoto->delete();

            

            $response['success'] = 1;

            $response['msg'] = 'Photo Deleted successfully'; 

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
    public function deleteWorkshopCommunity(Request $request)
    {
        $id = $request->id;

        $workshopCommunity = WorkshopMultipleLocation::find($id);

        if($workshopCommunity) {

            $workshopCommunity->is_archived = 1;
            $workshopCommunity->save();
            $response['success'] = 1;
            $response['msg'] = 'Community/Town Deleted successfully'; 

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
    public function deleteWorkshopCommunityCoTrainer(Request $request)
    {
        $id = $request->id;

        $workshopCoTrainer = WorkshopCommunityCoTrainer::find($id);

        if($workshopCoTrainer) {

            $workshopCoTrainer->delete();
            $response['success'] = 1;
            $response['msg'] = 'Co-Trainer Deleted successfully'; 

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

                

        return Excel::download(new AllWorkshopsExport($request), 'all_workshops.xlsx');

    }



    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function import(Request $request)
{

    $request->validate([
    'excel_file' => 'required|file|mimes:xlsx,xls|max:10240',
], [
    'excel_file.uploaded' => 'File upload failed. Check file size or php.ini.',
]);


    $path = $request->file('excel_file')->store('temp');

    try {
        Excel::import(new ImportWorkshops, storage_path('app/' . $path));

        \Storage::delete($path);

        return back()->with('success', 'Excel Data imported successfully!');
    } catch (\Exception $e) {

        \Storage::delete($path);

        dd(
            $e->getMessage(),
            $e->getFile(),
            $e->getLine() 
        );
    }
}
}