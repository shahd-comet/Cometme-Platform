<?php

use App\Support\EnergySystemComponents;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Energy system upgrades, the same idea as water_system_upgrades:
 *
 *   energy_system_upgrades       one row per upgrade (year, date, description, notes)
 *   energy_system_upgrade_items  the components of an upgrade: units and cost per unit
 *
 * Every item has a component_type (battery, pv, cable, ...). Catalog types also fill
 * the one matching foreign key column (energy_battery_id, energy_pv_id, ...);
 * cost-only types (cable, fbs_cabinet, house_wiring, ...) leave them all empty.
 *
 * Ids are signed BIGINT, like energy_systems.id and the catalog tables.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('energy_system_upgrades')) {
            Schema::create('energy_system_upgrades', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->bigInteger('energy_system_id');
                $table->year('year')->nullable();
                $table->date('date')->nullable();
                $table->text('description')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index('energy_system_id', 'esu_energy_system_id_idx');
                $table->foreign('energy_system_id', 'esu_energy_system_fk')
                    ->references('id')->on('energy_systems')
                    ->cascadeOnUpdate()->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('energy_system_upgrade_items')) {
            Schema::create('energy_system_upgrade_items', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('energy_system_upgrade_id');
                $table->string('component_type', 40);

                foreach (EnergySystemComponents::catalogTypes() as $c) {
                    $table->bigInteger($c['upgrade_fk'])->nullable();
                }

                $table->decimal('unit', 12, 2)->default(0);
                $table->decimal('cost', 12, 2)->default(0);
                $table->timestamps();

                $table->index('energy_system_upgrade_id', 'esui_upgrade_id_idx');
                $table->foreign('energy_system_upgrade_id', 'esui_upgrade_fk')
                    ->references('id')->on('energy_system_upgrades')
                    ->cascadeOnUpdate()->cascadeOnDelete();

                // A removed catalog model keeps the upgrade history: the item stays, without a model.
                foreach (EnergySystemComponents::catalogTypes() as $type => $c) {
                    $table->foreign($c['upgrade_fk'], 'esui_' . $type . '_fk')
                        ->references('id')->on($c['table'])
                        ->cascadeOnUpdate()->nullOnDelete();
                }
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('energy_system_upgrade_items');
        Schema::dropIfExists('energy_system_upgrades');
    }
};
