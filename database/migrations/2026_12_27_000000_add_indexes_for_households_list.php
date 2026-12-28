<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the indexes the Households list (HouseholdController@index) joins and filters on.
 *
 * These tables were created outside migrations, so an index is only added when the table and
 * its columns exist and no existing index already starts with the same columns (a foreign key
 * index on household_id, for example, already covers it). down() only drops the indexes this
 * migration created. No data is changed.
 */
return new class extends Migration
{
    private const INDEXES = [
        'all_energy_meters' => [
            'all_energy_meters_household_id_index' => ['household_id'],
        ],
        'refrigerator_holders' => [
            'refrigerator_holders_household_id_index' => ['household_id'],
        ],
        'refrigerator_holder_receive_numbers' => [
            'refrigerator_holder_receive_numbers_holder_id_index' => ['refrigerator_holder_id'],
        ],
        'households' => [
            'households_list_filter_index' => ['is_archived', 'internet_holder_young', 'out_of_comet'],
        ],
    ];

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        foreach (self::INDEXES as $tableName => $indexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $existing = $this->existingIndexes($tableName);

            foreach ($indexes as $name => $columns) {
                if (isset($existing[$name])
                    || !Schema::hasColumns($tableName, $columns)
                    || $this->isCovered($columns, $existing)) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($name, $columns) {
                    $table->index($columns, $name);
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        foreach (self::INDEXES as $tableName => $indexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $existing = $this->existingIndexes($tableName);

            foreach (array_keys($indexes) as $name) {
                if (!isset($existing[$name])) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($name) {
                    $table->dropIndex($name);
                });
            }
        }
    }

    /**
     * True when an existing index begins with exactly these columns, in this order.
     *
     * @param  string[]  $columns
     * @param  array<string, string[]>  $existing
     */
    private function isCovered(array $columns, array $existing): bool
    {
        foreach ($existing as $indexColumns) {
            if (array_slice($indexColumns, 0, count($columns)) === $columns) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string[]> index name => ordered column list
     */
    private function existingIndexes(string $tableName): array
    {
        $connection = Schema::getConnection();
        $table = $connection->getTablePrefix() . $tableName;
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
