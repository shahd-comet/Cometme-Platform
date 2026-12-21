<?php

use App\Models\AgricultureSystemComponentHolder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Employee activities on a farmer's own copy of a system's components were named after
 * the system ("Azolla 50 units"), so every farmer's change looked the same.
 * This renames the stored rows after the farmer. Rows whose record no longer exists keep
 * their name. Only subject_name changes; rolling back puts the system name back.
 */
return new class extends Migration
{
    private const TABLES = ['employee_activities', 'employee_activities_archive', 'employee_activities_removed'];

    public function up()
    {
        $this->rename('households.english_name');
    }

    public function down()
    {
        $this->rename('agriculture_systems.name');
    }

    private function rename(string $nameColumn): void
    {
        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            DB::table($table . ' as a')
                ->join('agriculture_system_component_holders as ch', 'ch.id', '=', 'a.subject_id')
                ->join('agriculture_holders as h', 'h.id', '=', 'ch.agriculture_holder_id')
                ->leftJoin('households', 'households.id', '=', 'h.household_id')
                ->leftJoin('agriculture_systems', 'agriculture_systems.id', '=', 'ch.agriculture_system_id')
                ->where('a.subject_type', AgricultureSystemComponentHolder::class)
                ->whereNotNull($nameColumn)
                ->where($nameColumn, '!=', '')
                ->update(['a.subject_name' => DB::raw('LEFT(' . $nameColumn . ', 255)')]);
        }
    }
};
