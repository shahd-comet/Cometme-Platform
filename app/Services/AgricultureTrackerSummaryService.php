<?php

namespace App\Services;

use App\Models\AgricultureHolder;
use App\Models\AgricultureMonitoringSurvey;
use App\Models\AgricultureWaterQuality;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AgricultureTrackerSummaryService
{
    public const USS_API_URL              = 'https://cometme.org/api/agriculture-survey';
    public const USS_OVERDUE_DAYS         = 15;
    public const MONITORING_OVERDUE_DAYS  = 14;   // 2 weeks
    public const QUESTIONNAIRE_DUE_MONTHS = 3;
    public const USS_CACHE_SECONDS        = 600;  // USS API result is cached for 10 minutes

    // Defaults, used when the user doesn't enter their own values on the Summary tab
    public const DEFAULT_WATER_LIMITS = [
        'ph_min' => 0, 'ph_max' => 10, 'ec_max' => 1500,
        'tds_max' => 400, 'colony_max' => 5, 'turbidity_max' => 6,
    ];

    public const LIMIT_KEYS = ['ph_min', 'ph_max', 'ec_max', 'tds_max', 'colony_max', 'turbidity_max'];

    /** Entered values (if numeric) override the defaults */
    public static function resolveWaterLimits(array $input = []): array
    {
        $limits = self::DEFAULT_WATER_LIMITS;

        foreach ($limits as $key => $default) {
            if (isset($input[$key]) && is_numeric($input[$key])) {
                $limits[$key] = max(0, (float) $input[$key]);
            }
        }

        return $limits;
    }

    public function build(?string $from = null, ?string $to = null, array $limitInput = []): array
    {
        $today  = Carbon::today();
        $limits = self::resolveWaterLimits($limitInput);

        // Cohort = installation date (completed_date) between the two dates
        $holders = AgricultureHolder::where('is_archived', 0)
            ->with(['household', 'community'])
            ->when($from, fn ($q) => $q->whereDate('completed_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('completed_date', '<=', $to))
            ->get();

        $holderIds = $holders->pluck('id');

        $waterLast = AgricultureWaterQuality::where('is_archived', 0)
            ->whereIn('agriculture_holder_id', $holderIds)
            ->selectRaw('agriculture_holder_id, MAX(`date`) as last_date')
            ->groupBy('agriculture_holder_id')
            ->pluck('last_date', 'agriculture_holder_id');

        $surveyLast = AgricultureMonitoringSurvey::where('is_archived', 0)
            ->whereIn('agriculture_holder_id', $holderIds)
            ->selectRaw('agriculture_holder_id, MAX(submission_time) as last_date')
            ->groupBy('agriculture_holder_id')
            ->pluck('last_date', 'agriculture_holder_id');

        $samples = AgricultureWaterQuality::where('is_archived', 0)
            ->whereIn('agriculture_holder_id', $holderIds)
            ->get(['ph', 'ec', 'tds', 'colony', 'turbidity']);

        $uss      = $this->lastUssUploads();   // null = API unavailable
        $ussKnown = $uss !== null;

        $rows = $holders->map(function ($h) use ($today, $uss, $ussKnown, $waterLast, $surveyLast) {
            $cometId    = (string) ($h->household?->comet_id ?? '');
            $lastUss    = $ussKnown ? ($uss[$cometId] ?? null) : null;
            $lastWater  = $waterLast[$h->id] ?? null;
            $lastSurvey = $surveyLast[$h->id] ?? null;
            $install    = $h->completed_date ? Carbon::parse($h->completed_date)->startOfDay() : null;

            if ($lastSurvey) {
                $questionnaire = 'Submitted';
            } elseif (!$install) {
                $questionnaire = 'No installation date';
            } elseif ($today->gte($install->copy()->addMonthsNoOverflow(self::QUESTIONNAIRE_DUE_MONTHS))) {
                $questionnaire = 'Overdue';
            } else {
                $questionnaire = 'Not due yet';
            }

            $missWater  = !$lastWater;
            $missUss    = $ussKnown && !$lastUss;
            $missSurvey = !$lastSurvey;

            return [
                'holder_id'     => $h->id,
                'name'          => $h->household?->english_name ?? 'Unknown holder',
                'community'     => $h->community?->english_name ?? 'Unknown community',
                'uss_overdue'   => $ussKnown ? $this->isOverdue($lastUss, self::USS_OVERDUE_DAYS, $today) : null,
                'water_overdue' => $this->isOverdue($lastWater, self::MONITORING_OVERDUE_DAYS, $today),
                'questionnaire' => $questionnaire,
                'water'         => $missWater,
                'uss'           => $missUss,
                'survey'        => $missSurvey,
                'missing_count' => (int) $missWater + (int) $missUss + (int) $missSurvey,
            ];
        });

        $total = $rows->count();
        $stat  = fn (?int $c) => [
            'count' => $c,
            'pct'   => ($c === null || $total === 0) ? null : round($c / $total * 100, 1),
        ];

        $followUp = $rows->filter(fn ($r) => $r['missing_count'] > 0)
            ->sortBy([['missing_count', 'desc'], ['name', 'asc']])
            ->values()
            ->all();

        return [
            'uss_available' => $ussKnown,
            'as_of'         => $today,
            'filtered'      => (bool) ($from || $to),
            'cohort'        => $this->cohortLabel($from, $to),
            'total'         => $total,
            'rules'         => [
                'uss_days'             => self::USS_OVERDUE_DAYS,
                'monitoring_days'      => self::MONITORING_OVERDUE_DAYS,
                'questionnaire_months' => self::QUESTIONNAIRE_DUE_MONTHS,
            ],
            'water_limits'  => $limits,
            'water_samples' => [
                'recorded'      => $samples->count(),
                'action_needed' => $samples->filter(fn ($s) => $this->sampleFails($s, $limits))->count(),
            ],
            'overdue' => [
                'uss'           => $stat($ussKnown ? $rows->where('uss_overdue', true)->count() : null),
                'water'         => $stat($rows->where('water_overdue', true)->count()),
                'questionnaire' => $stat($rows->where('questionnaire', 'Overdue')->count()),
            ],
            'missing' => [
                'water'  => $stat($rows->where('water', true)->count()),
                'uss'    => $stat($ussKnown ? $rows->where('uss', true)->count() : null),
                'survey' => $stat($rows->where('survey', true)->count()),
                'any'    => $stat($rows->where('missing_count', '>', 0)->count()),
                'all'    => $stat($rows->where('missing_count', 3)->count()),
            ],
            'distribution' => [
                'complete' => $rows->where('missing_count', 0)->count(),
                'one'      => $rows->where('missing_count', 1)->count(),
                'two'      => $rows->where('missing_count', 2)->count(),
                'three'    => $rows->where('missing_count', 3)->count(),
            ],
            'follow_up' => $followUp,
        ];
    }

    /** Latest survey_date per comet_id from the USS API (null if the API is down) */
    private function lastUssUploads(): ?array
    {
        try {
            return Cache::remember('agri_tracker_uss_last_uploads', self::USS_CACHE_SECONDS, function () {
                $response = Http::timeout(15)->acceptJson()->get(self::USS_API_URL)->throw();

                return collect($response->json('surveys', []))
                    ->filter(fn ($s) => !empty($s['comet_id']) && !empty($s['survey_date']))
                    ->groupBy(fn ($s) => (string) $s['comet_id'])
                    ->map(fn ($rows) => $rows->max('survey_date'))
                    ->all();
            });
        } catch (\Throwable $e) {
            Log::warning('Agriculture summary: USS API unavailable - ' . $e->getMessage());
            return null;
        }
    }

    /** Never recorded counts as overdue */
    private function isOverdue($date, int $days, Carbon $today): bool
    {
        if (!$date) return true;

        return Carbon::parse($date)->startOfDay()->lt($today->copy()->subDays($days));
    }

    private function sampleFails($s, array $l): bool
    {
        $v = fn ($x) => is_numeric($x) ? (float) $x : null;

        [$ph, $ec, $tds, $colony, $turb] = [$v($s->ph), $v($s->ec), $v($s->tds), $v($s->colony), $v($s->turbidity)];

        return ($ph !== null && ($ph < $l['ph_min'] || $ph > $l['ph_max']))
            || ($ec !== null && $ec > $l['ec_max'])
            || ($tds !== null && $tds > $l['tds_max'])
            || ($colony !== null && $colony > $l['colony_max'])
            || ($turb !== null && $turb > $l['turbidity_max']);
    }

    private function cohortLabel(?string $from, ?string $to): string
    {
        if ($from && $to) return "$from to $to";
        if ($from)        return "From $from";
        if ($to)          return "Up to $to";
        return 'All households';
    }
}