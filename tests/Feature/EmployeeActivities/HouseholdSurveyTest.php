<?php

namespace Tests\Feature\EmployeeActivities;

use App\Models\Cistern;
use App\Models\CommunityHousehold;
use App\Models\EmployeeActivity;
use App\Models\Household;
use App\Models\Structure;
use App\Support\ActivityBatch;
use App\Support\HouseholdSurveyChanges;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The "Door to door survey" answers (cisterns, structures, community household) are part of the
 * household's own line, never lines of their own.
 */
class HouseholdSurveyTest extends TestCase
{
    use BuildsActivitySchema;

    private const REMOVED = 'employee_activities_removed';

    protected function setUp(): void
    {
        parent::setUp();
        config(['employee_activities.track_all_models' => true]);
        $this->buildActivitySchema();
        (require base_path('database/migrations/2026_12_17_000000_create_employee_activities_removed_table.php'))->up();

        Schema::create('cisterns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('household_id')->nullable();
            $table->string('number_of_cisterns')->nullable();
            $table->string('volume_of_cisterns')->nullable();
            $table->string('shared_cisterns')->nullable();
            $table->string('distance_from_house')->nullable();
            $table->string('depth_of_cisterns')->nullable();
            $table->timestamps();
        });
        Schema::create('structures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('household_id')->nullable();
            $table->string('number_of_structures')->nullable();
            $table->string('number_of_kitchens')->nullable();
            $table->string('number_of_animal_shelters')->nullable();
            $table->string('number_of_cave')->nullable();
            $table->timestamps();
        });
        Schema::create('community_households', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('household_id')->nullable();
            $table->string('is_there_house_in_town')->nullable();
            $table->string('is_there_izbih')->nullable();
            $table->string('how_long')->nullable();
            $table->string('length_of_stay')->nullable();
            $table->timestamps();
        });
        HouseholdSurveyChanges::forget();
    }

    protected function tearDown(): void
    {
        HouseholdSurveyChanges::forget();
        parent::tearDown();
    }

    /** What the household form does: the household, then its three survey rows. */
    private function addHousehold(array $survey = []): Household
    {
        $household = new Household();
        $household->forceFill(['english_name' => 'Muhammad Najada'])->save();

        foreach ([Cistern::class, Structure::class, CommunityHousehold::class] as $class) {
            $row = new $class();
            $row->forceFill(array_merge(['household_id' => $household->id], $survey[$class] ?? []))->save();
        }

        return $household;
    }

    /** The request ends: the next save is a new request. */
    private function nextRequest(): void
    {
        HouseholdSurveyChanges::forget();
    }

    public function test_an_empty_survey_adds_no_lines(): void
    {
        $household = $this->addHousehold();

        $line = EmployeeActivity::sole();
        $this->assertSame(Household::class, $line->subject_type);
        $this->assertSame('create', $line->action);
        $this->assertSame((string) $household->id, $line->subject_id);
        $this->assertSame(0, DB::table(self::REMOVED)->count());
    }

    public function test_filled_answers_are_on_the_household_line(): void
    {
        $this->addHousehold([
            Cistern::class => ['number_of_cisterns' => '2'],
            Structure::class => ['number_of_kitchens' => '1'],
        ]);

        $line = EmployeeActivity::sole();
        $this->assertSame('create', $line->action);
        $this->assertSame('households', $line->section);
        $this->assertSame('Muhammad Najada', $line->new_values['english_name']);
        $this->assertSame('2', $line->new_values['number_of_cisterns']);
        $this->assertSame('1', $line->new_values['number_of_kitchens']);
        $this->assertArrayNotHasKey('household_id', $line->new_values);
        // The lines it replaced are kept in the removed table, not deleted.
        $this->assertSame(2, DB::table(self::REMOVED)->count());
    }

    public function test_an_edit_is_one_household_line(): void
    {
        $household = $this->addHousehold([Cistern::class => ['number_of_cisterns' => '2']]);
        $this->nextRequest();

        $household->english_name = 'Muhammad M. Najada';
        $household->save();
        $cistern = Cistern::sole();
        $cistern->number_of_cisterns = '3';
        $cistern->save();
        $structure = Structure::sole();
        $structure->number_of_kitchens = '1';
        $structure->save();

        $line = EmployeeActivity::where('action', 'update')->sole();
        $this->assertSame(Household::class, $line->subject_type);
        $this->assertSame('Muhammad M. Najada', $line->new_values['english_name']);
        $this->assertSame('2', $line->old_values['number_of_cisterns']);
        $this->assertSame('3', $line->new_values['number_of_cisterns']);
        $this->assertNull($line->old_values['number_of_kitchens']);
        $this->assertSame('1', $line->new_values['number_of_kitchens']);
    }

    public function test_only_survey_answers_changed_is_an_updated_household_line(): void
    {
        $household = $this->addHousehold([Cistern::class => ['number_of_cisterns' => '2']]);
        $this->nextRequest();

        $cistern = Cistern::sole();
        $cistern->number_of_cisterns = '4';
        $cistern->save();
        $town = CommunityHousehold::sole();
        $town->is_there_house_in_town = 'Yes';
        $town->save();

        $line = EmployeeActivity::where('action', 'update')->sole();
        $this->assertSame(Household::class, $line->subject_type);
        $this->assertSame((string) $household->id, $line->subject_id);
        $this->assertSame('Muhammad Najada', $line->subject_name);
        $this->assertSame(['number_of_cisterns' => '4', 'is_there_house_in_town' => 'Yes'], $line->new_values);
        $this->assertSame(0, EmployeeActivity::whereIn('subject_type', HouseholdSurveyChanges::MODELS)->count());
    }

    public function test_saving_the_same_answers_again_logs_nothing(): void
    {
        $this->addHousehold([Cistern::class => ['number_of_cisterns' => '2']]);
        $this->nextRequest();
        $count = EmployeeActivity::count();

        $cistern = Cistern::sole();
        $cistern->number_of_cisterns = '2.0';
        $cistern->save();

        $this->assertSame($count, EmployeeActivity::count());
    }

    public function test_deleting_a_household_with_its_survey_is_one_line(): void
    {
        $household = $this->addHousehold([Cistern::class => ['number_of_cisterns' => '2']]);
        $this->nextRequest();

        $household->delete();
        Cistern::sole()->delete();
        Structure::sole()->delete();

        $this->assertSame(['create', 'delete'], EmployeeActivity::orderBy('id')->pluck('action')->all());
    }

    public function test_imports_count_the_household_only(): void
    {
        ActivityBatch::begin('households.xlsx');
        $this->addHousehold([Cistern::class => ['number_of_cisterns' => '2']]);
        $this->addHousehold([Structure::class => ['number_of_kitchens' => '1']]);
        ActivityBatch::end();

        $summary = EmployeeActivity::sole();
        $this->assertSame('import', $summary->action);
        // Two families: two records, not six.
        $this->assertSame('Imported 2 records.', $summary->description);
        $this->assertSame(2, $summary->new_values['Households added']);
    }

    public function test_the_page_shows_the_answers_with_the_form_names(): void
    {
        $this->addHousehold([Structure::class => ['number_of_kitchens' => '1']]);
        $admin = $this->makeUser(1);

        $line = EmployeeActivity::where('subject_type', Household::class)->sole();

        $this->actingAs($admin, 'user')->withSession(['user_2fa' => $admin->id])
            ->get('/employee-activities?show_system=1')
            ->assertOk()
            ->assertDontSee('added</span> structure', false);

        $this->actingAs($admin, 'user')->withSession(['user_2fa' => $admin->id])
            ->get("/employee-activities/{$line->id}/details", ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Kitchens')
            ->assertSee('Muhammad Najada');
    }

    // --- Older lines --------------------------------------------------------------------

    private function oldLine(string $class, int $subjectId, string $action, ?array $old, ?array $new, string $at): int
    {
        return DB::table('employee_activities')->insertGetId([
            'user_id' => 7,
            'employee_name' => 'Leqa',
            'action' => $action,
            'section' => 'households',
            'description' => 'old',
            'subject_type' => $class,
            'subject_id' => (string) $subjectId,
            'subject_name' => 'Muhammad Najada',
            'old_values' => $old ? json_encode($old) : null,
            'new_values' => $new ? json_encode($new) : null,
            'source' => 'web',
            'created_at' => $at,
        ]);
    }

    private function migration()
    {
        return require base_path('database/migrations/2026_12_23_000000_merge_household_survey_activities.php');
    }

    public function test_older_lines_are_merged_into_the_household_line(): void
    {
        config(['employee_activities.track_all_models' => false]);
        $household = new Household();
        $household->forceFill(['english_name' => 'Muhammad Najada'])->save();
        DB::table('employee_activities')->delete();

        $create = $this->oldLine(Household::class, $household->id, 'create', null, ['english_name' => 'Muhammad Najada'], '2026-12-22 09:00:00');
        $emptyCistern = $this->oldLine(Cistern::class, 1, 'create', null, ['household_id' => $household->id], '2026-12-22 09:00:01');
        $kitchens = $this->oldLine(Structure::class, 1, 'create', null, ['household_id' => $household->id, 'number_of_kitchens' => '2'], '2026-12-22 09:00:01');
        $emptyTown = $this->oldLine(CommunityHousehold::class, 1, 'create', null, ['household_id' => $household->id], '2026-12-22 09:00:01');
        // A later edit of the answers only.
        $edit = $this->oldLine(Cistern::class, 1, 'update', ['number_of_cisterns' => null], ['number_of_cisterns' => '3'], '2026-12-22 15:00:00');
        DB::table('cisterns')->insert(['id' => 1, 'household_id' => $household->id]);

        $this->migration()->up();

        $lines = EmployeeActivity::orderBy('created_at')->get();
        $this->assertCount(2, $lines);

        $this->assertSame('create', $lines[0]->action);
        $this->assertSame(Household::class, $lines[0]->subject_type);
        $this->assertSame(['english_name' => 'Muhammad Najada', 'number_of_kitchens' => '2'], $lines[0]->new_values);
        $this->assertSame('2026-12-22 09:00:00', $lines[0]->getRawOriginal('created_at'));

        $this->assertSame('update', $lines[1]->action);
        $this->assertSame(Household::class, $lines[1]->subject_type);
        $this->assertSame((string) $household->id, $lines[1]->subject_id);
        $this->assertSame(['number_of_cisterns' => '3'], $lines[1]->new_values);
        $this->assertSame(7, (int) $lines[1]->user_id);

        $this->assertEqualsCanonicalizing(
            [$create, $emptyCistern, $kitchens, $emptyTown, $edit],
            DB::table(self::REMOVED)->pluck('id')->all()
        );

        // Rolling back puts every original line back.
        $this->migration()->down();
        $this->assertEqualsCanonicalizing(
            [$create, $emptyCistern, $kitchens, $emptyTown, $edit],
            DB::table('employee_activities')->pluck('id')->all()
        );
        $this->assertSame(0, DB::table(self::REMOVED)->count());
    }
}
