<?php

namespace App\Exports\Agriculture\Analysis\Tracker;

use App\Exports\Agriculture\Analysis\Tracker\SettingsSheet;
use App\Exports\Agriculture\Analysis\Tracker\SummarySheet;
use App\Exports\Agriculture\Analysis\Tracker\TrackerSheet;
use App\Exports\Agriculture\Analysis\Tracker\WaterSamplesSheet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AgricultureMonitoringTrackerExport implements WithMultipleSheets
{
    private const USS_API_URL = 'https://cometme.org/api/agriculture-survey';

    private const HOUSEHOLD_NAME_COLUMN = 'h.english_name';
    private const COMMUNITY_NAME_COLUMN = 'c.english_name';

    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function sheets(): array
    {
        $exportDate = Carbon::today();

        $holders    = $this->holders();
        $ussLast    = $this->lastUssUploads();
        $waterLast  = $this->lastBy('agriculture_water_qualities', 'date');
        $surveyLast = $this->lastBy('agriculture_monitoring_surveys', 'submission_time');
        $cohort     = $this->cohortLabel();

        $trackerRows = $holders->map(fn ($h) => [
            'user'         => $h->user_name,
            'community'    => $h->community_name,
            'installation' => $h->completed_date,
            'cohort'       => $cohort,
            'last_uss'     => $ussLast[(string) $h->comet_id] ?? null,
            'last_water'   => $waterLast[$h->id] ?? null,
            'last_survey'  => $surveyLast[$h->id] ?? null,
        ])->values()->all();

        // Households missing water sampling, USS upload or monitoring survey
        $missingRows = collect($trackerRows)
            ->map(function ($r) {
                $r['missing_count'] = (int) !$r['last_water'] + (int) !$r['last_uss'] + (int) !$r['last_survey'];
                return $r;
            })
            ->filter(fn ($r) => $r['missing_count'] > 0)
            ->sortByDesc('missing_count')
            ->values()
            ->all();

        $waterRows = $this->waterSamples($holders->pluck('id')->all());

        return [
            new SummarySheet(count($trackerRows), count($waterRows), count($missingRows)),
            new TrackerSheet($trackerRows),
            new MissingDataSheet($missingRows),
            new WaterSamplesSheet($waterRows),
            new SettingsSheet($exportDate),
        ];
    }

    /*  Data  */
    private function holders()
    {
        $query = DB::table('agriculture_holders as ah')
            ->leftJoin('households as h', 'h.id', '=', 'ah.household_id')
            ->leftJoin('communities as c', 'c.id', '=', 'ah.community_id')
            ->select([
                'ah.id',
                'ah.completed_date',
                'h.comet_id',
                DB::raw(self::HOUSEHOLD_NAME_COLUMN . ' as user_name'),
                DB::raw(self::COMMUNITY_NAME_COLUMN . ' as community_name'),
            ]);

        // Cohort = installation date (completed_date) between the two dates
        if ($this->request->filled('date_from')) {
            $query->whereDate('ah.completed_date', '>=', $this->request->date_from);
        }
        if ($this->request->filled('date_to')) {
            $query->whereDate('ah.completed_date', '<=', $this->request->date_to);
        }

        return $query->orderBy('community_name')->orderBy('user_name')->get();
    }

    /** Last survey_date per comet_id from the USS API */
    private function lastUssUploads(): array
    {
        $response = Http::timeout(30)->acceptJson()->get(self::USS_API_URL)->throw();

        return collect($response->json('surveys', []))
            ->filter(fn ($s) => !empty($s['comet_id']) && !empty($s['survey_date']))
            ->groupBy(fn ($s) => (string) $s['comet_id'])
            ->map(fn ($rows) => $rows->max('survey_date'))
            ->all();
    }

    private function lastBy(string $table, string $column): array
    {
        return DB::table($table)
            ->select('agriculture_holder_id', DB::raw("MAX(`$column`) as last_date"))
            ->groupBy('agriculture_holder_id')
            ->pluck('last_date', 'agriculture_holder_id')
            ->all();
    }

    private function waterSamples(array $holderIds): array
    {
        if (empty($holderIds)) return [];

        return DB::table('agriculture_water_qualities as w')
            ->join('agriculture_holders as ah', 'ah.id', '=', 'w.agriculture_holder_id')
            ->leftJoin('households as h', 'h.id', '=', 'ah.household_id')
            ->whereIn('w.agriculture_holder_id', $holderIds)
            ->orderBy('user_name')
            ->orderByDesc('w.date')
            ->get([
                DB::raw(self::HOUSEHOLD_NAME_COLUMN . ' as user_name'),
                'w.date', 'w.ph', 'w.ec', 'w.tds', 'w.colony', 'w.turbidity',
            ])
            ->map(fn ($r) => (array) $r)
            ->all();
    }

    private function cohortLabel(): string
    {
        $from = $this->request->date_from;
        $to   = $this->request->date_to;

        if ($from && $to) return "$from to $to";
        if ($from)        return "From $from";
        if ($to)          return "Up to $to";
        return 'All';
    }
}