<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Runs before every export (see DisplacedHouseholdExport::sheets()).
 *
 * A Reconnected household must have new_meter_number and new_energy_system_id on its displaced
 * record, and both come from all_energy_meters. When one of them is empty this fills it from the
 * household's meter and saves it to displaced_households.
 *
 *  - Only EMPTY values are filled. A value that is already there is never overwritten; if it
 *    differs from the meter, the report flags it (sheet 1) so a person decides.
 *  - Only the statuses in FILL_STATUSES. Pending (Needs New System) is left alone on purpose:
 *    the team assigns that system once they know where the family went.
 *  - reconnection_date is not touched, so "no reconnection date" stays visible in the report.
 */
class DisplacedMeterSync
{
    /** Reconnected. Add 2 here if "Pending (Old System)" households should also take the meter's values. */
    public const FILL_STATUSES = [DisplacedHouseholdInsights::STATUS_RECONNECTED];

    /** @return array{checked:int, updated:int, no_meter:int} */
    public function run(): array
    {
        $records = DB::table('displaced_households')
            ->where('is_archived', 0)
            ->whereIn('displaced_household_status_id', self::FILL_STATUSES)
            ->where(function ($q) {
                $q->whereNull('new_meter_number')
                    ->orWhere('new_meter_number', '')
                    ->orWhere('new_meter_number', '0')
                    ->orWhereNull('new_energy_system_id');
            })
            ->get(['id', 'household_id', 'new_community_id', 'new_meter_number', 'new_energy_system_id']);

        $result = ['checked' => $records->count(), 'updated' => 0, 'no_meter' => 0];
        if ($records->isEmpty()) {
            return $result;
        }

        $householdIds = $records->pluck('household_id')->unique();

        // Shared households use the main meter of another household (household_meters).
        $sharedMain = DB::table('household_meters')
            ->where('is_archived', 0)
            ->whereIn('household_id', $householdIds)
            ->pluck('energy_user_id', 'household_id');

        $meters = DB::table('all_energy_meters')
            ->where('is_archived', 0)
            ->where(function ($q) use ($householdIds, $sharedMain) {
                $q->whereIn('household_id', $householdIds)->orWhereIn('id', $sharedMain->values());
            })
            ->get(['id', 'household_id', 'community_id', 'meter_number', 'energy_system_id', 'meter_case_id', 'meter_active']);

        $byHousehold = $meters->groupBy('household_id');
        $byId        = $meters->keyBy('id');

        foreach ($records as $record) {
            $candidates = collect($byHousehold->get($record->household_id, []));
            if ($sharedMain->has($record->household_id) && $byId->has($sharedMain[$record->household_id])) {
                $candidates->push($byId[$sharedMain[$record->household_id]]);
            }

            $meter = $this->pick($candidates->unique('id'), $record->new_community_id);
            if (!$meter) {
                $result['no_meter']++;
                continue;
            }

            $update = [];
            $missingNumber = $record->new_meter_number === null || $record->new_meter_number === '' || $record->new_meter_number === '0';

            if ($missingNumber && !empty($meter->meter_number)) {
                $update['new_meter_number'] = $meter->meter_number;
            }
            if ($record->new_energy_system_id === null && !empty($meter->energy_system_id)) {
                $update['new_energy_system_id'] = $meter->energy_system_id;
            }

            if ($update) {
                DB::table('displaced_households')->where('id', $record->id)->update($update + ['updated_at' => now()]);
                $result['updated']++;
            }
        }

        Log::info('DisplacedMeterSync before export', $result);

        return $result;
    }

    /** Best meter for the record: in the new community and active, then in the new community, then active, then any. */
    protected function pick($candidates, $newCommunityId)
    {
        $active = fn ($m) => (int) $m->meter_case_id === DisplacedHouseholdInsights::METER_CASE_ACTIVE
            && strcasecmp((string) $m->meter_active, 'No') !== 0;
        $inNew  = fn ($m) => $newCommunityId && (int) $m->community_id === (int) $newCommunityId;

        return $candidates->first(fn ($m) => $inNew($m) && $active($m))
            ?? $candidates->first($inNew)
            ?? $candidates->first($active)
            ?? $candidates->first();
    }
}