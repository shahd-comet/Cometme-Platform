<?php

namespace Tests\Feature\EmployeeActivities;

use App\Models\EmployeeActivity;
use App\Models\Household;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use BuildsActivitySchema;

    protected function setUp(): void
    {
        parent::setUp();
        // These tests seed activities by hand; don't also log the test users being created.
        config(['employee_activities.track_all_models' => false]);
        $this->buildActivitySchema();
    }

    private function asVerified(User $user): self
    {
        return $this->actingAs($user, 'user')->withSession(['user_2fa' => $user->id]);
    }

    private function seedActivity(string $source, ?int $userId = null, array $extra = []): EmployeeActivity
    {
        return EmployeeActivity::create(array_merge([
            'user_id' => $userId,
            'employee_name' => $userId ? 'Ahmad' : null,
            'action' => 'update',
            'section' => 'households',
            'description' => 'Household updated.',
            'source' => $source,
            'created_at' => now(),
        ], $extra));
    }

    private function countItems(int $expected): \Closure
    {
        return function ($items) use ($expected) {
            return count($items) === $expected;
        };
    }

    // --- Access control ---------------------------------------------------

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/employee-activities')->assertRedirect();
        $this->assertGuest('user');
    }

    public function test_user_without_2fa_is_sent_to_2fa(): void
    {
        $admin = $this->makeUser(1);

        $this->actingAs($admin, 'user')
            ->get('/employee-activities')
            ->assertRedirect(route('2fa.index'));
    }

    public function test_other_user_types_are_forbidden(): void
    {
        foreach ([3, 4, 6] as $type) {
            $this->asVerified($this->makeUser($type, 'Staff'))
                ->get('/employee-activities')
                ->assertForbidden();
        }
    }

    public function test_load_more_is_also_protected(): void
    {
        $this->asVerified($this->makeUser(3, 'Staff'))
            ->get('/employee-activities?page=2', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertForbidden();
    }

    public function test_super_admin_and_admin_can_open_the_page(): void
    {
        $this->asVerified($this->makeUser(1, 'Super'))->get('/employee-activities')->assertOk();
        $this->asVerified($this->makeUser(2, 'Admin'))->get('/employee-activities')->assertOk();
    }

    // --- System activities ------------------------------------------------

    public function test_system_activities_are_hidden_by_default(): void
    {
        $admin = $this->makeUser(1);
        $this->seedActivity('web', $admin->id);
        $this->seedActivity('import', $admin->id);
        $this->seedActivity('system');
        $this->seedActivity('automatic');
        $this->seedActivity('console');

        $this->asVerified($admin)->get('/employee-activities')
            ->assertOk()
            ->assertViewHas('items', $this->countItems(2))
            ->assertSee('Show system activities');
    }

    public function test_system_activities_show_when_asked_for(): void
    {
        $admin = $this->makeUser(1);
        $this->seedActivity('web', $admin->id);
        $this->seedActivity('system');
        $this->seedActivity('automatic');
        $this->seedActivity('console');

        $this->asVerified($admin)->get('/employee-activities?show_system=1')
            ->assertViewHas('items', $this->countItems(4));

        // The System source filter covers all three stored system values.
        $this->asVerified($admin)->get('/employee-activities?source=system')
            ->assertViewHas('items', $this->countItems(3));

        // Choosing "System / unknown" as employee shows them too.
        $this->asVerified($admin)->get('/employee-activities?employee=system')
            ->assertViewHas('items', $this->countItems(3));
    }

    // --- Readable timeline ------------------------------------------------

    public function test_activity_is_shown_as_a_readable_sentence_with_names(): void
    {
        Schema::create('household_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('status');
        });
        DB::table('household_statuses')->insert([['id' => 1, 'status' => 'Initial'], ['id' => 4, 'status' => 'Approved']]);

        $admin = $this->makeUser(1);
        $this->seedActivity('web', $admin->id, [
            'subject_type' => Household::class,
            'subject_id' => '15',
            'subject_name' => 'Mohammad Ali',
            'old_values' => ['household_status_id' => 1],
            'new_values' => ['household_status_id' => 4],
        ]);

        $this->asVerified($admin)->get('/employee-activities')
            ->assertOk()
            ->assertSeeInOrder(['Ahmad', 'updated', 'household', 'Mohammad Ali', 'Household status:', 'Initial', 'Approved'])
            ->assertSee(route('household.edit', 15), false)
            ->assertDontSee('household_status_id');
    }

    public function test_shows_current_employee_name_and_short_record_name(): void
    {
        $admin = $this->makeUser(1, 'Shahd');
        // Older activities stored the e-mail and a "Type — Name" record name.
        $this->seedActivity('web', $admin->id, [
            'employee_name' => 'shahd1@example.test',
            'section' => 'water',
            'subject_type' => \App\Models\AllWaterHolder::class,
            'subject_id' => '295',
            'subject_name' => 'Water beneficiary — Ahmad Mhareeq',
            'old_values' => ['is_h2o' => 1, 'is_network' => 0],
            'new_values' => ['is_h2o' => true, 'is_network' => 1],
        ]);

        $this->asVerified($admin)->get('/employee-activities')
            ->assertSeeInOrder(['Shahd', 'updated', 'water beneficiary', 'Ahmad Mhareeq', 'Water network:', 'No', 'Yes'])
            ->assertDontSee('shahd1@example.test')
            ->assertDontSee('Water beneficiary — Ahmad')
            ->assertDontSee('H2O:'); // 1 → true is not a real change
    }

    public function test_deleted_records_have_no_link(): void
    {
        $admin = $this->makeUser(1);
        $this->seedActivity('web', $admin->id, [
            'action' => 'delete',
            'subject_type' => Household::class,
            'subject_id' => '15',
            'subject_name' => 'Mohammad Ali',
            'old_values' => ['english_name' => 'Mohammad Ali'],
        ]);

        $this->asVerified($admin)->get('/employee-activities')
            ->assertSee('deleted')
            ->assertDontSee(route('household.edit', 15), false);
    }

    public function test_source_badge_only_when_not_web(): void
    {
        $admin = $this->makeUser(1);
        $this->seedActivity('web', $admin->id);
        $this->seedActivity('api', null);

        $this->asVerified($admin)->get('/employee-activities')
            ->assertViewHas('items', function ($items) {
                $sources = array_column($items, 'source');
                sort($sources);
                return $sources === [null, 'API'];
            });
    }

    public function test_sign_ins_are_on_their_own_tab(): void
    {
        $admin = $this->makeUser(1);
        $this->seedActivity('web', $admin->id);
        $this->seedActivity('web', $admin->id, ['action' => 'login', 'section' => 'authentication']);
        $this->seedActivity('web', $admin->id, ['action' => 'logout', 'section' => 'authentication']);

        $this->asVerified($admin)->get('/employee-activities')
            ->assertViewHas('items', $this->countItems(1));

        $this->asVerified($admin)->get('/employee-activities?tab=logins')
            ->assertViewHas('items', $this->countItems(2))
            ->assertSee('signed in');
    }

    public function test_today_cards_count_and_filter(): void
    {
        $admin = $this->makeUser(1);
        $sara = $this->makeUser(2, 'Sara');
        $this->seedActivity('web', $admin->id);
        $this->seedActivity('web', $sara->id, ['employee_name' => 'Sara', 'action' => 'archive']);
        $this->seedActivity('web', $sara->id, ['employee_name' => 'Sara', 'action' => 'delete']);
        $this->seedActivity('web', $sara->id, ['employee_name' => 'Sara', 'action' => 'login', 'section' => 'authentication']);
        $this->seedActivity('system', null, ['action' => 'delete']); // not counted
        $this->seedActivity('web', $admin->id, ['created_at' => now()->subDays(3)]); // not today

        $this->asVerified($admin)->get('/employee-activities')
            ->assertViewHas('cards', function ($cards) {
                return $cards['active'] === 2 && $cards['changes'] === 3 && $cards['removals'] === 2;
            });

        $this->asVerified($admin)->get('/employee-activities?action=archive_delete')
            ->assertViewHas('items', $this->countItems(2));
    }

    public function test_one_list_with_load_more(): void
    {
        $admin = $this->makeUser(1);
        for ($i = 0; $i < 30; $i++) {
            $this->seedActivity('web', $admin->id, ['created_at' => now()->subMinutes($i)]);
        }

        $this->asVerified($admin)->get('/employee-activities')
            ->assertViewHas('items', $this->countItems(25))
            ->assertViewHas('nextPageUrl', function ($url) {
                return str_contains((string) $url, 'page=2');
            })
            ->assertSee('Load more');

        $this->asVerified($admin)
            ->get('/employee-activities?page=2', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJson(['next' => null])
            ->assertJsonStructure(['html', 'next']);
    }

    public function test_default_range_is_the_last_7_days(): void
    {
        $admin = $this->makeUser(1);

        $this->asVerified($admin)->get('/employee-activities')
            ->assertViewHas('filters', function ($filters) {
                $today = now('Asia/Hebron');
                return $filters['to'] === $today->toDateString()
                    && $filters['from'] === $today->copy()->subDays(6)->toDateString();
            });
    }

    // --- Search -------------------------------------------------------------

    public function test_search_matches_record_name_description_and_number(): void
    {
        $admin = $this->makeUser(1);
        $this->seedActivity('web', $admin->id, ['subject_name' => 'Abu Khaled family', 'subject_id' => '501']);
        $this->seedActivity('web', $admin->id, ['subject_name' => 'Other', 'description' => 'Moved to Khalet Taha.']);
        $this->seedActivity('web', $admin->id, ['subject_name' => 'Unrelated', 'subject_id' => '7']);

        $this->asVerified($admin)->get('/employee-activities?q=khal')
            ->assertViewHas('items', $this->countItems(2))
            ->assertSee('Showing results for');

        $this->asVerified($admin)->get('/employee-activities?q=501')
            ->assertViewHas('items', $this->countItems(1));

        $this->asVerified($admin)->get('/employee-activities?q=nothing-like-this')
            ->assertViewHas('items', $this->countItems(0));
    }

    public function test_search_matches_the_employees_current_name(): void
    {
        $admin = $this->makeUser(1, 'Admin');
        $sara = $this->makeUser(2, 'Sara');
        // Stored under an old name: the current one is still found.
        $this->seedActivity('web', $sara->id, ['employee_name' => 'Old name']);
        $this->seedActivity('web', $admin->id);

        $this->asVerified($admin)->get('/employee-activities?q=sara')
            ->assertViewHas('items', $this->countItems(1));
    }

    public function test_search_treats_wildcards_as_text(): void
    {
        $admin = $this->makeUser(1);
        $this->seedActivity('web', $admin->id, ['subject_name' => 'Anything']);

        $this->asVerified($admin)->get('/employee-activities?q=' . urlencode('%'))
            ->assertViewHas('items', $this->countItems(0));
    }

    public function test_export_has_its_own_form(): void
    {
        $admin = $this->makeUser(1);

        $this->asVerified($admin)->get('/employee-activities')
            ->assertSee('id="act-export-form"', false)
            ->assertDontSee('formaction=', false);
    }
}
