<?php

namespace Tests\Feature\EmployeeActivities;

use App\Http\Controllers\AllIncidentController;
use App\Models\AllIncidentOccurredStatus;
use App\Models\Community;
use App\Models\EmployeeActivity;
use App\Models\EnergySystem;
use App\Services\EnergyActivityContext;
use App\Support\ActivityCleanup;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CleanupTest extends TestCase
{
    use BuildsActivitySchema;

    protected function setUp(): void
    {
        parent::setUp();
        config(['employee_activities.track_all_models' => false]);
        $this->buildActivitySchema();
    }

    private function row(array $values): int
    {
        return EmployeeActivity::create(array_merge([
            'user_id' => 2,
            'employee_name' => 'Tamar',
            'action' => 'update',
            'section' => 'incidents',
            'source' => 'web',
            'created_at' => '2026-12-17 08:09:40',
        ], $values))->id;
    }

    private function createRemovedTable(): void
    {
        $migration = require base_path('database/migrations/2026_12_17_000000_create_employee_activities_removed_table.php');
        $migration->up();
    }

    public function test_rules_find_only_noise(): void
    {
        $status = 'App\\Models\\AllIncidentOccurredStatus';
        // Incident 506: 1 -> 34 -> 1 in the same second (page open).
        $flipA = $this->row(['subject_type' => $status, 'subject_id' => '506', 'old_values' => ['all_incident_status_id' => 1], 'new_values' => ['all_incident_status_id' => 34]]);
        $flipB = $this->row(['subject_type' => $status, 'subject_id' => '506', 'old_values' => ['all_incident_status_id' => 34], 'new_values' => ['all_incident_status_id' => 1]]);
        // Incident 507: a real change, once.
        $real = $this->row(['subject_type' => $status, 'subject_id' => '507', 'old_values' => ['all_incident_status_id' => 1], 'new_values' => ['all_incident_status_id' => 34]]);
        // Incident 508: two changes in the same second that do not come back.
        $keepA = $this->row(['subject_type' => $status, 'subject_id' => '508', 'old_values' => ['all_incident_status_id' => 1], 'new_values' => ['all_incident_status_id' => 34]]);
        $keepB = $this->row(['subject_type' => $status, 'subject_id' => '508', 'old_values' => ['all_incident_status_id' => 34], 'new_values' => ['all_incident_status_id' => 6]]);

        $cost = $this->row(['section' => 'energy', 'subject_type' => EnergySystem::class, 'subject_id' => '3',
            'old_values' => ['total_costs' => 1148.4], 'new_values' => ['total_costs' => 1148.4000244140625]]);
        $costAndName = $this->row(['section' => 'energy', 'subject_type' => EnergySystem::class, 'subject_id' => '4',
            'old_values' => ['total_costs' => 1, 'name' => 'A'], 'new_values' => ['total_costs' => 2, 'name' => 'B']]);
        $same = $this->row(['section' => 'water', 'subject_type' => 'App\\Models\\AllWaterHolder', 'subject_id' => '9',
            'old_values' => ['is_network' => 1], 'new_values' => ['is_network' => true]]);

        // Community counts: 3 communities in the same second is a recalculation, 1 alone is a hand edit.
        $burst = [];
        foreach ([1, 2, 3] as $id) {
            $burst[] = $this->row(['section' => 'communities', 'subject_type' => Community::class, 'subject_id' => (string) $id,
                'created_at' => '2026-12-01 10:00:00', 'old_values' => ['number_of_people' => 10], 'new_values' => ['number_of_people' => 12]]);
        }
        $handEdit = $this->row(['section' => 'communities', 'subject_type' => Community::class, 'subject_id' => '9',
            'created_at' => '2026-12-02 10:00:00', 'old_values' => ['number_of_people' => 10], 'new_values' => ['number_of_people' => 12]]);
        $login = $this->row(['action' => 'login', 'section' => 'authentication']);

        $found = ActivityCleanup::find('employee_activities');

        $this->assertEqualsCanonicalizing([$flipA, $flipB], $found['flip_back']);
        $this->assertSame([$cost], $found['recalculated_cost']);
        $this->assertSame([$same], $found['no_change']);
        $this->assertEqualsCanonicalizing($burst, $found['recalculated_counts']);
        $all = array_merge(...array_values($found));
        foreach ([$real, $keepA, $keepB, $costAndName, $handEdit, $login] as $kept) {
            $this->assertNotContains($kept, $all);
        }
    }

    public function test_command_reports_by_default_and_moves_with_apply(): void
    {
        $this->createRemovedTable();
        $noise = $this->row(['subject_type' => EnergySystem::class, 'subject_id' => '3',
            'old_values' => ['total_costs' => 5], 'new_values' => ['total_costs' => 5.0000001]]);
        $real = $this->row(['subject_type' => EnergySystem::class, 'subject_id' => '3',
            'old_values' => ['name' => 'A'], 'new_values' => ['name' => 'B']]);

        $this->artisan('employee-activities:clean')->assertExitCode(0);
        $this->assertSame(2, EmployeeActivity::count(), 'Without --apply nothing moves.');

        $this->artisan('employee-activities:clean', ['--apply' => true, '--force' => true])->assertExitCode(0);
        $this->assertSame([$real], EmployeeActivity::pluck('id')->all());
        $this->assertSame([$noise], DB::table('employee_activities_removed')->pluck('id')->all());

        $this->artisan('employee-activities:clean', ['--restore' => true])->assertExitCode(0);
        $this->assertEqualsCanonicalizing([$noise, $real], EmployeeActivity::pluck('id')->all());
        $this->assertSame(0, DB::table('employee_activities_removed')->count());
    }

    public function test_incident_sync_saves_the_final_status_once_as_system(): void
    {
        config(['employee_activities.track_all_models' => true]);

        Schema::create('all_incidents', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('incident_id'); $t->string('comet_id')->nullable();
            $t->date('response_date')->nullable(); $t->boolean('is_archived')->default(0); $t->timestamps();
        });
        Schema::create('all_incident_statuses', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('incident_id'); $t->string('status'); $t->timestamps();
        });
        Schema::create('all_incident_occurred_statuses', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('all_incident_id'); $t->unsignedBigInteger('all_incident_status_id'); $t->timestamps();
        });
        Schema::create('all_maintenance_ticket_actions', function (Blueprint $t) {
            $t->id(); $t->string('action_id');
        });
        Schema::create('energy_issues', function (Blueprint $t) {
            $t->id(); $t->string('comet_id'); $t->unsignedBigInteger('energy_action_id');
        });
        Schema::create('energy_actions', function (Blueprint $t) {
            $t->id(); $t->string('english_name'); $t->unsignedBigInteger('action_category_id')->nullable();
        });
        Schema::create('action_categories', function (Blueprint $t) {
            $t->id();
        });

        DB::table('all_incidents')->insert(['id' => 1, 'incident_id' => 1, 'comet_id' => 'T-1', 'is_archived' => 0]);
        DB::table('all_incident_statuses')->insert([
            ['id' => 1, 'incident_id' => 1, 'status' => 'Repaired'],
            ['id' => 34, 'incident_id' => 1, 'status' => 'Replaced'],
        ]);
        DB::table('energy_actions')->insert([['id' => 1, 'english_name' => 'Replace inverter'], ['id' => 2, 'english_name' => 'Repair cable']]);
        DB::table('energy_issues')->insert([['comet_id' => 'A1', 'energy_action_id' => 1], ['comet_id' => 'A2', 'energy_action_id' => 2]]);
        DB::table('all_maintenance_ticket_actions')->insert([['action_id' => 'A1'], ['action_id' => 'A2']]);
        DB::table('all_incident_occurred_statuses')->insert(['id' => 506, 'all_incident_id' => 1, 'all_incident_status_id' => 1]);

        $sync = function () {
            $controller = new AllIncidentController();
            $method = new \ReflectionMethod($controller, 'handleIncidentStatuses');
            $method->setAccessible(true);
            EnergyActivityContext::run('automatic', function () use ($controller, $method) {
                // Replace, then repair: the last action wins.
                $method->invoke($controller, ['ticket_comet_id' => 'T-1', 'resolution' => ['A1', 'A2']]);
            });
        };

        // Already "Repaired": nothing is saved or logged (it used to flip 1 -> 34 -> 1).
        $sync();
        $this->assertSame(0, EmployeeActivity::count());
        $this->assertSame(1, (int) AllIncidentOccurredStatus::find(506)->all_incident_status_id);

        // A real change is saved once and logged as System.
        DB::table('all_incident_occurred_statuses')->where('id', 506)->update(['all_incident_status_id' => 34]);
        $sync();
        $this->assertSame(1, (int) AllIncidentOccurredStatus::find(506)->all_incident_status_id);
        $activity = EmployeeActivity::sole();
        $this->assertSame('system', $activity->source);
        $this->assertNull($activity->user_id);
    }
}
