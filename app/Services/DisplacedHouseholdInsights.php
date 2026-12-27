<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for displaced-household figures.
 *
 * The dashboard (DisplacedSummaryController) and the Excel export sheets all read
 * from this class, so the numbers on screen always match the numbers in the file.
 */
class DisplacedHouseholdInsights
{
    // displaced_household_statuses.id
    public const STATUS_GRID         = 1; // Connected to grid (moved to town)
    public const STATUS_PENDING_OLD  = 2; // Reconnection pending (old system)
    public const STATUS_PENDING_NEW  = 3; // Reconnection pending (needs new system)
    public const STATUS_RECONNECTED  = 4;
    public const STATUS_UNKNOWN      = 5;

    /** Statuses that still need follow-up from the team. */
    public const OPEN_STATUSES = [2, 3, 5];

    /**
     * CONFIRM: all_energy_meters.meter_case_id that means "active / in use".
     * DisplacedCommunitySummary and DisplacedSummaryController treat 1 as active,
     * while the old export column treated 1 as "not activated". This class assumes 1 = active.
     */
    public const METER_CASE_ACTIVE = 1;

    public const DEFAULT_UNKNOWN_DAYS = 30;
    public const DEFAULT_PENDING_DAYS = 30;

    public const BUCKETS = [
        [1,   '1 day or less'],
        [7,   '2 days to 1 week'],
        [30,  '1 week to 1 month'],
        [90,  '1 to 3 months'],
        [180, '3 to 6 months'],
        [360, '6 months to 1 year'],
    ];
    public const BUCKET_OVERFLOW = 'More than 1 year';
    public const NOT_REINSTALLED = 'Not reinstalled';

    /**
     * Statuses for which "not Reconnected but has a new community" is NOT reported.
     * Empty = report every non-reconnected status. Put 1 here to skip "Connected to grid (moved to town)".
     * Note: the create form requires a new community, so most Pending / Unknown records have one.
     */
    public const NEW_COMMUNITY_EXEMPT_STATUSES = [];

    /** households.household_status name for families the team will reconnect soon. */
    public const CONFIRMED_HOUSEHOLD_STATUS = 'Confirmed';

    /** One Excel sheet / dashboard group per entry. Sheet titles must stay under 31 characters. */
    public const SHEETS = [
        1 => ['title' => '1 Reconnected discrepancy',   'heading' => 'Reconnected status discrepancy'],
        2 => ['title' => '2 Pending no community',      'heading' => 'Pending but no new community'],
        3 => ['title' => '3 Follow up - verify status', 'heading' => 'Follow up / verify status'],
        4 => ['title' => '4 Duplicated entries',        'heading' => 'Duplicated entries'],
        5 => ['title' => '5 Displaced more than once',  'heading' => 'Displaced more than once'],
        6 => ['title' => '6 Confirmed - not reconnected', 'heading' => 'Confirmed households, not reconnected yet'],
        7 => ['title' => 'Other data checks',           'heading' => 'Other data checks'],
    ];

    public const ISSUES = [
        // Sheet 1: Reconnected status discrepancy
        'reconnected_no_date' => [
            'sheet' => 1, 'severity' => 'High',
            'label' => 'Reconnected but no reconnection date',
            'action' => 'Add the reconnection date',
            'fields' => 'reconnection_date (the updated date of the meter in all_energy_meters)',
        ],
        'reconnected_no_community' => [
            'sheet' => 1, 'severity' => 'High',
            'label' => 'Reconnected but no new community',
            'action' => 'Set the new community on the record',
            'fields' => 'new_community_id',
        ],
        'not_reconnected_has_community' => [
            'sheet' => 1, 'severity' => 'Medium',
            'label' => 'Status is not "Reconnected" but a new community is set',
            'action' => 'Update the status to Reconnected, or update the household status to Confirmed, or clear the new community if they have not moved',
            'fields' => 'new_community_id, displaced_household_status_id, households.household_status_id',
        ],
        // Sheet 6: confirmed households that are not reconnected yet (work is planned for them)
        'confirmed_not_reconnected' => [
            'sheet' => 6, 'severity' => 'Info',
            'label' => 'Confirmed household, not reconnected yet (new community is set)',
            'action' => 'Planned work: reconnect them and set the status to Reconnected',
            'fields' => 'displaced_household_status_id, meter case, reconnection_date',
        ],

        'reconnected_meter_inactive' => [
            'sheet' => 1, 'severity' => 'High',
            'label' => 'Reconnected but meter is still "Displaced" / not active',
            'action' => 'Activate the meter, or correct the status',
            'fields' => 'all_energy_meters.meter_case_id, all_energy_meters.meter_active, or displaced_household_status_id',
        ],
        'reconnected_meter_missing' => [
            'sheet' => 1, 'severity' => 'High',
            'label' => 'Reconnected but meter missing',
            'action' => 'Check the new meter number on the record',
            'fields' => 'new_meter_number (must equal all_energy_meters.meter_number)',
        ],
        'reconnected_system_mismatch' => [
            'sheet' => 1, 'severity' => 'High',
            'label' => 'Reconnected but energy system differs from the meter record',
            'action' => 'Take the energy system from the meter record',
            'fields' => 'new_energy_system_id (must equal all_energy_meters.energy_system_id)',
        ],
        'reconnected_community_mismatch' => [
            'sheet' => 1, 'severity' => 'High',
            'label' => 'Reconnected but new community differs from the meter record',
            'action' => 'Make the community the same on both records',
            'fields' => 'new_community_id (must equal all_energy_meters.community_id)',
        ],

        // Sheet 2
        'pending_no_community' => [
            'sheet' => 2, 'severity' => 'High',
            'label' => 'Status is Pending but no new community',
            'action' => 'Set the new community, or confirm the status',
            'fields' => 'new_community_id, displaced_household_status_id',
        ],

        // Sheet 3: follow up / verify status
        'unknown_stale' => [
            'sheet' => 3, 'severity' => 'High',
            'label' => 'Status "Unknown" for too long',
            'action' => 'Locate the household and update the status',
            'fields' => 'displaced_household_status_id, notes',
        ],
        'pending_stale' => [
            'sheet' => 3, 'severity' => 'High',
            'label' => 'Status "Pending" for too long',
            'action' => 'Escalate to the field team and schedule the reconnection',
            'fields' => 'displaced_household_status_id, notes',
        ],

        // Sheet 4: duplicated entries
        'duplicate_old_community' => [
            'sheet' => 4, 'severity' => 'High',
            'label' => 'Duplicate: same household, same old community',
            'action' => 'Keep the correct record and delete the duplicate',
            'fields' => 'delete one of the records',
        ],
        'duplicate_new_community' => [
            'sheet' => 4, 'severity' => 'High',
            'label' => 'Duplicate: same household, same new community',
            'action' => 'Keep the correct record and delete the duplicate',
            'fields' => 'delete one of the records',
        ],

        // Sheet 5
        'repeat_displacement' => [
            'sheet' => 5, 'severity' => 'Info',
            'label' => 'Displaced more than once',
            'action' => 'Confirm these are separate displacement events',
            'fields' => 'review the records; delete if one is a duplicate',
        ],

        // Sheet 6: other data checks
        'minimal_record' => [
            'sheet' => 7, 'severity' => 'High',
            'label' => 'Record has only the old community and date',
            'action' => 'Complete the record: new community, area, region, system retrieved and status',
            'fields' => 'new_community_id, area, sub_region_id, system_retrieved, displaced_household_status_id',
        ],
        'incomplete_record' => [
            'sheet' => 7, 'severity' => 'Medium',
            'label' => 'Record is missing information (date, area, region, system retrieved or status)',
            'action' => 'Fill in the missing fields',
            'fields' => 'displacement_date, area, sub_region_id, system_retrieved, displaced_household_status_id',
        ],
        'date_order' => [
            'sheet' => 7, 'severity' => 'High',
            'label' => 'Reinstallation date is before displacement date',
            'action' => 'Correct the wrong date',
            'fields' => 'displacement_date, reconnection_date',
        ],
        'no_displacement_date' => [
            'sheet' => 7, 'severity' => 'Medium',
            'label' => 'Missing displacement date',
            'action' => 'Add the displacement date',
            'fields' => 'displacement_date',
        ],
        'no_status' => [
            'sheet' => 7, 'severity' => 'Medium',
            'label' => 'Missing status',
            'action' => 'Set the current status',
            'fields' => 'displaced_household_status_id',
        ],
        'members_mismatch' => [
            'sheet' => 7, 'severity' => 'Low',
            'label' => 'Household members do not add up',
            'action' => 'Check male/female against adults/children',
            'fields' => 'households.number_of_male, number_of_female, number_of_adults, number_of_children',
        ],
    ];

    public const SEVERITY_RANK = ['High' => 1, 'Medium' => 2, 'Low' => 3, 'Info' => 4];

    protected array $filters;
    protected ?Collection $rows = null;
    protected ?Collection $issueList = null;
    protected ?DisplacedIncidentCorrelation $correlation = null;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters + [
            'area'          => null,
            'sub_region'    => null,
            'community'     => null,
            'new_community' => null,
            'date'          => null,
            'unknown_days'  => self::DEFAULT_UNKNOWN_DAYS,
            'pending_days'  => self::DEFAULT_PENDING_DAYS,
        ];
    }

    /**
     * Understands both the dashboard filters (filter / second_filter / third_filter)
     * and the export form fields (community / sub_region / area / date / *_days).
     */
    public static function fromRequest(Request $request): self
    {
        $int  = fn ($v) => is_numeric($v) && (int) $v > 0 ? (int) $v : null;
        $date = $request->input('date');

        return new self([
            'area'          => in_array($request->input('area'), ['A', 'B', 'C'], true) ? $request->input('area') : null,
            'sub_region'    => $int($request->input('sub_region', $request->input('third_filter'))),
            'community'     => $int($request->input('community', $request->input('filter'))),
            'new_community' => $int($request->input('second_filter')),
            'date'          => is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null,
            'unknown_days'  => $int($request->input('unknown_days')) ?: self::DEFAULT_UNKNOWN_DAYS,
            'pending_days'  => $int($request->input('pending_days')) ?: self::DEFAULT_PENDING_DAYS,
        ]);
    }

    public function thresholds(): array
    {
        return [
            'unknown_days' => $this->filters['unknown_days'],
            'pending_days' => $this->filters['pending_days'],
        ];
    }

    public function describeFilters(): string
    {
        $parts = [];
        if ($this->filters['area'])          $parts[] = 'Area ' . $this->filters['area'];
        if ($this->filters['sub_region'])    $parts[] = 'Sub region #' . $this->filters['sub_region'];
        if ($this->filters['community'])     $parts[] = 'Old community #' . $this->filters['community'];
        if ($this->filters['new_community']) $parts[] = 'New community #' . $this->filters['new_community'];
        if ($this->filters['date'])          $parts[] = 'Displaced from ' . $this->filters['date'];

        return $parts ? implode(', ', $parts) : 'none (all displaced households)';
    }

    /** Incidents before / after the displacement (shared by the export and the dashboard). */
    public function correlation(): DisplacedIncidentCorrelation
    {
        return $this->correlation ??= new DisplacedIncidentCorrelation($this);
    }

    /** Summary figures of the incident / displacement link. Heavier than dashboard(): cache it on the screen. */
    public function incidentLink(): array
    {
        return $this->correlation()->summary();
    }

    /** 1 => "1st", 2 => "2nd", 3 => "3rd", 4 => "4th", 11 => "11th", 21 => "21st" ... */
    public static function ordinal(int $n): string
    {
        if ($n % 100 >= 11 && $n % 100 <= 13) {
            return $n . 'th';
        }

        return $n . match ($n % 10) {
            1       => 'st',
            2       => 'nd',
            3       => 'rd',
            default => 'th',
        };
    }

    // ------------------------------------------------------------------
    // Data
    // ------------------------------------------------------------------

    protected function baseQuery()
    {
        $f = $this->filters;

        return DB::table('displaced_households as dh')
            ->join('households as h', 'h.id', '=', 'dh.household_id')
            ->join('communities as oc', 'oc.id', '=', 'dh.old_community_id')
            ->leftJoin('communities as nc', 'nc.id', '=', 'dh.new_community_id')
            ->leftJoin('displaced_household_statuses as st', 'st.id', '=', 'dh.displaced_household_status_id')
            ->leftJoin('household_statuses as hs', 'hs.id', '=', 'h.household_status_id')
            ->leftJoin('energy_systems as oes', 'oes.id', '=', 'dh.old_energy_system_id')
            ->leftJoin('all_energy_meters as m', function ($join) {
                $join->on('m.meter_number', '=', 'dh.new_meter_number')
                    ->where('m.is_archived', 0)
                    ->whereNotNull('dh.new_meter_number')
                    ->where('dh.new_meter_number', '<>', '')
                    ->where('dh.new_meter_number', '<>', '0');
            })
            ->leftJoin('energy_systems as nes', 'nes.id', '=', 'm.energy_system_id')
            ->leftJoin('meter_cases as mc', 'mc.id', '=', 'm.meter_case_id')
            ->leftJoin('regions as orr', 'orr.id', '=', 'oc.region_id')
            ->leftJoin('regions as nr', 'nr.id', '=', 'nc.region_id')
            ->leftJoin('sub_regions as ocsr', 'ocsr.id', '=', 'oc.sub_region_id')
            ->leftJoin('sub_regions as osr', 'osr.id', '=', 'dh.sub_region_id')
            ->leftJoin('sub_regions as nsr', 'nsr.id', '=', 'nc.sub_region_id')
            ->where('dh.is_archived', 0)
            ->when($f['area'], fn ($q, $v) => $q->where('dh.area', $v))
            ->when($f['sub_region'], fn ($q, $v) => $q->where('dh.sub_region_id', $v))
            ->when($f['community'], fn ($q, $v) => $q->where('oc.id', $v))
            ->when($f['new_community'], fn ($q, $v) => $q->where('nc.id', $v))
            ->when($f['date'], fn ($q, $v) => $q->where('dh.displacement_date', '>=', $v))
            ->select([
                'dh.id',
                'dh.household_id',
                'dh.old_community_id',
                DB::raw('COALESCE(h.english_name, dh.household_name) as household'),
                'h.phone_number',
                'h.number_of_male',
                'h.number_of_female',
                'h.number_of_adults',
                'h.number_of_children',
                'dh.displaced_household_status_id as status_id',
                'st.name as status',
                'hs.status as household_status',
                'dh.new_community_id',
                'oc.english_name as old_community',
                'nc.english_name as new_community',
                DB::raw('(SELECT MAX(c.english_name) FROM compound_households ch
                          JOIN compounds c ON c.id = ch.compound_id
                          WHERE ch.household_id = dh.household_id AND ch.is_archived = 1) as old_compound_name'),
                DB::raw('(SELECT MAX(c.english_name) FROM compound_households ch
                          JOIN compounds c ON c.id = ch.compound_id
                          WHERE ch.household_id = dh.household_id AND ch.is_archived = 0) as new_compound_name'),
                'dh.displacement_date',
                'dh.reconnection_date',
                DB::raw("COALESCE(
                    (SELECT MAX(NULLIF(hc.last_update_date, '0000-00-00'))
                     FROM all_energy_meter_history_cases hc WHERE hc.all_energy_meter = m.id),
                    NULLIF(dh.reconnection_date, '0000-00-00')
                ) as reinstallation_date"),
                'dh.old_meter_number',
                DB::raw('COALESCE(m.meter_number, dh.new_meter_number) as new_meter_number'),
                'm.id as meter_id',
                'm.meter_case_id',
                'm.meter_active',
                'm.community_id as meter_community_id',
                'm.energy_system_id as meter_energy_system_id',
                'dh.new_energy_system_id',
                'mc.meter_case_name_english as meter_case',
                'oes.name as old_energy_system',
                'nes.name as new_energy_system',
                'dh.area',
                'dh.sub_region_id',
                'dh.system_retrieved',
                'dh.notes',
                'orr.english_name as old_region',
                'nr.english_name as new_region',
                'osr.english_name as old_sub_region',
                'nsr.english_name as new_sub_region',
                'ocsr.english_name as old_community_sub_region',
                DB::raw('(SELECT COUNT(*) FROM displaced_households d2
                          WHERE d2.household_id = dh.household_id AND d2.is_archived = 0) as times_displaced'),
                // Which displacement this record is for the household: 1 = first, 2 = second ...
                // Ordered by displacement date (records without a date come last), then by id.
                DB::raw("(SELECT COUNT(*) FROM displaced_households d3
                          WHERE d3.household_id = dh.household_id AND d3.is_archived = 0
                            AND (COALESCE(NULLIF(d3.displacement_date, '0000-00-00'), '9999-12-31')
                                    < COALESCE(NULLIF(dh.displacement_date, '0000-00-00'), '9999-12-31')
                                 OR (COALESCE(NULLIF(d3.displacement_date, '0000-00-00'), '9999-12-31')
                                        = COALESCE(NULLIF(dh.displacement_date, '0000-00-00'), '9999-12-31')
                                     AND d3.id <= dh.id))) as displacement_number"),
                DB::raw('(SELECT GROUP_CONCAT(d2.id ORDER BY d2.id) FROM displaced_households d2
                          WHERE d2.household_id = dh.household_id AND d2.is_archived = 0
                            AND d2.id <> dh.id AND d2.old_community_id = dh.old_community_id) as dup_old_ids'),
                DB::raw('(SELECT GROUP_CONCAT(d2.id ORDER BY d2.id) FROM displaced_households d2
                          WHERE d2.household_id = dh.household_id AND d2.is_archived = 0
                            AND d2.id <> dh.id AND d2.new_community_id = dh.new_community_id) as dup_new_ids'),
            ]);
    }

    /** One enriched row per active displaced-household record. */
    public function rows(): Collection
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        return $this->rows = $this->baseQuery()
            ->get()
            ->unique('id') // guards against duplicate meter numbers fanning out the join
            ->values()
            ->map(function ($r) {
                $this->enrich($r);
                $r->issues   = $this->issuesFor($r);
                $keys        = array_column($r->issues, 'key');
                $r->is_stale = (bool) array_intersect($keys, ['unknown_stale', 'pending_stale']);

                return $r;
            });
    }

    protected function toDate($value): ?Carbon
    {
        if (!$value || str_starts_with((string) $value, '0000')) {
            return null;
        }
        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function enrich(object $r): void
    {
        $today = Carbon::today();

        $r->status_id           = $r->status_id !== null ? (int) $r->status_id : null;
        $r->times_displaced     = (int) $r->times_displaced;
        $r->displacement_number = max(1, (int) $r->displacement_number);
        $r->displaced_on        = $this->toDate($r->displacement_date);
        $r->reinstalled_on      = $this->toDate($r->reinstallation_date);
        $r->reconnection_on     = $this->toDate($r->reconnection_date);
        $r->is_open             = in_array($r->status_id, self::OPEN_STATUSES, true);
        $r->has_old_meter       = !empty($r->old_meter_number) && $r->old_meter_number !== '0';

        // Required on every record: date, area, region, system retrieved, status.
        $missing = [];
        if (!$r->displaced_on)                                   $missing[] = 'displacement date';
        if (trim((string) $r->area) === '')                      $missing[] = 'area';
        if (empty($r->sub_region_id))                            $missing[] = 'region';
        if (trim((string) $r->system_retrieved) === '')          $missing[] = 'system retrieved';
        if ($r->status_id === null)                              $missing[] = 'status';

        $r->missing_fields = $missing;
        // Inserted with only the old community and the date: nothing else was filled in.
        $r->is_minimal = (bool) $r->displaced_on && count($missing) === 4 && empty($r->new_community_id);

        $r->days_to_reconnect = ($r->displaced_on && $r->reinstalled_on)
            ? (int) $r->displaced_on->diffInDays($r->reinstalled_on, false)
            : null;

        // Age of the case. Without a status-change timestamp this is the best "time in status" we have.
        $r->days_since_displacement = $r->displaced_on
            ? max(0, (int) $r->displaced_on->diffInDays($today, false))
            : null;

        $r->members_mismatch = $r->number_of_male !== null
            && $r->number_of_female !== null
            && $r->number_of_adults !== null
            && $r->number_of_children !== null
            && ($r->number_of_adults + $r->number_of_children) != ($r->number_of_male + $r->number_of_female);

        if (!$r->displaced_on) {
            $r->period = 'No displacement date';
        } elseif (!$r->reinstalled_on) {
            $r->period = self::NOT_REINSTALLED;
        } elseif ($r->days_to_reconnect < 0) {
            $r->period = 'Date error';
        } else {
            $r->period = $this->bucketFor($r->days_to_reconnect);
        }
    }

    protected function bucketFor(int $days): string
    {
        foreach (self::BUCKETS as [$limit, $label]) {
            if ($days <= $limit) {
                return $label;
            }
        }

        return self::BUCKET_OVERFLOW;
    }

    /** @return array<int, array{key:string, detail:string}> */
    public function issuesFor(object $r): array
    {
        $out = [];
        $add = function (string $key, string $detail = '') use (&$out) {
            $out[] = ['key' => $key, 'detail' => $detail];
        };

        $sid          = $r->status_id;
        $days         = $r->days_since_displacement;
        $t            = $this->thresholds();
        $hasCommunity = !empty($r->new_community_id);
        $meterActive  = $r->meter_id !== null && (int) $r->meter_case_id === self::METER_CASE_ACTIVE
            && strcasecmp((string) $r->meter_active, 'No') !== 0;
        $ids          = fn ($csv) => '#' . str_replace(',', ', #', $csv);

        // Sheet 1: reconnected status discrepancy
        if ($sid === self::STATUS_RECONNECTED) {
            if (!$r->reconnection_on) {
                $add('reconnected_no_date', 'Status is Reconnected but the reconnection date is empty');
            }
            if (!$hasCommunity) {
                $add('reconnected_no_community', 'Status is Reconnected but no new community is set');
            }
            if ($r->meter_id === null) {
                $add('reconnected_meter_missing', empty($r->new_meter_number)
                    ? 'No new meter number on the record'
                    : "No meter numbered {$r->new_meter_number} in all_energy_meters");
            } else {
                if (!$meterActive) {
                    $add('reconnected_meter_inactive', 'Meter case is "' . ($r->meter_case ?? 'none')
                        . '", meter active: ' . ($r->meter_active ?: 'not set'));
                }
                if ((int) $r->new_energy_system_id !== (int) $r->meter_energy_system_id) {
                    $add('reconnected_system_mismatch', 'Record has energy system #' . ($r->new_energy_system_id ?: 'none')
                        . ', meter has #' . ($r->meter_energy_system_id ?: 'none'));
                }
                if ($hasCommunity && (int) $r->meter_community_id !== (int) $r->new_community_id) {
                    $add('reconnected_community_mismatch', 'Record community #' . $r->new_community_id
                        . ', meter community #' . ($r->meter_community_id ?: 'none'));
                }
            }
        }

        if ($sid !== null && $sid !== self::STATUS_RECONNECTED && $hasCommunity
            && !in_array($sid, self::NEW_COMMUNITY_EXEMPT_STATUSES, true)) {
            if (strcasecmp((string) $r->household_status, self::CONFIRMED_HOUSEHOLD_STATUS) === 0) {
                $add('confirmed_not_reconnected', "Household status is Confirmed; status is {$r->status}, new community {$r->new_community}");
            } else {
                $add('not_reconnected_has_community', "Status is {$r->status} but the new community is {$r->new_community}");
            }
        }

        // Sheet 2
        if (in_array($sid, [self::STATUS_PENDING_OLD, self::STATUS_PENDING_NEW], true) && !$hasCommunity) {
            $add('pending_no_community', "Status is {$r->status} but no new community is set");
        }

        // Sheet 3
        if ($sid === self::STATUS_UNKNOWN && $days !== null && $days > $t['unknown_days']) {
            $add('unknown_stale', "Unknown for {$days} days (limit {$t['unknown_days']})");
        }
        if (in_array($sid, [self::STATUS_PENDING_OLD, self::STATUS_PENDING_NEW], true)
            && $days !== null && $days > $t['pending_days']) {
            $add('pending_stale', "{$r->status} for {$days} days (limit {$t['pending_days']})");
        }

        // Sheet 4
        if (!empty($r->dup_old_ids)) {
            $add('duplicate_old_community', "Same old community ({$r->old_community}) as record " . $ids($r->dup_old_ids));
        }
        if (!empty($r->dup_new_ids)) {
            $add('duplicate_new_community', "Same new community ({$r->new_community}) as record " . $ids($r->dup_new_ids));
        }

        // Sheet 5
        if ($r->times_displaced > 1) {
            $also = (!empty($r->dup_old_ids) || !empty($r->dup_new_ids)) ? ' (also listed under Duplicated entries)' : '';
            $add('repeat_displacement', 'This is the ' . self::ordinal($r->displacement_number)
                . " of {$r->times_displaced} active displacement records for this household" . $also);
        }

        // Sheet 6
        if ($r->is_minimal) {
            $add('minimal_record', 'Only the old community and the date are filled in');
        } elseif ($r->missing_fields) {
            $add('incomplete_record', 'Missing: ' . implode(', ', $r->missing_fields));
        }

        if ($r->days_to_reconnect !== null && $r->days_to_reconnect < 0) {
            $add('date_order', 'Reinstalled ' . abs($r->days_to_reconnect) . ' days before displacement');
        }
        if (!$r->displaced_on) {
            $add('no_displacement_date');
        }
        if ($sid === null) {
            $add('no_status');
        }
        if ($r->members_mismatch) {
            $add('members_mismatch', 'Adults + children = ' . ($r->number_of_adults + $r->number_of_children)
                . ', male + female = ' . ($r->number_of_male + $r->number_of_female));
        }

        return $out;
    }

    /** Flat work list: one line per household per issue, most urgent first. */
    public function issueList(): Collection
    {
        return $this->issueList ??= $this->rows()
            ->flatMap(function ($r) {
                return collect($r->issues)->map(function ($i) use ($r) {
                    $meta = self::ISSUES[$i['key']];

                    return [
                        'key'               => $i['key'],
                        'sheet'             => $meta['sheet'],
                        'label'             => $meta['label'],
                        'severity'          => $meta['severity'],
                        'rank'              => self::SEVERITY_RANK[$meta['severity']],
                        'action'            => $meta['action'],
                        'fields'            => $meta['fields'],
                        'detail'            => $i['detail'],
                        'id'                => $r->id,
                        'household_id'      => $r->household_id,
                        'household'         => $r->household,
                        'phone'             => $r->phone_number,
                        'status'            => $r->status ?? 'No status',
                        'household_status'  => $r->household_status ?? '-',
                        'meter_case'        => $r->meter_case ?? '-',
                        'old_community'     => $r->old_community,
                        'new_community'     => $r->new_community,
                        'displacement_date' => $r->displaced_on?->format('Y-m-d'),
                        'days'              => $r->days_since_displacement,
                        'notes'             => $r->notes,
                    ];
                });
            })
            ->sortBy([['sheet', 'asc'], ['rank', 'asc'], ['label', 'asc'], ['days', 'desc']])
            ->values();
    }

    public function issueCounts(): Collection
    {
        $counts = $this->issueList()->countBy('key');

        return collect(self::ISSUES)
            ->map(fn ($meta, $key) => [
                'key'      => $key,
                'sheet'    => $meta['sheet'],
                'label'    => $meta['label'],
                'severity' => $meta['severity'],
                'action'   => $meta['action'],
                'count'    => (int) ($counts[$key] ?? 0),
            ])
            ->sortBy(fn ($i) => $i['sheet'] * 10 + self::SEVERITY_RANK[$i['severity']])
            ->values();
    }

    // ------------------------------------------------------------------
    // Aggregates
    // ------------------------------------------------------------------

    protected function pct(int|float $n, int|float $d): float
    {
        return $d > 0 ? round($n / $d * 100, 1) : 0.0;
    }

    protected function median(Collection $values): ?float
    {
        $v = $values->sort()->values();
        $c = $v->count();
        if ($c === 0) {
            return null;
        }
        $mid = intdiv($c, 2);

        return $c % 2 ? (float) $v[$mid] : ($v[$mid - 1] + $v[$mid]) / 2;
    }

    public function groupSummary(Collection $rows, string $key): Collection
    {
        return $rows->groupBy(fn ($r) => $r->{$key} ?: '-')->map(function (Collection $g, $name) {
            $by    = fn (int $id) => $g->where('status_id', $id)->count();
            $total = $g->count();
            $rec   = $by(self::STATUS_RECONNECTED);

            return [
                'name'            => (string) $name,
                'total'           => $total,
                'energy_holders'  => $g->where('has_old_meter', true)->pluck('household_id')->unique()->count(),
                'grid'            => $by(self::STATUS_GRID),
                'pending_old'     => $by(self::STATUS_PENDING_OLD),
                'pending_new'     => $by(self::STATUS_PENDING_NEW),
                'unknown'         => $by(self::STATUS_UNKNOWN),
                'reconnected'     => $rec,
                'reconnected_pct' => $this->pct($rec, $total),
                'open'            => $g->where('is_open', true)->count(),
                'overdue'         => $g->where('is_stale', true)->count(),
            ];
        })->sortByDesc('total')->values();
    }

    public function communitiesByRegion(string $region): Collection
    {
        return $this->groupSummary($this->rows()->where('old_region', $region), 'old_community');
    }

    /**
     * Communities of this selection that lost ALL their households: every household has a displacement
     * record from the community and nobody else is registered there now. The date is the day the last one left.
     *
     * Reads all displacement records of the community, not only the filtered ones, so a filter on the
     * new community cannot make a community look empty or full.
     *
     * @return Collection of ['name' => string, 'date' => ?Carbon]
     */
    protected function fullyDisplacedCommunities(): Collection
    {
        $names = $this->rows()->pluck('old_community', 'old_community_id');
        $left  = [];
        $last  = [];

        $records = DB::table('displaced_households')->where('is_archived', 0)
            ->whereIn('old_community_id', $names->keys())
            ->get(['household_id', 'old_community_id', 'displacement_date']);
        foreach ($records as $record) {
            $left[$record->old_community_id][$record->household_id] = true;
            $date = $this->toDate($record->displacement_date);
            if ($date && (!isset($last[$record->old_community_id]) || $date->gt($last[$record->old_community_id]))) {
                $last[$record->old_community_id] = $date;
            }
        }

        $stillThere = [];
        $households = DB::table('households')->where('is_archived', 0)
            ->whereIn('community_id', $names->keys())->get(['id', 'community_id']);
        foreach ($households as $household) {
            if (!isset($left[$household->community_id][$household->id])) {
                $stillThere[$household->community_id] = true;
            }
        }

        return $names->reject(fn ($name, $id) => isset($stillThere[$id]))
            ->map(fn ($name, $id) => ['name' => $name, 'date' => $last[$id] ?? null]);
    }

    /**
     * Households and full communities displaced, per year and per quarter (the last 12 of each).
     * A household is counted once per period; one displaced in two different years counts in both.
     */
    public function displacementPeriods(): array
    {
        $dated = $this->rows()->filter(fn ($r) => $r->displaced_on);
        $full  = $this->fullyDisplacedCommunities();
        $today = Carbon::today();

        $build = function (callable $index, callable $label) use ($dated, $full, $today) {
            $households  = $dated->groupBy(fn ($r) => $index($r->displaced_on))
                ->map(fn ($g) => $g->pluck('household_id')->unique()->count());
            $communities = $full->filter(fn ($c) => $c['date'])->groupBy(fn ($c) => $index($c['date']))
                ->map(fn ($g) => $g->pluck('name')->sort()->values());

            $end     = $index($today);
            $start   = max($end - 11, min($households->keys()->push($end)->min(), $end));
            $periods = [];
            for ($i = $start; $i <= $end; $i++) {
                $names     = $communities->get($i, collect());
                $periods[] = [
                    'label'       => $label($i),
                    'households'  => (int) $households->get($i, 0),
                    'communities' => $names->count(),
                    'names'       => $names->all(),
                ];
            }

            return [
                'periods' => $periods,
                // Records older than the first period or dated in the future: said under the chart.
                'outside' => $dated->filter(fn ($r) => $index($r->displaced_on) < $start || $index($r->displaced_on) > $end)->count(),
            ];
        };

        return [
            'year'    => $build(fn (Carbon $d) => $d->year, fn (int $i) => (string) $i),
            'quarter' => $build(
                fn (Carbon $d) => $d->year * 4 + $d->quarter - 1,
                fn (int $i) => 'Q' . ($i % 4 + 1) . ' ' . substr((string) intdiv($i, 4), -2)
            ),
            'no_date'          => $this->rows()->count() - $dated->count(),
            'full_communities' => $full->count(),
            'communities'      => $this->rows()->pluck('old_community_id')->unique()->count(),
        ];
    }

    /** Everything the dashboard and the Overview sheet need. */
    public function dashboard(): array
    {
        $rows  = $this->rows();
        $total = $rows->count();
        $hh    = $rows->pluck('household_id')->unique()->count();

        $count = fn (int $id) => $rows->where('status_id', $id)->count();

        $statuses = DB::table('displaced_household_statuses')->orderBy('id')->get(['id', 'name'])
            ->map(fn ($s) => [
                'id'    => (int) $s->id,
                'name'  => $s->name,
                'count' => $count((int) $s->id),
                'pct'   => $this->pct($count((int) $s->id), $total),
            ])->values();

        $noStatus = $rows->whereNull('status_id')->count();
        if ($noStatus > 0) {
            $statuses->push(['id' => null, 'name' => 'No status', 'count' => $noStatus, 'pct' => $this->pct($noStatus, $total)]);
        }

        $repeatHouseholds = $rows->where('times_displaced', '>', 1)->pluck('household_id')->unique()->count();

        // Households displaced 1, 2, 3 and 4 or more times (each household counted once).
        $timesByHousehold = $rows->unique('household_id')
            ->countBy(fn ($r) => min($r->times_displaced, 4));
        $times = [];
        foreach ([1, 2, 3, 4] as $n) {
            $times[$n] = (int) ($timesByHousehold[$n] ?? 0);
        }

        $reinstalled = $rows->filter(fn ($r) => $r->days_to_reconnect !== null && $r->days_to_reconnect >= 0)
            ->pluck('days_to_reconnect');

        $bucketLabels = array_merge(array_column(self::BUCKETS, 1), [self::BUCKET_OVERFLOW, self::NOT_REINSTALLED]);
        $periodCounts = $rows->filter(fn ($r) => $r->displaced_on)->countBy('period');
        $withDate     = $rows->filter(fn ($r) => $r->displaced_on)->count();
        $buckets      = collect($bucketLabels)->map(fn ($l) => [
            'label' => $l,
            'count' => (int) ($periodCounts[$l] ?? 0),
            'pct'   => $this->pct((int) ($periodCounts[$l] ?? 0), $withDate),
        ])->values();

        $retrievedCounts = $rows->countBy(fn ($r) => $r->system_retrieved ?: 'Not set');
        $retrieved = collect(['Yes', 'No', 'Destroyed', 'Not set'])->map(fn ($l) => [
            'label' => $l,
            'count' => (int) ($retrievedCounts[$l] ?? 0),
            'pct'   => $this->pct((int) ($retrievedCounts[$l] ?? 0), $total),
        ])->values();

        $months = $rows->filter(fn ($r) => $r->displaced_on)
            ->groupBy(fn ($r) => $r->displaced_on->format('Y-m'))
            ->map(fn ($g, $m) => [
                'month' => $m,
                'label' => Carbon::createFromFormat('Y-m-d', $m . '-01')->format('M y'),
                'count' => $g->count(),
            ])->sortKeys()->take(-12)->values();

        $issueCounts = $this->issueCounts();

        // Count RECORDS, not issue lines: a record with three problems is still one record.
        $issueList        = $this->issueList();
        $withIssue        = $issueList->pluck('id')->unique()->count();
        $needingAction    = $issueList->where('severity', '!=', 'Info')->pluck('id')->unique()->count();
        $urgentRecords    = $issueList->whereIn('severity', ['High', 'Medium'])->pluck('id')->unique()->count();
        $issueByGroup     = $issueList->groupBy('sheet')->map(fn ($g) => $g->pluck('id')->unique()->count());
        $issueSummary = [
            // Households, counted once each however many records or problems they have.
            'households'        => $issueList->pluck('household_id')->unique()->count(),
            'households_pct'    => $this->pct($issueList->pluck('household_id')->unique()->count(), $hh),
            'households_action' => $issueList->where('severity', '!=', 'Info')->pluck('household_id')->unique()->count(),
            'records'     => $withIssue,
            'records_pct' => $this->pct($withIssue, $total),
            'action'      => $needingAction,
            'action_pct'  => $this->pct($needingAction, $total),
            'urgent'      => $urgentRecords,
            'by_group'    => collect(array_keys(self::SHEETS))->mapWithKeys(fn ($n) => [$n => (int) ($issueByGroup[$n] ?? 0)])->all(),
        ];

        return [
            'generated_at' => now()->format('Y-m-d H:i'),
            'thresholds'   => $this->thresholds(),
            'sheets'       => self::SHEETS,
            'kpis' => [
                'total'          => $total,
                'households'     => $hh,
                'open'           => $rows->where('is_open', true)->count(),
                'stale'          => $rows->where('is_stale', true)->count(),
                'reconnected'    => $count(self::STATUS_RECONNECTED),
                'reconnect_rate' => $this->pct($count(self::STATUS_RECONNECTED), $total),
                'grid'           => $count(self::STATUS_GRID),
                'incomplete'     => $rows->filter(fn ($r) => !empty($r->missing_fields))->count(),
                'incomplete_pct' => $this->pct($rows->filter(fn ($r) => !empty($r->missing_fields))->count(), $total),
                'minimal'        => $rows->where('is_minimal', true)->count(),
                'minimal_pct'    => $this->pct($rows->where('is_minimal', true)->count(), $total),
                'repeat'         => $repeatHouseholds,
                'repeat_pct'     => $this->pct($repeatHouseholds, $hh),
                'times'          => $times, // households displaced 1, 2, 3, 4+ times
                'avg_days'       => $reinstalled->isNotEmpty() ? round($reinstalled->avg(), 1) : null,
                'median_days'    => $this->median($reinstalled),
                'not_reinstalled'=> $rows->filter(fn ($r) => $r->displaced_on && !$r->reinstalled_on)->count(),
            ],
            'statuses'     => $statuses,
            'buckets'      => $buckets,
            'retrieved'    => $retrieved,
            'regions'      => $this->groupSummary($rows, 'old_region'),
            'sub_regions'  => $this->groupSummary($rows, 'old_community_sub_region'),
            'periods'      => $this->displacementPeriods(),
            'months'       => $months,
            'issue_counts' => $issueCounts,
            'issue_summary' => $issueSummary,
            'issues'       => $this->issueList(),
            'oldest_open'  => $rows->where('is_open', true)->whereNotNull('days_since_displacement')
                ->sortByDesc('days_since_displacement')->take(8)
                ->map(fn ($r) => [
                    'id'            => $r->id,
                    'household'     => $r->household,
                    'status_id'     => $r->status_id,
                    'status'        => $r->status,
                    'old_community' => $r->old_community,
                    'new_community' => $r->new_community,
                    'days'          => $r->days_since_displacement,
                ])->values(),
        ];
    }
}