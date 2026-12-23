<?php

namespace Tests\Feature\EmployeeActivities;

use App\Exports\EmployeeActivities\EmployeeActivityReport;
use App\Exports\EmployeeActivities\ReportSheet;
use App\Models\EmployeeActivity;
use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use BuildsActivitySchema;

    protected function setUp(): void
    {
        parent::setUp();
        config(['employee_activities.track_all_models' => false]);
        $this->buildActivitySchema();
    }

    private function asVerified(User $user): self
    {
        return $this->actingAs($user, 'user')->withSession(['user_2fa' => $user->id]);
    }

    private function seedActivity(int $userId, string $action, string $section, string $createdAt, array $extra = []): EmployeeActivity
    {
        return EmployeeActivity::create(array_merge([
            'user_id' => $userId,
            'employee_name' => 'Stored name',
            'action' => $action,
            'section' => $section,
            'source' => 'web',
            'created_at' => $createdAt,
        ], $extra));
    }

    private function sheets(EmployeeActivityReport $report): array
    {
        $sheets = [];
        foreach ($report->sheets() as $sheet) {
            $sheets[$sheet->title()] = $sheet->array();
        }

        return $sheets;
    }

    public function test_other_user_types_are_forbidden(): void
    {
        $this->asVerified($this->makeUser(3, 'Staff'))
            ->get('/employee-activities/export?employee=1&from=2026-12-01&to=2026-12-10')
            ->assertForbidden();
    }

    public function test_an_employee_must_be_chosen(): void
    {
        Excel::fake();
        $this->asVerified($this->makeUser(1, 'Admin'))
            ->from('/employee-activities')
            ->get('/employee-activities/export?from=2026-12-01&to=2026-12-10')
            ->assertRedirect('/employee-activities')
            ->assertSessionHasErrorsIn('export', 'employee');
    }

    public function test_period_longer_than_a_year_is_refused(): void
    {
        Excel::fake();
        $this->asVerified($this->makeUser(1, 'Admin'))
            ->get('/employee-activities/export?employee=1&from=2025-01-01&to=2026-12-10')
            ->assertSessionHasErrorsIn('export', 'from');
    }

    public function test_report_holds_only_the_chosen_employee_in_the_period(): void
    {
        Excel::fake();
        $admin = $this->makeUser(1, 'Admin');
        $sara = $this->makeUser(2, 'Sara');

        // Stored in UTC; Palestine is UTC+2 in December.
        $this->seedActivity($sara->id, 'login', 'authentication', '2026-12-03 06:00:00');
        $this->seedActivity($sara->id, 'create', 'households', '2026-12-03 07:15:00', [
            'subject_type' => 'App\\Models\\Household', 'subject_name' => 'Mohammad Ali',
            'new_values' => ['english_name' => 'Mohammad Ali', 'phone_number' => '=1+1'],
        ]);
        $this->seedActivity($sara->id, 'update', 'households', '2026-12-04 09:00:00', [
            'subject_type' => 'App\\Models\\Household', 'subject_name' => 'Mohammad Ali',
            'old_values' => ['phone_number' => '059'], 'new_values' => ['phone_number' => '056'],
        ]);
        $this->seedActivity($sara->id, 'update', 'households', '2026-11-20 09:00:00'); // before the period
        $this->seedActivity($admin->id, 'delete', 'households', '2026-12-03 08:00:00'); // someone else

        $this->asVerified($admin)
            ->get("/employee-activities/export?employee={$sara->id}&from=2026-12-01&to=2026-12-10")
            ->assertOk();

        Excel::assertDownloaded('Activities - Sara - 2026-12-01 to 2026-12-10.xlsx', function (EmployeeActivityReport $report) {
            $sheets = $this->sheets($report);
            $this->assertSame(['Summary', 'Daily', 'Activities', 'Sign in - out'], array_keys($sheets));

            $summary = collect($sheets['Summary'])->mapWithKeys(function ($row) {
                return [trim((string) ($row[0] ?? '')) => $row[1] ?? null];
            });
            $this->assertSame('Sara', $summary['Employee']);
            $this->assertSame(2, $summary['Days with activity']);
            $this->assertSame(1, $summary['Sign-ins']);
            $this->assertSame(2, $summary['Changes']);
            $this->assertSame(1, $summary['Added']);
            $this->assertSame(0, $summary['Deleted']);

            // Oldest first, Palestine time, with readable changes.
            $activities = $sheets['Activities'];
            $this->assertCount(3, $activities);
            $this->assertSame(['2026-12-03', '09:15', 'Added'], [$activities[1][0], $activities[1][1], $activities[1][3]]);
            $this->assertSame('Updated', $activities[2][3]);
            $this->assertStringContainsString('059 → 056', $activities[2][6]);
            // Text that looks like a formula is kept as text.
            $this->assertStringContainsString(': =1+1', $activities[1][6]);

            $daily = $sheets['Daily'];
            $this->assertSame(['2026-12-03', 'Thursday', '08:00', '09:15', 1, 1], array_slice($daily[1], 0, 6));
            $this->assertSame('2026-12-04', $daily[2][0]);

            $this->assertSame(['2026-12-03', 'Thursday', '08:00', 'Signed in', 'Platform'], $sheets['Sign in - out'][1]);

            return true;
        });
    }

    public function test_workbook_is_written_as_a_real_excel_file(): void
    {
        $item = [
            'id' => 1, 'action' => 'update', 'action_label' => 'Updated', 'section' => 'Households',
            'subject_label' => 'Household', 'record_name' => '=HYPERLINK("x")', 'source' => null,
            'changes' => [['label' => 'Phone', 'old' => '1', 'new' => '2']], 'snapshot' => [],
            'day' => '2026-12-03', 'time' => '09:15',
        ];
        $report = new EmployeeActivityReport('Sara', '2026-12-01', '2026-12-10', '2026-12-17 10:00', [$item], []);

        $path = tempnam(sys_get_temp_dir(), 'act') . '.xlsx';
        file_put_contents($path, Excel::raw($report, \Maatwebsite\Excel\Excel::XLSX));
        $book = IOFactory::load($path);
        @unlink($path);

        $this->assertSame(['Summary', 'Daily', 'Activities', 'Sign in - out'], $book->getSheetNames());
        $cell = $book->getSheetByName('Activities')->getCell('F2');
        $this->assertSame(' =HYPERLINK("x")', $cell->getValue());
        $this->assertFalse($cell->isFormula());
    }

    public function test_sheet_rows_keep_numbers(): void
    {
        $sheet = new ReportSheet('T', [['a', 3, '-x', '-']], ['A' => 5]);

        $this->assertSame([['a', 3, ' -x', '-']], $sheet->array());
    }
}
