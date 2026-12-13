<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds lookup indexes to employee_activities.
 *
 * The table was created outside migrations, so each index is only added
 * when no existing index already covers the same columns, and down()
 * only drops the indexes this migration created. No data is changed.
 */
return new class extends Migration
{
    private const TABLE = 'employee_activities';

    private const INDEXES = [
        'employee_activities_user_created_index' => ['user_id', 'created_at'],
        'employee_activities_section_action_created_index' => ['section', 'action', 'created_at'],
        'employee_activities_subject_index' => ['subject_type', 'subject_id'],
        'employee_activities_source_created_index' => ['source', 'created_at'],
    ];

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable(self::TABLE)) {
            return;
        }

        $existing = $this->existingIndexes();

        foreach (self::INDEXES as $name => $columns) {
            if (isset($existing[$name]) || in_array($columns, $existing, true)) {
                continue;
            }

            Schema::table(self::TABLE, function (Blueprint $table) use ($name, $columns) {
                $table->index($columns, $name);
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasTable(self::TABLE)) {
            return;
        }

        $existing = $this->existingIndexes();

        foreach (array_keys(self::INDEXES) as $name) {
            if (!isset($existing[$name])) {
                continue;
            }

            Schema::table(self::TABLE, function (Blueprint $table) use ($name) {
                $table->dropIndex($name);
            });
        }
    }

    /**
     * @return array<string, string[]> index name => ordered column list
     */
    private function existingIndexes(): array
    {
        $connection = Schema::getConnection();
        $table = $connection->getTablePrefix() . self::TABLE;
        $indexes = [];

        if ($connection->getDriverName() === 'sqlite') {
            foreach (DB::select("PRAGMA index_list(\"{$table}\")") as $index) {
                $columns = DB::select("PRAGMA index_info(\"{$index->name}\")");
                usort($columns, function ($a, $b) {
                    return $a->seqno <=> $b->seqno;
                });
                $indexes[$index->name] = array_map(function ($column) {
                    return $column->name;
                }, $columns);
            }

            return $indexes;
        }

        // MySQL / MariaDB
        foreach (DB::select("SHOW INDEX FROM `{$table}`") as $row) {
            $indexes[$row->Key_name][(int) $row->Seq_in_index] = $row->Column_name;
        }
        foreach ($indexes as $name => $columns) {
            ksort($columns);
            $indexes[$name] = array_values($columns);
        }

        return $indexes;
    }
};
