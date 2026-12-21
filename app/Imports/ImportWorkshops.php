<?php

namespace App\Imports;

use App\Models\{User, Community, Compound, Household, Town, WorkshopType, WorkshopCommunity,
    WorkshopCommunityCoTrainer, WorkshopGroupHousehold, WorkshopMultipleLocation};
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImportWorkshops implements ToCollection, WithHeadingRow
{
    public int $imported = 0;
    public int $duplicates = 0;
    public array $errors = [];
    public array $warnings = [];
    private array $cache = [];
    private int $line = 1;

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $row = $row->toArray();
            $this->line = $index + 2; // row 1 is the heading
            $id = $this->text($row, 'id', '_id');

            if ($id === '' && $this->text($row, 'select_workshop_type') === '') {
                continue; // empty row
            }

            $mark = count($this->warnings);

            try {
                DB::transaction(fn () => $this->importRow($row));
            } catch (\Throwable $e) {
                array_splice($this->warnings, $mark);
                $this->errors[] = "Row {$this->line} (Kobo #{$id}): {$e->getMessage()}";
                Log::error('Workshop import failed', ['row' => $this->line, 'error' => $e->getMessage()]);
            }
        }
    }

    private function importRow(array $row): void
    {
        $individual = strtolower($this->text($row, 'select_individual')) === 'yes';
        $coverage = strtolower($this->text($row, 'workshop_coverage')) ?: 'single';
        $location = strtolower($this->text($row, 'select_community_town'))
            ?: ($this->text($row, 'select_town') !== '' ? 'town' : 'community');

        $type = $this->byName(WorkshopType::all(), $this->text($row, 'select_workshop_type'), 'Workshop type');
        $lead = $this->byName(User::all(), $this->text($row, 'select_lead_by'), 'Lead trainer');
        $submitter = $this->submitter($this->text($row, 'submitted_by', '_submitted_by'));

        $data = [
            'is_archived' => 0,
            'workshop_type_id' => $type->id,
            'workshop_individual_type_id' => null,
            'household_id' => null,
            'community_id' => null,
            'town_id' => null,
            'compound_id' => null,
            'date' => $this->date($row['workshop_date'] ?? null),
            'number_of_hours' => $this->hours($this->text($row, 'workshop_hours')),
            'number_of_male' => $individual ? 0 : (int) $this->text($row, 'attendance_male'),
            'number_of_female' => (int) $this->text($row, $individual ? 'attendance_female_agriculture' : 'attendance_female'),
            'number_of_youth' => $individual ? 0 : (int) $this->text($row, 'attendance_youth'),
            'lead_by' => $lead->id,
            'submitted_by' => $submitter->id,
            'workshop_place' => $this->text($row, 'workshop_place') ?: null,
            'household_signature_url' => $this->text($row, 'household_signature_url') ?: null,
            'lawyer' => $this->text($row, 'lawyer') ?: null,
            'notes' => $this->text($row, 'workshop_notes', 'notes') ?: null,
            'stories' => $this->text($row, 'feedback') ?: null,
        ];

        if ($individual) {
            $data['workshop_individual_type_id'] = $this->byName(
                DB::table('workshop_individual_types')->get(),
                $this->text($row, 'select_agriculture_workshop_type'),
                'Individual workshop type'
            )->id;

            $cometId = $this->cometId($this->text($row, 'select_household_individual'));
            $household = Household::where('comet_id', $cometId)->first();
            if (!$household) {
                throw new \RuntimeException("Household not found: '{$cometId}'");
            }
            $data['household_id'] = $household->id;
        }

        $places = [];

        if ($coverage === 'multiple') {
            $isTown = $location === 'town';
            foreach ($this->split($this->text($row, $isTown ? 'multiple_towns' : 'multiple_communities')) as $value) {
                $place = $isTown ? Town::where('comet_id', $value)->first() : Community::find($value);
                if (!$place) {
                    throw new \RuntimeException(($isTown ? 'Town' : 'Community') . " not found: '{$value}'");
                }
                $places[] = [$isTown ? 'town_id' : 'community_id', $place->id];
            }
            if (!$places) {
                throw new \RuntimeException('Multiple coverage, but no communities or towns listed.');
            }
        } elseif ($location === 'town') {
            $value = $this->text($row, 'select_town');
            $town = Town::where('comet_id', $value)->first();
            if (!$town) {
                throw new \RuntimeException("Town not found: '{$value}'");
            }
            $data['town_id'] = $town->id;
        } else {
            $data['community_id'] = $this->byName(Community::all(), $this->text($row, 'select_community'), 'Community')->id;
            if (($compound = $this->text($row, 'select_compound')) !== '') {
                $data['compound_id'] = $this->byName(Compound::all(), $compound, 'Compound')->id;
            }
        }

        if ($this->exists($data, $places)) {
            $this->duplicates++;
            return;
        }

        $workshop = $this->insert(new WorkshopCommunity(), $data);

        // A brand-new workshop cannot have links yet: these are leftovers from
        // deleted workshops that used the same ID.
        foreach ([WorkshopCommunityCoTrainer::class, WorkshopGroupHousehold::class, WorkshopMultipleLocation::class] as $model) {
            $model::where('workshop_community_id', $workshop->id)->delete();
        }

        foreach ($places as [$column, $placeId]) {
            $this->insert(new WorkshopMultipleLocation(), [
                'workshop_community_id' => $workshop->id, $column => $placeId, 'is_archived' => 0,
            ]);
        }

        foreach ($this->split($this->text($row, 'select_co_trainer')) as $email) {
            $user = User::where('email', $email)->first();
            if (!$user) {
                $this->warnings[] = "Row {$this->line}: co-trainer {$email} not found";
                continue;
            }
            if ($user->id === $lead->id) {
                continue; // the lead is not also a co-trainer
            }
            $this->insert(new WorkshopCommunityCoTrainer(), [
                'workshop_community_id' => $workshop->id, 'user_id' => $user->id,
            ]);
        }

        if (!$individual) {
            foreach ($this->split($this->text($row, 'select_household_name')) as $value) {
                $household = Household::where('comet_id', $this->cometId($value))->first();
                if (!$household) {
                    $this->warnings[] = "Row {$this->line}: household {$value} not found";
                    continue;
                }
                $this->insert(new WorkshopGroupHousehold(), [
                    'workshop_community_id' => $workshop->id, 'household_id' => $household->id,
                ]);
            }
        }

        $this->imported++;
    }

    /** Kobo usernames can be cut short: "ibraheem_jar" is Ibraheem Jarrar. */
    private function submitter(string $username)
    {
        $users = User::all();

        try {
            return $this->byName($users, $username, 'Submitting user');
        } catch (\RuntimeException $e) {
            $wanted = $this->normalize($username);
            $matches = $users->filter(fn ($user) => strlen($wanted) >= 6 && (
                str_starts_with($this->normalize((string) $user->name), $wanted)
                || str_starts_with($this->normalize(explode('@', (string) $user->email)[0]), $wanted)
            ));

            if ($matches->count() !== 1) {
                throw $e; // none, or more than one: don't guess
            }

            return $matches->first();
        }
    }

    /** forceFill avoids mass-assignment errors on models without $fillable. */
    private function insert($model, array $data)
    {
        $model->forceFill($data)->save();

        return $model;
    }

    /** Stops the same file from being imported twice. */
    private function exists(array $data, array $places): bool
    {
        $keys = ['is_archived', 'workshop_type_id', 'workshop_individual_type_id', 'household_id',
            'community_id', 'town_id', 'compound_id', 'date', 'lead_by', 'number_of_hours',
            'number_of_male', 'number_of_female', 'number_of_youth', 'stories'];
        $query = WorkshopCommunity::query();

        foreach ($keys as $key) {
            $query->where($key, $data[$key]); // null becomes IS NULL
        }

        foreach ($places as [$column, $placeId]) {
            $query->whereIn('id', WorkshopMultipleLocation::where($column, $placeId)->select('workshop_community_id'));
        }

        return $query->exists();
    }

    /** Matches "digital_safety" to "Digital Safety", "sally_salous" to "Sally Salous". */
    private function byName($records, string $value, string $label)
    {
        $wanted = $this->normalize($value);

        if ($wanted !== '') {
            foreach ($records as $record) {
                foreach (['unique_name', 'name', 'english_name', 'email'] as $column) {
                    $current = (string) ($record->{$column} ?? '');
                    if ($column === 'email') {
                        $current = explode('@', $current)[0];
                    }
                    if ($this->normalize($current) === $wanted) {
                        return $record;
                    }
                }
            }
        }

        throw new \RuntimeException("{$label} not found: '{$value}'");
    }

    private function normalize(string $value): string
    {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($value));
    }

    private function text(array $row, string ...$keys): string
    {
        foreach ($keys as $key) {
            $value = trim((string) ($row[$key] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function split(string $value): array
    {
        return array_values(array_unique(preg_split('/[\s,;]+/', $value, -1, PREG_SPLIT_NO_EMPTY)));
    }

    private function cometId(string $value): string
    {
        return preg_replace('/\.0+$/', '', $value);
    }

    /** Accepts "1", "1.5", "1,5", "1 hour", "An hour" and "90 minutes". */
    private function hours(string $value): float
    {
        $text = str_replace([',', '٫'], '.', mb_strtolower($value));

        if (preg_match('/\d+(\.\d+)?/', $text, $match)) {
            $number = (float) $match[0];

            return str_contains($text, 'min') ? round($number / 60, 2) : $number;
        }
        if (preg_match('/\b(an|one) hour\b/', $text)) {
            return str_contains($text, 'half') ? 1.5 : 1.0;
        }

        throw new \RuntimeException("Cannot read workshop hours: '{$value}'");
    }

    private function date($value): string
    {
        if ($value === null || $value === '') {
            throw new \RuntimeException('Workshop date is missing.');
        }

        return is_numeric($value)
            ? ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d')
            : Carbon::parse($value)->format('Y-m-d');
    }
}