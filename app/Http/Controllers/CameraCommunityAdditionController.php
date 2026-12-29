<?php



namespace App\Http\Controllers;

use App\Models\Repository;
use App\Services\RelatedChangeTracker;

use App\Models\Town;

use App\Models\Compound;


use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use App\Models\CameraCommunityAddition;

use Yajra\DataTables\DataTables;

use App\Models\SubRegion;

use App\Models\Community;

use App\Models\Region;

use App\Models\CameraCommunity;

use App\Models\Camera;

use App\Models\NvrCamera;

use App\Models\Donor;

use Maatwebsite\Excel\Facades\Excel;

use App\Exports\CameraAdditionsExport;



class CameraCommunityAdditionController extends Controller

{

    public function index(Request $request)

    {

        if ($request->ajax()) {

        $query = CameraCommunityAddition::with([
            'cameraCommunity.community',
            'cameraCommunity.repository',
            'cameraCommunity.town',
            'cameraCommunity.compound',
            'camera',
            'nvrCamera',
            'compound'
        ])->latest();


if ($request->filled('region_filter')) {
    $regionId = $request->region_filter;

    $query->whereHas('cameraCommunity', function ($locationQuery) use ($regionId) {
        $locationQuery->where(function ($q) use ($regionId) {
            $q->whereHas('community', function ($communityQuery) use ($regionId) {
                $communityQuery->where('region_id', $regionId);
            })
            ->orWhereHas('repository', function ($repositoryQuery) use ($regionId) {
                $repositoryQuery->where('region_id', $regionId);
            })
            ->orWhereHas('town', function ($townQuery) use ($regionId) {
                $townQuery->where('region_id', $regionId);
            })
            ->orWhereExists(function ($greenhouseQuery) use ($regionId) {
                $greenhouseQuery->select(DB::raw(1))
                    ->from('greenhouses')
                    ->whereColumn('greenhouses.id', 'camera_communities.greenhouse_id')
                    ->where('greenhouses.region_id', $regionId);
            })
            ->orWhereExists(function ($energyQuery) use ($regionId) {
                $energyQuery->select(DB::raw(1))
                    ->from('energy_systems')
                    ->join('communities as energy_communities', 'energy_systems.community_id', '=', 'energy_communities.id')
                    ->whereColumn('energy_systems.id', 'camera_communities.energy_system_id')
                    ->where('energy_communities.region_id', $regionId);
            });
        });
    });
}


            if ($request->filled('community_filter')) {

                $query->whereHas('cameraCommunity', function ($q) use ($request) {

                    $q->where('community_id', $request->community_filter);

                });

            }



            if ($request->filled('date_filter')) {

                $query->whereDate('date_of_addition', $request->date_filter);

            }



            return DataTables::of($query)

                ->addIndexColumn()

->addColumn('community', function ($row) {
    $location = $row->cameraCommunity;

    if (!$location) {
        return 'N/A';
    }

    if ($location->community) {
        $name = 'Community: ' .
            $location->community->english_name;

        if ($location->compound) {
            $name .= ' - ' .
                $location->compound->english_name;
        }

        return $name;
    }

    if ($location->repository) {
        return 'Repository: ' .
            $location->repository->name;
    }

    if ($location->town) {
        return 'Town: ' .
            $location->town->english_name;
    }

    if ($location->greenhouse_id) {
        $greenhouseName = DB::table('greenhouses')
            ->where('id', $location->greenhouse_id)
            ->value('english_name');

        return 'Green House: ' . ($greenhouseName ?? 'N/A');
    }

    if ($location->energy_system_id) {
        $energySystemName = DB::table('energy_systems')
            ->where('id', $location->energy_system_id)
            ->value('name');

        return 'Energy Room: ' . ($energySystemName ?? 'N/A');
    }

    return 'N/A';
})

                ->addColumn('camera_type', function ($row) {

                    return $row->camera->model ?? 'N/A';

                })

                ->addColumn('nvr', function ($row) {

                    return $row->nvrCamera->model ?? 'None';

                })

                ->addColumn('compound', function ($row) {

                    return $row->compound ? $row->compound->english_name : '';

                })

                ->addColumn('donors', function ($row) {

                    $donors = $row->donors()->with('donor')->get();

                    return $donors->pluck('donor.donor_name')->implode(', ');

                })

                ->addColumn('action', function ($row) {

                    $updateButton = "<a type='button' class='updateAddition' data-id='".$row->id."'>

                                        <i class='fa-solid fa-pen-to-square text-success'></i>

                                     </a>";

                    $deleteButton = "<a type='button' class='deleteAddition' data-id='".$row->id."'>

                                        <i class='fa-solid fa-trash text-danger'></i>

                                     </a>";

                    return $updateButton . " " . $deleteButton;

                })

                ->rawColumns(['action'])

                ->make(true);

        }



$cameraCommunities = CameraCommunity::with([
    'community',
    'repository',
    'town',
    'compound',
])
    ->select('camera_communities.*')
    ->addSelect([
        'greenhouse_name' => DB::table('greenhouses')
            ->select('english_name')
            ->whereColumn('greenhouses.id', 'camera_communities.greenhouse_id')
            ->limit(1),
        'energy_system_name' => DB::table('energy_systems')
            ->select('name')
            ->whereColumn('energy_systems.id', 'camera_communities.energy_system_id')
            ->limit(1),
    ])
    ->where('is_archived', 0)
    ->get();
        $cameras = Camera::all();

        $nvrs = NvrCamera::all();



        $communities = Community::whereIn('id', function ($q) {

            $q->select('community_id')

              ->from('camera_communities')

              ->whereNotNull('community_id');

        })->get();



        $regions = Region::where('is_archived', 0)
            ->orderBy('english_name')
            ->get();
        

        $subRegions = SubRegion::all();

        $compounds = \App\Models\Compound::all();

        $donors = Donor::all();



        return view('services.camera.additions.index', compact(

            'cameraCommunities',

            'cameras',

            'nvrs',

            'subRegions',

            'communities',

            'regions',

            'compounds',

            'donors'

        ));

    }



    public function store(Request $request)

    {

        $validated = $request->validate([

            'camera_community_id' => 'required|exists:camera_communities,id',

            'date_of_addition' => 'required|date',

            'number_of_cameras' => 'required|integer|min:0',

            'camera_id' => 'required|exists:cameras,id',

            'nvr_camera_id' => 'nullable|exists:nvr_cameras,id',

            'number_of_nvr' => 'nullable|integer|min:0',

            'notes' => 'nullable|string',

            'compound_id' => 'nullable|exists:compounds,id',

            'sd_card_number' => 'nullable|numeric',

            'donor_ids' => 'nullable|array',

            'donor_ids.*' => 'exists:donors,id',

        ]);

        


        $validated['number_of_nvr'] = $validated['number_of_nvr'] ?? 0;

        $cameraCommunity = CameraCommunity::findOrFail(
        $validated['camera_community_id']
            );

            if (!$cameraCommunity->community_id) {
                $validated['compound_id'] = null;
            } elseif ($cameraCommunity->compound_id) {
                $validated['compound_id'] =
                    $cameraCommunity->compound_id;
            }
        

        $addition = CameraCommunityAddition::create($validated);



        // حفظ المتبرعين

        if ($request->has('donor_ids') && is_array($request->donor_ids)) {

            foreach ($request->donor_ids as $donorId) {

                $addition->donors()->create(['donor_id' => $donorId]);

            }

        }



        // Sent from the installed-camera edit page
        if ($request->expectsJson()) {
            return response()->json([
                'success' => 1,
                'msg' => 'Added cameras saved successfully.',
                'addition' => self::rowData($addition),
            ]);
        }

        return redirect()->route('camera.all')->with('message', 'Camera addition created successfully.');

    }



    public function edit($id)

    {

        $addition = CameraCommunityAddition::with('donors')->findOrFail($id);

        $cameraCommunities = CameraCommunity::with([
            'community',
            'repository',
            'town',
            'compound',
        ])
            ->where('is_archived', 0)
            ->get();
        $cameras = Camera::all();

        $nvrs = NvrCamera::all();

        $communities = Community::all();

        $compounds = \App\Models\Compound::all();

        $donors = Donor::all();

        return view('services.camera.additions.edit', compact(

            'addition',

            'cameraCommunities',

            'cameras',

            'nvrs',

            'communities',

            'compounds',

            'donors'

        ));

    }



    public function update(Request $request, $id)

    {

        $validated = $request->validate([

            'camera_community_id' => 'required|exists:camera_communities,id',

            'date_of_addition' => 'required|date',

            'number_of_cameras' => 'required|integer|min:0',

            'camera_id' => 'required|exists:cameras,id',

            'nvr_camera_id' => 'nullable|exists:nvr_cameras,id',

            'number_of_nvr' => 'nullable|integer|min:0',

            'notes' => 'nullable|string',

            'compound_id' => 'nullable|exists:compounds,id',

            'sd_card_number' => 'nullable|numeric',

            'donor_ids' => 'nullable|array',

            'donor_ids.*' => 'exists:donors,id',

        ]);

        


        $validated['number_of_nvr'] = $validated['number_of_nvr'] ?? 0;

        

        $cameraCommunity = CameraCommunity::findOrFail(
                $validated['camera_community_id']
            );

            if (!$cameraCommunity->community_id) {
                $validated['compound_id'] = null;
            } elseif ($cameraCommunity->compound_id) {
                $validated['compound_id'] =
                    $cameraCommunity->compound_id;
            }
        $addition = CameraCommunityAddition::findOrFail($id);

        $addition->update($validated);

        

        // تحديث المتبرعين

        // Employee Activities: log the donor list change as one line.
        $donorsTracker = RelatedChangeTracker::start($addition, 'Donors', function () use ($addition) {
            return RelatedChangeTracker::names('camera_community_addition_donors', 'camera_community_addition_id', $addition->id, 'donor_id', 'donors', 'donor_name');
        }, [\App\Models\CameraCommunityAdditionDonor::class]);

        $addition->donors()->delete(); // حذف المتبرعين الحاليين

        if ($request->has('donor_ids') && is_array($request->donor_ids)) {

            foreach ($request->donor_ids as $donorId) {

                $addition->donors()->create(['donor_id' => $donorId]);

            }

        }

        $donorsTracker->finish();



        // Sent from the installed-camera edit page
        if ($request->expectsJson()) {
            return response()->json([
                'success' => 1,
                'msg' => 'Added cameras updated successfully.',
                'addition' => self::rowData($addition),
            ]);
        }

        return redirect()->route('camera.all')->with('message', 'Camera addition updated successfully.');

    }



    public function destroy(Request $request)

    {

        $addition = CameraCommunityAddition::find($request->id);

        if ($addition) {

            $addition->delete();

            return response()->json(['success' => 1, 'msg' => 'Camera addition deleted successfully.']);

        } else {

            return response()->json(['success' => 0, 'msg' => 'Camera addition not found.']);

        }

    }



    /**
     * One addition as the installed-camera edit page shows and edits it.
     */
    public static function rowData(CameraCommunityAddition $addition): array
    {
        $addition->load(['donors.donor', 'camera', 'nvrCamera']);

        return [
            'id' => $addition->id,
            'date_of_addition' => $addition->date_of_addition,
            'camera_id' => $addition->camera_id,
            'camera_model' => optional($addition->camera)->model,
            'number_of_cameras' => $addition->number_of_cameras,
            'sd_card_number' => $addition->sd_card_number,
            'nvr_camera_id' => $addition->nvr_camera_id,
            'nvr_model' => optional($addition->nvrCamera)->model,
            'number_of_nvr' => $addition->number_of_nvr,
            'notes' => $addition->notes,
            'compound_id' => $addition->compound_id,
            'donor_ids' => $addition->donors->pluck('donor_id')->map(fn ($id) => (int) $id)->values(),
            'donor_names' => $addition->donors->map(fn ($d) => optional($d->donor)->donor_name)->filter()->values(),
        ];
    }

    public function export(Request $request)

    {

        return Excel::download(new CameraAdditionsExport($request), 'camera_additions.xlsx');

    }

}

