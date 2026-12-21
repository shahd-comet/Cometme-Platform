<?php

use App\Models\AgricultureHolder;
use App\Models\AgricultureSystemComponentHolder;
use App\Support\ActivityArchive;
use App\Support\ActivityChanges;
use App\Support\AgricultureComponentChanges;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stored activities on a farmer's own components were one line per component and field.
 * This writes ONE line per employee, farmer and day, on the farmer, listing every component
 * change ("Mixing machine · Quantity: 43 → 0"), and moves the original lines to the removed
 * table (nothing is deleted).
 *
 * Rolling back deletes the merged lines and moves the originals back to the activities table.
 */
return new class extends Migration
{
    /** Marks the lines written here, so a rollback removes only them. */
    private const MERGED = AgricultureComponentChanges::MERGED;

    public function up()
    {
        $removed = (string) config('employee_activities.removed_table', 'employee_activities_removed');
        if (!Schema::hasTable($removed)) {
            return;
        }

        foreach ([ActivityArchive::mainTable(), ActivityArchive::table()] as $table) {
            if (Schema::hasTable($table)) {
                $this->merge($table, $removed);
            }
        }
    }

    public function down()
    {
        $main = ActivityArchive::mainTable();
        $removed = (string) config('employee_activities.removed_table', 'employee_activities_removed');

        foreach ([$main, ActivityArchive::table()] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->where('description', self::MERGED)->delete();
            }
        }
        if (Schema::hasTable($removed)) {
            $ids = DB::table($removed)->where('subject_type', AgricultureSystemComponentHolder::class)->pluck('id')->all();
            ActivityArchive::moveIds($removed, $main, $ids);
        }
    }

    private function merge(string $table, string $removed): void
    {
        $rows = DB::table($table . ' as a')
            ->join('agriculture_system_component_holders as ch', 'ch.id', '=', 'a.subject_id')
            ->where('a.subject_type', AgricultureSystemComponentHolder::class)
            ->whereIn('a.action', ['update', 'archive', 'restore'])
            ->orderBy('a.id')
            ->get(['a.*', 'ch.agriculture_holder_id', 'ch.agriculture_system_component_id']);

        $groups = [];
        foreach ($rows as $row) {
            // The day in Palestine time, as new lines are grouped.
            $day = AgricultureComponentChanges::today((string) $row->created_at)[0];
            $groups[$row->user_id . '|' . $row->agriculture_holder_id . '|' . $row->source . '|' . $day][] = $row;
        }

        foreach ($groups as $group) {
            $old = [];
            $new = [];
            foreach ($group as $row) {
                $component = AgricultureComponentChanges::componentLabel(null, $row->agriculture_system_component_id);
                $rowOld = json_decode((string) $row->old_values, true) ?: [];
                foreach (json_decode((string) $row->new_values, true) ?: [] as $field => $value) {
                    $label = $component . ' · ' . ([
                        'quantity' => 'Quantity', 'unit_price' => 'Unit price', 'is_archived' => 'Removed',
                    ][$field] ?? ucfirst(str_replace('_', ' ', $field)));
                    if (!array_key_exists($label, $old)) {
                        $old[$label] = AgricultureComponentChanges::value($field, $rowOld[$field] ?? null);
                    }
                    $new[$label] = AgricultureComponentChanges::value($field, $value);
                }
            }
            [$old, $new] = ActivityChanges::onlyReal($old, $new);

            $last = end($group);
            $holder = AgricultureHolder::find($last->agriculture_holder_id);

            DB::transaction(function () use ($table, $removed, $group, $last, $holder, $old, $new) {
                if ($new !== []) {
                    DB::table($table)->insert([
                        'user_id' => $last->user_id,
                        'employee_name' => $last->employee_name,
                        'action' => 'update',
                        'section' => 'agriculture',
                        'description' => self::MERGED,
                        'subject_type' => AgricultureHolder::class,
                        'subject_id' => (string) $last->agriculture_holder_id,
                        'subject_name' => $holder
                            ? \App\Support\ActivityCatalog::recordName($holder)
                            : 'Agriculture holder #' . $last->agriculture_holder_id,
                        'old_values' => json_encode($old, JSON_UNESCAPED_UNICODE),
                        'new_values' => json_encode($new, JSON_UNESCAPED_UNICODE),
                        'source' => $last->source,
                        'created_at' => $last->created_at,
                    ]);
                }
                ActivityArchive::moveIds($table, $removed, array_column($group, 'id'));
            });
        }
    }
};
