<?php

namespace App\Exports\Water;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reads the data for the water system export (one system or all systems).
 * The sheets share one instance, so every query runs only once.
 * The number of queries is fixed (about 20), no matter how many systems there are.
 */
class WaterSystemExportData
{
    protected $systemId;      // null = all systems
    protected $systems;
    protected $installation;
    protected $upgrades;

    public function __construct($systemId = null)
    {
        $this->systemId = $systemId;
    }

    /**
     * Component types, in the order they appear in the sheets.
     */
    public static function components(): array
    {
        return [
            'tank'       => ['label' => 'Tank',       'table' => 'water_tanks',       'fk' => 'water_tank_id',
                             'pivot' => 'water_system_tanks',       'units' => 'tank_units',       'cost' => 'tank_costs'],
            'pump'       => ['label' => 'Pump',       'table' => 'water_pumps',       'fk' => 'water_pump_id',
                             'pivot' => 'water_system_pumps',       'units' => 'pump_units',       'cost' => 'pump_costs'],
            'pipe'       => ['label' => 'Pipe',       'table' => 'water_pipes',       'fk' => 'water_pipe_id',
                             'pivot' => 'water_system_pipes',       'units' => 'pipe_units',       'cost' => 'pipe_costs'],
            'filter'     => ['label' => 'Filter',     'table' => 'water_filters',     'fk' => 'water_filter_id',
                             'pivot' => 'water_system_filters',     'units' => 'filter_units',     'cost' => 'filter_costs'],
            'connector'  => ['label' => 'UISP',       'table' => 'water_connectors',  'fk' => 'water_connector_id',
                             'pivot' => 'water_system_connectors',  'units' => 'connector_units',  'cost' => 'connector_costs'],
            'tap'        => ['label' => 'Tap',        'table' => 'water_taps',        'fk' => 'water_tap_id',
                             'pivot' => 'water_system_taps',        'units' => 'tap_units',        'cost' => 'tap_costs'],
            'valve'      => ['label' => 'Valve',      'table' => 'water_valves',      'fk' => 'water_valve_id',
                             'pivot' => 'water_system_valves',      'units' => 'valve_units',      'cost' => 'valve_costs'],
            'electrical' => ['label' => 'Electrical', 'table' => 'water_electricals', 'fk' => 'water_electrical_id',
                             'pivot' => 'water_system_electricals', 'units' => 'electrical_units', 'cost' => 'electrical_costs'],
        ];
    }

    /**
     * The systems in the export, sorted by name and keyed by id.
     */
    public function systems(): Collection
    {
        if ($this->systems === null) {

            $query = DB::table('water_systems')
                ->leftJoin('communities', 'water_systems.community_id', '=', 'communities.id')
                ->leftJoin('water_system_types', 'water_systems.water_system_type_id', '=', 'water_system_types.id')
                ->select(
                    'water_systems.id',
                    'water_systems.name',
                    'water_systems.year',
                    'communities.english_name as community',
                    'water_system_types.type as type'
                )
                ->orderBy('water_systems.name');

            if ($this->systemId) {
                $query->where('water_systems.id', $this->systemId);
            }

            // skip soft-deleted systems if the table uses soft deletes
            if (Schema::hasColumn('water_systems', 'deleted_at')) {
                $query->whereNull('water_systems.deleted_at');
            }

            $this->systems = $query->get()->mapWithKeys(function ($s, $i) {
                $s->order = $i;   // keeps the name order for sorting the rows
                return [$s->id => $s];
            });
        }

        return $this->systems;
    }

    /**
     * One row per installed component (+ cables) of every system.
     */
    public function installationRows(): Collection
    {
        if ($this->installation !== null) {
            return $this->installation;
        }

        $systems = $this->systems();
        $ids = $systems->keys()->all();
        $rows = collect();
        $components = array_values(self::components());

        foreach ($components as $ord => $c) {

            $items = DB::table($c['pivot'])
                ->join($c['table'], "{$c['pivot']}.{$c['fk']}", '=', "{$c['table']}.id")
                ->whereIn("{$c['pivot']}.water_system_id", $ids)
                ->select(
                    "{$c['pivot']}.water_system_id as system_id",
                    "{$c['table']}.model as model",
                    "{$c['table']}.brand as brand",
                    "{$c['pivot']}.{$c['units']} as units",
                    "{$c['pivot']}.{$c['cost']} as cost"
                )
                ->get();

            foreach ($items as $i) {
                $rows->push($this->makeRow($systems[$i->system_id], $c['label'], $ord, $i->model, $i->brand, $i->units, $i->cost));
            }
        }

        $cables = DB::table('water_system_cables')->whereIn('water_system_id', $ids)->get();

        foreach ($cables as $cable) {
            $rows->push($this->makeRow($systems[$cable->water_system_id], 'Cable', count($components), '-', '-', $cable->unit, $cable->cost));
        }

        // order: system name, component order, model
        return $this->installation = $rows->sort(function ($a, $b) {
            return [$a['sys'], $a['ord'], $a['model']] <=> [$b['sys'], $b['ord'], $b['model']];
        })->values();
    }

    /**
     * One row per component of every upgrade. An upgrade without components
     * still gets one row, so it is not lost.
     */
    public function upgradeRows(): Collection
    {
        if ($this->upgrades !== null) {
            return $this->upgrades;
        }

        $systems = $this->systems();

        $upgrades = DB::table('water_system_upgrades')
            ->whereIn('water_system_id', $systems->keys()->all())
            ->get();

        $upgradeIds = $upgrades->pluck('id')->all();
        $itemsByUpgrade = [];

        foreach (array_values(self::components()) as $ord => $c) {

            $items = DB::table('water_system_upgrade_items')
                ->join($c['table'], "water_system_upgrade_items.{$c['fk']}", '=', "{$c['table']}.id")
                ->whereIn('water_system_upgrade_items.water_system_upgrade_id', $upgradeIds)
                ->select(
                    'water_system_upgrade_items.water_system_upgrade_id as upgrade_id',
                    "{$c['table']}.model as model",
                    "{$c['table']}.brand as brand",
                    'water_system_upgrade_items.unit as units',
                    'water_system_upgrade_items.cost as cost'
                )
                ->get();

            foreach ($items as $i) {
                $itemsByUpgrade[$i->upgrade_id][] = [
                    'ord'   => $ord,
                    'label' => $c['label'],
                    'model' => $i->model,
                    'brand' => $i->brand,
                    'units' => (float) $i->units,
                    'cost'  => (float) $i->cost,
                ];
            }
        }

        $rows = collect();
        $seq = 0;

        foreach ($upgrades as $u) {

            $system = $systems[$u->water_system_id];

            $head = [
                'system_id'   => $system->id,
                'system'      => $system->name,
                'community'   => $system->community ?? '',
                'sys'         => $system->order,
                'upgrade_id'  => $u->id,
                'year'        => $u->year,
                // change upgrade_date if your column has another name
                'date'        => !empty($u->upgrade_date) ? Carbon::parse($u->upgrade_date)->format('Y-m-d') : '',
                'description' => $u->description ?? '',
                'notes'       => $u->notes ?? '',
            ];

            $items = $itemsByUpgrade[$u->id] ?? [];

            usort($items, function ($a, $b) {
                return [$a['ord'], $a['model']] <=> [$b['ord'], $b['model']];
            });

            if (empty($items)) {
                $rows->push($head + ['seq' => $seq++, 'type' => '', 'model' => '', 'brand' => '', 'units' => null, 'cost' => null]);
                continue;
            }

            foreach ($items as $it) {
                $rows->push($head + [
                    'seq'   => $seq++,
                    'type'  => $it['label'],
                    'model' => $it['model'],
                    'brand' => $it['brand'],
                    'units' => $it['units'],
                    'cost'  => $it['cost'],
                ]);
            }
        }

        // order: system name, newest upgrade first, then the component order
        return $this->upgrades = $rows->sort(function ($a, $b) {
            return [$a['sys'], -(int) $a['year'], -$a['upgrade_id'], $a['seq']]
               <=> [$b['sys'], -(int) $b['year'], -$b['upgrade_id'], $b['seq']];
        })->values();
    }

    /**
     * One row per system with its totals.
     * Columns: name, community, type, year, installation cost, upgrades count, upgrades cost, lifetime total
     */
    public function summaryRows(): Collection
    {
        $installCost = $this->installationRows()->groupBy('system_id')->map(function ($g) {
            return $g->sum(function ($r) { return $r['units'] * $r['cost']; });
        });

        $upgrades = $this->upgradeRows()->groupBy('system_id');

        return $this->systems()->map(function ($s) use ($installCost, $upgrades) {

            $group = $upgrades->get($s->id, collect());

            $upgradeCost = $group->sum(function ($r) {
                return ($r['units'] ?? 0) * ($r['cost'] ?? 0);
            });

            $install = $installCost->get($s->id, 0);

            return [
                $s->name,
                $s->community ?? '',
                $s->type ?? '',
                $s->year,
                $install,
                $group->pluck('upgrade_id')->unique()->count(),
                $upgradeCost,
                $install + $upgradeCost,
            ];
        })->values();
    }

    protected function makeRow($system, $label, $ord, $model, $brand, $units, $cost): array
    {
        return [
            'system_id' => $system->id,
            'system'    => $system->name,
            'community' => $system->community ?? '',
            'sys'       => $system->order,
            'ord'       => $ord,
            'type'      => $label,
            'model'     => $model,
            'brand'     => $brand,
            'units'     => (float) $units,
            'cost'      => (float) $cost,
        ];
    }
}