<?php

namespace App\Exports\Displaced;

use App\Services\CommunityStatusSync;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Speed notes (this sheet was the main cause of the export timing out):
 *  - The community query used to join EVERY household of the community to EVERY displaced
 *    household (rows = displaced x households x meters). It is now split into two small
 *    grouped queries (displaced stats, household stats) that are merged in PHP.
 *  - Row colouring is done with 3 conditional-format rules instead of a loop that styled
 *    cells one by one.
 *  - ShouldAutoSize is gone (it measures every cell); widths are fixed.
 *  - Still no database writes, and the TOTAL row only adds community-level rows.
 *
 * Years: one row per community and one row per compound. "Displacement Year" is the first year in
 * which its households were displaced (taken from displacement_date). When the displacement happened
 * in more than one year the other years are listed in "Second Displacement Year". A compound shows its
 * own years, so it can differ from its community. If no displacement date exists the years recorded in
 * displaced_communities are used.
 *
 * Partially / Fully displaced: Fully = no active household (Served, or Served no meter) is left in the
 * community (compound), otherwise Partially. This is the same rule that sets the community status.
 */
class DisplacedCommunitySummary implements FromCollection, WithHeadings, WithTitle, WithStyles, WithEvents
{
    private const TOTAL_LABEL = '(Community total)';
    private const LAST_COL    = 'Q';

    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function title(): string
    {
        return 'Displaced Communities Summary';
    }

    public function headings(): array
    {
        return [
            'Community (Old)',                   // A
            'Compound (Old)',                    // B
            'Region (Old)',                      // C
            'Displacement Year',                 // D
            'Second Displacement Year',          // E
            'Currently Remaining Households',    // F
            'Total Energy Households',           // G
            'All Displaced Households',          // H
            'Currently Displaced Households',    // I
            'Partially/Fully Displacement',      // J
            'Unknown Status',                    // K
            'Reconnected to CometMe',            // L
            '% Reconnected',                     // M
            'Moved to Town - Connected to Grid', // N
            'Pending Reconnection (New)',        // O
            'Pending Reconnection (Old)',        // P
            'System Taken by Comet',             // Q
        ];
    }

    /** Status counters over displaced_households. */
    protected function statusSelects(): array
    {
        $countIf = fn (string $when, string $alias) => DB::raw(
            "COUNT(DISTINCT CASE WHEN {$when} THEN displaced_households.household_id END) AS {$alias}"
        );

        return [
            DB::raw('COUNT(DISTINCT displaced_households.household_id) AS all_displaced'),
            $countIf('COALESCE(displaced_households.displaced_household_status_id, 0) <> 4', 'currently_displaced_households'),
            $countIf('displaced_households.displaced_household_status_id = 5', 'unknown'),
            $countIf('displaced_households.displaced_household_status_id = 4', 'reconnected'),
            $countIf('displaced_households.displaced_household_status_id = 1', 'connected_to_grid'),
            $countIf('displaced_households.displaced_household_status_id = 3', 'reconnection_pending_new'),
            $countIf('displaced_households.displaced_household_status_id = 2', 'reconnection_pending_old'),
            $countIf("displaced_households.system_retrieved = 'No'", 'retrieved_count'),
            // "2023,2024": the years in which these households were displaced (empty dates are ignored).
            DB::raw("GROUP_CONCAT(DISTINCT YEAR(NULLIF(displaced_households.displacement_date, '0000-00-00'))) AS displacement_years"),
        ];
    }

    protected function displacedCommunityIds()
    {
        return fn ($q) => $q->select('old_community_id')->from('displaced_households')->where('is_archived', 0);
    }

    /**
     * "2023,2024,2025" => [2023, '2024, 2025'] (first year, the other years).
     * Falls back to the years recorded in displaced_communities when no household has a date.
     */
    protected function splitYears(?string $csv, array $fallback): array
    {
        $years = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) $csv)))));
        sort($years);

        if (!$years) {
            $years = $fallback;
        }

        return [
            $years[0] ?? null,
            count($years) > 1 ? implode(', ', array_slice($years, 1)) : null,
        ];
    }

    public function collection()
    {
        $recordedYears = DB::table('displaced_communities')->get()->groupBy('community_id');

        $fallbackYears = function ($communityId) use ($recordedYears) {
            return ($recordedYears->get($communityId) ?? collect())
                ->pluck('year')->map(fn ($y) => (int) $y)->filter()->unique()->sort()->values()->all();
        };

        $activeStatuses = CommunityStatusSync::ACTIVE_HOUSEHOLD_STATUSES;

        // ---- Compound level -------------------------------------------------
        // Households still living in each compound (never displaced, still active).
        $remaining = DB::table('compound_households as ch')
            ->join('households as h', 'h.id', '=', 'ch.household_id')
            ->join('compounds as cc', 'cc.id', '=', 'ch.compound_id')
            ->whereIn('cc.community_id', $this->displacedCommunityIds())
            ->where('h.is_archived', 0)
            ->whereNotIn('h.household_status_id', [6, 9, 8, 13])
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('displaced_households as d')->whereColumn('d.household_id', 'h.id');
            })
            ->select('ch.compound_id', DB::raw('COUNT(DISTINCT h.id) as remaining'))
            ->groupBy('ch.compound_id');

        // Active households (Served / Served no meter) still in the compound: decides Partially / Fully.
        $activeRemaining = DB::table('compound_households as ch')
            ->join('households as h', 'h.id', '=', 'ch.household_id')
            ->join('compounds as cc', 'cc.id', '=', 'ch.compound_id')
            ->whereIn('cc.community_id', $this->displacedCommunityIds())
            ->where('ch.is_archived', 0)
            ->where('h.is_archived', 0)
            ->whereColumn('h.community_id', 'cc.community_id')
            ->whereIn('h.household_status_id', $activeStatuses)
            ->select('ch.compound_id', DB::raw('COUNT(DISTINCT h.id) as active_remaining'))
            ->groupBy('ch.compound_id');

        $compoundRows = DB::table('displaced_households')
            ->join('communities as old_communities', 'displaced_households.old_community_id', 'old_communities.id')
            ->join('regions', 'old_communities.region_id', 'regions.id')
            ->join('compound_households', 'compound_households.household_id', 'displaced_households.household_id')
            ->join('compounds', function ($join) {
                $join->on('compounds.id', 'compound_households.compound_id')
                    ->on('compounds.community_id', 'old_communities.id');
            })
            ->leftJoin('households', 'compound_households.household_id', 'households.id')
            ->leftJoin('all_energy_meters', 'households.id', 'all_energy_meters.household_id')
            ->leftJoinSub($remaining, 'rem', 'rem.compound_id', 'compounds.id')
            ->leftJoinSub($activeRemaining, 'act', 'act.compound_id', 'compounds.id')
            ->where('displaced_households.is_archived', 0)
            ->select(array_merge([
                'old_communities.id as community_id',
                'old_communities.english_name as community',
                'compounds.english_name as compound',
                'regions.english_name as region',
                DB::raw('COALESCE(rem.remaining, 0) AS total_households'),
                DB::raw('COALESCE(act.active_remaining, 0) AS active_remaining'),
                DB::raw("COUNT(DISTINCT CASE
                    WHEN households.is_archived = 0
                        AND households.community_id = displaced_households.old_community_id
                        AND households.household_status_id IN (4,14)
                        AND all_energy_meters.meter_case_id = 1
                    THEN households.id END) AS total_energy_users"),
            ], $this->statusSelects()))
            ->groupBy(
                'compounds.id',
                'compounds.english_name',
                'old_communities.id',
                'old_communities.english_name',
                'regions.english_name',
                'rem.remaining',
                'act.active_remaining'
            )
            ->get();

        // ---- Community level: two small queries instead of one huge join -----
        $displacedStats = DB::table('displaced_households')
            ->join('communities as old_communities', 'displaced_households.old_community_id', 'old_communities.id')
            ->join('regions', 'old_communities.region_id', 'regions.id')
            ->where('displaced_households.is_archived', 0)
            ->select(array_merge([
                'old_communities.id as community_id',
                'old_communities.english_name as community',
                DB::raw("'" . self::TOTAL_LABEL . "' as compound"),
                'regions.english_name as region',
            ], $this->statusSelects()))
            ->groupBy('old_communities.id', 'old_communities.english_name', 'regions.english_name')
            ->get();

        $householdStats = DB::table('households')
            ->leftJoin('all_energy_meters', 'all_energy_meters.household_id', 'households.id')
            ->whereIn('households.community_id', $this->displacedCommunityIds())
            ->select(
                'households.community_id',
                DB::raw('COUNT(DISTINCT CASE
                    WHEN households.is_archived = 0 AND households.household_status_id != 6
                    THEN households.id END) AS total_households'),
                DB::raw('COUNT(DISTINCT CASE
                    WHEN households.is_archived = 0 AND households.household_status_id IN (' . implode(',', $activeStatuses) . ')
                    THEN households.id END) AS active_remaining'),
                DB::raw('COUNT(DISTINCT CASE
                    WHEN households.household_status_id IN (4,14) AND all_energy_meters.meter_case_id = 1
                    THEN households.id END) AS total_energy_users')
            )
            ->groupBy('households.community_id')
            ->get()
            ->keyBy('community_id');

        $communityRows = $displacedStats->map(function ($r) use ($householdStats) {
            $h = $householdStats->get($r->community_id);
            $r->total_households   = $h->total_households ?? 0;
            $r->active_remaining   = $h->active_remaining ?? 0;
            $r->total_energy_users = $h->total_energy_users ?? 0;

            return $r;
        });

        return $compoundRows->merge($communityRows)
            ->map(function ($r) use ($fallbackYears) {
                $isTotal = $r->compound === self::TOTAL_LABEL;
                $all     = (int) $r->all_displaced;
                $rec     = (int) $r->reconnected;

                [$firstYear, $otherYears] = $this->splitYears($r->displacement_years ?? null, $fallbackYears($r->community_id));

                return [
                    'sort'       => $r->community . '|' . ($isTotal ? '0' : '1') . '|' . $r->compound,
                    'community'  => $r->community,
                    'compound'   => $r->compound,
                    'region'     => $r->region,
                    'year'       => $firstYear,
                    'year2'      => $otherYears,
                    'remaining'  => (int) $r->total_households,
                    'energy'     => (int) $r->total_energy_users,
                    'all'        => $all,
                    'current'    => (int) $r->currently_displaced_households,
                    'status'     => (int) $r->active_remaining <= 0 ? 'Fully displaced' : 'Partially displaced',
                    'unknown'    => (int) $r->unknown,
                    'reconn'     => $rec,
                    'reconn_pct' => $all > 0 ? $rec / $all : 0,
                    'grid'       => (int) $r->connected_to_grid,
                    'pend_new'   => (int) $r->reconnection_pending_new,
                    'pend_old'   => (int) $r->reconnection_pending_old,
                    'retrieved'  => (int) $r->retrieved_count,
                ];
            })
            ->sortBy('sort')
            ->map(fn ($r) => array_values(array_diff_key($r, ['sort' => 1])))
            ->values();
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font'      => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => '2F5597']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            ],
        ];
    }

    protected function rule(string $type, string $operator, string $condition, array $style): Conditional
    {
        $c = new Conditional();
        $c->setConditionType($type)->addCondition($condition);
        if ($operator !== '') {
            $c->setOperatorType($operator);
        }
        if (isset($style['fill'])) {
            $c->getStyle()->getFill()->setFillType('solid')->getEndColor()->setRGB($style['fill']);
        }
        if (isset($style['color'])) {
            $c->getStyle()->getFont()->getColor()->setRGB($style['color']);
        }
        if (!empty($style['bold'])) {
            $c->getStyle()->getFont()->setBold(true);
        }

        return $c;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $last  = $sheet->getHighestRow();
                $lc    = self::LAST_COL;

                $widths = ['A' => 26, 'B' => 24, 'C' => 18, 'D' => 14, 'E' => 16, 'F' => 18, 'G' => 16, 'H' => 16,
                           'I' => 18, 'J' => 20, 'K' => 14, 'L' => 16, 'M' => 14, 'N' => 18, 'O' => 16, 'P' => 16,
                           'Q' => 16];
                foreach ($widths as $col => $w) {
                    $sheet->getColumnDimension($col)->setWidth($w);
                }

                $sheet->freezePane('C2');
                $sheet->setAutoFilter("A1:{$lc}{$last}");
                $sheet->getRowDimension(1)->setRowHeight(48);

                $sheet->getStyle("D2:I{$last}")->getAlignment()->setHorizontal('center');
                $sheet->getStyle("K2:Q{$last}")->getAlignment()->setHorizontal('center');
                $sheet->getStyle("M2:M{$last}")->getNumberFormat()->setFormatCode('0.0%');
                $sheet->getStyle("J2:J{$last}")->getFont()->setBold(true);

                // Three rules replace the old per-row loop.
                $sheet->getStyle("J2:J{$last}")->setConditionalStyles([
                    $this->rule(Conditional::CONDITION_CELLIS, Conditional::OPERATOR_EQUAL, '"Fully displaced"', ['color' => '00A650']),
                    $this->rule(Conditional::CONDITION_CELLIS, Conditional::OPERATOR_EQUAL, '"Partially displaced"', ['color' => 'E67E22']),
                ]);
                $sheet->getStyle("A2:{$lc}{$last}")->setConditionalStyles([
                    $this->rule(Conditional::CONDITION_EXPRESSION, '', '$B2="' . self::TOTAL_LABEL . '"', ['fill' => 'F3F6FB', 'bold' => true]),
                ]);

                // Totals: community-level rows only, otherwise compounds are counted twice.
                $total = $last + 1;
                $label = self::TOTAL_LABEL;
                $sheet->setCellValue("A{$total}", 'TOTAL (all communities)');
                foreach (['F', 'G', 'H', 'I', 'K', 'L', 'N', 'O', 'P', 'Q'] as $col) {
                    $sheet->setCellValue(
                        "{$col}{$total}",
                        "=SUMIF(\$B\$2:\$B\${$last},\"{$label}\",{$col}2:{$col}{$last})"
                    );
                }
                $sheet->setCellValue("M{$total}", "=IF(H{$total}>0,L{$total}/H{$total},0)");
                $sheet->getStyle("M{$total}")->getNumberFormat()->setFormatCode('0.0%');

                $totalStyle = $sheet->getStyle("A{$total}:{$lc}{$total}");
                $totalStyle->getFont()->setBold(true);
                $totalStyle->getBorders()->getTop()->setBorderStyle('medium');
                $sheet->getStyle("F{$total}:{$lc}{$total}")->getAlignment()->setHorizontal('center');
            },
        ];
    }
}