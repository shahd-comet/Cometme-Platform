<?php

namespace App\Http\Controllers;

use App\Models\EnergySystemUpgrade;
use App\Models\EnergySystemUpgradeItem;
use App\Support\EnergySystemComponents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * One component of an energy system upgrade, edited in place on the
 * energy system details page (Upgrades tab): change units / cost / model, or remove it.
 * Answers in JSON, like EnergySystemController::inlineComponentUpdate.
 */
class EnergySystemUpgradeItemController extends Controller
{
    /**
     * PATCH: { field: units|cost|catalogue, value }
     */
    public function update(Request $request, $systemId, $upgradeId, $itemId)
    {
        abort_unless(EnergySystemUpgradeController::canManage(), 403);

        $item = $this->findItem($systemId, $upgradeId, $itemId);

        $data = $request->validate([
            'field' => 'required|in:units,cost,catalogue',
            'value' => 'present',
        ]);

        $result = ['success' => true];

        if ($data['field'] === 'catalogue') {
            $c = EnergySystemComponents::get($item->component_type);
            abort_unless($c && $c['catalog'] !== null, 422, 'This component has no model.');

            $value = validator(['value' => $data['value']], ['value' => 'required|integer'])->validate()['value'];
            $model = DB::table($c['table'])->where('id', $value)
                ->first(['id', $c['model'] . ' as model', $c['brand'] . ' as brand']);

            if (!$model) {
                throw \Illuminate\Validation\ValidationException::withMessages(['value' => 'Please choose a valid model.']);
            }

            $item->{$c['upgrade_fk']} = $model->id;
            $result += ['value' => $model->id, 'model' => $model->model, 'brand' => $model->brand ?? '-'];
        } else {
            $column = $data['field'] === 'units' ? 'unit' : 'cost';
            $value = validator(['value' => $data['value']], ['value' => 'required|numeric|min:0|max:9999999999'])
                ->validate()['value'];

            $item->{$column} = $value;
        }

        $item->save();
        $item->refresh();

        if ($data['field'] !== 'catalogue') {
            $result['value'] = $data['field'] === 'units' ? $item->unit : $item->cost;
        }

        return response()->json($result + [
            'units'         => $item->unit,
            'cost'          => $item->cost,
            'line'          => $item->lineTotal(),
            'upgrade_total' => $this->upgradeTotal($item->energy_system_upgrade_id),
        ]);
    }

    /**
     * DELETE: remove one component. The last component cannot be removed
     * (an upgrade needs at least one; delete the whole upgrade instead).
     */
    public function destroy($systemId, $upgradeId, $itemId)
    {
        abort_unless(EnergySystemUpgradeController::canManage(), 403);

        $item = $this->findItem($systemId, $upgradeId, $itemId);

        $count = EnergySystemUpgradeItem::where('energy_system_upgrade_id', $item->energy_system_upgrade_id)->count();
        if ($count <= 1) {
            return response()->json([
                'success' => false,
                'message' => 'An upgrade needs at least one component. Delete the whole upgrade instead.',
            ], 422);
        }

        $item->delete();

        return response()->json([
            'success'       => true,
            'upgrade_total' => $this->upgradeTotal($item->energy_system_upgrade_id),
        ]);
    }

    private function findItem($systemId, $upgradeId, $itemId): EnergySystemUpgradeItem
    {
        $upgrade = EnergySystemUpgrade::where('energy_system_id', $systemId)->findOrFail($upgradeId);

        return EnergySystemUpgradeItem::where('energy_system_upgrade_id', $upgrade->id)->findOrFail($itemId);
    }

    private function upgradeTotal($upgradeId): float
    {
        return (float) EnergySystemUpgradeItem::where('energy_system_upgrade_id', $upgradeId)
            ->sum(DB::raw('unit * cost'));
    }
}
