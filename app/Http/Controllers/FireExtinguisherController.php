<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use App\Models\User;
use App\Models\Community; 
use App\Models\EnergySystem;
use App\Models\EnergySystemType;
use App\Models\ServiceType;
use App\Models\Repository;
use App\Models\EnergyFireExtinguisher;
use App\Models\EnergySystemFireExtinguisher;
use App\Models\FireExtinguisherInstallation;
use App\Models\FireExtinguisherInstallationType;
use App\Models\FireExtinguisherInstallationTeam;

use App\Imports\ImportFireExtinguisher;
use App\Exports\EnergySystemExport;
use Carbon\Carbon;
use Auth;
use DataTables;
use DB;
use Excel;
use Image;
use Route;

class FireExtinguisherController extends Controller
{

    // This method for generating the action buttons
    private function generateActionButtons($row)
    {
        $viewButton = "<a type='button' class='viewFireExtinguisher'  data-id='".$row->id."' data-bs-toggle='modal' data-bs-target='#viewFireExtinguisherModal' ><i class='fa-solid fa-eye text-info'></i></a>";
        $updateButton = "<a type='button' class='updateFireExtinguisher' data-id='".$row->id."' ><i class='fa-solid fa-pen-to-square text-success'></i></a>";
        $deleteButton = "<a type='button' class='deleteFireExtinguisher' data-id='".$row->id."'><i class='fa-solid fa-trash text-danger'></i></a>";
        
        if(Auth::guard('user')->user()->user_type_id == 1 || 
            Auth::guard('user')->user()->user_type_id == 2 ||
            Auth::guard('user')->user()->user_type_id == 3 ||
            Auth::guard('user')->user()->user_type_id == 4) 
        {
                
            return $viewButton." ". $updateButton." ". $deleteButton;
        } else return $viewButton;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {	  

        if (Auth::guard('user')->user() != null) {
            
            $communityFilter = $request->input('community_filter');
            $typeFilter = $request->input('type_filter');
            $yearFilter = $request->input('year_filter');
            $search = $request->input('search.value');

            if ($request->ajax()) { 

                $data = DB::table('fire_extinguisher_installations')
                    ->leftJoin('energy_systems', 'fire_extinguisher_installations.energy_system_id', 'energy_systems.id')
                    ->leftJoin('energy_system_types', 'energy_systems.energy_system_type_id', 'energy_system_types.id')

                    ->leftJoin('repositories', 'fire_extinguisher_installations.repository_id', 'repositories.id')

                    ->leftJoin('fire_extinguisher_installation_teams', 'fire_extinguisher_installations.id', 
                        'fire_extinguisher_installation_teams.fire_extinguisher_installation_id')
                    ->leftJoin('users', 'fire_extinguisher_installation_teams.user_id', 'users.id')

                    ->leftJoin('fire_extinguisher_installation_types', 'fire_extinguisher_installations.id', 
                        'fire_extinguisher_installation_types.fire_extinguisher_installation_id')
                    ->leftJoin('energy_fire_extinguishers', 'energy_fire_extinguishers.id', 
                        'fire_extinguisher_installation_types.energy_fire_extinguisher_id')

                    ->where('fire_extinguisher_installations.is_archived', 0);

                $data->when($communityFilter, fn($q) => $q->where('energy_systems.community_id', $communityFilter))
                    ->when($typeFilter, fn($q) => $q->where('energy_system_types.id', $typeFilter))
                    ->when($yearFilter, fn($q) => $q->where('energy_systems.installation_year', '>=', $yearFilter));

                if (!empty($search)) {
                    $data->where(function ($w) use ($search) {
                        $w->where('energy_systems.name', 'LIKE', "%$search%")
                        ->orWhere('energy_systems.installation_year', 'LIKE', "%$search%")
                        ->orWhere('fire_extinguisher_installations.installation_date', 'LIKE', "%$search%")
                        ->orWhere('users.name', 'LIKE', "%$search%")
                        ->orWhere('repositories.name', 'LIKE', "%$search%")
                        ->orWhere('energy_fire_extinguishers.model', 'LIKE', "%$search%")
                        ->orWhere('energy_system_types.name', 'LIKE', "%$search%");
                    });
                }

                $totalRecords = DB::table('fire_extinguisher_installations')
                    ->where('is_archived', 0)
                    ->count();

                $filteredRecords = (clone $data)
                    ->distinct('fire_extinguisher_installations.id')
                    ->count('fire_extinguisher_installations.id');

                $data = $data
                    ->select(
                        'fire_extinguisher_installations.id as id', 'fire_extinguisher_installations.created_at',
                        'fire_extinguisher_installations.updated_at', 
                        DB::raw('IFNULL(energy_systems.name, repositories.name) as agent'),
                        'fire_extinguisher_installations.quantity', 
                        DB::raw("
                            GROUP_CONCAT(
                                DISTINCT CONCAT(
                                    energy_fire_extinguishers.model,
                                    ' (',
                                    fire_extinguisher_installation_types.quantity,
                                    ')'
                                )
                                SEPARATOR ', '
                            ) as model
                        "),
                        'fire_extinguisher_installations.installation_date', 
                        DB::raw("
                            GROUP_CONCAT(DISTINCT users.name SEPARATOR ', ') as users
                        "),
                        DB::raw("'action' AS action")
                    )
                    ->groupBy(
                        'fire_extinguisher_installations.id',
                        'fire_extinguisher_installations.created_at',
                        'fire_extinguisher_installations.updated_at',
                        'energy_systems.name',
                        'repositories.name',
                        'fire_extinguisher_installations.quantity',
                        'fire_extinguisher_installations.installation_date')
                    ->orderByDesc('fire_extinguisher_installations.id')
                    ->offset($request->start)
                    ->limit($request->length)
                    ->get();


                foreach ($data as $row) {

                    $row->action = $this->generateActionButtons($row); // Add the action buttons
                }

                return response()->json([
                    "draw" => $request->draw,  // DataTables draw count
                    "recordsTotal" => $totalRecords,
                    "recordsFiltered" => $filteredRecords,
                    "data" => $data
                ]); 
            }
        } else {

            return view('errors.not-found');
        }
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
        $fireExtinguisher = new FireExtinguisherInstallation();
        if($request->location_type == "repository") $fireExtinguisher->repository_id = $request->location_id;
        else $fireExtinguisher->energy_system_id = $request->location_id;
        $fireExtinguisher->installation_date = $request->installation_date;
        $fireExtinguisher->quantity = $request->q_type1 + $request->q_type2;
        $fireExtinguisher->notes = $request->notes;
        $fireExtinguisher->save();


        foreach([
            [
                'type'=>$request->type1,
                'qty'=>$request->q_type1
            ],
            [
                'type'=>$request->type2,
                'qty'=>$request->q_type2
            ]
        ] as $item) {

            if($item['type']) {
                FireExtinguisherInstallationType::create([
                    'fire_extinguisher_installation_id' =>$fireExtinguisher->id,
                    'energy_fire_extinguisher_id' =>$item['type'],
                    'quantity' =>$item['qty']
                ]);
            }
        }


        foreach ($request->installed_by ?? [] as $userId) {

            FireExtinguisherInstallationTeam::create([
                'fire_extinguisher_installation_id' => $fireExtinguisher->id,
                'user_id' => $userId,
            ]);
        }

        return redirect('/energy-system-summary')
            ->with('message', 'Returned Energy System Added Successfully!');
    }

    /**
     * View Edit page.
     *
     * @param  int $id 
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $fireInstallationTypes = FireExtinguisherInstallationType::with([
                'EnergyFireExtinguisher'
            ])
            ->where('fire_extinguisher_installation_id', $id)
            ->get();

        $installedByUsers = FireExtinguisherInstallationTeam::with([
                'User'
            ])
            ->where('fire_extinguisher_installation_id', $id)
            ->get();

        $fireInstallation = FireExtinguisherInstallation::with([
            'EnergySystem',
            'Repository',
            'installationTypes.EnergyFireExtinguisher',
            'installationTeam.User',
        ])->findOrFail($id);

        $typeIds = $fireInstallation->installationTypes
            ->pluck('energy_fire_extinguisher_id');

        $extinguishers = EnergyFireExtinguisher::whereNotIn('id', $typeIds)->get();


        $userIds = $fireInstallation->installationTeam
            ->pluck('user_id');

        $users = User::where('is_archived',0)
            ->whereNotIn('id',$userIds)
            ->get();

        return view('system.energy.extinguisher.edit', compact('fireInstallation', 'fireInstallationTypes', 
            'extinguishers', 'users', 'installedByUsers'
        ));
    }


    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request,$id)
    {
        $fireInstallation = FireExtinguisherInstallation::findOrFail($id);
        $fireInstallation->update([
            'installation_date'=>$request->installation_date,
            'notes'=>$request->notes,
            'quantity'=>$request->quantity
        ]);

        if($request->old_quantities) {

            foreach($request->old_quantities as $typeId=>$quantity) {

                FireExtinguisherInstallationType::where('id',$typeId)
                ->update([
                    'quantity'=>$quantity
                ]);
            }
        }

        if($request->new_types) {

            foreach($request->new_types as $index=>$typeId) {

                FireExtinguisherInstallationType::create([
                    'fire_extinguisher_installation_id'=>$id,
                    'energy_fire_extinguisher_id'=>$typeId,
                    'quantity'=>$request->new_quantities[$index] ?? 1
                ]);
            }
        }

        if($request->new_teams) {

            foreach($request->new_teams as $userId) {

                $exists = FireExtinguisherInstallationTeam::where([
                    'fire_extinguisher_installation_id'=>$id,
                    'user_id'=>$userId
                ])->exists();


                if(!$exists) {

                    FireExtinguisherInstallationTeam::create([
                        'fire_extinguisher_installation_id'=>$id,
                        'user_id'=>$userId
                    ]);
                }
            }
        }

        $totalQuantity = FireExtinguisherInstallationType::where(
            'fire_extinguisher_installation_id',
            $id
        )->sum('quantity');


        $fireInstallation->update(['quantity'=>$totalQuantity]);

        return redirect('/energy-system-summary')->with('message', 'Fire installation Updated successfully');

    }

    /**
     * View show page.
     *
     * @param  int $id 
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $types = null; $teams = null;

        $fireExtinguisherInstallation = FireExtinguisherInstallation::findOrFail($id);
        $installation = FireExtinguisherInstallation::with([
            'Repository',
            'EnergySystem'
        ])->findOrFail($id); 

        $location = $installation->Repository
            ?? $installation->EnergySystem;

        $types = FireExtinguisherInstallationType::with([
            'EnergyFireExtinguisher'
        ])
        ->where('fire_extinguisher_installation_id', $id)
        ->get();

        $teams = FireExtinguisherInstallationTeam::with([
            'User'
        ])
        ->where('fire_extinguisher_installation_id', $id)
        ->get();

        $response['fireExtinguisherInstallation'] = $fireExtinguisherInstallation;
        $response['location'] = $location;
        $response['teams'] = $teams;
        $response['types'] = $types;

        return response()->json($response);
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteFire(Request $request)
    {
        $id = $request->id;
        $type = FireExtinguisherInstallation::findOrFail($id);
        $type->is_archived = 1;
        $type->save();

        $response['success'] = 1;
        $response['msg'] = 'Fire Extinguisher Deleted successfully'; 


        return response()->json($response);
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteType($id)
    {
        $type = FireExtinguisherInstallationType::findOrFail($id);

        $type->delete();
        $response['success'] = 1;
        $response['msg'] = 'Type Deleted successfully'; 


        return response()->json($response);
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteTeam($id)
    {
        $team = FireExtinguisherInstallationTeam::findOrFail($id);

        $team->delete();
        $response['success'] = 1;
        $response['msg'] = 'Team member Deleted successfully'; 


        return response()->json($response);
    }

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function import(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        try {

            Excel::import(new ImportFireExtinguisher, $request->file('excel_file'));

            return back()->with('success', 'Fire Extinguisher Imported successfully.');

        } catch (ValidationException $e) {

            dd($e->failures());

        } catch (\Exception $e) {

            dd($e->getMessage());

        }
    }
}