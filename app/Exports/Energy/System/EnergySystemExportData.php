<?php

namespace App\Exports\Energy\System;

use App\Support\EnergySystemComponents;
use App\Support\EnergySystemUpgrades;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads the data for the energy system cost & upgrades export.
 * The sheets share one instance, so every query runs only once, and the
 * number of queries is fixed (about 30) no matter how many systems there are.
 *
 * Filters (all optional): system_id, community_id, energy_type_id, year_from.
 * Archived systems are never included.
 */
class EnergySystemExportData
{
    protected array $filters;
    protected $systems;
    protected $installation;
    protected $upgrades;

    public function __construct(array $filters = [])
    {
        $this->filters = array_filter($filters, fn ($v) => $v !== null && $v !== '');
    }

    /**
     * The systems in the export, sorted by name and keyed by id.
     */
    public function systems(): Collection
    {
        if ($this->systems !== null) {
            return $this->systems;
        }

        $query = DB::table('energy_systems')
            ->leftJoin('communities', 'energy_systems.community_id', '=', 'communities.id')
            ->leftJoin('compounds', 'energy_systems.compound_id', '=', 'compounds.id')
            ->leftJoin('energy_system_types', 'energy_systems.energy_system_type_id', '=', 'energy_system_types.id')
            ->leftJoin('energy_system_statuses', 'energy_systems.energy_system_status_id', '=', 'energy_system_statuses.id')
            ->where('energy_systems.is_archived', 0)
            ->select(
                'energy_systems.id',
                'energy_systems.name',
                'energy_systems.installation_year as year',
                'energy_systems.total_rated_power',
                'communities.english_name as community',
                'compounds.english_name as compound',
                'energy_system_types.name as type',
                'energy_system_statuses.name as status'
            )
            ->orderBy('energy_systems.name');

        if (!empty($this->filters['system_id'])) {
            $query->where('energy_systems.id', $this->filters['system_id']);
        }
        if (!empty($this->filters['community_id'])) {
            $query->where('energy_systems.community_id', $this->filters['community_id']);
        }
        if (!empty($this->filters['energy_type_id'])) {
            $query->where('energy_systems.energy_system_type_id', $this->filters['energy_type_id']);
        }
        if (!empty($this->filters['year_from'])) {
            $query->where('energy_systems.installation_year', '>=', $this->filters['year_from']);
        }

        return $this->systems = $query->get()->values()->mapWithKeys(function ($s, $i) {
            $s->order = $i;   // keeps the name order for sorting the rows
            $s->location = $s->compound ? $s->community . ' - ' . $s->compound : ($s->community ?? '');
            return [$s->id => $s];
        });
    }

    /**
     * One row per installed component of every system (catalog and cost-only types).
     */
    public function installationRows(): Collection
    {
        if ($this->installation !== null) {
            return $this->installation;
        }

        $systems = $this->systems();
        $ids = $systems->keys()->all();
        $rows = collect();

        if (empty($ids)) {
            return $this->installation = $rows;
        }

        $ord = 0;
        foreach (EnergySystemComponents::all() as $c) {

            $query = DB::table($c['pivot'])
                ->whereIn("{$c['pivot']}.energy_system_id", $ids)
                ->select(
                    "{$c['pivot']}.energy_system_id as system_id",
                    "{$c['pivot']}.{$c['units']} as units",
                    "{$c['pivot']}.cost as cost"
                );

            if ($c['catalog'] !== null) {
                $query->leftJoin($c['table'], "{$c['pivot']}.{$c['pivot_fk']}", '=', "{$c['table']}.id")
                    ->addSelect("{$c['table']}.{$c['model']} as model", "{$c['table']}.{$c['brand']} as brand");
            }

            foreach ($query->get() as $i) {
                $rows->push($this->makeRow($systems[$i->system_id], $c['label'], $ord,
                    $i->model ?? '-', $i->brand ?? '-', $i->units, $i->cost));
            }

            $ord++;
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
        $rows = collect();

        foreach (EnergySystemUpgrades::load($systems->keys()->all()) as $u) {

            $system = $systems[$u->energy_system_id];

            $head = [
                'system_id'   => $system->id,
                'system'      => $system->name,
                'community'   => $system->location,
                'sys'         => $system->order,
                'upgrade_id'  => $u->id,
                'year'        => $u->year,
                'date'        => $u->date ? substr($u->date, 0, 10) : '',
                'description' => $u->description ?? '',
                'notes'       => $u->notes ?? '',
            ];

            if ($u->items->isEmpty()) {
                $rows->push($head + ['type' => '', 'model' => '', 'brand' => '', 'units' => null, 'cost' => null]);
                continue;
            }

            foreach ($u->items as $it) {
                $rows->push($head + [
                    'type'  => $it->label,
                    'model' => $it->model,
                    'brand' => $it->brand,
                    'units' => $it->units,
                    'cost'  => $it->cost,
                ]);
            }
        }

        // load() is newest first per system; keep that, grouped by system name
        return $this->upgrades = $rows->sortBy('sys', SORT_REGULAR)->values();
    }

    /**
     * One row per system with its totals.
     * Columns: name, location, type, status, year, rated power, installation cost,
     *          upgrades count, last upgrade year, upgrades cost, lifetime total
     */
    public function summaryRows(): Collection
    {
        $installCost = $this->installationRows()->groupBy('system_id')->map(function ($g) {
            return $g->sum(fn ($r) => $r['units'] * $r['cost']);
        });

        $upgrades = $this->upgradeRows()->groupBy('system_id');

        return $this->systems()->map(function ($s) use ($installCost, $upgrades) {

            $group = $upgrades->get($s->id, collect());
            $upgradeCost = $group->sum(fn ($r) => ($r['units'] ?? 0) * ($r['cost'] ?? 0));
            $install = $installCost->get($s->id, 0);

            return [
                $s->name,
                $s->location,
                $s->type ?? '',
                $s->status ?? '',
                $s->year,
                $s->total_rated_power,
                $install,
                $group->pluck('upgrade_id')->unique()->count(),
                $group->max('year') ?: '',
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
            'community' => $system->location,
            'sys'       => $system->order,
            'ord'       => $ord,
            'type'      => $label,
            'model'     => (string) $model,
            'brand'     => (string) $brand,
            'units'     => (float) $units,
            'cost'      => (float) $cost,
        ];
    }
}
