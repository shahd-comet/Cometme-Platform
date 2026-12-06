<?php

namespace App\Http\Controllers;

use App\Models\AllWaterHolder;
use App\Models\GridPublicStructure;
use App\Models\GridUser;
use App\Models\H2oPublicStructure;
use App\Models\H2oUser;
use App\Models\WaterRequestSystem;
use App\Models\WaterNetworkUser;
use App\Models\WaterSystemType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WaterConfirmedSystemController extends Controller
{
    private function generateActionButtons($row)
    {
        $serveButton = "<a type='button' class='serveConfirmedWaterUser text-success' data-id='{$row->id}' data-request-id='{$row->request_id}' title='Move to Served/Completed'><i class='fa-solid fa-check'></i></a>";
        $updateButton = "<a type='button' class='updateWaterUser ms-1' data-id='{$row->id}'><i class='fa-solid fa-pen-to-square text-success'></i></a>";
        $deleteButton = "<a type='button' class='deleteConfirmedWaterUser ms-1' data-id='{$row->id}' title='Back to Requested'><i class='fa-solid fa-rotate-left text-danger'></i></a>";

        if (in_array(Auth::guard('user')->user()->user_type_id, [1, 2, 5, 11])) {
            return $serveButton.' '.$updateButton.' '.$deleteButton;
        }

        return '';
    }

    public function index(Request $request)
    {
        if (!Auth::guard('user')->user()) {
            return view('errors.not-found');
        }

        if (!$request->ajax()) {
            return response()->noContent();
        }

        $query = DB::table('all_water_holders')
            ->join('communities', 'all_water_holders.community_id', '=', 'communities.id')
            ->leftJoin('public_structures', 'all_water_holders.public_structure_id', '=', 'public_structures.id')
            ->leftJoin('households', 'all_water_holders.household_id', '=', 'households.id')
            ->leftJoin('water_request_systems as requested_households', function ($join) {
                $join->on('all_water_holders.household_id', '=', 'requested_households.household_id')
                    ->where('requested_households.is_archived', 0);
            })
            ->leftJoin('water_request_systems as requested_publics', function ($join) {
                $join->on('all_water_holders.public_structure_id', '=', 'requested_publics.public_structure_id')
                    ->where('requested_publics.is_archived', 0);
            })
            ->leftJoin('water_system_types as requested_household_types', 'requested_households.water_system_type_id', '=', 'requested_household_types.id')
            ->leftJoin('water_system_types as requested_public_types', 'requested_publics.water_system_type_id', '=', 'requested_public_types.id')
            ->where('all_water_holders.is_archived', 0)
            ->where(function ($query) {
                $query->where('requested_households.water_holder_status_id', 2)
                    ->orWhere('requested_publics.water_holder_status_id', 2);
            })
            ->select(
                'all_water_holders.id',
                DB::raw('COALESCE(requested_households.id, requested_publics.id) as request_id'),
                DB::raw('COALESCE(households.english_name, public_structures.english_name) as holder'),
                'communities.english_name as community_name',
                DB::raw('COALESCE(requested_households.date, requested_publics.date) as date'),
                DB::raw('COALESCE(requested_household_types.type, requested_public_types.type) as type')
            )
            ->distinct();

        if ($request->filled('region_filter')) {
            $query->where('communities.region_id', $request->region_filter);
        }

        if ($request->filled('community_filter')) {
            $query->where('communities.id', $request->community_filter);
        }

        return datatables()->of($query)
            ->filter(function ($query) use ($request) {
                $search = data_get($request->input('search'), 'value', $request->input('search'));
                if ($search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery->where('households.english_name', 'LIKE', "%{$search}%")
                            ->orWhere('public_structures.english_name', 'LIKE', "%{$search}%")
                            ->orWhere('communities.english_name', 'LIKE', "%{$search}%")
                            ->orWhere('requested_household_types.type', 'LIKE', "%{$search}%")
                            ->orWhere('requested_public_types.type', 'LIKE', "%{$search}%");
                    });
                }
            })
            ->addColumn('action', fn ($row) => $this->generateActionButtons($row))
            ->rawColumns(['action'])
            ->make(true);
    }

    public function serveConfirmedWaterUser(Request $request)
    {
        $request->validate([
            'id' => ['required', 'integer'],
            'request_id' => ['required', 'integer'],
        ]);

        return DB::transaction(function () use ($request) {
            $holder = AllWaterHolder::where('is_archived', 0)->find($request->id);

            if (!$holder) {
                return response()->json(['success' => 0, 'msg' => 'Water holder not found.'], 404);
            }

            $requestSystem = WaterRequestSystem::whereKey($request->request_id)
                ->where('is_archived', 0)
                ->when($holder->household_id, fn ($query) => $query->where('household_id', $holder->household_id))
                ->when($holder->public_structure_id, fn ($query) => $query->where('public_structure_id', $holder->public_structure_id))
                ->where('water_holder_status_id', 2)
                ->lockForUpdate()
                ->first();

            if (!$requestSystem) {
                return response()->json(['success' => 0, 'msg' => 'Confirmed request was not found.'], 404);
            }

            $typeName = strtolower((string) WaterSystemType::whereKey(
                $requestSystem->water_system_type_id
            )->value('type'));

            $isH2o = (int) $requestSystem->water_system_type_id === 1
                || str_contains($typeName, 'h2o');
            $isGrid = (int) $requestSystem->water_system_type_id === 2
                || str_contains($typeName, 'grid');
            $isNetwork = str_contains($typeName, 'network');

            $hasSystemDetails = false;

            if ($isH2o) {
                $system = $holder->household_id
                    ? H2oUser::where('household_id', $holder->household_id)
                        ->where('is_archived', 0)
                        ->first()
                    : H2oPublicStructure::where('public_structure_id', $holder->public_structure_id)
                        ->where('is_archived', 0)
                        ->first();

                $hasSystemDetails = $system
                    && ((float) $system->number_of_h20 > 0
                        || (float) $system->number_of_bsf > 0);
            } elseif ($isGrid) {
                $system = $holder->household_id
                    ? GridUser::where('household_id', $holder->household_id)
                        ->where('is_archived', 0)
                        ->first()
                    : GridPublicStructure::where('public_structure_id', $holder->public_structure_id)
                        ->where('is_archived', 0)
                        ->first();

                $hasSystemDetails = $system
                    && ((float) $system->grid_integration_small > 0
                        || (float) $system->grid_integration_large > 0);
            } elseif ($isNetwork) {
                $hasSystemDetails = WaterNetworkUser::where('is_archived', 0)
                    ->when($holder->household_id, fn ($query) => $query->where('household_id', $holder->household_id))
                    ->when($holder->public_structure_id, fn ($query) => $query->where('public_structure_id', $holder->public_structure_id))
                    ->exists();
            }

            if (!$hasSystemDetails) {
                return response()->json([
                    'success' => 0,
                    'msg' => 'Please add the requested system details before moving this holder to Served.',
                ], 422);
            }

            // 1 = Requested, 2 = Confirmed, 5 = Completed.
            $requestSystem->water_holder_status_id = 5;
            $requestSystem->save();

            if ($holder->household_id && Schema::hasColumn('households', 'water_system_status')) {
                DB::table('households')->where('id', $holder->household_id)->update(['water_system_status' => 'Served']);
            }

            if ($holder->public_structure_id && Schema::hasColumn('public_structures', 'water_system_status')) {
                DB::table('public_structures')->where('id', $holder->public_structure_id)->update(['water_system_status' => 'Served']);
            }

            return response()->json(['success' => 1, 'msg' => 'The holder was moved to Served/Completed successfully.']);
        });
    }

    public function deleteConfirmedWaterUser(Request $request)
    {
        $holder = AllWaterHolder::find($request->id);

        if (!$holder) {
            return response()->json(['success' => 0, 'msg' => 'Water holder not found.'], 404);
        }

        $requestSystem = WaterRequestSystem::when($holder->household_id, fn ($query) => $query->where('household_id', $holder->household_id))
            ->when($holder->public_structure_id, fn ($query) => $query->where('public_structure_id', $holder->public_structure_id))
            ->where('water_holder_status_id', 2)
            ->latest('id')
            ->first();

        if ($requestSystem) {
            $requestSystem->water_holder_status_id = 1;
            $requestSystem->save();
        }

        $holder->delete();

        return response()->json(['success' => 1, 'msg' => 'Water holder returned to Requested successfully.']);
    }
}
