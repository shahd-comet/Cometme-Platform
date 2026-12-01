<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CameraCommunityReturned;
use PhpParser\Node\Expr\BinaryOp\Smaller;
use Yajra\DataTables\DataTables;
use App\Models\SubRegion;
use App\Models\Community;
use App\Models\Region;
use App\Models\CameraCommunity;
use App\Models\Camera;
use App\Models\NvrCamera;
use App\Models\Repository;
use App\Models\Compound;
use Illuminate\Support\Facades\DB;

class CameraReturnedController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = CameraCommunityReturned::with([
                'cameraCommunity.community',
                'cameraCommunity.repository',
                'cameraCommunity.town',
                'cameraCommunity.compound',
                'cameraCommunity.household',
                'camera',
                'nvrCamera'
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
                $query->whereDate('date', $request->date_filter);
            }

            try {
                return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {

    $search = trim((string) $request->input('search.value'));

    if ($search === '') {
        return;
    }

    $query->where(function ($mainQuery) use ($search) {

        // Direct fields from camera_community_returned
        $mainQuery->where('notes', 'LIKE', "%{$search}%")
            ->orWhere('date', 'LIKE', "%{$search}%")
            ->orWhere('number_of_cameras', 'LIKE', "%{$search}%")
            ->orWhere('number_of_nvr', 'LIKE', "%{$search}%");

        // Community, compound, repository and responsible household
        $mainQuery->orWhereHas('cameraCommunity', function ($cameraCommunityQuery) use ($search) {

            $cameraCommunityQuery
                ->whereHas('community', function ($communityQuery) use ($search) {
                    $communityQuery
                        ->where('english_name', 'LIKE', "%{$search}%")
                        ->orWhere('arabic_name', 'LIKE', "%{$search}%");
                })

                ->orWhereHas('repository', function ($repositoryQuery) use ($search) {
                    $repositoryQuery
                        ->where('name', 'LIKE', "%{$search}%");
                })

                ->orWhereHas('town', function ($townQuery) use ($search) {
                    $townQuery
                        ->where('english_name', 'LIKE', "%{$search}%")
                        ->orWhere('arabic_name', 'LIKE', "%{$search}%");
                })

                ->orWhereExists(function ($greenhouseQuery) use ($search) {
                    $greenhouseQuery->select(DB::raw(1))
                        ->from('greenhouses')
                        ->whereColumn('greenhouses.id', 'camera_communities.greenhouse_id')
                        ->where('greenhouses.english_name', 'LIKE', "%{$search}%");
                })

                ->orWhereExists(function ($energyQuery) use ($search) {
                    $energyQuery->select(DB::raw(1))
                        ->from('energy_systems')
                        ->whereColumn('energy_systems.id', 'camera_communities.energy_system_id')
                        ->where('energy_systems.name', 'LIKE', "%{$search}%");
                })

                ->orWhereHas('compound', function ($compoundQuery) use ($search) {
                    $compoundQuery
                        ->where('english_name', 'LIKE', "%{$search}%")
                        ->orWhere('arabic_name', 'LIKE', "%{$search}%");
                })

                ->orWhereHas('household', function ($householdQuery) use ($search) {
                    $householdQuery
                        ->where('english_name', 'LIKE', "%{$search}%")
                        ->orWhere('arabic_name', 'LIKE', "%{$search}%");
                });
        });

        // Camera type
$mainQuery->orWhereHas('camera', function ($cameraQuery) use ($search) {
    $cameraQuery->where('model', 'LIKE', "%{$search}%");
});

        // NVR
$mainQuery->orWhereHas('nvrCamera', function ($nvrQuery) use ($search) {
    $nvrQuery->where('model', 'LIKE', "%{$search}%");
});
    });

}, true)

                ->addColumn('community', function ($row) {
                    $cc = $row->cameraCommunity ?? null;
                    if (!$cc) return 'Unknown';

                    $community = $cc->community ? ($cc->community->english_name ?: $cc->community->arabic_name ?: null) : null;
                    $repository = $cc->repository ? ($cc->repository->name ?: null) : null;
                    $town = $cc->town ? ($cc->town->english_name ?: null) : null;
                    $compound = $cc->compound ? ($cc->compound->english_name ?: null) : null;
                    $household = $cc->household ? ($cc->household->english_name ?: null) : null;

                    if ($community) return $community;
                    if ($repository) return $repository;
                    if ($town) return $town;

                    if ($cc->greenhouse_id) {
                        return DB::table('greenhouses')
                            ->where('id', $cc->greenhouse_id)
                            ->value('english_name') ?? 'Unknown';
                    }

                    if ($cc->energy_system_id) {
                        return DB::table('energy_systems')
                            ->where('id', $cc->energy_system_id)
                            ->value('name') ?? 'Unknown';
                    }

                    return 'Unknown';
                })
                ->addColumn('location_type', function ($row) {
                    $cc = $row->cameraCommunity;

                    if (!$cc) return null;
                    if ($cc->community_id) return 'community';
                    if ($cc->repository_id) return 'repository';
                    if ($cc->town_id) return 'town';
                    if ($cc->greenhouse_id) return 'greenhouse';
                    if ($cc->energy_system_id) return 'energy_system';

                    return null;
                })
                ->addColumn('repository', function ($row) {
                    return $row->repository->name ?? 'N/A';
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
                ->addColumn('action', function ($row) {
                    $editUrl = route('camera-returned.edit', $row->id);
                    $editButton = "<a href='".$editUrl."' class='me-2' title='Edit'>
                                        <i class='fa-solid fa-pen-to-square text-success'></i>
                                     </a>";
                    $deleteButton = "<a type='button' class='deleteReturned' data-id='".$row->id."' title='Delete'>
                                        <i class='fa-solid fa-trash text-danger'></i>
                                     </a>";
                    return $editButton . $deleteButton ;
                })
                    ->rawColumns(['action'])
                    ->make(true);
            } catch (\Exception $e) {
                return response()->json([
                    'error' => 'DataTables processing error',
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ], 500);
            }
        }

        $cameraCommunities = CameraCommunity::with(['community', 'repository', 'town', 'compound'])
            ->where('is_archived', 0)
            ->get();

        $greenhouseNames = DB::table('greenhouses')->pluck('english_name', 'id');
        $energySystemNames = DB::table('energy_systems')->pluck('name', 'id');
        $regions = Region::whereHas('communities.cameraCommunities')->get();
        $communities = Community::whereHas('cameraCommunities')->get();
        $cameras = Camera::all();
        $nvrCameras = NvrCamera::all();
        $subRegions = SubRegion::all();
        $repositories = Repository::all();
        // $compounds = \App\Models\Compound::all();

        // "CommunityName / RepositoryName - CompoundName" (compound part optional)
        foreach ($cameraCommunities as $cc) {
            $community = $cc->community ?? null;
            $compound = $cc->compound ?? null;
            $repository = $cc->repository ?? null;
            $town = $cc->town ?? null;
            $household = $cc->household ?? null;
            $communityName = $community ? ($community->english_name ?: $community->arabic_name ?: null) : null;
            $repositoryName = $repository ? ($repository->name ?: 'Repository #' . $repository->id) : null;
            $compoundName = $compound ? ($compound->english_name ?: 'Compound #' . $compound->id) : null;

            if ($cc->greenhouse_id) {
                $cc->display_name = 'Green House: ' .
                    ($greenhouseNames->get($cc->greenhouse_id) ?? 'N/A');
                $cc->location_type = 'greenhouse';
                continue;
            }

            if ($cc->energy_system_id) {
                $cc->display_name = 'Energy Room: ' .
                    ($energySystemNames->get($cc->energy_system_id) ?? 'N/A');
                $cc->location_type = 'energy_system';
                continue;
            }

            if ($town) {
                $cc->display_name = 'Town: ' . ($town->english_name ?? 'N/A');
                $cc->location_type = 'town';
                continue;
            }

            $parts = [];
            if ($communityName) $parts[] = $communityName;
            if ($repositoryName) $parts[] = $repositoryName;

            if (!empty($parts)) {
                // join community and repository with ' / '
                $base = implode(' / ', $parts);
                if ($compoundName) {
                    $cc->display_name = 'Community: ' . $base . ' - ' . $compoundName;
                } else {
                    $cc->display_name = $communityName
                        ? 'Community: ' . $base
                        : 'Repository: ' . $base;
                }
                continue;
            }

            if (!$communityName && $repository) {
                $repoDisplay = $repository->name ?: 'Repository #' . $repository->id;
                if ($compoundName) {
                    $cc->display_name = $repoDisplay . ' - <i>' . $compoundName . '</i>';
                } else {
                    $cc->display_name = $repoDisplay;
                }
                continue;
            }

            // if no community/repository, try household, then compound, then repository name alone
            if ($household && !empty($household->english_name)) {
                $cc->display_name = $household->english_name;
                continue;
            }

            if ($compoundName) {
                $cc->display_name = $compoundName;
                continue;
            }

            if ($repositoryName) {
                $cc->display_name = $repositoryName;
                continue;
            }

            // final fallback: include raw ids so the user can see why it's unknown (testing purpose)
            $cc->display_name = 'Unknown (cc:'.$cc->id.' c:'.$cc->community_id.' comp:'.$cc->compound_id.' repo:'.$cc->repository_id.' hh:'.($cc->household_id ?? 'NULL').')';
        }

        return view('services.camera.returned.index', compact(
            'cameraCommunities',
            'cameras',
            'nvrCameras',
            'repositories',
            'subRegions',
            'communities',
            'regions',
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'camera_community_id' => 'required|exists:camera_communities,id',
            'date_of_return' => 'required|date',
            'camera_id' => 'required|exists:cameras,id',
            'number_of_cameras' => 'required|integer|min:0',
            'nvr_camera_id' => 'nullable|exists:nvr_cameras,id',
            'number_of_nvrs' => 'nullable|integer|min:0',
            'sd_card_number' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
            'repository_id' => 'nullable|exists:repositories,id',
            'status' => 'nullable|in:0,1,2',
        ]);

        $cameraCommunity = CameraCommunity::findOrFail(
            $validated['camera_community_id']
        );

        // Map form fields to model fields
        $data = [
            'camera_community_id' => $validated['camera_community_id'],
            'date' => $validated['date_of_return'],
            'camera_id' => $validated['camera_id'],
            'number_of_cameras' => $validated['number_of_cameras'],
            'nvr_camera_id' => $validated['nvr_camera_id'] ?? null,
            'number_of_nvr' => $validated['number_of_nvrs'] ?? 0,
            'sd_card_number' => $validated['sd_card_number'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'repository_id' => $validated['repository_id'] ?? null,
            'status' => $validated['status'] ?? $request->input('status', 0),
        ];

        $returned = CameraCommunityReturned::create($data);

        return redirect()->to(route('camera.all') . '?tab=returned')->with('message', 'Returned camera record created successfully.');
    }

    public function destroy(Request $request)
    {
        $record = CameraCommunityReturned::find($request->id);
        if ($record) {
            $record->delete();
            return response()->json(['success' => 1, 'msg' => 'Returned record deleted successfully.']);
        } else {
            return response()->json(['success' => 0, 'msg' => 'Record not found.']);
        }
    }

    public function edit($id)
    {
        $returned = CameraCommunityReturned::with([
            'cameraCommunity.community',
            'cameraCommunity.repository',
            'cameraCommunity.town',
            'cameraCommunity.compound',
            'cameraCommunity.household',
            'camera',
            'nvrCamera'
        ])->findOrFail($id);

        $cameraCommunities = CameraCommunity::with([
            'community',
            'repository',
            'town',
            'compound',
            'household'
        ])
            ->where('is_archived', 0)
            ->get();

        $greenhouseNames = DB::table('greenhouses')
            ->pluck('english_name', 'id');

        $energySystemNames = DB::table('energy_systems')
            ->pluck('name', 'id');

        $cameraCommunities->each(function ($cameraCommunity) use ($greenhouseNames, $energySystemNames) {
            $cameraCommunity->setAttribute(
                'greenhouse_name',
                $greenhouseNames->get($cameraCommunity->greenhouse_id)
            );

            $cameraCommunity->setAttribute(
                'energy_system_name',
                $energySystemNames->get($cameraCommunity->energy_system_id)
            );
        });
        $cameras = Camera::all();
        $nvrCameras = NvrCamera::all();
        $repositories = Repository::all();
        $compounds = Compound::all();

        return view('services.camera.returned.edit', compact('returned','cameraCommunities','cameras','nvrCameras','repositories','compounds'));
    }

    public function update(Request $request, $id)
    {
        $record = CameraCommunityReturned::findOrFail($id);

        $validated = $request->validate([
            'camera_community_id' => 'required|exists:camera_communities,id',
            'date_of_return' => 'required|date',
            'camera_id' => 'required|exists:cameras,id',
            'number_of_cameras' => 'required|integer|min:0',
            'nvr_camera_id' => 'nullable|exists:nvr_cameras,id',
            'number_of_nvrs' => 'nullable|integer|min:0',
            'sd_card_number' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
            'repository_id' => 'nullable|exists:repositories,id',
            'status' => 'nullable|in:0,1,2',
        ]);

        $data = [
            'camera_community_id' => $validated['camera_community_id'],
            'date' => $validated['date_of_return'],
            'camera_id' => $validated['camera_id'],
            'number_of_cameras' => $validated['number_of_cameras'],
            'nvr_camera_id' => $validated['nvr_camera_id'] ?? null,
            'number_of_nvr' => $validated['number_of_nvrs'] ?? 0,
            'sd_card_number' => $validated['sd_card_number'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'repository_id' => $validated['repository_id'] ?? null,
            'status' => $validated['status'] ?? 0,
        ];

        $record->update($data);

        return redirect()->to(route('camera.all') . '?tab=returned')->with('message', 'Returned record updated successfully.');
    }
}
