<?php

namespace App\Exports;
use App\Models\Compound;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use DB;

class DisplacedCommunitySummary implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles, WithEvents
{
    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function collection()
    {
        $compounds = DB::table('compounds')
            ->join('compound_households', 'compound_households.compound_id', 'compounds.id')
            ->join('households', 'compound_households.household_id', 'households.id')
            ->where('households.is_archived', 0)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('displaced_households')
                    ->whereColumn('displaced_households.household_id', 'households.id');
            })
            ->select(
                'compounds.id',
                'compounds.english_name as compound',
                DB::raw('COUNT(CASE WHEN households.household_status_id NOT IN (6, 9, 8, 13) THEN households.id END) as number_of_currently_households')
            )
            ->groupBy('compounds.id')
            ->get();
            

        foreach ($compounds as $compound) {

            $comp = Compound::findOrFail($compound->id);
            $comp->number_of_currently_households = $compound->number_of_currently_households;
            $comp->save();
        }


        $compoundRows = DB::table('displaced_households')
            ->join('communities as old_communities', 'displaced_households.old_community_id', 'old_communities.id')
            ->join('regions', 'old_communities.region_id', 'regions.id')
            ->join('compound_households', 'compound_households.household_id', 'displaced_households.household_id')
            ->join('compounds', function ($join) {
                $join->on('compounds.id', 'compound_households.compound_id')
                    ->on('compounds.community_id', 'old_communities.id');
            })
            ->leftJoin('displaced_communities', 'old_communities.id', 'displaced_communities.community_id')
            ->leftJoin('households', 'compound_households.household_id', 'households.id')

            ->leftJoin('households as total_households', 'compound_households.household_id', 'total_households.id')
            ->leftJoin('all_energy_meters', 'households.id', 'all_energy_meters.household_id')
            ->leftJoin('displaced_household_statuses as dhs', 'displaced_households.displaced_household_status_id', 'dhs.id')
            ->where('displaced_households.is_archived', 0)
            ->select(
                'old_communities.english_name as community',
                'compounds.english_name as compound',
                'regions.english_name as region',
                'displaced_communities.year',
                // Total households
                DB::raw("compounds.number_of_currently_households AS total_households"),
                // Energy users
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN households.is_archived = 0
                            AND households.community_id = displaced_households.old_community_id
                            AND households.household_status_id IN (4,14)
                            AND all_energy_meters.meter_case_id = 1
                        THEN households.id
                    END) AS total_energy_users
                "),
                // Currently displaced households
                DB::raw("
                    COUNT(DISTINCT displaced_households.household_id) AS currently_displaced_households
                "),
                // Unknown
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN dhs.id = 5
                        THEN displaced_households.household_id
                    END) AS unknown
                "),
                // Reconnected
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN dhs.id = 4
                        THEN displaced_households.household_id
                    END) AS reconnected
                "),
                // Connected to grid
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN dhs.id = 1
                        THEN displaced_households.household_id
                    END) AS connected_to_grid
                "),
                // Reconnection pending new
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN dhs.id = 3
                        THEN displaced_households.household_id
                    END) AS reconnection_pending_new
                "),
                // Reconnection pending old
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN dhs.id = 2
                        THEN displaced_households.household_id
                    END) AS reconnection_pending_old
                "),
                // Retrieved count
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN displaced_households.system_retrieved = 'No'
                        THEN displaced_households.household_id
                    END) AS retrieved_count
                ")
            )
            ->groupBy(
                'compounds.id',
                'compounds.english_name',
                'regions.english_name',
                'displaced_communities.year'
            )
            ->get();

        $communitiesRows = DB::table('displaced_households')
            ->join('communities as old_communities', 'displaced_households.old_community_id', 'old_communities.id')
            ->join('regions', 'old_communities.region_id', 'regions.id')
            ->join('households as dis_households', 'displaced_households.household_id', 'dis_households.id')
            ->leftJoin('displaced_communities', 'old_communities.id', 'displaced_communities.community_id')
            ->leftJoin('households', 'old_communities.id', 'households.community_id')
            ->leftJoin('all_energy_meters', 'households.id', 'all_energy_meters.household_id')
            ->leftJoin('displaced_household_statuses as dhs', 'displaced_households.displaced_household_status_id','dhs.id')
            ->where('displaced_households.is_archived', 0)
            ->select(
                'old_communities.english_name as community',
                DB::raw('false as compound'),
                'regions.english_name as region',
                'displaced_communities.year',
                // Total households
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN households.is_archived = 0
                            AND households.household_status_id != 6
                        THEN households.id
                    END) AS total_households
                "),
                // Energy users
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN households.household_status_id IN (4,14)
                            AND all_energy_meters.meter_case_id = 1
                        THEN households.id
                    END) AS total_energy_users
                "),
                // Currently displaced households
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN displaced_households.displaced_household_status_id <> 4
                        THEN displaced_households.household_id
                    END) AS currently_displaced_households
                "),
                // Unknown
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN dhs.id = 5
                        THEN displaced_households.household_id
                    END) AS unknown
                "),
                // Reconnected
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN dhs.id = 4
                        THEN displaced_households.household_id
                    END) AS reconnected
                "),
                // Connected to grid
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN dhs.id = 1
                        THEN displaced_households.household_id
                    END) AS connected_to_grid
                "),
                // Reconnection pending new
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN dhs.id = 3
                        THEN displaced_households.household_id
                    END) AS reconnection_pending_new
                "),
                // Reconnection pending old
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN dhs.id = 2
                        THEN displaced_households.household_id
                    END) AS reconnection_pending_old
                "),
                // Retrieved count
                DB::raw("
                    COUNT(DISTINCT CASE
                        WHEN displaced_households.system_retrieved = 'No'
                        THEN displaced_households.household_id
                    END) AS retrieved_count
                ")
            )

            ->groupBy(
                'old_communities.id',
                'old_communities.english_name',
                'regions.english_name',
                'displaced_communities.year'
            )
            ->get();


        $rows = $compoundRows
            ->merge($communitiesRows)
            ->values();


        return $rows->map(function ($row) {

            $fullyDisplaced = $row->total_households <= 0;

            return [
                'community' => $row->community,
                'compound' => $row->compound ?? '-',
                'region' => $row->region,
                'year' => $row->year,
                'total_households' => $row->total_households,
                'total_energy_users' => $row->total_energy_users,
                'currently_displaced_households' => $row->currently_displaced_households,
                'displacement_status' => $fullyDisplaced
                    ? 'Fully displaced'
                    : 'Partially displaced',
                'unknown' => $row->unknown,
                'reconnected' => $row->reconnected,
                'connected_to_grid' => $row->connected_to_grid,
                'reconnection_pending_new' => $row->reconnection_pending_new,
                'reconnection_pending_old' => $row->reconnection_pending_old,
                'retrieved_count' => $row->retrieved_count,
            ];
        });
    }

    public function title(): string
    {

        return 'Displaced Communities Summary';
    }


    public function headings(): array
    {
        return [
            'Community (Old)',
            'Compound (Old)',
            'Region (Old)',
            'Displacement Year',
            'Currently Remaining Households',
            'Total Energy Households',
            'Currently Displaced Households',
            'Partially/Fully Displacement',
            'Unknown Status',
            'Reconnected to CometMe',
            'Moved to Town - Connected to Grid',
            'Pending Reconnection (New)',
            'Pending Reconnection (Old)',
            'System Taken by Comet'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Header row styling
            1 => [
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],

                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '2F5597']
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();

                // Freeze header
                $sheet->freezePane('A2');

                // Add filter
                $sheet->setAutoFilter($sheet->calculateWorksheetDimension());

                // Center alignment for numeric columns
                $sheet->getStyle('D:F')->getAlignment()->setHorizontal('center');

                // Bold status column
                $sheet->getStyle('A1:M1')->getFont()->setBold(true);
                $sheet->getStyle('H')->getFont()->setBold(true);

                // Conditional coloring (basic UX improvement)
                $rowCount = $sheet->getHighestRow();

                for ($row = 2; $row <= $rowCount; $row++) {

                    $statusCell = $sheet->getCell("H{$row}")->getValue();

                    if ($statusCell === 'Fully displaced') {
                        $sheet->getStyle("H{$row}")
                            ->getFont()
                            ->getColor()
                            ->setRGB('00A650'); // green
                    } else {
                        $sheet->getStyle("H{$row}")
                            ->getFont()
                            ->getColor()
                            ->setRGB('E67E22'); // orange
                    }
                }

                $totalRow = $rowCount + 1;

                // Label
                $sheet->setCellValue("A{$totalRow}", "TOTAL");

                // SUM columns
                $sheet->setCellValue("E{$totalRow}", "=SUM(E2:E{$rowCount})");
                $sheet->setCellValue("F{$totalRow}", "=SUM(F2:F{$rowCount})");
                $sheet->setCellValue("G{$totalRow}", "=SUM(G2:G{$rowCount})");

                $sheet->setCellValue("I{$totalRow}", "=SUM(I2:I{$rowCount})");
                $sheet->setCellValue("J{$totalRow}", "=SUM(J2:J{$rowCount})");
                $sheet->setCellValue("K{$totalRow}", "=SUM(K2:K{$rowCount})");
                $sheet->setCellValue("L{$totalRow}", "=SUM(L2:L{$rowCount})");
                $sheet->setCellValue("M{$totalRow}", "=SUM(M2:M{$rowCount})");
                $sheet->setCellValue("N{$totalRow}", "=SUM(N2:N{$rowCount})");

                // Bold total row
                $sheet->getStyle("A{$totalRow}:N{$totalRow}")
                    ->getFont()
                    ->setBold(true);

            }
        ];
    }
}