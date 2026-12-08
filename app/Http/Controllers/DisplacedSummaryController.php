<?php

namespace App\Http\Controllers;

use App\Models\AllEnergyMeter;
use App\Models\Community;
use App\Models\CommunityStatus;
use App\Models\DisplacedCommunity;
use App\Models\DisplacedHousehold;
use App\Models\DisplacedHouseholdStatus;
use App\Models\EnergySystemType;
use App\Models\HouseholdMeter;
use App\Models\HouseholdStatus;
use App\Models\SubRegion;
use App\Services\DisplacedHouseholdInsights;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DisplacedSummaryController extends Controller
{
    /**
     * Total used by the badge on the "Displaced Families" tab.
     */
    public function getCounts()
    {
        return response()->json([
            'displacedCount' => DisplacedHousehold::where('is_archived', 0)->count(),
        ]);
    }

    /**
     * Page load  -> the Blade view, with the first dashboard payload embedded.
     * AJAX call  -> the same payload as JSON, for the current filters.
     */
    public function index(Request $request)
    {
       $dataHouseholds = DisplacedHousehold::where('is_archived', 0)
            ->whereNotNull('new_community_id')
            ->whereNull('sub_region_id')
            ->with('newCommunity')
            ->get();

        foreach ($dataHouseholds as $dataHousehold) {
            if ($dataHousehold->newCommunity) {
                $dataHousehold->sub_region_id = $dataHousehold->newCommunity->sub_region_id;
                $dataHousehold->save();
            }
        }

        if (Auth::guard('user')->user() == null) {
            return view('errors.not-found');
        }

        $insights = DisplacedHouseholdInsights::fromRequest($request);

        if ($request->ajax()) {
            return response()->json($insights->dashboard());
        }

        $this->runMaintenance($request->boolean('sync'));

        return view('employee.household.displaced.index', [
            'dashboard'         => $insights->dashboard(), // rows load lazily, so after the sync above
            'communities'       => Community::where('is_archived', 0)->orderBy('english_name', 'ASC')->get(),
            'subRegions'        => SubRegion::where('is_archived', 0)->get(),
            'displacedStatuses' => DisplacedHouseholdStatus::where('id', '!=', 4)->get(),
            'householdStatuses' => HouseholdStatus::where('is_archived', 0)->get(),
            'energySystemTypes' => EnergySystemType::where('is_archived', 0)->get(),
        ]);
    }

    /**
     * Communities of one region (the expandable row in the "By region" table).
     * Honours the same filters as the dashboard.
     */
    public function getCommunitiesByRegion(Request $request, string $region)
    {
        return response()->json(
            DisplacedHouseholdInsights::fromRequest($request)->communitiesByRegion($region)
        );
    }

    /**
     * Bookkeeping that used to run on every list request. It now runs when this page loads,
     * at most once every 5 minutes (add ?sync=1 to the URL to force it).
     * Best long-term home: a scheduled command (`$schedule->call(...)->everyFiveMinutes()`).
     */
    private function runMaintenance(bool $force = false): void
    {
        if (!$force && !Cache::add('displaced_maintenance_lock', 1, now()->addMinutes(5))) {
            return;
        }

        $this->syncReconnections();
        $this->syncDisplacedCommunities();
    }

    /**
     * A community is "Displaced" when every active household still registered in it is displaced.
     * Same rule as the old per-row loop, done with two grouped queries and one update.
     */
    private function syncDisplacedCommunities(): void
    {
        $statusId = CommunityStatus::where('name', 'Displaced')->value('id');
        if (!$statusId) {
            return;
        }

        $displaced = DB::table('displaced_households')
            ->where('is_archived', 0)
            ->select('old_community_id', DB::raw('COUNT(*) as displaced'))
            ->groupBy('old_community_id')
            ->pluck('displaced', 'old_community_id');

        if ($displaced->isEmpty()) {
            return;
        }

        $registered = DB::table('households')
            ->where('is_archived', 0)
            ->whereIn('community_id', $displaced->keys())
            ->select('community_id', DB::raw('COUNT(*) as total'))
            ->groupBy('community_id')
            ->pluck('total', 'community_id');

        $fullyDisplaced = $displaced->filter(fn ($count, $id) => (int) ($registered[$id] ?? 0) === (int) $count)->keys();
        if ($fullyDisplaced->isEmpty()) {
            return;
        }

        Community::whereIn('id', $fullyDisplaced)
            ->where(fn ($q) => $q->whereNull('community_status_id')->orWhere('community_status_id', '!=', $statusId))
            ->update(['community_status_id' => $statusId]);

        $years = DB::table('displaced_households')
            ->where('is_archived', 0)
            ->whereIn('old_community_id', $fullyDisplaced)
            ->whereNotNull('displacement_date')
            ->where('displacement_date', '!=', '0000-00-00')
            ->selectRaw('DISTINCT old_community_id, YEAR(displacement_date) as year')
            ->get();

        foreach ($years as $y) {
            DisplacedCommunity::firstOrCreate(['community_id' => $y->old_community_id, 'year' => $y->year]);
        }
    }

    /**
     * Keeps new meter / system on the displaced record in step with the meters table,
     * and marks the household "Reconnected" once it has its own active meter in the new community.
     *
     * Fixes compared with the old index():
     *  - `$shared` was never defined (it was `$sharedUser`). Laravel turns that warning into a 500.
     *  - The old code skipped households that had no shared user and then asked
     *    "if no shared user ..." - a branch that could never run. The intent looks like:
     *    a household with its own active meter (not riding on someone else's) is Reconnected.
     *  - Meters and shared households are loaded in two queries instead of two per row.
     *
     * CONFIRM: that intent. Better long term: run this from a scheduled command or when a meter
     * is activated, not on every page view.
     */
    private function syncReconnections(): void
    {
        $records = DisplacedHousehold::where('is_archived', 0)
            ->whereNotNull('new_community_id')
            ->get();

        if ($records->isEmpty()) {
            return;
        }

        $householdIds = $records->pluck('household_id');

        $activeMeters = AllEnergyMeter::where('is_archived', 0)
            ->where('meter_case_id', DisplacedHouseholdInsights::METER_CASE_ACTIVE)
            ->whereIn('household_id', $householdIds)
            ->get()
            ->groupBy('household_id');

        $sharingHouseholds = HouseholdMeter::where('is_archived', 0)
            ->whereIn('household_id', $householdIds)
            ->pluck('household_id')
            ->flip();

        foreach ($records as $record) {
            $meter = $activeMeters->get($record->household_id)
                ?->firstWhere('community_id', $record->new_community_id);

            if (!$meter) {
                continue;
            }

            $record->new_energy_system_id = $meter->energy_system_id;
            $record->new_meter_number     = $meter->meter_number;

            if (!$sharingHouseholds->has($record->household_id)) {
                $record->displaced_household_status_id = DisplacedHouseholdInsights::STATUS_RECONNECTED;
            }

            if ($record->isDirty()) {
                $record->save();
            }
        }
    }
}