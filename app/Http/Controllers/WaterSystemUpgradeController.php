<?php

namespace App\Http\Controllers;

use App\Models\WaterConnector;
use App\Models\WaterElectrical;
use App\Models\WaterFilter;
use App\Models\WaterPipe;
use App\Models\WaterPump;
use App\Models\WaterSystem;
use App\Models\WaterSystemUpgrade;
use App\Models\WaterTank;
use App\Models\WaterTap;
use App\Models\WaterValve;
use App\Services\RelatedChangeTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WaterSystemUpgradeController extends Controller
{

    /**
     * Component types an upgrade can contain.
     */
    private const COMPONENTS = [
        'tank'      => ['label' => 'Tank',   'model' => WaterTank::class,      'fk' => 'water_tank_id'],
        'pump'      => ['label' => 'Pump',   'model' => WaterPump::class,      'fk' => 'water_pump_id'],
        'pipe'      => ['label' => 'Pipe',   'model' => WaterPipe::class,      'fk' => 'water_pipe_id'],
        'filter'    => ['label' => 'Filter', 'model' => WaterFilter::class,    'fk' => 'water_filter_id'],
        'connector' => ['label' => 'Connector',   'model' => WaterConnector::class, 'fk' => 'water_connector_id'],
        'tap'       => ['label' => 'Tap',    'model' => WaterTap::class,       'fk' => 'water_tap_id'],
        'valve'     => ['label' => 'Valve',  'model' => WaterValve::class,     'fk' => 'water_valve_id'],
        'electrical'=> ['label' => 'Electrical', 'model' => WaterElectrical::class, 'fk' => 'water_electrical_id'],
    ];

    /**
     * Show the "Add upgrade" form.
     */
    public function create($systemId)
    {
        $this->authorizeManage();

        $waterSystem = WaterSystem::findOrFail($systemId);

        return view('system.water.upgrade.form', [
            'waterSystem' => $waterSystem,
            'upgrade'     => new WaterSystemUpgrade(),
            'items'       => [],
            'catalog'     => $this->catalog(),
            'previousUpgrades' => $this->previousUpgrades($waterSystem->id),
            'action'      => route('water-system-upgrade.store', $waterSystem->id),
        ]);
    }

    /**
     * Store a new upgrade with its components.
     */
    public function store(Request $request, $systemId)
    {
        $this->authorizeManage();

        $waterSystem = WaterSystem::findOrFail($systemId);
        $data = $request->validate($this->rules(), $this->messages());

        DB::transaction(function () use ($waterSystem, $data) {
            $upgrade = new WaterSystemUpgrade();
            $upgrade->water_system_id = $waterSystem->id;
            $this->fillUpgrade($upgrade, $data);
            $upgrade->save();

            $itemsTracker = $this->trackItems($upgrade);
            $this->saveItems($upgrade->id, $data['items']);
            $itemsTracker->finish();
        });

        return redirect()->route('water-system.show', [
            'water_system' => $waterSystem->id
        ])->with('message', 'Upgrade added successfully!');
    }

    /**
     * Show the "Edit upgrade" form.
     */
    public function edit($systemId, $upgradeId)
    {
        $this->authorizeManage();

        $waterSystem = WaterSystem::findOrFail($systemId);
        $upgrade = WaterSystemUpgrade::where('water_system_id', $waterSystem->id)->findOrFail($upgradeId);

        $rows = DB::table('water_system_upgrade_items')
            ->where('water_system_upgrade_id', $upgrade->id)
            ->get();

        $items = $rows->map(function ($row) {
            foreach (self::COMPONENTS as $type => $c) {
                if (!empty($row->{$c['fk']})) {
                    return [
                        'type'     => $type,
                        'model_id' => $row->{$c['fk']},
                        'unit'     => $row->unit,
                        'cost'     => $row->cost,
                    ];
                }
            }
            return null;
        })->filter()->values()->all();

        return view('system.water.upgrade.form', [
            'waterSystem' => $waterSystem,
            'upgrade'     => $upgrade,
            'items'       => $items,
            'catalog'     => $this->catalog(),
            'previousUpgrades' => $this->previousUpgrades($waterSystem->id),
            'action'      => route('water-system-upgrade.update', [$waterSystem->id, $upgrade->id]),
        ]);
    }

    /**
     * Update an upgrade (details + replace its components).
     */
    public function update(Request $request, $systemId, $upgradeId)
    {
        $this->authorizeManage();

        $waterSystem = WaterSystem::findOrFail($systemId);
        $upgrade = WaterSystemUpgrade::where('water_system_id', $waterSystem->id)->findOrFail($upgradeId);
        $data = $request->validate($this->rules(), $this->messages());

        DB::transaction(function () use ($upgrade, $data) {
            $this->fillUpgrade($upgrade, $data);
            $upgrade->save();

            $itemsTracker = $this->trackItems($upgrade);

            DB::table('water_system_upgrade_items')
                ->where('water_system_upgrade_id', $upgrade->id)
                ->delete();

            $this->saveItems($upgrade->id, $data['items']);
            $itemsTracker->finish();
        });

        return redirect()->route('water-system.show', [
            'water_system' => $waterSystem->id
        ])->with('message', 'Upgrade updated successfully!');
    }

    /**
     * Delete an upgrade and its components.
     */
    public function destroy($systemId, $upgradeId)
    {
        $this->authorizeManage();

        $waterSystem = WaterSystem::findOrFail($systemId);
        $upgrade = WaterSystemUpgrade::where('water_system_id', $waterSystem->id)->findOrFail($upgradeId);

        DB::transaction(function () use ($upgrade) {
            DB::table('water_system_upgrade_items')
                ->where('water_system_upgrade_id', $upgrade->id)
                ->delete();

            $upgrade->delete();
        });

        return redirect(route('water-system'))->with('message', 'Upgrade deleted successfully!');
    }


    /**
     * Same user types that see the Upgrade icon on the list page.
     */
    private function authorizeManage(): void
    {
        $user = Auth::guard('user')->user();

        abort_unless($user && in_array($user->user_type_id, [1, 2, 5, 11]), 403);
    }

    /**
     * All upgrades of a system (newest first) with item count and total cost
     */
    private function previousUpgrades($systemId)
    {
        $upgrades = WaterSystemUpgrade::where('water_system_id', $systemId)
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get();

        $totals = DB::table('water_system_upgrade_items')
            ->whereIn('water_system_upgrade_id', $upgrades->pluck('id'))
            ->selectRaw('water_system_upgrade_id, COUNT(*) as items_count, SUM(unit * cost) as total')
            ->groupBy('water_system_upgrade_id')
            ->get()
            ->keyBy('water_system_upgrade_id');

        return $upgrades->map(function ($u) use ($totals) {
            $u->items_count = $totals[$u->id]->items_count ?? 0;
            $u->total_cost  = $totals[$u->id]->total ?? 0;
            return $u;
        });
    }

    private function rules(): array
    {
        return [
            'year'              => 'required|integer|min:1980|max:' . (date('Y') + 1),
            'date'              => 'nullable|date',
            'description'       => 'nullable|string',
            'notes'             => 'nullable|string',
            'items'             => 'required|array|min:1',
            'items.*.type'      => 'required|in:' . implode(',', array_keys(self::COMPONENTS)),
            'items.*.model_id'  => 'required|integer',
            'items.*.unit'      => 'required|numeric|min:0',
            'items.*.cost'      => 'required|numeric|min:0',
        ];
    }

    private function messages(): array
    {
        return [
            'items.required'          => 'Add at least one component to this upgrade.',
            'items.min'               => 'Add at least one component to this upgrade.',
            'items.*.model_id.required' => 'Choose a model for every component row.',
            'items.*.unit.required'   => 'Enter the units for every component row.',
            'items.*.cost.required'   => 'Enter the cost for every component row.',
        ];
    }

    private function fillUpgrade(WaterSystemUpgrade $upgrade, array $data): void
    {
        $upgrade->year        = $data['year'];
        $upgrade->date        = $data['date'] ?? null;
        $upgrade->description = $data['description'] ?? null;
        $upgrade->notes       = $data['notes'] ?? null;
    }

    /**
     * Insert one row per component. Only the matching foreign key column is filled
     */
    /**
     * Employee Activities: log the upgrade's item list change as one line,
     * e.g. "Items: Tank 2000L × 2 (cost 500) → Tank 2000L × 3 (cost 750)".
     */
    private function trackItems(WaterSystemUpgrade $upgrade): RelatedChangeTracker
    {
        return RelatedChangeTracker::start($upgrade, 'Items', function () use ($upgrade) {
            $list = [];
            $rows = DB::table('water_system_upgrade_items')->where('water_system_upgrade_id', $upgrade->id)->get();
            foreach ($rows as $row) {
                foreach (self::COMPONENTS as $c) {
                    if (!empty($row->{$c['fk']})) {
                        $model = $c['model']::find($row->{$c['fk']});
                        $list[] = $c['label'] . ' ' . ($model->model ?? '#' . $row->{$c['fk']})
                            . ' × ' . (float) $row->unit . ' (cost ' . (float) $row->cost . ')';
                    }
                }
            }
            return $list;
        });
    }

    private function saveItems($upgradeId, array $items): void
    {
        foreach ($items as $item) {
            $c = self::COMPONENTS[$item['type']];

            DB::table('water_system_upgrade_items')->insert([
                'water_system_upgrade_id' => $upgradeId,
                $c['fk']                  => $item['model_id'],
                'unit'                    => $item['unit'] ?? 0,
                'cost'                    => $item['cost'] ?? 0,
            ]);
        }
    }

    /**
     * All catalog models grouped by component type
     */
    private function catalog(): array
    {
        $catalog = [];

        foreach (self::COMPONENTS as $type => $c) {
            $catalog[$type] = [
                'label'  => $c['label'],
                'models' => $c['model']::orderBy('model', 'ASC')->get(['id', 'model', 'brand']),
            ];
        }

        return $catalog;
    }
}