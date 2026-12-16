<?php

namespace App\Support;

use App\Models\CameraCommunity;
use App\Models\Community;
use App\Models\CommunityService;
use App\Models\Household;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Derived community fields: number_of_household, number_of_people and camera_service.
 *
 * They used to be recalculated for every community each time the communities list
 * was opened (and again, with other formulas, when a household was added), and each
 * save was logged in Employee Activities as an edit by whoever had the page open.
 *
 * Now they are recalculated for one community when one of its households, or its
 * camera service, changes. The formulas are the ones the communities list used.
 * The values are written with a query, only when they changed, so they are not
 * logged as an employee edit.
 */
class CommunityCounts
{
    /** Household fields that the community counts depend on. */
    private const HOUSEHOLD_FIELDS = [
        'community_id', 'is_archived', 'internet_holder_young',
        'number_of_adults', 'number_of_children', 'number_of_male', 'number_of_female',
    ];

    /** Camera service id in community_services. */
    private const CAMERA_SERVICE = 4;

    public static function listen(): void
    {
        // Named (non-wildcard) Eloquent events pass the model itself to the listener
        Event::listen('eloquent.saved: ' . Household::class, function ($household) {
            if ($household->wasRecentlyCreated || $household->wasChanged(self::HOUSEHOLD_FIELDS)) {
                self::recalculateForHousehold($household);
            }
        });
        Event::listen('eloquent.deleted: ' . Household::class, function ($household) {
            self::recalculateForHousehold($household);
        });

        Event::listen(['eloquent.saved: ' . CommunityService::class, 'eloquent.saved: ' . CameraCommunity::class,
            'eloquent.deleted: ' . CameraCommunity::class], function ($record) {
                if ($record->community_id) {
                    self::recalculateCamera($record->community_id);
                }
            });
    }

    /** The household's community, and its old community if it was moved. */
    private static function recalculateForHousehold($household): void
    {
        $ids = [$household->community_id, $household->getOriginal('community_id')];
        foreach (array_unique(array_filter($ids)) as $communityId) {
            self::recalculateHouseholds($communityId);
        }
    }

    /** number_of_household and number_of_people of one community (same formulas as the communities list). */
    public static function recalculateHouseholds($communityId): void
    {
        $community = Community::find($communityId);
        if (!$community) {
            return;
        }

        $row = DB::table('households')
            ->where('community_id', $community->id)
            ->selectRaw('COUNT(*) AS total_rows')
            ->selectRaw('COUNT(CASE WHEN is_archived = 0 AND internet_holder_young = 0 THEN 1 ELSE NULL END) AS total_household')
            ->selectRaw('SUM(CASE WHEN is_archived = 0 THEN number_of_adults + number_of_children ELSE 0 END) AS total_people')
            ->selectRaw('SUM(CASE WHEN is_archived = 0 THEN number_of_male + number_of_female ELSE 0 END) AS total_people1')
            ->first();

        // The list only counted communities that have household rows
        if (!$row || (int) $row->total_rows === 0) {
            return;
        }

        $changes = [];

        // The list never changed the household count of communities with status 5
        if ((int) $community->community_status_id !== 5) {
            $changes['number_of_household'] = (int) $row->total_household;
        }

        $changes['number_of_people'] = $row->total_people > $row->total_people1
            ? $row->total_people : $row->total_people1;

        self::store($community, $changes);
    }

    /** camera_service / camera_service_beginning_year of one community (same rules as the communities list). */
    public static function recalculateCamera($communityId): void
    {
        $community = Community::find($communityId);
        $hasService = CommunityService::where('community_id', $communityId)
            ->where('service_id', self::CAMERA_SERVICE)->exists();

        if (!$community || !$hasService) {
            return;
        }

        $changes = [];
        // "Yes" and "yes" are both used: only write when it is neither
        if (strcasecmp((string) $community->camera_service, 'yes') !== 0) {
            $changes['camera_service'] = 'yes';
        }

        $camera = CameraCommunity::where('community_id', $communityId)->first();
        if ($camera && $camera->date) {
            $changes['camera_service_beginning_year'] = Carbon::parse($camera->date)->year;
        }

        self::store($community, $changes);
    }

    /** Recalculate every community (php artisan communities:recalculate-counts). */
    public static function recalculateAll(): int
    {
        $count = 0;
        Community::pluck('id')->each(function ($id) use (&$count) {
            self::recalculateHouseholds($id);
            self::recalculateCamera($id);
            $count++;
        });

        return $count;
    }

    /** Write only the values that differ, with a query (not logged). */
    private static function store(Community $community, array $changes): void
    {
        $changes = array_filter($changes, function ($value, $field) use ($community) {
            $old = $community->getAttribute($field);
            if (is_numeric($value) && is_numeric($old)) {
                return (float) $value !== (float) $old;
            }
            return (string) $value !== (string) $old;
        }, ARRAY_FILTER_USE_BOTH);

        if ($changes) {
            Community::whereKey($community->getKey())->update($changes);
        }
    }
}
