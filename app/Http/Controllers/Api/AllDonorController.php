<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AllDonorController extends Controller
{
    /**
     * Display all active donors.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(
            max((int) $request->query('per_page', 50), 1),
            100
        );

        $donors = DB::table('donors')
            ->select('id', 'donor_name')
            ->where('is_archived', 0)
            ->orderBy('donor_name')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $donors->items(),
            'pagination' => [
                'current_page' => $donors->currentPage(),
                'last_page' => $donors->lastPage(),
                'per_page' => $donors->perPage(),
                'total' => $donors->total(),
            ],
        ]);
    }

    /**
     * Display a specific active donor.
     */
    public function show(int $id): JsonResponse
    {
        $donor = DB::table('donors')
            ->select('id', 'donor_name')
            ->where('id', $id)
            ->where('is_archived', 0)
            ->first();

        if (!$donor) {
            return response()->json([
                'success' => false,
                'message' => 'Donor not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $donor,
        ]);
    }
}
