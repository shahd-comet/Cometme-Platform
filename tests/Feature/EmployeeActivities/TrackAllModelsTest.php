<?php

namespace Tests\Feature\EmployeeActivities;

use App\Models\AllEnergyIncidentPhoto;
use App\Models\Community;
use App\Models\CommunityDonor;
use App\Models\DisplacedHousehold;
use App\Models\Donor;
use App\Models\EmployeeActivity;
use App\Models\Household;
use App\Models\UserCode;
use App\Services\RelatedChangeTracker;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Every record on the platform is logged, not only the sections with their own trait.
 */
class TrackAllModelsTest extends TestCase
{
    use BuildsActivitySchema;

    protected function setUp(): void
    {
        parent::setUp();
        config(['employee_activities.track_all_models' => true]);
        $this->buildActivitySchema();

        Schema::create('displaced_households', function (Blueprint $table) {
            $table->id();
            $table->string('household_name')->nullable();
            $table->unsignedBigInteger('household_id')->nullable();
            $table->unsignedBigInteger('displaced_household_status_id')->nullable();
            $table->string('notes')->nullable();
            $table->boolean('is_archived')->default(0);
            $table->timestamps();
        });
        Schema::create('communities', function (Blueprint $table) {
            $table->id();
            $table->string('english_name')->nullable();
            $table->timestamps();
        });
        Schema::create('donors', function (Blueprint $table) {
            $table->id();
            $table->string('donor_name');
            $table->timestamps();
        });
        Schema::create('community_donors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('community_id');
            $table->unsignedBigInteger('donor_id');
            $table->boolean('is_archived')->default(0);
            $table->timestamps();
        });
        Schema::create('user_codes', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->string('code');
            $table->timestamps();
        });
        Schema::create('all_energy_incident_photos', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->nullable();
            $table->unsignedBigInteger('all_energy_incident_id')->nullable();
            $table->timestamps();
        });
    }

    private function displaced(array $attributes = []): DisplacedHousehold
    {
        $record = new DisplacedHousehold();
        $record->forceFill(array_merge(['household_name' => 'Mohammad Ali', 'notes' => null], $attributes))->save();

        return $record;
    }

    /** Pretend the following code runs in a browser request by a 2FA-verified employee. */
    private function asWebEmployee($user): void
    {
        $property = new \ReflectionProperty($this->app, 'isRunningInConsole');
        $property->setAccessible(true);
        $property->setValue($this->app, false);

        $request = Request::create('/displaced-household/1', 'PUT');
        $request->setLaravelSession($this->app['session']->driver());
        $request->session()->put('user_2fa', (string) $user->id);
        $this->app->instance('request', $request);
        Auth::guard('user')->setUser($user);
    }

    public function test_displaced_household_is_logged_in_its_own_section(): void
    {
        $record = $this->displaced();
        $record->forceFill(['notes' => 'Moved to new community'])->save();
        $record->forceFill(['is_archived' => 1])->save();
        $record->delete();

        $activities = EmployeeActivity::orderBy('id')->get();
        $this->assertSame(['create', 'update', 'archive', 'delete'], $activities->pluck('action')->all());
        $this->assertSame(['displaced'], $activities->pluck('section')->unique()->values()->all());
        $this->assertSame('Mohammad Ali', $activities[0]->subject_name);
        $this->assertSame(['notes' => null], $activities[1]->old_values);
        $this->assertSame(['notes' => 'Moved to new community'], $activities[1]->new_values);
    }

    public function test_unchanged_save_is_not_logged(): void
    {
        $record = $this->displaced(['notes' => 'x']);
        $record->forceFill(['notes' => 'x ', 'household_name' => 'Mohammad Ali'])->save();

        $this->assertSame(1, EmployeeActivity::count());
    }

    public function test_employee_and_source_are_recorded_for_web_saves(): void
    {
        $employee = $this->makeUser(2, 'Sara');
        EmployeeActivity::query()->getConnection()->table('employee_activities')->delete();
        $this->asWebEmployee($employee);

        $this->displaced();

        $activity = EmployeeActivity::sole();
        $this->assertSame($employee->id, (int) $activity->user_id);
        $this->assertSame('Sara', $activity->employee_name);
        $this->assertSame('web', $activity->source);
    }

    public function test_child_records_are_named_after_their_parent(): void
    {
        $photo = new AllEnergyIncidentPhoto();
        $photo->forceFill(['slug' => 'photo.jpg', 'all_energy_incident_id' => 12])->save();

        $activity = EmployeeActivity::sole();
        $this->assertSame('incidents', $activity->section);
        $this->assertSame('Energy incident #12', $activity->subject_name);
    }

    public function test_internal_tables_and_own_trait_models_are_not_double_logged(): void
    {
        UserCode::create(['user_id' => 1, 'code' => '123456']);
        $this->assertSame(0, EmployeeActivity::count());

        $household = new Household();
        $household->forceFill(['english_name' => 'Ali'])->save();
        $this->assertSame(1, EmployeeActivity::count(), 'Households keep their own logging, once.');
    }

    public function test_passwords_are_never_logged(): void
    {
        $this->makeUser(1, 'Admin');

        $activity = EmployeeActivity::where('section', 'users')->sole();
        $this->assertSame('Admin', $activity->new_values['name']);
        $this->assertArrayNotHasKey('password', $activity->new_values);
    }

    public function test_a_logging_failure_never_blocks_the_save(): void
    {
        Log::spy();
        Schema::drop('employee_activities');

        $record = $this->displaced();

        $this->assertTrue($record->exists);
        $this->assertSame(1, DisplacedHousehold::count());
        Log::shouldHaveReceived('error')->once();
    }

    public function test_replaced_links_are_one_change_on_the_parent(): void
    {
        $community = new Community();
        $community->forceFill(['english_name' => 'Al-Jib'])->save();
        $germany = Donor::create(['donor_name' => 'Germany']);
        $uk = Donor::create(['donor_name' => 'UK']);
        CommunityDonor::create(['community_id' => $community->id, 'donor_id' => $germany->id]);
        EmployeeActivity::query()->delete();

        $replace = function (array $donorIds) use ($community) {
            $tracker = RelatedChangeTracker::start($community, 'Donors', function () use ($community) {
                return RelatedChangeTracker::names('community_donors', 'community_id', $community->id, 'donor_id', 'donors', 'donor_name');
            }, [CommunityDonor::class]);
            CommunityDonor::where('community_id', $community->id)->delete();
            foreach ($donorIds as $id) {
                CommunityDonor::create(['community_id' => $community->id, 'donor_id' => $id]);
            }
            $tracker->finish();
        };

        // Same donors saved again: nothing logged, no "added community donor" noise.
        $replace([$germany->id]);
        $this->assertSame(0, EmployeeActivity::count());

        // Donor added: one readable change on the community.
        $replace([$germany->id, $uk->id]);
        $activity = EmployeeActivity::sole();
        $this->assertSame('update', $activity->action);
        $this->assertSame(Community::class, $activity->subject_type);
        $this->assertSame('Al-Jib', $activity->subject_name);
        $this->assertSame(['Donors' => 'Germany'], $activity->old_values);
        $this->assertSame(['Donors' => 'Germany, UK'], $activity->new_values);

        // Logging of donor links resumes afterwards.
        CommunityDonor::create(['community_id' => $community->id, 'donor_id' => $uk->id]);
        $this->assertSame(2, EmployeeActivity::count());
    }
}
