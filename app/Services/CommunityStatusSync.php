<?php

namespace App\Services;

use App\Models\Community;
use Illuminate\Support\Facades\DB;

/**
 * Keeps communities.community_status_id (3 = Active, 5 = Displaced) in step with the households.
 *
 *   - at least one ACTIVE household in the community  -> Active
 *       (household status Served = 4, or Served, no meter = 14)
 *   - no active household, and households were displaced from it -> Displaced
 *   - anything else (On Hold, Initial, Postponed, Requested ... are neutral) never makes a community
 *     displaced or active by themselves; if nothing applies the status is left as it is.
 *
 * Only communities that are currently Active or Displaced are touched, so any other community status
 * is never overwritten.
 *
 * "Displaced from the community" = an active displaced_households record whose old_community_id is the
 * community. This still works after the families moved: their households.community_id is then the NEW
 * community, so counting households of the old community alone would show an empty community.
 */
class CommunityStatusSync
{
    public const STATUS_ACTIVE    = 3;
    public const STATUS_DISPLACED = 5;

    /** Statuses this class is allowed to change. */
    public const MANAGED_STATUSES = [self::STATUS_ACTIVE, self::STATUS_DISPLACED];

    /** households.household_status_id: 4 = Served, 14 = Served, no meter. */
    public const ACTIVE_HOUSEHOLD_STATUSES = [4, 14];

    /** The status a community should have, or its current one when nothing applies. */
    public function target(int $activeHouseholds, int $displacedHouseholds, ?int $current): ?int
    {
        if ($activeHouseholds > 0) {
            return self::STATUS_ACTIVE;
        }
        if ($displacedHouseholds > 0) {
            return self::STATUS_DISPLACED;
        }

        return $current;
    }

    /** One community. Returns its status after the check (null if it does not exist). */
    public function sync(?int $communityId): ?int
    {
        if (!$communityId) {
            return null;
        }

        $community = Community::find($communityId);
        if (!$community) {
            return null;
        }

        $current = $community->community_status_id !== null ? (int) $community->community_status_id : null;
        if (!in_array($current, self::MANAGED_STATUSES, true)) {
            return $current;
        }

        $active = DB::table('households')
            ->where('community_id', $communityId)
            ->where('is_archived', 0)
            ->whereIn('household_status_id', self::ACTIVE_HOUSEHOLD_STATUSES)
            ->count();

        $displaced = DB::table('displaced_households')
            ->where('old_community_id', $communityId)
            ->where('is_archived', 0)
            ->distinct()
            ->count('household_id');

        $target = $this->target($active, $displaced, $current);

        if ($target !== $current) {
            Community::where('id', $communityId)->update(['community_status_id' => $target]);
        }

        return $target;
    }

    /** Several communities (null and duplicate ids are ignored). */
    public function syncMany(array $communityIds): void
    {
        foreach (array_unique(array_filter(array_map('intval', $communityIds))) as $id) {
            $this->sync($id);
        }
    }

    /**
     * Every community, with two grouped queries (no query per community).
     *
     * @return array<int,int> community id => new status, for the communities that changed
     */
    public function syncAll(): array
    {
        $active = DB::table('households')
            ->where('is_archived', 0)
            ->whereNotNull('community_id')
            ->whereIn('household_status_id', self::ACTIVE_HOUSEHOLD_STATUSES)
            ->select('community_id', DB::raw('COUNT(*) as c'))
            ->groupBy('community_id')
            ->pluck('c', 'community_id');

        $displaced = DB::table('displaced_households')
            ->where('is_archived', 0)
            ->select('old_community_id', DB::raw('COUNT(DISTINCT household_id) as c'))
            ->groupBy('old_community_id')
            ->pluck('c', 'old_community_id');

        $changed = [];

        Community::where('is_archived', 0)
            ->whereIn('community_status_id', self::MANAGED_STATUSES)
            ->get(['id', 'community_status_id'])
            ->each(function ($community) use ($active, $displaced, &$changed) {
                $current = (int) $community->community_status_id;
                $target  = $this->target((int) ($active[$community->id] ?? 0), (int) ($displaced[$community->id] ?? 0), $current);

                if ($target !== $current) {
                    Community::where('id', $community->id)->update(['community_status_id' => $target]);
                    $changed[$community->id] = $target;
                }
            });

        return $changed;
    }
}