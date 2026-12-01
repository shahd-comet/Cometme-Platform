<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class AgricultureSurveyService
{
    public function fetch(): array
    {
        $data = Http::acceptJson()->connectTimeout(10)->timeout(40)
            ->get('https://cometme.org/api/agriculture-survey')->throw()->json();

        if (!is_array($data) || !isset($data['surveys']) || !is_array($data['surveys'])) {
            throw new UnexpectedValueException('Invalid agriculture survey response.');
        }

        $rows = collect($data['surveys'])->map(function ($row) {
            if (!is_array($row)) {
                throw new UnexpectedValueException('Invalid agriculture survey record.');
            }
            $fields = ['id', 'comet_id', 'meter_number', 'subscriber_name_arabic',
                'community_name_arabic', 'survey_date', 'submitted_at',
                'milk_amount', 'milk_amount_arabic', 'sheep_added', 'sheep_removed', 'sheep_weight'];
            $record = [];
            foreach ($fields as $field) {
                $value = $row[$field] ?? null;
                $record[$field] = is_scalar($value) ? trim((string) $value) : null;
            }
            return $record;
        });

        return ['rows' => $this->enrich($rows), 'server_time' => is_string($data['server_time'] ?? null) ? $data['server_time'] : null];
    }

    private function enrich(Collection $rows): Collection
    {
        $ids = $rows->pluck('comet_id')->filter(fn ($id) => filled($id))->unique();
        $households = collect();

        foreach ($ids->chunk(1000) as $chunk) {
            $matches = DB::table('households')
                ->leftJoin('communities', 'households.community_id', '=', 'communities.id')
                ->whereIn('households.comet_id', $chunk->values()->all())
                ->select('households.comet_id', 'households.english_name as farmer_name',
                    'households.is_archived', 'communities.english_name as community_name')
                ->get();
            $households = $households->concat($matches);
        }

        $households = $households->groupBy('comet_id');

        return $rows->map(function ($row) use ($households) {
            $matches = $households->get($row['comet_id'], collect());
            $active = $matches->where('is_archived', 0);
            $candidates = $active->isNotEmpty() ? $active : $matches;
            $candidates = $candidates->unique(fn ($match) => json_encode([$match->farmer_name, $match->community_name]));
            $household = $candidates->count() === 1 ? $candidates->first() : null;

            $row['farmer_name'] = filled($household?->farmer_name) ? $household->farmer_name : ($row['subscriber_name_arabic'] ?: 'Unknown farmer');
            $row['community_name'] = filled($household?->community_name) ? $household->community_name : ($row['community_name_arabic'] ?: 'Unknown community');

            return $row;
        });
    }

    public function filter(Collection $rows, array $filters): Collection
    {
        return $rows->filter(function ($row) use ($filters) {
            if (filled($filters['community'] ?? null) && $row['community_name'] !== $filters['community']) {
                return false;
            }
            $date = substr($row['survey_date'] ?? '', 0, 10);
            if (filled($filters['from_date'] ?? null) && $date < $filters['from_date']) {
                return false;
            }
            if (filled($filters['to_date'] ?? null) && ($date === '' || $date > $filters['to_date'])) {
                return false;
            }
            $search = $filters['search'] ?? '';
            $haystack = implode(' ', [$row['farmer_name'], $row['subscriber_name_arabic'], $row['community_name'], $row['comet_id'], $row['meter_number']]);
            return $search === '' || mb_stripos($haystack, $search) !== false;
        })->sortByDesc('survey_date')->values();
    }
}
