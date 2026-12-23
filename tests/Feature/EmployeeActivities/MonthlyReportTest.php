<?php

namespace Tests\Feature\EmployeeActivities;

use App\Exports\EmployeeActivities\MonthlySummaryReport;
use App\Exports\EmployeeActivities\TeamMonthlyReport;
use App\Mail\MonthlyActivityReportFailed;
use App\Models\EmployeeActivity;
use App\Support\Dropbox;
use App\Support\EmployeeTeams;
use App\Support\MonthlyActivityReport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
{
    use BuildsActivitySchema;

    private const MONTH = '2026-11';

    private array $people = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['employee_activities.track_all_models' => false]);
        $this->travelTo(\Carbon\Carbon::parse('2026-12-23 10:00:00', 'Asia/Hebron'));
        $this->buildActivitySchema();
        (require base_path('database/migrations/2026_12_13_000000_create_employee_activities_archive_table.php'))->up();

        Schema::create('user_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        DB::table('user_types')->insert([
            ['id' => 2, 'name' => 'Admin'],
            ['id' => 11, 'name' => 'Water Project Manager'],
            ['id' => 13, 'name' => 'Energy Installations Manager'],
            ['id' => 14, 'name' => 'Water Installations Manager'],
        ]);

        $this->people = [
            'amer' => $this->makeUser(11, 'Amer'),
            'moatasem' => $this->makeUser(14, 'Moatasem'),
            'ali' => $this->makeUser(13, 'Ali'),
            'admin' => $this->makeUser(2, 'Admin'),
        ];

        config([
            'employee_activities.dropbox' => ['app_key' => 'key', 'app_secret' => 'secret', 'refresh_token' => 'refresh'],
            'employee_activities.monthly_report.notify' => ['software@example.test', 'leqa@example.test'],
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/employee-activity-reports/' . self::MONTH));
        parent::tearDown();
    }

    private function activity(?string $who, string $action, string $section, string $at, array $extra = []): int
    {
        $user = $who ? $this->people[$who] : null;

        return EmployeeActivity::create(array_merge([
            'user_id' => $user ? $user->id : null,
            'employee_name' => $user ? $user->name : null,
            'action' => $action,
            'section' => $section,
            'subject_type' => 'App\Models\Household',
            'subject_id' => '1',
            'subject_name' => 'Muhammad Najada',
            'source' => $user ? 'web' : 'system',
            'created_at' => $at,
        ], $extra))->id;
    }

    /** October (to archive), November (the report), December (this month). */
    private function seedMonths(): array
    {
        return [
            'october' => $this->activity('amer', 'update', 'water', '2026-10-15 09:00:00'),
            'amer_add' => $this->activity('amer', 'create', 'households', '2026-11-10 09:00:00'),
            'amer_update' => $this->activity('amer', 'update', 'water', '2026-11-10 10:00:00', [
                'old_values' => ['number_of_cisterns' => '1'], 'new_values' => ['number_of_cisterns' => '2'],
            ]),
            'amer_login' => $this->activity('amer', 'login', 'authentication', '2026-11-11 08:00:00'),
            'moatasem' => $this->activity('moatasem', 'update', 'water', '2026-11-12 11:00:00'),
            'admin' => $this->activity('admin', 'delete', 'households', '2026-11-20 12:00:00'),
            'system' => $this->activity(null, 'update', 'energy', '2026-11-20 12:00:00'),
            'december' => $this->activity('amer', 'update', 'water', '2026-12-05 09:00:00'),
        ];
    }

    /** A Dropbox that keeps what it receives and answers like the real one. */
    private function fakeDropbox(bool $corrupt = false): \ArrayObject
    {
        $uploads = new \ArrayObject();
        Http::fake(function ($request) use ($uploads, $corrupt) {
            if (str_contains($request->url(), 'oauth2/token')) {
                return Http::response(['access_token' => 'short-lived', 'expires_in' => 14400]);
            }
            $arg = $request->header('Dropbox-API-Arg')[0];
            $this->assertTrue(mb_check_encoding($arg, 'ASCII'), 'Dropbox headers must be ASCII.');
            $uploads[json_decode($arg, true)['path']] = $request->body();
            $body = $corrupt ? substr($request->body(), 1) : $request->body();

            return Http::response(['size' => strlen($body), 'content_hash' => Dropbox::contentHash($body)]);
        });

        return $uploads;
    }

    // --- Teams ----------------------------------------------------------------------

    public function test_teams_follow_the_job_title_name(): void
    {
        $this->assertSame('Water', EmployeeTeams::teamOf('Water Project Manager'));
        $this->assertSame('Water', EmployeeTeams::teamOf('  water installation   TECHNICIAN '));
        $this->assertSame('Internet & Cameras', EmployeeTeams::teamOf('Internet Technician'));
        $this->assertSame('Agriculture', EmployeeTeams::teamOf('Agriculture Manager'));
        $this->assertSame('IT', EmployeeTeams::teamOf('Software Engineer'));
        $this->assertSame('Other employees', EmployeeTeams::teamOf('Community Outreach Coordinator'));
        $this->assertSame('Other employees', EmployeeTeams::teamOf('Super Admin'));
        $this->assertSame('Other employees', EmployeeTeams::teamOf(null));
        $this->assertSame(
            ['Energy', 'Internet & Cameras', 'Water', 'Agriculture', 'IT', 'Other employees'],
            EmployeeTeams::names()
        );
    }

    public function test_job_title_ids_do_not_matter(): void
    {
        // On the server the ids differ from other copies of the database: only the name counts.
        DB::table('user_types')->insert(['id' => 30, 'name' => 'Agriculture Manager']);
        $ibraheem = $this->makeUser(30, 'Ibraheem');

        $this->assertSame('Agriculture', EmployeeTeams::forUsers([$ibraheem->id])[$ibraheem->id]['team']);
        $this->assertSame('Water', EmployeeTeams::forUsers([$this->people['amer']->id])[$this->people['amer']->id]['team']);
    }

    public function test_named_people_come_before_their_job_title(): void
    {
        config(['employee_activities.monthly_report.people' => [
            'IT' => ['shahd fakhouri'],
            'Water' => [$this->people['admin']->id],
        ]]);
        DB::table('user_types')->insert(['id' => 1, 'name' => 'Super Admin']);
        $shahd = $this->makeUser(1, 'Shahd Fakhouri');

        $teams = EmployeeTeams::forUsers([$shahd->id, $this->people['admin']->id, $this->people['ali']->id]);

        $this->assertSame('IT', $teams[$shahd->id]['team']);
        $this->assertSame('Super Admin', $teams[$shahd->id]['job']);
        $this->assertSame('Water', $teams[$this->people['admin']->id]['team'], 'By user id.');
        $this->assertSame('Energy', $teams[$this->people['ali']->id]['team']);
    }

    public function test_the_month_is_grouped_by_team_with_employees_only(): void
    {
        $this->seedMonths();

        $teams = (new MonthlyActivityReport(self::MONTH))->teams();

        $this->assertSame(EmployeeTeams::names(), array_keys($teams));
        $this->assertSame(['Amer', 'Moatasem'], array_column($teams['Water'], 'name'));
        $this->assertSame('Water Project Manager', $teams['Water'][0]['job']);
        $this->assertCount(2, $teams['Water'][0]['changes'], 'Only November, without the sign-in.');
        $this->assertCount(1, $teams['Water'][0]['logins']);
        $this->assertSame([], $teams['Energy'], 'Ali did nothing in November.');
        $this->assertSame(['Admin'], array_column($teams['Other employees'], 'name'));
        // System activities (no employee) are not anyone's work.
        $all = array_merge(...array_values($teams));
        $this->assertCount(3, $all);
    }

    public function test_team_file_has_a_summary_and_a_sheet_per_employee(): void
    {
        $this->seedMonths();
        $teams = (new MonthlyActivityReport(self::MONTH))->teams();

        $sheets = (new TeamMonthlyReport('Water', 'November 2026', '2026-12-01 06:00', $teams['Water']))->sheets();

        $this->assertSame(['Team summary', 'Amer', 'Moatasem'], array_map(function ($sheet) {
            return $sheet->title();
        }, $sheets));

        $summary = $sheets[0]->array();
        $this->assertSame('Water team — November 2026', $summary[0][0]);
        $amer = collect($summary)->firstWhere(0, 'Amer');
        // Days active, sign-ins, changes, added, updated…
        $this->assertSame(['Amer', 'Water Project Manager', 2, 1, 2, 1, 1], array_slice($amer, 0, 7));
        $this->assertSame('Total', end($summary)[0]);

        $amerSheet = $sheets[1]->array();
        $flat = collect($amerSheet)->flatten()->all();
        $this->assertContains('Every change', $flat);
        $this->assertContains("Cisterns: 1 → 2", $flat);
    }

    public function test_sheet_names_are_valid_and_never_repeat(): void
    {
        $taken = ['team summary' => true];
        $this->assertSame('Ahmad', TeamMonthlyReport::sheetTitle('Ahmad', $taken));
        $this->assertSame('Ahmad (2)', TeamMonthlyReport::sheetTitle('Ahmad', $taken));
        $this->assertSame('Team summary (2)', TeamMonthlyReport::sheetTitle('Team summary', $taken));
        $this->assertSame('a b c', TeamMonthlyReport::sheetTitle('a/b:c', $taken));
        $long = TeamMonthlyReport::sheetTitle(str_repeat('x', 40), $taken);
        $this->assertSame(31, mb_strlen($long));
    }

    public function test_summary_file_compares_teams(): void
    {
        $this->seedMonths();
        $teams = (new MonthlyActivityReport(self::MONTH))->teams();

        [$teamsSheet, $employeesSheet] = (new MonthlySummaryReport('November 2026', '2026-12-01 06:00', $teams))->sheets();

        $water = collect($teamsSheet->array())->firstWhere(0, 'Water');
        // Employees with activity, sign-ins, changes
        $this->assertSame(['Water', 2, 1, 3], array_slice($water, 0, 4));
        $this->assertSame(['Other employees', 1, 0, 1], array_slice(collect($teamsSheet->array())->firstWhere(0, 'Other employees'), 0, 4));
        $this->assertCount(4, $employeesSheet->array(), 'A heading and three employees.');
    }

    // --- The monthly run ---------------------------------------------------------------

    public function test_files_only_writes_every_file_and_archives_nothing(): void
    {
        $this->seedMonths();
        Http::fake();

        $this->artisan('employee-activities:monthly-report', ['--month' => self::MONTH, '--no-upload' => true])
            ->assertSuccessful();

        $files = File::files(storage_path('app/employee-activity-reports/' . self::MONTH));
        $names = array_map(function ($file) {
            return $file->getFilename();
        }, $files);
        sort($names);
        $this->assertSame([
            'Agriculture - November 2026.xlsx',
            'All teams summary - November 2026.xlsx',
            'Energy - November 2026.xlsx',
            'IT - November 2026.xlsx',
            'Internet & Cameras - November 2026.xlsx',
            'Other employees - November 2026.xlsx',
            'Water - November 2026.xlsx',
        ], $names);

        $book = IOFactory::load(storage_path('app/employee-activity-reports/' . self::MONTH . '/Water - November 2026.xlsx'));
        $this->assertSame(['Team summary', 'Amer', 'Moatasem'], $book->getSheetNames());

        Http::assertNothingSent();
        $this->assertSame(0, DB::table('employee_activities_archive')->count());
    }

    public function test_uploads_to_dropbox_then_archives_before_the_month(): void
    {
        $ids = $this->seedMonths();
        $uploads = $this->fakeDropbox();
        Mail::fake();

        $this->artisan('employee-activities:monthly-report', ['--month' => self::MONTH])->assertSuccessful();

        $this->assertCount(7, $uploads);
        $this->assertArrayHasKey('/Employee Activity Reports/2026-11/Water - November 2026.xlsx', $uploads->getArrayCopy());
        $this->assertSame(
            File::get(storage_path('app/employee-activity-reports/2026-11/Water - November 2026.xlsx')),
            $uploads['/Employee Activity Reports/2026-11/Water - November 2026.xlsx']
        );

        // October goes to the archive; November (the report) and December stay on the page.
        $this->assertSame([$ids['october']], DB::table('employee_activities_archive')->pluck('id')->all());
        $this->assertContains($ids['amer_add'], DB::table('employee_activities')->pluck('id')->all());
        $this->assertContains($ids['december'], DB::table('employee_activities')->pluck('id')->all());
        Mail::assertNothingSent();
    }

    public function test_a_wrong_upload_archives_nothing_and_emails(): void
    {
        $this->seedMonths();
        $this->fakeDropbox(true);
        Mail::fake();

        $this->artisan('employee-activities:monthly-report', ['--month' => self::MONTH])->assertFailed();

        $this->assertSame(0, DB::table('employee_activities_archive')->count());
        Mail::assertSent(MonthlyActivityReportFailed::class, function ($mail) {
            return $mail->hasTo('software@example.test') && $mail->hasTo('leqa@example.test')
                && $mail->month === self::MONTH
                && str_contains($mail->reason, 'does not hold the same file');
        });
    }

    public function test_dropbox_not_set_up_fails_with_an_email(): void
    {
        $this->seedMonths();
        config(['employee_activities.dropbox.refresh_token' => null]);
        Http::fake();
        Mail::fake();

        $this->artisan('employee-activities:monthly-report', ['--month' => self::MONTH])->assertFailed();

        Http::assertNothingSent();
        $this->assertSame(0, DB::table('employee_activities_archive')->count());
        Mail::assertSent(MonthlyActivityReportFailed::class, function ($mail) {
            return str_contains($mail->reason, 'DROPBOX_REFRESH_TOKEN');
        });
    }

    public function test_the_failure_email_reads_well(): void
    {
        $text = (new MonthlyActivityReportFailed('2026-11', 'Dropbox refused A & B.xlsx', ['Water - November 2026.xlsx']))->render();

        $this->assertStringContainsString('Dropbox refused A & B.xlsx', $text);
        $this->assertStringContainsString('- Water - November 2026.xlsx', $text);
        $this->assertStringContainsString('php artisan employee-activities:monthly-report --month=2026-11', $text);
    }

    public function test_by_default_it_reports_last_month(): void
    {
        $this->assertSame('2026-11', MonthlyActivityReport::lastMonth());
    }

    public function test_a_month_not_over_yet_is_not_uploaded(): void
    {
        Http::fake();

        $this->artisan('employee-activities:monthly-report', ['--month' => '2026-12'])->assertFailed();
        $this->artisan('employee-activities:monthly-report', ['--month' => 'November'])->assertFailed();

        Http::assertNothingSent();
        File::deleteDirectory(storage_path('app/employee-activity-reports/2026-12'));
    }

    public function test_content_hash_uses_4_mb_blocks(): void
    {
        $data = str_repeat('a', 4 * 1024 * 1024) . 'b';
        $expected = hash('sha256', hash('sha256', str_repeat('a', 4 * 1024 * 1024), true) . hash('sha256', 'b', true));

        $this->assertSame($expected, Dropbox::contentHash($data));
    }

    public function test_the_page_points_to_the_archive_after_the_monthly_run(): void
    {
        $this->seedMonths();
        $this->fakeDropbox();
        Mail::fake();
        $this->artisan('employee-activities:monthly-report', ['--month' => self::MONTH])->assertSuccessful();
        $admin = $this->people['admin'];

        // October is archived: asking for it shows the notice; November alone does not.
        $this->actingAs($admin, 'user')->withSession(['user_2fa' => $admin->id])
            ->get('/employee-activities?from=2026-10-01&to=2026-10-31')
            ->assertSeeText('Some activities from these dates are kept in the archive.');
        $this->actingAs($admin, 'user')->withSession(['user_2fa' => $admin->id])
            ->get('/employee-activities?from=2026-11-01&to=2026-11-30')
            ->assertDontSeeText('kept in the archive');
    }
}
