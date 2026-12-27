<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Links displaced households to the incidents (all_incidents) that happened BEFORE and AFTER the
 * displacement, so the team can see whether incidents are a push factor.
 *
 * Why not "same date": an incident rarely happens on the day a family leaves. Pressure builds up, so
 * every displacement record is compared with the incidents in a window BEFORE its displacement date.
 *
 * Two levels:
 *   - household: incidents that touched the household itself (its meter, its water / internet account,
 *     or it was listed as an affected household);
 *   - community: every incident of the OLD community (a settler attack or a demolition order in the
 *     community affects all its families, even those not named in the incident).
 *
 * The result is a pattern, not a proof of cause (see the notes in the report).
 *
 * Needs DisplacedHouseholdInsights::baseQuery() to select dh.old_community_id.
 */
class DisplacedIncidentCorrelation
{
    /** Windows (days before the displacement) shown as columns. */
    public const WINDOWS = [30, 90, 180, 365];

    /** "Before displacement" window used for the pattern and for the community comparison. */
    public const LOOKBACK_DAYS = 365;

    /** Window and threshold for "many incidents": MANY_INCIDENTS or more within RECENT_DAYS. */
    public const RECENT_DAYS    = 180;
    public const MANY_INCIDENTS = 3;

    /** Incidents after the displacement that are still counted (old community). */
    public const AFTER_DAYS = 365;

    /** incidents.id of the legal / demolition case type (it has order and hearing dates). */
    public const LEGAL_INCIDENT_ID = 4;

    /** Timeline of the community: months from the displacement (negative = before). */
    public const TIMELINE_FROM = -12;
    public const TIMELINE_TO   = 6;
    public const MONTH_DAYS    = 30.4375;

    public const CLASS_HOUSEHOLD = 'Household had an incident before displacement';
    public const CLASS_LEGAL     = 'Legal / demolition case in the community before displacement';
    public const CLASS_MANY      = 'Many incidents in the community before displacement';
    public const CLASS_SOME      = 'Some incidents in the community before displacement';
    public const CLASS_NONE      = 'No incident before displacement';
    public const CLASS_NO_LOG    = 'Incident logging had not started yet';
    public const CLASS_NO_DATE   = 'No displacement date';

    /** In the order they are shown (strongest link first). */
    public const CLASSES = [
        self::CLASS_HOUSEHOLD,
        self::CLASS_LEGAL,
        self::CLASS_MANY,
        self::CLASS_SOME,
        self::CLASS_NONE,
        self::CLASS_NO_LOG,
    ];

    protected DisplacedHouseholdInsights $insights;

    /** community id => incidents sorted by date */
    protected ?array $byCommunity = null;
    /** household id => incidents */
    protected array $byHousehold = [];
    protected ?int $firstDay = null;
    protected int $today = 0;

    protected ?Collection $rows = null;
    protected ?Collection $events = null;
    protected ?array $sizes = null;
    protected ?array $summary = null;

    public function __construct(DisplacedHouseholdInsights $insights)
    {
        $this->insights = $insights;
        $this->today    = $this->dayNumber(date('Y-m-d')) ?? 0;
    }

    // ------------------------------------------------------------------
    // Loading
    // ------------------------------------------------------------------

    /** '2024-05-17' => days since 1970-01-01 (no time zone surprises). */
    protected function dayNumber($value): ?int
    {
        $value = substr((string) $value, 0, 10);
        if ($value === '' || str_starts_with($value, '0000')) {
            return null;
        }
        $ts = strtotime($value . ' 00:00:00 UTC');

        return $ts === false ? null : intdiv($ts, 86400);
    }

    /**
     * incident id => [household id => true].
     * Each source is only used when its table exists, so a different table name never breaks the report.
     */
    protected function householdLinks(): array
    {
        $has     = fn (string $table) => Schema::hasTable($table);
        $queries = [];

        if ($has('all_energy_incidents')) {
            $queries[] = DB::table('all_energy_incidents as ei')
                ->join('all_energy_meters as m', 'm.id', '=', 'ei.all_energy_meter_id')
                ->whereNotNull('m.household_id')
                ->select('ei.all_incident_id', 'm.household_id');

            if ($has('all_energy_incident_affected_households')) {
                $queries[] = DB::table('all_energy_incident_affected_households as a')
                    ->join('all_energy_incidents as ei', 'ei.id', '=', 'a.all_energy_incident_id')
                    ->select('ei.all_incident_id', 'a.household_id');
            }
        }

        if ($has('all_water_incidents')) {
            $queries[] = DB::table('all_water_incidents as wi')
                ->join('all_water_holders as h', 'h.id', '=', 'wi.all_water_holder_id')
                ->whereNotNull('h.household_id')
                ->select('wi.all_incident_id', 'h.household_id');

            if ($has('all_water_incident_affected_households')) {
                $queries[] = DB::table('all_water_incident_affected_households as a')
                    ->join('all_water_incidents as wi', 'wi.id', '=', 'a.all_water_incident_id')
                    ->select('wi.all_incident_id', 'a.household_id');
            }
        }

        if ($has('all_internet_incidents')) {
            $queries[] = DB::table('all_internet_incidents as ii')
                ->join('internet_users as u', 'u.id', '=', 'ii.internet_user_id')
                ->whereNotNull('u.household_id')
                ->select('ii.all_incident_id', 'u.household_id');

            if ($has('all_internet_incident_affected_households')) {
                $queries[] = DB::table('all_internet_incident_affected_households as a')
                    ->join('all_internet_incidents as ii', 'ii.id', '=', 'a.all_internet_incident_id')
                    ->select('ii.all_incident_id', 'a.household_id');
            }
        }

        if ($has('all_agriculture_incidents') && $has('agriculture_holders')) {
            $queries[] = DB::table('all_agriculture_incidents as ag')
                ->join('agriculture_holders as h', 'h.id', '=', 'ag.agriculture_holder_id')
                ->whereNotNull('h.household_id')
                ->select('ag.all_incident_id', 'h.household_id');
        }

        if (!$queries) {
            return [];
        }

        $union = array_shift($queries);
        foreach ($queries as $query) {
            $union->unionAll($query);
        }

        $links = [];
        foreach ($union->get() as $row) {
            if ($row->household_id) {
                $links[(int) $row->all_incident_id][(int) $row->household_id] = true;
            }
        }

        return $links;
    }

    protected function load(): void
    {
        if ($this->byCommunity !== null) {
            return;
        }

        $this->byCommunity = [];
        $links = $this->householdLinks();

        $incidents = DB::table('all_incidents as ai')
            ->join('incidents as i', 'i.id', '=', 'ai.incident_id')
            ->where('ai.is_archived', 0)
            ->whereNotNull('ai.date')
            ->select('ai.id', 'ai.community_id', 'ai.date', 'ai.incident_id', 'ai.service_type_id', 'i.english_name as incident')
            ->get();

        foreach ($incidents as $row) {
            $day = $this->dayNumber($row->date);
            if ($day === null) {
                continue;
            }

            $item = [
                'id'      => (int) $row->id,
                'day'     => $day,
                'date'    => substr((string) $row->date, 0, 10),
                'type_id' => (int) $row->incident_id,
                'type'    => (string) $row->incident,
            ];

            $this->byCommunity[(int) $row->community_id][] = $item;
            foreach (array_keys($links[(int) $row->id] ?? []) as $householdId) {
                $this->byHousehold[$householdId][] = $item;
            }

            $this->firstDay = $this->firstDay === null ? $day : min($this->firstDay, $day);
        }

        foreach ($this->byCommunity as &$list) {
            usort($list, fn ($a, $b) => $a['day'] <=> $b['day']);
        }
        unset($list);
    }

    /** First day for which incidents were recorded: before it "no incident" only means "no data". */
    protected function isCovered(int $displacementDay): bool
    {
        return $this->firstDay !== null && ($displacementDay - self::LOOKBACK_DAYS) >= $this->firstDay;
    }

    // ------------------------------------------------------------------
    // One line per displacement record
    // ------------------------------------------------------------------

    public function rows(): Collection
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        $this->load();

        return $this->rows = $this->insights->rows()->map(function ($r) {
            $day = $r->displaced_on ? $this->dayNumber($r->displaced_on->format('Y-m-d')) : null;

            $out = [
                'id'                  => $r->id,
                'household_id'        => $r->household_id,
                'old_community_id'    => (int) ($r->old_community_id ?? 0),
                'household'           => $r->household,
                'status'              => $r->status ?? 'No status',
                'old_community'       => $r->old_community,
                'region'              => $r->old_region ?? '-',
                'displacement_date'   => $r->displaced_on?->format('Y-m-d'),
                'displacement_number' => $r->displacement_number,
                'times_displaced'     => $r->times_displaced,
                'household_incidents' => null,
                'c30' => null, 'c90' => null, 'c180' => null, 'c365' => null,
                'days_since_last'     => null,
                'last_type'           => null,
                'main_type'           => null,
                'legal'               => null,
                'after'               => null,
                'covered'             => null,
                'class'               => self::CLASS_NO_DATE,
            ];

            if ($day === null) {
                return $out;
            }

            $counts   = array_fill_keys(self::WINDOWS, 0);
            $types    = [];
            $legal    = false;
            $last     = null;
            $after    = 0;

            foreach ($this->byCommunity[$out['old_community_id']] ?? [] as $item) {
                $delta = $day - $item['day'];            // 0 or more = on or before the displacement

                if ($delta >= 0) {
                    foreach (self::WINDOWS as $window) {
                        if ($delta <= $window) {
                            $counts[$window]++;
                        }
                    }
                    if ($delta <= self::LOOKBACK_DAYS) {
                        $types[$item['type']] = ($types[$item['type']] ?? 0) + 1;
                        $legal = $legal || $item['type_id'] === self::LEGAL_INCIDENT_ID;
                    }
                    if ($last === null || $item['day'] > $last['day']) {
                        $last = $item;
                    }
                } elseif (-$delta <= self::AFTER_DAYS) {
                    $after++;
                }
            }

            $household = 0;
            foreach ($this->byHousehold[(int) $r->household_id] ?? [] as $item) {
                $delta = $day - $item['day'];
                if ($delta >= 0 && $delta <= self::LOOKBACK_DAYS) {
                    $household++;
                }
            }

            arsort($types);
            $covered = $this->isCovered($day);

            $out['household_incidents'] = $household;
            foreach (self::WINDOWS as $window) {
                $out['c' . $window] = $counts[$window];
            }
            $out['days_since_last'] = $last ? $day - $last['day'] : null;
            $out['last_type']       = $last['type'] ?? null;
            $out['main_type']       = $types ? array_key_first($types) : null;
            $out['legal']           = $legal;
            $out['after']           = $after;
            $out['covered']         = $covered;

            if ($household > 0) {
                $out['class'] = self::CLASS_HOUSEHOLD;
            } elseif ($legal) {
                $out['class'] = self::CLASS_LEGAL;
            } elseif ($counts[self::RECENT_DAYS] >= self::MANY_INCIDENTS) {
                $out['class'] = self::CLASS_MANY;
            } elseif ($counts[self::LOOKBACK_DAYS] > 0) {
                $out['class'] = self::CLASS_SOME;
            } else {
                $out['class'] = $covered ? self::CLASS_NONE : self::CLASS_NO_LOG;
            }

            return $out;
        })->values();
    }

    // ------------------------------------------------------------------
    // One line per displaced community (first displacement date of the community)
    // ------------------------------------------------------------------

    /** community id => number of households it had (living there now + displaced from it). */
    protected function communitySizes(): array
    {
        if ($this->sizes !== null) {
            return $this->sizes;
        }

        $sets = [];
        foreach (DB::table('households')->where('is_archived', 0)->whereNotNull('community_id')->get(['id', 'community_id']) as $h) {
            $sets[(int) $h->community_id][(int) $h->id] = true;
        }
        foreach ($this->insights->rows() as $r) {
            if (!empty($r->old_community_id)) {
                $sets[(int) $r->old_community_id][(int) $r->household_id] = true;
            }
        }

        return $this->sizes = array_map('count', $sets);
    }

    public function events(): Collection
    {
        if ($this->events !== null) {
            return $this->events;
        }

        $this->load();
        $sizes = $this->communitySizes();

        return $this->events = $this->rows()
            ->filter(fn ($r) => $r['displacement_date'] && $r['old_community_id'])
            ->groupBy('old_community_id')
            ->map(function (Collection $group, $communityId) use ($sizes) {
                $communityId = (int) $communityId;
                $day         = $group->map(fn ($r) => $this->dayNumber($r['displacement_date']))->min();
                $households  = $group->pluck('household_id')->unique()->count();
                $size        = max($sizes[$communityId] ?? 0, $households);

                $in12 = 0; $after = 0; $legal = false;
                $types = []; $timeline = [];

                foreach ($this->byCommunity[$communityId] ?? [] as $item) {
                    $delta = $day - $item['day'];

                    if ($delta >= 0 && $delta <= self::LOOKBACK_DAYS) {
                        $in12++;
                        $types[$item['type']] = ($types[$item['type']] ?? 0) + 1;
                        $legal = $legal || $item['type_id'] === self::LEGAL_INCIDENT_ID;
                    } elseif ($delta < 0 && -$delta <= self::AFTER_DAYS) {
                        $after++;
                    }

                    $month = (int) floor(($item['day'] - $day) / self::MONTH_DAYS);
                    if ($month >= self::TIMELINE_FROM && $month <= self::TIMELINE_TO) {
                        $timeline[$month] = ($timeline[$month] ?? 0) + 1;
                    }
                }

                // A month of the timeline only counts once it is over.
                $observed = [];
                foreach (range(self::TIMELINE_FROM, self::TIMELINE_TO) as $month) {
                    $observed[$month] = ($day + ($month + 1) * self::MONTH_DAYS) <= $this->today;
                }

                arsort($types);

                return [
                    'community_id'  => $communityId,
                    'community'     => $group->first()['old_community'],
                    'region'        => $group->first()['region'],
                    'day'           => $day,
                    'date'          => gmdate('Y-m-d', $day * 86400),
                    'households'    => $households,
                    'size'          => $size,
                    'incidents'     => $in12,
                    'per100'        => $size > 0 ? round($in12 / $size * 100, 1) : 0.0,
                    'legal'         => $legal,
                    'main_type'     => $types ? array_key_first($types) : null,
                    'types'         => $types,
                    'after'         => $after,
                    'after_complete'=> ($day + self::AFTER_DAYS) <= $this->today,
                    'timeline'      => $timeline,
                    'observed'      => $observed,
                    'covered'       => $this->isCovered($day),
                ];
            })
            ->values();
    }

    // ------------------------------------------------------------------
    // Community by community (chart on the index page)
    // ------------------------------------------------------------------

    /**
     * One entry per displaced community, lined up on its FIRST displacement date (day 0).
     *
     * Months: -12 .. -1 are the 12 months before, 1 .. 6 the 6 months after. An incident on the
     * displacement day itself counts as "before", so -12 .. -1 always adds up to 'incidents'.
     * A month is null when there is nothing to show for it: before incident logging started, or not over yet.
     */
    public function communityMap(): array
    {
        $records = $this->rows()->groupBy('old_community_id');

        $communities = $this->events()->map(function (array $event) use ($records) {
            $id    = $event['community_id'];
            $day   = $event['day'];
            $group = $records->get($id, collect());
            $dated = $group->filter(fn ($r) => $r['displacement_date']);

            // Every displacement date of the community, with the families that left on it.
            $waves = $dated->groupBy('displacement_date')->map(fn (Collection $g, $date) => [
                'date'       => (string) $date,
                'day'        => $this->dayNumber($date) - $day,
                'households' => $g->pluck('household_id')->unique()->count(),
            ])->sortBy('day')->values();

            // Incidents that touched at least one of the displaced families directly.
            $touched = [];
            foreach ($group->pluck('household_id')->unique() as $householdId) {
                foreach ($this->byHousehold[(int) $householdId] ?? [] as $item) {
                    $touched[$item['id']] = ($touched[$item['id']] ?? 0) + 1;
                }
            }

            $from   = -self::LOOKBACK_DAYS;
            $to     = $waves->max('day') + (int) ceil(self::TIMELINE_TO * self::MONTH_DAYS);
            $counts = [];
            $legal  = [];
            $items  = [];
            $last   = null;

            foreach ($this->byCommunity[$id] ?? [] as $item) {
                $offset = $item['day'] - $day;               // 0 or less = on or before the displacement
                if ($offset <= 0) {
                    $last = $offset;                         // the list is sorted by date
                }
                if ($offset < $from || $offset > $to) {
                    continue;
                }

                $isLegal = $item['type_id'] === self::LEGAL_INCIDENT_ID;
                $month   = $offset <= 0
                    ? -((int) floor(-$offset / self::MONTH_DAYS) + 1)
                    : (int) ceil($offset / self::MONTH_DAYS);

                if ($month <= self::TIMELINE_TO) {
                    $counts[$month] = ($counts[$month] ?? 0) + 1;
                    if ($isLegal) {
                        $legal[$month] = ($legal[$month] ?? 0) + 1;
                    }
                }

                $items[] = [
                    'date'    => $item['date'],
                    'day'     => $offset,
                    'type'    => $item['type'],
                    'legal'   => $isLegal,
                    'touched' => $touched[$item['id']] ?? 0,
                ];
            }

            $months = [];
            foreach (range(self::TIMELINE_FROM, self::TIMELINE_TO) as $month) {
                if ($month === 0) {
                    continue;
                }
                $known = $month < 0
                    ? $this->firstDay !== null && ($day + $month * self::MONTH_DAYS) >= $this->firstDay - 1
                    : ($day + $month * self::MONTH_DAYS) <= $this->today;

                $months[] = [
                    'month'    => $month,
                    'count'    => $counts[$month] ?? ($known ? 0 : null),
                    'legal'    => $legal[$month] ?? 0,
                    'complete' => $known,
                ];
            }

            $classes = $group->countBy('class');

            return [
                'id'              => $id,
                'community'       => $event['community'],
                'region'          => $event['region'],
                'date'            => $event['date'],
                'households'      => $event['households'],
                'size'            => $event['size'],
                'incidents'       => $event['incidents'],
                'per100'          => $event['per100'],
                'main_type'       => $event['main_type'],
                'after'           => $event['after'],
                'after_complete'  => $event['after_complete'],
                'covered'         => $event['covered'],
                'days_since_last' => $last === null ? null : -$last,
                'waves'           => $waves,
                'months'          => $months,
                'patterns'        => collect(array_merge(self::CLASSES, [self::CLASS_NO_DATE]))
                    ->map(fn ($label) => (int) ($classes[$label] ?? 0))->all(),
                'items'           => $items,
            ];
        })->values();

        return [
            'today'          => gmdate('Y-m-d', $this->today * 86400),
            'first_incident' => $this->firstDay !== null ? gmdate('Y-m-d', $this->firstDay * 86400) : null,
            'classes'        => array_merge(self::CLASSES, [self::CLASS_NO_DATE]),
            'communities'    => $communities,
            // Displaced communities that cannot be drawn: none of their records has a displacement date.
            'without_date'   => $records->keys()->filter()->diff($communities->pluck('id'))->count(),
        ];
    }

    // ------------------------------------------------------------------
    // Summary for the dashboard and the Overview sheet
    // ------------------------------------------------------------------

    protected function pct($n, $d): float
    {
        return $d > 0 ? round($n / $d * 100, 1) : 0.0;
    }

    protected function median(array $values): ?float
    {
        sort($values);
        $c = count($values);
        if ($c === 0) {
            return null;
        }
        $mid = intdiv($c, 2);

        return $c % 2 ? (float) $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
    }

    public function summary(): array
    {
        if ($this->summary !== null) {
            return $this->summary;
        }

        $rows  = $this->rows();
        $dated = $rows->filter(fn ($r) => $r['class'] !== self::CLASS_NO_DATE);
        $n     = $dated->count();

        $classes = collect(self::CLASSES)->map(function ($label) use ($dated, $n) {
            $count = $dated->where('class', $label)->count();

            return ['label' => $label, 'count' => $count, 'pct' => $this->pct($count, $n)];
        })->values();

        $count = fn (callable $test) => $dated->filter($test)->count();

        $withIncident = $dated->filter(fn ($r) => $r['c365'] > 0);
        $kpis = [
            'records'        => $n,
            'no_date'        => $rows->count() - $n,
            'household'      => $count(fn ($r) => $r['household_incidents'] > 0),
            'community_any'  => $count(fn ($r) => $r['c365'] > 0),
            'many'           => $count(fn ($r) => $r['c' . self::RECENT_DAYS] >= self::MANY_INCIDENTS),
            'legal'          => $count(fn ($r) => $r['legal'] === true),
            'none'           => $count(fn ($r) => $r['c365'] === 0),
            'median_days'    => $this->median($withIncident->pluck('days_since_last')->filter(fn ($v) => $v !== null)->all()),
        ];
        foreach (['household', 'community_any', 'many', 'legal', 'none'] as $key) {
            $kpis[$key . '_pct'] = $this->pct($kpis[$key], $n);
        }

        // ---- community level -------------------------------------------------------------------
        $events  = $this->events();
        $covered = $events->where('covered', true)->values();

        $displacedIncidents = $covered->sum('incidents');
        $displacedSize      = $covered->sum('size');
        $displacedRate      = $displacedSize > 0 ? round($displacedIncidents / $displacedSize * 100, 1) : null;

        // Control: communities that were never displaced, but where incidents are recorded.
        $years    = max(1, ($this->today - ($this->firstDay ?? $this->today)) / 365.25);
        $displaced = array_flip($events->pluck('community_id')->all());
        $controlIncidents = 0;
        $controlSize      = 0;
        $controlCommunities = 0;
        foreach ($this->communitySizes() as $communityId => $size) {
            if (isset($displaced[$communityId]) || empty($this->byCommunity[$communityId])) {
                continue;
            }
            $controlIncidents += count($this->byCommunity[$communityId]);
            $controlSize      += $size;
            $controlCommunities++;
        }
        $controlRate = $controlSize > 0 ? round($controlIncidents / $controlSize * 100 / $years, 1) : null;

        $comparison = [
            'displaced_communities' => $events->count(),
            'analysed'              => $covered->count(),
            'displaced_rate'        => $displacedRate,
            'control_communities'   => $controlCommunities,
            'control_rate'          => $controlRate,
            'ratio'                 => ($displacedRate !== null && $controlRate) ? round($displacedRate / $controlRate, 1) : null,
            'with_incident'         => $covered->filter(fn ($e) => $e['incidents'] > 0)->count(),
            'with_legal'            => $covered->filter(fn ($e) => $e['legal'])->count(),
        ];

        // ---- incident types in the 12 months before displacement ---------------------------------
        $typeTotals = [];
        foreach ($covered as $event) {
            foreach ($event['types'] as $type => $c) {
                $typeTotals[$type] = ($typeTotals[$type] ?? 0) + $c;
            }
        }
        arsort($typeTotals);
        $typeSum = array_sum($typeTotals);
        $byType  = collect($typeTotals)->take(8)->map(fn ($c, $type) => [
            'type' => $type, 'count' => $c, 'pct' => $this->pct($c, $typeSum),
        ])->values();

        // ---- timeline: average incidents per displaced community, month by month ---------------
        $timeline = collect(range(self::TIMELINE_FROM, self::TIMELINE_TO))->map(function ($month) use ($covered) {
            $observed = $covered->filter(fn ($e) => $e['observed'][$month] ?? false);
            $sum      = $observed->sum(fn ($e) => $e['timeline'][$month] ?? 0);

            return [
                'month'       => $month,
                'label'       => $month < 0 ? abs($month) . ' month(s) before' : ($month === 0 ? 'Month of displacement' : $month . ' month(s) after'),
                'average'     => $observed->count() > 0 ? round($sum / $observed->count(), 2) : null,
                'communities' => $observed->count(),
            ];
        })->values();

        // ---- by region ----------------------------------------------------------------------
        $byRegion = $covered->groupBy('region')->map(function (Collection $g, $region) {
            $incidents = $g->sum('incidents');
            $size      = $g->sum('size');

            return [
                'region'      => (string) $region,
                'communities' => $g->count(),
                'households'  => $g->sum('households'),
                'incidents'   => $incidents,
                'per100'      => $size > 0 ? round($incidents / $size * 100, 1) : 0.0,
                'with_incident_pct' => $this->pct($g->filter(fn ($e) => $e['incidents'] > 0)->count(), $g->count()),
            ];
        })->sortByDesc('per100')->values();

        $top = $covered->sortByDesc('per100')->take(10)->map(fn ($e) => [
            'community'  => $e['community'],
            'region'     => $e['region'],
            'date'       => $e['date'],
            'households' => $e['households'],
            'incidents'  => $e['incidents'],
            'per100'     => $e['per100'],
            'legal'      => $e['legal'],
            'main_type'  => $e['main_type'],
        ])->values();

        // ---- after the displacement ---------------------------------------------------------------
        $complete = $events->where('after_complete', true);
        $after = [
            'communities' => $complete->count(),
            'with_incident_pct' => $this->pct($complete->filter(fn ($e) => $e['after'] > 0)->count(), $complete->count()),
            'average'     => $complete->count() > 0 ? round($complete->sum('after') / $complete->count(), 1) : null,
        ];

        return $this->summary = [
            'config' => [
                'lookback_days' => self::LOOKBACK_DAYS,
                'recent_days'   => self::RECENT_DAYS,
                'many'          => self::MANY_INCIDENTS,
                'after_days'    => self::AFTER_DAYS,
                'first_incident'=> $this->firstDay !== null ? gmdate('Y-m-d', $this->firstDay * 86400) : null,
            ],
            'kpis'       => $kpis,
            'classes'    => $classes,
            'comparison' => $comparison,
            'by_type'    => $byType,
            'timeline'   => $timeline,
            'by_region'  => $byRegion,
            'top'        => $top,
            'after'      => $after,
        ];
    }
}