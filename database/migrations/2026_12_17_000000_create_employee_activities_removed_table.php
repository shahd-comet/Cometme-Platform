<?php

use App\Support\ActivityArchive;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Table for employee activities that are not employee work (automatic recalculations,
 * saves with no change), filled by php artisan employee-activities:clean --apply.
 *
 * This migration only creates an empty table: it does not move any data.
 * Rolling back first moves every removed activity back, then drops the table.
 */
return new class extends Migration
{
    private const TABLE = 'employee_activities_removed';

    public function up()
    {
        if (Schema::hasTable(self::TABLE)) {
            return;
        }

        // Same columns and indexes as the live table.
        if (DB::getDriverName() === 'mysql' && Schema::hasTable('employee_activities')) {
            DB::statement('CREATE TABLE `' . self::TABLE . '` LIKE `employee_activities`');

            return;
        }

        Schema::create(self::TABLE, function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('employee_name')->nullable();
            $table->string('action', 50);
            $table->string('section', 100);
            $table->text('description')->nullable();
            $table->string('subject_type')->nullable();
            $table->string('subject_id')->nullable();
            $table->string('subject_name')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('source', 50)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['user_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down()
    {
        if (!Schema::hasTable(self::TABLE)) {
            return;
        }

        if (DB::table(self::TABLE)->exists()) {
            ActivityArchive::moveIds(self::TABLE, ActivityArchive::mainTable(), DB::table(self::TABLE)->pluck('id')->all());
            if (DB::table(self::TABLE)->exists()) {
                throw new RuntimeException('Some removed activities could not be moved back, so the table was kept. Nothing was deleted.');
            }
        }

        Schema::drop(self::TABLE);
    }
};
