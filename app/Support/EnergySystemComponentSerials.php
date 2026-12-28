<?php

namespace App\Support;

use App\Models\EnergySystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

/**
 * Serial numbers of the components installed in an energy system: one per unit.
 *
 * energy_system_component_serials holds one row per serial, keyed by the system,
 * the component_type (battery, pv, ... as in EnergySystemComponents) and the id of
 * the installation row (energy_system_batteries.id, ...). A serial taken off a
 * component is archived, not deleted, so its history stays.
 *
 * Only catalog types (batteries, panels, inverters...) carry serials; cost-only
 * items (cables, wiring, rooms) do not.
 *
 * A serial is unique per component type among active serials: the same battery
 * serial cannot be in two systems, but a battery and a panel may share one.
 */
class EnergySystemComponentSerials
{
    public const TABLE = 'energy_system_component_serials';

    /** Archive the serials of an installation row when the row is deleted. */
    public static function listen(): void
    {
        foreach (self::pivotModels() as $type => $class) {
            Event::listen("eloquent.deleted: {$class}", function ($row) use ($type) {
                DB::table(self::TABLE)
                    ->where('component_type', $type)
                    ->where('component_row_id', $row->id)
                    ->where('is_archived', 0)
                    ->update(['is_archived' => 1]);
            });
        }
    }

    /** Active serials of one system, grouped as "type:rowId" => [serial, ...]. */
    public static function forSystem($systemId): Collection
    {
        return DB::table(self::TABLE)
            ->where('energy_system_id', $systemId)
            ->where('is_archived', 0)
            ->orderBy('id')
            ->get(['component_type', 'component_row_id', 'serial_number'])
            ->groupBy(fn ($s) => $s->component_type . ':' . $s->component_row_id)
            ->map(fn ($items) => $items->pluck('serial_number')->values());
    }

    /**
     * Check the submitted serials (component_serials[type][rowId][] = serial) of one
     * system and return the plan for sync(). Throws a ValidationException, before
     * anything is saved, when a row is not part of the system, has more serials
     * than units, or repeats a serial.
     *
     * @return array<string, array<int, string[]>> type => rowId => serials
     */
    public static function validate(EnergySystem $system, $input): array
    {
        if (!is_array($input) || empty($input)) {
            return [];
        }

        $plan = [];
        $errors = [];
        $seen = []; // type => lowercase serial => true, within this submission

        foreach ($input as $type => $rows) {
            $c = EnergySystemComponents::get((string) $type);
            if (!$c || $c['catalog'] === null || !is_array($rows)) {
                continue;
            }

            $rowIds = array_map('intval', array_keys($rows));
            $installed = DB::table($c['pivot'])
                ->where('energy_system_id', $system->id)
                ->whereIn('id', $rowIds)
                ->pluck($c['units'], 'id');

            foreach ($rows as $rowId => $serials) {
                $rowId = (int) $rowId;
                if (!$installed->has($rowId)) {
                    continue; // deleted meanwhile, or not this system's row
                }

                $clean = [];
                foreach ((array) $serials as $serial) {
                    $serial = trim((string) $serial);
                    if ($serial === '') {
                        continue;
                    }
                    if (mb_strlen($serial) > 255) {
                        $errors[] = "{$c['label']}: serial number \"" . mb_substr($serial, 0, 40) . "...\" is longer than 255 characters.";
                        continue;
                    }

                    $key = mb_strtolower($serial);
                    if (isset($seen[$type][$key])) {
                        $errors[] = "{$c['label']}: serial number \"{$serial}\" is entered more than once.";
                        continue;
                    }
                    $seen[$type][$key] = true;
                    $clean[] = $serial;
                }

                $units = (int) ceil((float) $installed[$rowId]);
                if (count($clean) > $units) {
                    $errors[] = "{$c['label']}: " . count($clean) . " serial numbers were entered for {$units} unit(s).";
                }

                $plan[$type][$rowId] = $clean;
            }
        }

        // A serial already active on another component of the same type
        foreach ($plan as $type => $rows) {
            $serials = array_merge(...array_values($rows));
            if (empty($serials)) {
                continue;
            }

            $taken = DB::table(self::TABLE . ' as s')
                ->leftJoin('energy_systems as e', 'e.id', '=', 's.energy_system_id')
                ->where('s.component_type', $type)
                ->where('s.is_archived', 0)
                ->whereIn('s.serial_number', $serials)
                // An archived (removed) system no longer holds its components
                ->where(fn ($q) => $q->whereNull('e.id')->orWhere('e.is_archived', 0))
                ->where(function ($q) use ($system, $rows) {
                    // The rows being saved now are replaced, so their own serials do not count
                    $q->where('s.energy_system_id', '!=', $system->id)
                      ->orWhereNotIn('s.component_row_id', array_keys($rows));
                })
                ->get(['s.serial_number', 'e.name']);

            $label = EnergySystemComponents::get($type)['label'];
            foreach ($taken as $t) {
                $where = $t->name ? "system \"{$t->name}\"" : 'another component';
                $errors[] = "{$label}: serial number \"{$t->serial_number}\" is already used in {$where}.";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages(['component_serials' => array_values(array_unique($errors))]);
        }

        return $plan;
    }

    /** Store a plan from validate(): keep, restore, archive or add serials row by row. */
    public static function sync(EnergySystem $system, array $plan): void
    {
        if (empty($plan)) {
            return;
        }

        DB::transaction(function () use ($system, $plan) {
            $now = now();

            foreach ($plan as $type => $rows) {
                foreach ($rows as $rowId => $serials) {
                    // Every serial this row ever had, archived ones included (the unique key covers them)
                    $existing = DB::table(self::TABLE)
                        ->where('energy_system_id', $system->id)
                        ->where('component_type', $type)
                        ->where('component_row_id', $rowId)
                        ->get(['id', 'serial_number', 'is_archived'])
                        ->keyBy(fn ($s) => mb_strtolower($s->serial_number));

                    $wanted = collect($serials)->keyBy(fn ($s) => mb_strtolower($s));

                    foreach ($existing as $key => $row) {
                        $archive = $wanted->has($key) ? 0 : 1;
                        $changes = [];
                        if ((int) $row->is_archived !== $archive) {
                            $changes['is_archived'] = $archive;
                        }
                        // The same serial typed with other capitals
                        if (!$archive && $row->serial_number !== $wanted[$key]) {
                            $changes['serial_number'] = $wanted[$key];
                        }
                        if ($changes) {
                            DB::table(self::TABLE)->where('id', $row->id)
                                ->update($changes + ['updated_at' => $now]);
                        }
                    }

                    $new = $wanted->reject(fn ($s, $key) => $existing->has($key))
                        ->map(fn ($serial) => [
                            'energy_system_id' => $system->id,
                            'component_type' => $type,
                            'component_row_id' => $rowId,
                            'serial_number' => $serial,
                            'is_archived' => 0,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ])->values()->all();

                    if ($new) {
                        DB::table(self::TABLE)->insert($new);
                    }
                }
            }
        });
    }

    /** component_type => installation model class, for the catalog types. */
    private static function pivotModels(): array
    {
        $models = [];
        foreach (array_keys(EnergySystemComponents::catalogTypes()) as $type) {
            if ($class = EnergySystemComponents::pivotModel($type)) {
                $models[$type] = $class;
            }
        }

        return $models;
    }
}
