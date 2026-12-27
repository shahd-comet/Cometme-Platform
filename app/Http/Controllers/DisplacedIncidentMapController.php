<?php

namespace App\Http\Controllers;

use App\Services\DisplacedHouseholdInsights;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Data for the "Incidents by community" tab of the displaced families page.
 * Loaded when the tab is opened, so the page itself does not become slower.
 */
class DisplacedIncidentMapController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(Auth::guard('user')->check(), 403);

        // Same filters as the dashboard: filter / second_filter / third_filter.
        return response()->json(
            DisplacedHouseholdInsights::fromRequest($request)->correlation()->communityMap()
        ); 
    }
}