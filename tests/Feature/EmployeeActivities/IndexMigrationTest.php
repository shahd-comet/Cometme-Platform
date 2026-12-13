<?php

namespace Tests\Feature\EmployeeActivities;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IndexMigrationTest extends TestCase
{
    use BuildsActivitySchema;

    private function migration()
    {
        return require database_path('migrations/2026_12_10_000000_add_indexes_to_employee_activities_table.php');
    }

    private function indexNames(): array
    {
        return array_map(function ($row) {
            return $row->name;
        }, DB::select('PRAGMA index_list("employee_activities")'));
    }

    public function test_up_adds_indexes_and_down_removes_only_its_own(): void
    {
        $this->buildActivitySchema();
        Schema::table('employee_activities', function (Blueprint $table) {
            // Pretend production already has one of the indexes under another name.
            $table->index(['subject_type', 'subject_id'], 'existing_subject_idx');
        });

        $this->migration()->up();
        $this->migration()->up(); // running twice is safe

        $names = $this->indexNames();
        $this->assertContains('employee_activities_user_created_index', $names);
        $this->assertContains('employee_activities_section_action_created_index', $names);
        $this->assertContains('employee_activities_source_created_index', $names);
        $this->assertNotContains('employee_activities_subject_index', $names);

        $this->migration()->down();

        $this->assertSame(['existing_subject_idx'], $this->indexNames());
    }
}
