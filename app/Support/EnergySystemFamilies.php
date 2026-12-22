<?php

namespace App\Support;

use App\Models\CompoundHousehold;
use App\Models\EnergySystem;
use App\Models\EnergySystemRefrigeratorCost;
use App\Models\GridCommunityCompound;
use App\Models\Household;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * An energy system's number_of_families (and, for a grid compound system, its refrigerator units).
 *
 * The Energy Cost page used to recount them for EVERY system each time it was opened. They are now
 * recounted only when a household or a compound household changes, by the nightly
 * energy:recalculate-families command, and right before the energy cost export. The page only reads them.
 *
 * Stored quietly (no model events): a recount is not an employee edit.
 */
class EnergySystemFamilies
{
    /** Recount the systems of a household's community (or compound) after it is saved or deleted. */
    public static function listen(): void
    {
        $events = ['eloquent.saved: ' . Household::class, 'eloquent.deleted: ' . Household::class,
            'eloquent.saved: ' . CompoundHousehold::class, 'eloquent.deleted: ' . CompoundHousehold::class];

        Event::listen($events, function ($model) {
            try {
                $communities = array_filter([$model->community_id, $model->getOriginal('community_id')]);
                $compounds = $model instanceof CompoundHousehold
                    ? array_filter([$model->compound_id, $model->getOriginal('compound_id')])
                    : CompoundHousehold::where('household_id', $model->id)->pluck('compound_id')->all();

                $ids = EnergySystem::where('is_archived', 0)->whereIn('community_id', $communities)->pluck('id')
                    ->merge(GridCommunityCompound::whereIn('compound_id', $compounds)->pluck('energy_system_id'))
                    ->unique();

                foreach ($ids as $id) {
                    self::recalculate($id);
                }
            } catch (\Throwable $e) {
                \Log::warning('Energy system families could not be recounted.', ['error' => $e->getMessage()]);
            }
        });
    }

    /** Recount one system and store what changed. */
    public static function recalculate($systemId): void
    {
        $system = EnergySystem::find($systemId);
        if (!$system || (int) $system->is_archived === 1) {
            return;
        }

        $grid = GridCommunityCompound::where('energy_system_id', $system->id)->first();

        if ($grid) {
            $families = CompoundHousehold::where('compound_id', $grid->compound_id)->count();
            self::storeRefrigeratorUnits($system->id, $families);
        } else {
            $families = DB::table('households')
                ->where('households.is_archived', 0)
                ->where('households.community_id', $system->community_id)
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('compound_households')
                        ->whereRaw('compound_households.household_id = households.id');
                })
                ->count();
        }

        if ((string) $system->number_of_families !== (string) $families) {
            EnergySystem::whereKey($system->id)->update(['number_of_families' => $families]);
        }
    }

    private static function storeRefrigeratorUnits($systemId, int $units): void
    {
        $cost = EnergySystemRefrigeratorCost::where('energy_system_id', $systemId)->first();

        if (!$cost) {
            $cost = new EnergySystemRefrigeratorCost();
            $cost->energy_system_id = $systemId;
            $cost->unit = $units;
            $cost->saveQuietly();
        } elseif ((string) $cost->unit !== (string) $units) {
            EnergySystemRefrigeratorCost::whereKey($cost->id)->update(['unit' => $units]);
        }
    }

    /** Recount every active system (nightly command, energy cost export). */
    public static function recalculateAll(): int
    {
        $count = 0;
        EnergySystem::where('is_archived', 0)->pluck('id')->each(function ($id) use (&$count) {
            self::recalculate($id);
            $count++;
        });

        return $count;
    }
}
