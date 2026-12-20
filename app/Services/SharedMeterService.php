<?php

namespace App\Services;

use App\Helpers\SequenceHelper;
use App\Models\AllEnergyMeter;
use App\Models\DisplacedHousehold;
use App\Models\EnergyRequestSystem;
use App\Models\Household;
use App\Models\HouseholdMeter;
use App\Models\Community;
use Illuminate\Support\Facades\Schema;

/**
 * Everything about a household (or public structure) that shares the meter of a main holder.
 *
 * A shared household has:
 *   - a row in household_meters  (household_id -> energy_user_id of the main holder);
 *   - its own all_energy_meters row with meter_number NULL, is_main 'No' and a fake_meter_number
 *     built from the main meter number.
 *
 * Used by AllEnergyMeterController@update (energy user form) and HouseholdMeterController@store
 * (create shared holder modal), so both behave the same. Before, this logic was copied four times
 * inside update().
 */
class SharedMeterService
{
    public const OUTCOME_ALREADY   = 'already';        // already shared with this main holder
    public const OUTCOME_LINKED    = 'linked';         // linked (record created or reused)
    public const OUTCOME_MOVED     = 'moved';          // was shared with another main holder
    public const OUTCOME_CONVERTED = 'converted';      // was a main holder, now shared
    public const OUTCOME_SKIPPED   = 'skipped_has_meter'; // has its own meter and conversion was not allowed

    /** A unique fake meter number built from the main meter number. */
    public function fakeNumber(AllEnergyMeter $main, ?string $existingFake = null, ?int $ignoreId = null): string
    {
        $increment = 1;
        $fake = $existingFake
            ? SequenceHelper::updateSequence($existingFake, $main->meter_number)
            : SequenceHelper::generateSequence($main->meter_number, $increment);

        while (AllEnergyMeter::where('fake_meter_number', $fake)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $increment++;
            $fake = SequenceHelper::generateSequence($main->meter_number, $increment);
        }

        return $fake;
    }

    /** Creates, un-archives or reuses the household_meters row. */
    public function link(AllEnergyMeter $main, ?int $householdId, ?int $publicId = null): HouseholdMeter
    {
        $link = HouseholdMeter::where('energy_user_id', $main->id)
            ->when($householdId, fn ($q) => $q->where('household_id', $householdId))
            ->when(!$householdId && $publicId, fn ($q) => $q->where('public_structure_id', $publicId))
            ->first() ?? new HouseholdMeter();

        if (!$link->exists) {
            $mainHousehold = $main->household_id ? Household::find($main->household_id) : null;
            $link->household_id         = $householdId;
            $link->public_structure_id  = $householdId ? null : $publicId;
            $link->energy_user_id       = $main->id;
            $link->user_name            = $mainHousehold->english_name ?? null;
            $link->user_name_arabic     = $mainHousehold->arabic_name ?? null;
        }

        $link->is_archived = 0;
        if ((int) $main->installation_type_id === 7) {
            $link->fbs_upgrade_new = 1;
        }
        $link->save();

        return $link;
    }

    /** Fields a shared row copies from its main holder. */
    protected function copyFromMain(AllEnergyMeter $row, AllEnergyMeter $main): void
    {
        $row->is_main               = 'No';
        $row->energy_system_id      = $main->energy_system_id;
        $row->energy_system_type_id = $main->energy_system_type_id;
        $row->installation_type_id  = $main->installation_type_id;
        $row->community_id          = $main->community_id;
    }

    /**
     * Makes a household share the meter of $main.
     *
     * @param bool $convertOwnMeter  true: a household that has its own meter becomes shared (the energy user
     *                               form always did this); false: it is left alone and reported.
     */
    public function attachHousehold(AllEnergyMeter $main, int $householdId, bool $convertOwnMeter = true): string
    {
        $household = Household::find($householdId);
        if (!$household) {
            return self::OUTCOME_SKIPPED;
        }

        $existingLink  = HouseholdMeter::where('household_id', $householdId)->where('is_archived', 0)->first();
        $sharedEnergy  = AllEnergyMeter::where('household_id', $householdId)->where('is_archived', 0)->first();
        $energyRequest = EnergyRequestSystem::where('household_id', $householdId)
            ->where('is_archived', 0)->orderBy('id', 'desc')->first();

        // Already shares this main holder: only keep the system fields in step.
        if ($existingLink && (int) $existingLink->energy_user_id === (int) $main->id) {
            if ($sharedEnergy) {
                $sharedEnergy->energy_system_id      = $main->energy_system_id;
                $sharedEnergy->energy_system_type_id = $main->energy_system_type_id;
                $sharedEnergy->save();
            }
            $this->syncDisplaced($main);

            return self::OUTCOME_ALREADY;
        }

        $outcome = $existingLink ? self::OUTCOME_MOVED : self::OUTCOME_LINKED;

        // Has a real meter of its own.
        $hasOwnMeter = $sharedEnergy && $sharedEnergy->meter_number && (string) $sharedEnergy->meter_number !== '0';
        if ($hasOwnMeter && !$existingLink) {
            if (!$convertOwnMeter) {
                return self::OUTCOME_SKIPPED;
            }
            $outcome = self::OUTCOME_CONVERTED;
        }

        // Which all_energy_meters row represents the shared household.
        $row = $sharedEnergy
            ?: AllEnergyMeter::whereNull('meter_number')->where('household_id', $householdId)->first()
            ?: new AllEnergyMeter();

        if (!$row->exists) {
            $row->household_id = $householdId;
            // A household with an open energy request has a placeholder meter number of 0.
            $row->meter_number = $energyRequest ? 0 : null;
        } elseif ($outcome === self::OUTCOME_CONVERTED || $existingLink) {
            $row->meter_number = null;
        }

        $row->fake_meter_number = $this->fakeNumber($main, $row->fake_meter_number, $row->id);
        $this->copyFromMain($row, $main);

        // A requested household keeps the system type recommended by the request.
        if ($energyRequest && !empty($energyRequest->recommendede_energy_system_id)) {
            $row->energy_system_type_id = $energyRequest->recommendede_energy_system_id;
        }
        $row->save();

        // Re-point the link (moved) or create it.
        if ($existingLink) {
            $existingLink->energy_user_id = $main->id;
            $existingLink->is_archived    = 0;
            $existingLink->save();
        } else {
            $this->link($main, $householdId);
        }

        $this->syncDisplaced($main);

        return $outcome;
    }

    /** Same for a public structure. */
    public function attachPublic(AllEnergyMeter $main, int $publicId): string
    {
        $existingLink = HouseholdMeter::where('public_structure_id', $publicId)
            ->where('energy_user_id', $main->id)->where('is_archived', 0)->first();
        if ($existingLink) {
            return self::OUTCOME_ALREADY;
        }

        $row = AllEnergyMeter::where('public_structure_id', $publicId)->where('is_archived', 0)->first()
            ?: new AllEnergyMeter();

        if (!$row->exists) {
            $row->public_structure_id = $publicId;
        }
        $row->fake_meter_number = $this->fakeNumber($main, $row->fake_meter_number, $row->id);
        $this->copyFromMain($row, $main);
        $row->save();

        $this->link($main, null, $publicId);

        return self::OUTCOME_LINKED;
    }

    public function detachHousehold(AllEnergyMeter $main, int $householdId): void
    {
        HouseholdMeter::where('energy_user_id', $main->id)
            ->where('household_id', $householdId)
            ->where('is_archived', 0)
            ->update(['is_archived' => 1]);
    }

    /**
     * The main meter number changed: shared rows keep a fake number built from it.
     * Call after setting the new number on $main (it does not need to be saved yet).
     */
    public function renumberSharedFakeMeters(AllEnergyMeter $main): void
    {
        $links = HouseholdMeter::where('energy_user_id', $main->id)->where('is_archived', 0)->get();

        foreach ($links as $link) {
            $row = AllEnergyMeter::where('is_archived', 0)
                ->when($link->household_id, fn ($q) => $q->where('household_id', $link->household_id),
                    fn ($q) => $q->where('public_structure_id', $link->public_structure_id))
                ->whereNull('meter_number')
                ->first();

            if ($row) {
                $row->fake_meter_number = $this->fakeNumber($main, $row->fake_meter_number, $row->id);
                $row->save();
            }
        }
    }

    /**
     * The displaced record that is current for a household in a community.
     * Matches by new community, or by old community when the family has not moved yet.
     * Latest id wins, so a second displacement beats the first.
     *
     * @param bool $fallbackLatest  when nothing matches the community, return the household's latest
     *                              active record instead of null.
     */
    public function currentDisplaced(?int $householdId, ?int $communityId, bool $fallbackLatest = false): ?DisplacedHousehold
    {
        if (!$householdId) {
            return null;
        }

        $base = fn () => DisplacedHousehold::where('household_id', $householdId)->where('is_archived', 0);

        if ($communityId) {
            $match = $base()->where(function ($q) use ($communityId) {
                $q->where('new_community_id', $communityId)
                  ->orWhere(function ($q) use ($communityId) {
                      $q->whereNull('new_community_id')->where('old_community_id', $communityId);
                  });
            })->orderByDesc('id')->first();

            if ($match) {
                return $match;
            }
        }

        return $fallbackLatest ? $base()->orderByDesc('id')->first() : null;
    }

    /** The main holder's meter when this household shares a meter, otherwise null. */
    public function mainMeterFor(?int $householdId): ?AllEnergyMeter
    {
        if (!$householdId) {
            return null;
        }

        $link = HouseholdMeter::where('household_id', $householdId)
            ->where('is_archived', 0)->latest('id')->first();

        return $link
            ? AllEnergyMeter::where('id', $link->energy_user_id)->where('is_archived', 0)->first()
            : null;
    }

    /**
     * Synchronize the displaced records and meters of the households
     * sharing the main meter.
     *
     * The main holder's current displaced record is found with currentDisplaced(), so a
     * second displacement beats the first. Each shared household's record is found the
     * same way, using the shared meter's community BEFORE it is changed.
     *
     * Shared households inherit the main energy system, community and reconnection date,
     * on both all_energy_meters and displaced_households.
     * Their own new_meter_number is never overwritten.
     */
    public function syncDisplaced(
        AllEnergyMeter $main,
        ?int $householdId = null,
        ?DisplacedHousehold $mainDisplaced = null
    ): void {

        // Find the main holder's current displaced record if not supplied.
        if (!$mainDisplaced && $main->household_id) {
            $mainDisplaced = $this->currentDisplaced($main->household_id, $main->community_id);
        }

        // Get shared household IDs.
        $householdIds = $householdId
            ? [$householdId]
            : HouseholdMeter::where('energy_user_id', $main->id)
                ->where('is_archived', 0)
                ->whereNotNull('household_id')
                ->pluck('household_id')
                ->unique()
                ->all();

        if (empty($householdIds)) {
            return;
        }

        $community = Community::find($main->community_id);

        $clean = fn ($d) => ($d && !str_starts_with((string) $d, '0000')) ? $d : null;
        $reconnection = $clean($mainDisplaced->reconnection_date ?? null)
            ?? $clean($main->reconnection_date ?? null);
        $hasMeterDateColumn = Schema::hasColumn('all_energy_meters', 'reconnection_date');

        foreach ($householdIds as $sharedHouseholdId) {

            $sharedMeter = AllEnergyMeter::where('household_id', $sharedHouseholdId)
                ->where('is_archived', 0)
                ->first();

            if (!$sharedMeter) {
                continue;
            }

            // Found BEFORE the shared meter's community changes.
            $sharedDisplaced = $this->currentDisplaced($sharedHouseholdId, $sharedMeter->community_id, true);

            // all_energy_meters: system, community and reconnection date follow the main.
            $sharedMeter->energy_system_id      = $main->energy_system_id;
            $sharedMeter->energy_system_type_id = $main->energy_system_type_id;
            $sharedMeter->community_id          = $main->community_id;
            if ($reconnection && $hasMeterDateColumn) {
                $sharedMeter->reconnection_date = $reconnection;
            }
            $sharedMeter->save();

            if (!$sharedDisplaced) {
                continue;
            }

            Household::where('id', $sharedHouseholdId)->update(['community_id' => $main->community_id]);

            // displaced_households: same values. new_meter_number is never touched.
            $sharedDisplaced->new_energy_system_id = $main->energy_system_id;
            $sharedDisplaced->new_community_id     = $main->community_id;
            if ($community) {
                $sharedDisplaced->sub_region_id = $community->sub_region_id;
            }
            if ($reconnection) {
                $sharedDisplaced->reconnection_date = $reconnection;
            }
            if ($mainDisplaced && (int) $mainDisplaced->displaced_household_status_id === 4) {
                $sharedDisplaced->displaced_household_status_id = 4;
                $sharedDisplaced->system_retrieved = 'Yes';
            }

            $sharedDisplaced->save();
        }
    }

}