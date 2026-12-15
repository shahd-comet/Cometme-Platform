<?php

namespace App\Http\Controllers;

use App\Models\EnergySystem;
use App\Models\EnergySystemUpgrade;
use App\Models\EnergySystemUpgradeItem;
use App\Services\RelatedChangeTracker;
use App\Support\EnergySystemComponents;
use App\Support\EnergySystemUpgrades;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

/**
 * Energy system upgrades: add, edit and delete an upgrade with its components.
 * Same flow as WaterSystemUpgradeController.
 */
class EnergySystemUpgradeController extends Controller
{
    /** User types that manage energy systems (same as the energy list / details page). */
    public const MANAGERS = [1, 2, 3, 4];

    /**
     * Show the "Add upgrade" form.
     */
    public function create($systemId)
    {
        $this->authorizeManage();

        $energySystem = EnergySystem::findOrFail($systemId);

        return $this->form($energySystem, new EnergySystemUpgrade(), [],
            route('energy-system-upgrade.store', $energySystem->id));
    }

    /**
     * Store a new upgrade with its components.
     */
    public function store(Request $request, $systemId)
    {
        $this->authorizeManage();

        $energySystem = EnergySystem::findOrFail($systemId);
        $data = $this->validated($request);

        $upgrade = DB::transaction(function () use ($energySystem, $data) {
            $upgrade = new EnergySystemUpgrade();
            $upgrade->energy_system_id = $energySystem->id;
            $this->fillUpgrade($upgrade, $data);
            $upgrade->save();

            $itemsTracker = $this->trackItems($upgrade);
            $this->saveItems($upgrade->id, $data['items']);
            $itemsTracker->finish();

            return $upgrade;
        });

        return redirect($this->backUrl($energySystem->id, $upgrade->id))
            ->with('message', 'Upgrade added successfully!');
    }

    /**
     * Show the "Edit upgrade" form.
     */
    public function edit($systemId, $upgradeId)
    {
        $this->authorizeManage();

        $energySystem = EnergySystem::findOrFail($systemId);
        $upgrade = $this->findUpgrade($energySystem->id, $upgradeId);

        $items = EnergySystemUpgradeItem::where('energy_system_upgrade_id', $upgrade->id)
            ->orderBy('id')
            ->get()
            ->map(fn ($item) => [
                'type'     => $item->component_type,
                'model_id' => $item->catalogId(),
                'unit'     => $item->unit,
                'cost'     => $item->cost,
            ])->all();

        return $this->form($energySystem, $upgrade, $items,
            route('energy-system-upgrade.update', [$energySystem->id, $upgrade->id]));
    }

    /**
     * Update an upgrade (details + replace its components).
     */
    public function update(Request $request, $systemId, $upgradeId)
    {
        $this->authorizeManage();

        $energySystem = EnergySystem::findOrFail($systemId);
        $upgrade = $this->findUpgrade($energySystem->id, $upgradeId);
        $data = $this->validated($request);

        DB::transaction(function () use ($upgrade, $data) {
            $this->fillUpgrade($upgrade, $data);
            $upgrade->save();

            $itemsTracker = $this->trackItems($upgrade);

            EnergySystemUpgradeItem::where('energy_system_upgrade_id', $upgrade->id)->delete();
            $this->saveItems($upgrade->id, $data['items']);

            $itemsTracker->finish();
        });

        return redirect($this->backUrl($energySystem->id, $upgrade->id))
            ->with('message', 'Upgrade updated successfully!');
    }

    /**
     * Delete an upgrade and its components.
     */
    public function destroy($systemId, $upgradeId)
    {
        $this->authorizeManage();

        $energySystem = EnergySystem::findOrFail($systemId);
        $upgrade = $this->findUpgrade($energySystem->id, $upgradeId);

        DB::transaction(function () use ($upgrade) {
            EnergySystemUpgradeItem::where('energy_system_upgrade_id', $upgrade->id)->delete();
            $upgrade->delete();
        });

        return redirect($this->backUrl($energySystem->id))
            ->with('message', 'Upgrade deleted successfully!');
    }


    public static function canManage(): bool
    {
        $user = Auth::guard('user')->user();

        return $user && in_array($user->user_type_id, self::MANAGERS);
    }

    private function authorizeManage(): void
    {
        abort_unless(self::canManage(), 403);
    }

    private function findUpgrade($systemId, $upgradeId): EnergySystemUpgrade
    {
        return EnergySystemUpgrade::where('energy_system_id', $systemId)->findOrFail($upgradeId);
    }

    /** The details page, Upgrades tab, with the given upgrade selected. */
    private function backUrl($systemId, $upgradeId = null): string
    {
        return route('energy-system.show', $systemId)
            . ($upgradeId ? '?upgrade=' . $upgradeId : '') . '#tab-upgrades';
    }

    private function form(EnergySystem $energySystem, EnergySystemUpgrade $upgrade, array $items, string $action)
    {
        // models already used by this upgrade stay in the list even if archived since
        $used = collect($items)->filter(fn ($i) => !empty($i['model_id']))
            ->groupBy('type')->map(fn ($g) => $g->pluck('model_id')->all())->all();

        return view('system.energy.upgrade.form', [
            'energySystem'     => $energySystem,
            'upgrade'          => $upgrade,
            'items'            => $items,
            'catalog'          => $this->catalog($used),
            'previousUpgrades' => EnergySystemUpgrades::forSystem($energySystem->id),
            'action'           => $action,
        ]);
    }

    /**
     * Validate the form. Catalog types need a model that exists in their own catalog;
     * cost-only types (cables, wiring...) have no model.
     */
    private function validated(Request $request): array
    {
        $types = EnergySystemComponents::all();

        $validator = validator($request->all(), [
            'year'             => 'required|integer|min:1980|max:' . (date('Y') + 1),
            'date'             => 'nullable|date',
            'description'      => 'nullable|string',
            'notes'            => 'nullable|string',
            'items'            => 'required|array|min:1',
            'items.*.type'     => 'required|in:' . implode(',', array_keys($types)),
            'items.*.model_id' => 'nullable|integer',
            'items.*.unit'     => 'required|numeric|min:0|max:9999999999',
            'items.*.cost'     => 'required|numeric|min:0|max:9999999999',
        ], [
            'items.required'        => 'Add at least one component to this upgrade.',
            'items.min'             => 'Add at least one component to this upgrade.',
            'items.*.unit.required' => 'Enter the units for every component row.',
            'items.*.cost.required' => 'Enter the cost for every component row.',
        ]);

        $validator->after(function (Validator $v) use ($request, $types) {
            foreach ((array) $request->input('items', []) as $i => $item) {
                $c = $types[$item['type'] ?? ''] ?? null;
                if (!$c || $c['catalog'] === null) {
                    continue;
                }
                $id = $item['model_id'] ?? null;
                if (empty($id) || !DB::table($c['table'])->where('id', $id)->exists()) {
                    $v->errors()->add("items.$i.model_id", 'Choose a model for every ' . strtolower($c['label']) . ' row.');
                }
            }
        });

        $data = $validator->validate();
        $data['items'] = array_values($data['items']);

        return $data;
    }

    private function fillUpgrade(EnergySystemUpgrade $upgrade, array $data): void
    {
        $upgrade->year        = $data['year'];
        $upgrade->date        = $data['date'] ?? null;
        $upgrade->description = $data['description'] ?? null;
        $upgrade->notes       = $data['notes'] ?? null;
    }

    /**
     * Insert one row per component. Only the matching catalog column is filled.
     * Eloquent inserts (not DB::table) so the Employee Activities log sees them.
     */
    private function saveItems($upgradeId, array $items): void
    {
        $types = EnergySystemComponents::all();

        foreach ($items as $item) {
            $c = $types[$item['type']];

            $row = new EnergySystemUpgradeItem();
            $row->energy_system_upgrade_id = $upgradeId;
            $row->component_type = $item['type'];
            if ($c['upgrade_fk']) {
                $row->{$c['upgrade_fk']} = $item['model_id'];
            }
            $row->unit = $item['unit'] ?? 0;
            $row->cost = $item['cost'] ?? 0;
            $row->save();
        }
    }

    /**
     * Employee Activities: log the upgrade's item list change as one line,
     * e.g. "Items: Battery 200Ah × 8 (cost 1200) → Battery 200Ah × 12 (cost 1200)".
     */
    private function trackItems(EnergySystemUpgrade $upgrade): RelatedChangeTracker
    {
        return RelatedChangeTracker::start($upgrade, 'Items', function () use ($upgrade) {
            return EnergySystemUpgrades::forSystem($upgrade->energy_system_id)
                ->firstWhere('id', $upgrade->id)?->items
                ->map(fn ($i) => $i->label . ($i->has_catalog ? ' ' . $i->model : '')
                    . ' × ' . (float) $i->units . ' (cost ' . (float) $i->cost . ')')
                ->all() ?? [];
        }, [EnergySystemUpgradeItem::class]);
    }

    /**
     * Component types for the form: label, icon and (for catalog types) the active models,
     * plus any archived model that $used (type => ids) still points to.
     */
    private function catalog(array $used = []): array
    {
        $catalog = [];

        foreach (EnergySystemComponents::all() as $type => $c) {
            $models = [];

            if ($c['catalog'] !== null) {
                $keep = $used[$type] ?? [];

                $models = DB::table($c['table'])
                    ->select('id', $c['model'] . ' as model', $c['brand'] . ' as brand')
                    ->where(function ($q) use ($keep) {
                        $q->where('is_archived', 0)->orWhereNull('is_archived');
                        if ($keep) {
                            $q->orWhereIn('id', $keep);
                        }
                    })
                    ->orderBy($c['model'])
                    ->get()->map(fn ($m) => [
                    'id'    => $m->id,
                    'model' => $m->model,
                    'brand' => $m->brand,
                ])->all();
            }

            $catalog[$type] = [
                'label'   => $c['label'],
                'icon'    => $c['icon'],
                'catalog' => $c['catalog'] !== null,
                'models'  => $models,
            ];
        }

        return $catalog;
    }
}
