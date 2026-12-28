<?php

namespace App\Support;

use App\Models\AllEnergyMeter;
use App\Models\EnergySystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Components added to an existing energy system from its edit page, in one list:
 * new_components[i] = { type, model_id, unit, cost }, as on the upgrade form.
 *
 * The rules the page always had still apply:
 *   - FBS cabinets, fans, locks and wiring are for FBS systems (type 2) only;
 *     electricity rooms, BOS rooms and the community grid for the other types.
 *   - Those, house wiring and the refrigerator are added once per system.
 *   - On an FBS system, house wiring and refrigerator units are the number of
 *     the system's active FBS meters, not what was typed.
 */
class EnergySystemNewComponents
{
    private const FBS = 2;

    private const FBS_ONLY = ['fbs_cabinet', 'fbs_fan', 'fbs_lock', 'fbs_wiring'];
    private const NOT_FBS  = ['electricity_room', 'electricity_bos_room', 'community_grid'];
    private const ONCE     = ['fbs_cabinet', 'fbs_fan', 'fbs_lock', 'fbs_wiring', 'house_wiring',
                              'electricity_room', 'electricity_bos_room', 'community_grid', 'refrigerator'];
    private const METER_UNITS = ['house_wiring', 'refrigerator'];

    /**
     * The types this system can get now, for the form: formCatalog() entries plus
     * auto_units (units come from the meters) and once (one row at most).
     */
    public static function formTypes(EnergySystem $system): array
    {
        $types = [];

        foreach (EnergySystemComponents::formCatalog() as $type => $entry) {
            if (!self::allowed($system, $type)) {
                continue;
            }
            $entry['once'] = in_array($type, self::ONCE, true);
            $entry['auto_units'] = self::metersGiveUnits($system, $type);
            $types[$type] = $entry;
        }

        return $types;
    }

    /**
     * Check the submitted rows. Throws a ValidationException (key new_components),
     * before anything is saved; returns the rows to create.
     */
    public static function validate(EnergySystem $system, $input): array
    {
        if (!is_array($input) || empty($input)) {
            return [];
        }

        $rows = [];
        $errors = [];
        $counted = [];

        foreach (array_values($input) as $n => $item) {
            $line = 'New component ' . ($n + 1);
            $type = (string) ($item['type'] ?? '');
            $c = EnergySystemComponents::get($type);

            if ($c && in_array($type, self::ONCE, true) && self::alreadyHas($system, $type)) {
                $errors[] = "{$line}: this system already has a " . strtolower($c['label']) . '.';
                continue;
            }
            if (!$c || !self::allowed($system, $type)) {
                $errors[] = "{$line}: this component type cannot be added to this system.";
                continue;
            }

            $modelId = null;
            if ($c['catalog'] !== null) {
                $modelId = $item['model_id'] ?? null;
                if (empty($modelId) || !DB::table($c['table'])->where('id', $modelId)->exists()) {
                    $errors[] = "{$line}: choose a model for the " . strtolower($c['label']) . '.';
                    continue;
                }
            }

            $auto = self::metersGiveUnits($system, $type);
            $unit = $item['unit'] ?? null;
            $cost = $item['cost'] ?? null;

            if (!$auto && (!is_numeric($unit) || $unit < 0)) {
                $errors[] = "{$line} ({$c['label']}): enter the units.";
                continue;
            }
            if (!is_numeric($cost) || $cost < 0) {
                $errors[] = "{$line} ({$c['label']}): enter the cost per unit.";
                continue;
            }

            if (in_array($type, self::ONCE, true)) {
                $counted[$type] = ($counted[$type] ?? 0) + 1;
                if ($counted[$type] > 1 || self::alreadyHas($system, $type)) {
                    $errors[] = "{$c['label']}: this system can have only one.";
                    continue;
                }
            }

            $rows[] = ['type' => $type, 'model_id' => $modelId, 'unit' => $auto ? null : (float) $unit, 'cost' => (float) $cost];
        }

        if ($errors) {
            throw ValidationException::withMessages(['new_components' => array_values(array_unique($errors))]);
        }

        return $rows;
    }

    /**
     * Create the rows from validate(). Eloquent inserts, so the cost total, the
     * families recount and the Employee Activities log all see them.
     */
    public static function create(EnergySystem $system, array $rows): void
    {
        foreach ($rows as $row) {
            $c = EnergySystemComponents::get($row['type']);
            $class = EnergySystemComponents::pivotModel($row['type']);

            $component = new $class();
            $component->energy_system_id = $system->id;
            if ($c['pivot_fk']) {
                $component->{$c['pivot_fk']} = $row['model_id'];
            }
            $component->{$c['units']} = $row['unit'] ?? self::meterCount($system);
            $component->cost = $row['cost'];
            $component->save();
        }
    }

    private static function allowed(EnergySystem $system, string $type): bool
    {
        if (!EnergySystemComponents::pivotModel($type)) {
            return false;
        }
        if (in_array($type, self::FBS_ONLY, true)) {
            return $system->energy_system_type_id == self::FBS;
        }
        if (in_array($type, self::NOT_FBS, true)) {
            return $system->energy_system_type_id != self::FBS;
        }
        if (in_array($type, self::ONCE, true)) {
            return !self::alreadyHas($system, $type);
        }

        return true;
    }

    private static function alreadyHas(EnergySystem $system, string $type): bool
    {
        return DB::table(EnergySystemComponents::get($type)['pivot'])
            ->where('energy_system_id', $system->id)
            ->exists();
    }

    private static function metersGiveUnits(EnergySystem $system, string $type): bool
    {
        return $system->energy_system_type_id == self::FBS && in_array($type, self::METER_UNITS, true);
    }

    private static function meterCount(EnergySystem $system): int
    {
        return AllEnergyMeter::where('is_archived', 0)
            ->where('energy_system_id', $system->id)
            ->where('energy_system_type_id', self::FBS)
            ->count();
    }
}
