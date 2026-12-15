<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads energy system upgrades with their items, for one or many systems.
 * The number of queries does not grow with the number of upgrades:
 * one for the upgrades, one for the items, one per catalog type in use.
 */
class EnergySystemUpgrades
{
    /**
     * Upgrades of the given systems, newest first. Each upgrade gets:
     *   items         flat list (component order), each with type, label, model, brand, units, cost, line
     *   grouped_items type => items
     *   items_count, total_cost
     */
    public static function load(array $systemIds): Collection
    {
        if (empty($systemIds)) {
            return collect();
        }

        $upgrades = DB::table('energy_system_upgrades')
            ->whereIn('energy_system_id', $systemIds)
            ->orderByDesc('year')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $rows = DB::table('energy_system_upgrade_items')
            ->whereIn('energy_system_upgrade_id', $upgrades->pluck('id')->all())
            ->orderBy('id')
            ->get();

        $components = EnergySystemComponents::all();
        $order = array_flip(array_keys($components));

        // catalog rows used by these items, one query per type
        $catalog = [];
        foreach (EnergySystemComponents::catalogTypes() as $type => $c) {
            $ids = $rows->where('component_type', $type)->pluck($c['upgrade_fk'])->filter()->unique()->all();
            if ($ids) {
                $catalog[$type] = DB::table($c['table'])
                    ->whereIn('id', $ids)
                    ->get(['id', $c['model'] . ' as model', $c['brand'] . ' as brand'])
                    ->keyBy('id');
            }
        }

        $items = $rows->map(function ($r) use ($components, $catalog, $order) {
            $c = $components[$r->component_type] ?? null;
            $catalogId = ($c && $c['upgrade_fk']) ? $r->{$c['upgrade_fk']} : null;
            $model = $catalogId ? ($catalog[$r->component_type][$catalogId] ?? null) : null;

            return (object) [
                'id'          => $r->id,
                'upgrade_id'  => $r->energy_system_upgrade_id,
                'type'        => $r->component_type,
                'ord'         => $order[$r->component_type] ?? 999,
                'label'       => $c['label'] ?? $r->component_type,
                'icon'        => $c['icon'] ?? 'bx-cube',
                'has_catalog' => $c && $c['catalog'] !== null,
                'catalog_id'  => $catalogId,
                'model'       => $model->model ?? ($c && $c['catalog'] ? 'Unknown model' : '-'),
                'brand'       => $model->brand ?? '-',
                'units'       => (float) $r->unit,
                'cost'        => (float) $r->cost,
                'line'        => (float) $r->unit * (float) $r->cost,
            ];
        })->groupBy('upgrade_id');

        return $upgrades->map(function ($u) use ($items) {
            $list = $items->get($u->id, collect())->sortBy(fn ($i) => [$i->ord, $i->id])->values();

            $u->items         = $list;
            $u->grouped_items = $list->groupBy('type');
            $u->items_count   = $list->count();
            $u->total_cost    = $list->sum('line');

            return $u;
        });
    }

    public static function forSystem($systemId): Collection
    {
        return self::load([$systemId]);
    }
}
