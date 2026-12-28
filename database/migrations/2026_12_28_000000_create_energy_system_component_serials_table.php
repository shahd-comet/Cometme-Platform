<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * energy_system_component_serials: one serial number per installed unit of an
 * energy system component (see App\Support\EnergySystemComponentSerials).
 *
 * The table already exists in production; this creates it, with the same
 * columns and keys, where it is missing (a fresh database), and leaves it alone
 * otherwise.
 */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('energy_system_component_serials')) {
            return;
        }

        Schema::create('energy_system_component_serials', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('energy_system_id');
            $table->string('component_type', 100);
            $table->bigInteger('component_row_id');
            $table->string('serial_number', 255);
            $table->boolean('is_archived')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique(['energy_system_id', 'component_type', 'component_row_id', 'serial_number'], 'unique_component_serial');
            $table->index('energy_system_id', 'idx_energy_system');
            $table->index(['component_type', 'component_row_id'], 'idx_component');
            $table->index('serial_number', 'idx_serial_number');
        });
    }

    public function down()
    {
        // The table predates this migration in production: never drop it here.
    }
};
