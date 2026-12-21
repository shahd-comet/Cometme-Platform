<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Employee activities on records of people living in a town (internet users, refrigerators…)
 * were named "Town holder #385". This renames the stored rows after the person.
 * Rows whose town holder no longer exists, or has no name, keep "Town holder #…".
 * Only subject_name changes.
 */
return new class extends Migration
{
    private const TABLES = ['employee_activities', 'employee_activities_archive', 'employee_activities_removed'];
    private const PREFIX = 'Town holder #';

    public function up()
    {
        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            DB::table($table . ' as a')
                ->join('town_holders as t', 't.id', '=', DB::raw('SUBSTRING(a.subject_name, ' . (strlen(self::PREFIX) + 1) . ')'))
                ->where('a.subject_name', 'like', self::PREFIX . '%')
                ->whereRaw("a.subject_name REGEXP '^Town holder #[0-9]+$'")
                ->whereNotNull('t.english_name')
                ->where('t.english_name', '!=', '')
                ->update(['a.subject_name' => DB::raw('LEFT(t.english_name, 255)')]);
        }
    }

    public function down()
    {
        // The old names only held the id; the new ones are the person's name, which is what
        // new activities get too. Nothing to put back.
    }
};
