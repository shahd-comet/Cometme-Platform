<?php

namespace Tests\Feature\EmployeeActivities;

use App\Jobs\WriteEmployeeActivity;
use App\Models\EmployeeActivity;
use App\Models\Household;
use App\Models\User;
use App\Support\ActivityBatch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Tests\TestCase;

/**
 * Phase 2: queued writing, cached cards, details loaded on demand,
 * imports grouped into one line, and archiving old activities.
 */
class PerformanceTest extends TestCase
{
    use BuildsActivitySchema;

    private const ARCHIVE_MIGRATION = 'database/migrations/2026_12_13_000000_create_employee_activities_archive_table.php';

    protected function setUp(): void
    {
        parent::setUp();
        config(['employee_activities.track_all_models' => false]);
        ActivityBatch::discard();
        $this->buildActivitySchema();
    }

    protected function tearDown(): void
    {
        ActivityBatch::discard();
        parent::tearDown();
    }

    private function asVerified(User $user): self
    {
        return $this->actingAs($user, 'user')->withSession(['user_2fa' => $user->id]);
    }

    private function household(string $name): Household
    {
        $household = new Household();
        $household->forceFill(['english_name' => $name])->save();

        return $household;
    }

    private function seedActivity(array $extra = []): EmployeeActivity
    {
        return EmployeeActivity::create(array_merge([
            'user_id' => null,
            'employee_name' => 'Ahmad',
            'action' => 'update',
            'section' => 'households',
            'description' => 'Household updated.',
            'subject_type' => Household::class,
            'subject_id' => '1',
            'subject_name' => 'Mohammad Ali',
            'old_values' => ['english_name' => 'Old name'],
            'new_values' => ['english_name' => 'New name'],
            'source' => 'web',
            'created_at' => now(),
        ], $extra));
    }

    private function migrateArchive(): object
    {
        $migration = require base_path(self::ARCHIVE_MIGRATION);
        $migration->up();

        return $migration;
    }

    // --- Queued logging ---------------------------------------------------

    public function test_activities_are_written_straight_away_by_default(): void
    {
        Bus::fake();
        $this->household('Mohammad Ali');

        Bus::assertNotDispatched(WriteEmployeeActivity::class);
        $this->assertSame(1, EmployeeActivity::count());
    }

    public function test_with_the_queue_on_activities_are_written_by_a_job(): void
    {
        config(['employee_activities.queue' => true]);
        Bus::fake();

        $this->household('Mohammad Ali');

        $this->assertSame(0, EmployeeActivity::count());
        Bus::assertDispatched(WriteEmployeeActivity::class, function (WriteEmployeeActivity $job) {
            $job->handle();

            return true;
        });

        $activity = EmployeeActivity::sole();
        $this->assertSame('create', $activity->action);
        $this->assertSame('Mohammad Ali', $activity->new_values['english_name']);
        $this->assertNotNull($activity->created_at);
    }

    // --- Imports as one activity ------------------------------------------

    public function test_a_bulk_action_is_logged_as_one_summary(): void
    {
        ActivityBatch::run('households.xlsx', function () {
            $this->household('Mohammad Ali');
            $this->household('Fatima Ahmad');
            $this->household('Omar Saleh')->forceFill(['english_name' => 'Omar Saleh Mousa'])->save();
        });

        $summary = EmployeeActivity::sole();
        $this->assertSame('import', $summary->action);
        $this->assertSame('import', $summary->source);
        $this->assertSame('households', $summary->section);
        $this->assertSame('4 households from households.xlsx', $summary->subject_name);
        $this->assertSame(3, $summary->new_values['Households added']);
        $this->assertSame(1, $summary->new_values['Households updated']);
        $this->assertStringContainsString('Fatima Ahmad', $summary->new_values['Records']);
    }

    public function test_a_bulk_action_with_one_record_keeps_the_normal_line(): void
    {
        ActivityBatch::run('one.xlsx', function () {
            $this->household('Mohammad Ali');
        });

        $this->assertSame('create', EmployeeActivity::sole()->action);
    }

    public function test_a_failed_bulk_action_logs_nothing(): void
    {
        try {
            DB::transaction(function () {
                ActivityBatch::run('broken.xlsx', function () {
                    $this->household('Mohammad Ali');
                    throw new RuntimeException('Row 2 is invalid');
                });
            });
        } catch (RuntimeException $e) {
            // expected
        }

        $this->assertSame(0, EmployeeActivity::count());
        $this->assertFalse(ActivityBatch::active());
    }

    public function test_an_excel_import_is_grouped_automatically(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'act') . '.csv';
        file_put_contents($path, "Mohammad Ali\nFatima Ahmad\nOmar Saleh\n");

        $import = new class implements ToCollection {
            public function collection(Collection $rows)
            {
                foreach ($rows as $row) {
                    $household = new Household();
                    $household->forceFill(['english_name' => $row[0]])->save();
                }
            }
        };
        Excel::import($import, new UploadedFile($path, 'households.csv', 'text/csv', null, true));
        @unlink($path);

        $this->assertSame(3, Household::count());
        $summary = EmployeeActivity::sole();
        $this->assertSame('import', $summary->action);
        $this->assertSame(3, $summary->new_values['Households added']);
    }

    public function test_import_summary_reads_as_a_sentence(): void
    {
        $admin = $this->makeUser(1, 'Shahd');
        $this->seedActivity([
            'user_id' => $admin->id,
            'action' => 'import',
            'subject_id' => null,
            'subject_name' => '180 households from households.xlsx',
            'old_values' => null,
            'new_values' => ['Households added' => 180, 'Records' => 'Mohammad Ali, Fatima Ahmad'],
            'source' => 'import',
        ]);

        $this->asVerified($admin)->get('/employee-activities')
            ->assertOk()
            ->assertSeeText('Imported from a file')
            ->assertSeeTextInOrder(['Shahd', 'imported', '180 households from households.xlsx'])
            ->assertSee('act-import');
    }

    // --- Cached cards -----------------------------------------------------

    public function test_today_cards_are_cached_for_a_minute(): void
    {
        $admin = $this->makeUser(1);
        $this->seedActivity(['user_id' => $admin->id]);

        $this->asVerified($admin)->get('/employee-activities')
            ->assertViewHas('cards', function ($cards) {
                return $cards['changes'] === 1;
            });

        $this->seedActivity(['user_id' => $admin->id]);
        $this->asVerified($admin)->get('/employee-activities')
            ->assertViewHas('cards', function ($cards) {
                return $cards['changes'] === 1;
            });

        Cache::flush();
        $this->asVerified($admin)->get('/employee-activities')
            ->assertViewHas('cards', function ($cards) {
                return $cards['changes'] === 2;
            });
    }

    // --- Details loaded on demand -----------------------------------------

    public function test_details_are_loaded_only_when_opened(): void
    {
        $admin = $this->makeUser(1);
        $activity = $this->seedActivity([
            'action' => 'create',
            'old_values' => null,
            'new_values' => ['english_name' => 'Mohammad Ali', 'phone_number' => '0599111222'],
        ]);
        $url = route('employee-activities.details', ['activity' => $activity->id]);

        $this->asVerified($admin)->get('/employee-activities')
            ->assertOk()
            ->assertSee('data-url="' . $url . '"', false)
            ->assertDontSee('0599111222');

        $this->asVerified($admin)->get($url)
            ->assertOk()
            ->assertSee('0599111222');
    }

    public function test_details_follow_the_same_access_rules(): void
    {
        $activity = $this->seedActivity();
        $url = route('employee-activities.details', ['activity' => $activity->id]);

        $this->get($url)->assertRedirect();
        $this->actingAs($this->makeUser(1), 'user')->get($url)->assertRedirect(route('2fa.index'));
        $this->asVerified($this->makeUser(3, 'Staff'))->get($url)->assertForbidden();
        $this->asVerified($this->makeUser(2, 'Admin'))->get(
            route('employee-activities.details', ['activity' => 999])
        )->assertNotFound();
    }

    // --- Archive ----------------------------------------------------------

    public function test_old_activities_are_moved_to_the_archive_and_back(): void
    {
        $this->migrateArchive();
        $old = $this->seedActivity(['created_at' => now()->subMonths(7)]);
        $recent = $this->seedActivity(['created_at' => now()->subMonths(5)]);
        $before = (array) DB::table('employee_activities')->where('id', $old->id)->first();

        $this->artisan('employee-activities:archive')
            ->expectsOutput('Moved 1 activities older than 6 months to the archive.')
            ->assertSuccessful();

        $this->assertSame([$recent->id], DB::table('employee_activities')->pluck('id')->all());
        $this->assertSame($before, (array) DB::table('employee_activities_archive')->where('id', $old->id)->first());

        // Running again moves nothing more.
        $this->artisan('employee-activities:archive')
            ->expectsOutput('Moved 0 activities older than 6 months to the archive.');

        $this->artisan('employee-activities:archive', ['--restore' => true])
            ->expectsOutput('Moved 1 archived activities back.');
        $this->assertSame(2, DB::table('employee_activities')->count());
        $this->assertSame(0, DB::table('employee_activities_archive')->count());
        $this->assertSame($before, (array) DB::table('employee_activities')->where('id', $old->id)->first());
    }

    public function test_archive_command_needs_the_migration(): void
    {
        $this->artisan('employee-activities:archive')->assertFailed();
    }

    public function test_rolling_back_the_archive_migration_keeps_every_activity(): void
    {
        $migration = $this->migrateArchive();
        $old = $this->seedActivity(['created_at' => now()->subYear()]);
        $this->artisan('employee-activities:archive');
        $this->assertSame(0, DB::table('employee_activities')->count());

        $migration->down();

        $this->assertFalse(Schema::hasTable('employee_activities_archive'));
        $this->assertSame([$old->id], DB::table('employee_activities')->pluck('id')->all());
    }

    public function test_archived_activities_can_still_be_viewed(): void
    {
        $this->migrateArchive();
        $admin = $this->makeUser(1);
        $this->seedActivity(['subject_name' => 'Archived Person', 'created_at' => now()->subMonths(8)]);
        $this->artisan('employee-activities:archive');
        $from = now()->subYear()->toDateString();

        $this->asVerified($admin)->get('/employee-activities?from=' . $from)
            ->assertOk()
            ->assertSeeText('Some activities from these dates are kept in the archive.')
            ->assertDontSeeText('Archived Person');

        $this->asVerified($admin)->get('/employee-activities?archive=1&from=' . $from)
            ->assertOk()
            ->assertSeeText('Archived Person')
            ->assertSeeText('archived');

        // Details of an archived activity load from the archive too.
        $id = DB::table('employee_activities_archive')->value('id');
        $this->asVerified($admin)->get(route('employee-activities.details', ['activity' => $id, 'archive' => 1]))
            ->assertOk()
            ->assertSee('New name');
    }

    public function test_no_archive_notice_for_recent_dates(): void
    {
        $this->migrateArchive();

        $this->asVerified($this->makeUser(1))->get('/employee-activities')
            ->assertOk()
            ->assertDontSeeText('kept in the archive');
    }
}
