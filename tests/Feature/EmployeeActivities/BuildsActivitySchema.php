<?php

namespace Tests\Feature\EmployeeActivities;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The production tables were created outside migrations, so tests build
 * just the tables they need in the in-memory SQLite database.
 */
trait BuildsActivitySchema
{
    protected function buildActivitySchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->unsignedInteger('user_type_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->string('english_name')->nullable();
            $table->string('arabic_name')->nullable();
            $table->unsignedBigInteger('community_id')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('number_of_male')->nullable();
            $table->string('number_of_family_members')->nullable();
            $table->date('last_surveyed_date')->nullable();
            $table->decimal('distance', 8, 2)->nullable();
            $table->boolean('is_archived')->default(0);
            $table->timestamps();
        });

        Schema::create('employee_activities', function (Blueprint $table) {
            $table->id();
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
        });
    }

    protected function makeUser(int $typeId, string $name = 'Ahmad'): User
    {
        $user = new User();
        $user->forceFill([
            'name' => $name,
            'email' => strtolower($name) . $typeId . '@example.test',
            'password' => bcrypt('secret'),
            'user_type_id' => $typeId,
        ])->save();

        return $user;
    }
}
