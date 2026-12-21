<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Let a meter history record exist without a row in all_energy_meters,
 * so events can be recorded for meter numbers that are not in the system.
 * The record keeps the number in old_meter_number. The foreign keys stay.
 */
return new class extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE meter_histories MODIFY all_energy_meter_id BIGINT(20) NULL');
        DB::statement('ALTER TABLE meter_histories MODIFY main_energy_meter_id BIGINT(20) NULL');
    }

    /**
     * Fails while records without a meter exist: remove or link them first.
     */
    public function down()
    {
        DB::statement('ALTER TABLE meter_histories MODIFY all_energy_meter_id BIGINT(20) NOT NULL');
        DB::statement('ALTER TABLE meter_histories MODIFY main_energy_meter_id BIGINT(20) NOT NULL');
    }
};
