<?php

namespace Tests\Feature\EmployeeActivities;

use App\Models\AllEnergyMeter;
use App\Models\EmployeeActivity;
use App\Models\Household;
use App\Services\EnergyActivityContext;
use App\Services\EnergyActivityLogger;
use Tests\TestCase;

class ChangeLoggingTest extends TestCase
{
    use BuildsActivitySchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildActivitySchema();
    }

    private function household(array $attributes = []): Household
    {
        $household = new Household();
        $household->forceFill(array_merge([
            'english_name' => 'Mohammad Ali',
            'phone_number' => '0599123456',
            'number_of_male' => null,
            'last_surveyed_date' => '2024-01-01',
            'distance' => '1.50',
        ], $attributes))->save();

        return $household->fresh();
    }

    public function test_create_snapshot_leaves_out_empty_fields(): void
    {
        $this->household(['arabic_name' => '']);

        $activity = EmployeeActivity::sole();
        $this->assertSame('create', $activity->action);
        $this->assertSame('Mohammad Ali', $activity->new_values['english_name']);
        $this->assertArrayNotHasKey('number_of_male', $activity->new_values);
        $this->assertArrayNotHasKey('arabic_name', $activity->new_values);
    }

    public function test_saving_the_same_values_is_not_logged(): void
    {
        $household = $this->household();

        $household->forceFill(['english_name' => 'Mohammad Ali'])->save();
        $household->forceFill(['phone_number' => '0599123456 '])->save();
        $household->forceFill(['number_of_male' => ''])->save();
        $household->forceFill(['last_surveyed_date' => '2024-01-01 00:00:00'])->save();
        $household->forceFill(['distance' => '1.5'])->save();

        $this->assertSame(1, EmployeeActivity::count(), 'Only the create should be logged.');
    }

    public function test_update_stores_only_the_changed_fields(): void
    {
        $household = $this->household();

        $household->forceFill([
            'english_name' => 'Mohammad Ali Ahmad',
            'phone_number' => '0599123456', // unchanged
            'number_of_male' => '',          // null -> '' is not a change
        ])->save();

        $activity = EmployeeActivity::where('action', 'update')->sole();
        $this->assertSame(['english_name' => 'Mohammad Ali'], $activity->old_values);
        $this->assertSame(['english_name' => 'Mohammad Ali Ahmad'], $activity->new_values);
    }

    public function test_leading_zeros_still_count_as_a_change(): void
    {
        $household = $this->household();

        $household->forceFill(['phone_number' => '599123456'])->save();

        $activity = EmployeeActivity::where('action', 'update')->sole();
        $this->assertSame(['phone_number' => '599123456'], $activity->new_values);
    }

    public function test_archive_is_still_detected(): void
    {
        $household = $this->household();

        $household->forceFill(['is_archived' => 1])->save();

        $this->assertSame(1, EmployeeActivity::where('action', 'archive')->count());
    }

    public function test_automatic_sync_is_stored_as_system(): void
    {
        $meter = new AllEnergyMeter();
        $meter->forceFill(['id' => 7, 'meter_number' => 'M-7']);

        $activity = EnergyActivityContext::run('automatic', function () use ($meter) {
            return app(EnergyActivityLogger::class)->record(
                $meter, 'update', ['meter_case_id' => 1], ['meter_case_id' => 2]
            );
        });

        $this->assertSame('system', $activity->fresh()->source);
        $this->assertNull($activity->user_id);
    }
}
