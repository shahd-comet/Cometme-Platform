<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use App\Models\WorkshopCommunity;
use DB;

class AllWorkshopsExport implements
    FromCollection,
    WithHeadings,
    WithTitle,
    ShouldAutoSize,
    WithStyles,
    WithEvents
{
    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function collection()
    {
        $query = DB::table('workshop_communities')

            // Direct community and town
            ->leftJoin(
                'communities',
                'workshop_communities.community_id',
                '=',
                'communities.id'
            )

            ->leftJoin(
                'towns',
                'workshop_communities.town_id',
                '=',
                'towns.id'
            )

            ->leftJoin(
                'regions',
                'communities.region_id',
                '=',
                'regions.id'
            )

            ->leftJoin(
                'regions as town_regions',
                'towns.region_id',
                '=',
                'town_regions.id'
            )

            ->leftJoin(
                'compounds',
                'workshop_communities.compound_id',
                '=',
                'compounds.id'
            )

            ->join(
                'workshop_types',
                'workshop_communities.workshop_type_id',
                '=',
                'workshop_types.id'
            )

            ->leftJoin(
                'households',
                'workshop_communities.household_id',
                '=',
                'households.id'
            )

            ->join(
                'users as lead',
                'workshop_communities.lead_by',
                '=',
                'lead.id'
            )

            // Multiple communities and towns
            ->leftJoin('workshop_multiple_locations', function ($join) {
                $join->on(
                    'workshop_communities.id',
                    '=',
                    'workshop_multiple_locations.workshop_community_id'
                )->where('workshop_multiple_locations.is_archived', 0);
            })

            ->leftJoin(
                'communities as group_communities',
                'workshop_multiple_locations.community_id',
                '=',
                'group_communities.id'
            )

            ->leftJoin(
                'towns as group_towns',
                'workshop_multiple_locations.town_id',
                '=',
                'group_towns.id'
            )

            // Co-trainers
            ->leftJoin(
                'workshop_community_co_trainers',
                'workshop_communities.id',
                '=',
                'workshop_community_co_trainers.workshop_community_id'
            )

            ->leftJoin(
                'users as co_trainers',
                'workshop_community_co_trainers.user_id',
                '=',
                'co_trainers.id'
            )

            // Group households
            ->leftJoin(
                'workshop_group_households',
                'workshop_communities.id',
                '=',
                'workshop_group_households.workshop_community_id'
            )

            ->leftJoin(
                'households as group_households',
                'workshop_group_households.household_id',
                '=',
                'group_households.id'
            )

            // Individual workshop types
            ->leftJoin(
                'workshop_individual_types',
                'workshop_communities.workshop_individual_type_id',
                '=',
                'workshop_individual_types.id'
            )

            ->where('workshop_communities.is_archived', 0)

            ->select(

                'workshop_types.english_name as workshop_type',

                // Column B: Community / Town / Multiple Communities / Multiple Towns
                DB::raw("
                    CASE
                        WHEN workshop_communities.community_id IS NOT NULL
                            THEN communities.english_name

                        WHEN workshop_communities.town_id IS NOT NULL
                            THEN towns.english_name

                        WHEN COUNT(DISTINCT group_communities.id) > 0
                            THEN GROUP_CONCAT(
                                DISTINCT group_communities.english_name
                                ORDER BY group_communities.english_name
                                SEPARATOR ', '
                            )

                        WHEN COUNT(DISTINCT group_towns.id) > 0
                            THEN GROUP_CONCAT(
                                DISTINCT group_towns.english_name
                                ORDER BY group_towns.english_name
                                SEPARATOR ', '
                            )

                        ELSE ''
                    END AS community
                "),

                // Coverage: Keep the original coverage logic
                DB::raw("
                    CASE
                        WHEN workshop_communities.community_id IS NOT NULL
                            THEN 'Single Community'

                        WHEN workshop_communities.town_id IS NOT NULL
                            THEN 'Single Town'

                        WHEN COUNT(DISTINCT group_communities.id) > 0
                            THEN 'Multiple Communities'

                        WHEN COUNT(DISTINCT group_towns.id) > 0
                            THEN 'Multiple Towns'

                        ELSE 'Unknown'
                    END AS coverage
                "),

                // Place: From workshop_communities.workshop_place
                'workshop_communities.workshop_place as place',

                'compounds.english_name as compound',
                DB::raw('IFNULL(regions.english_name, towns.english_name) 
                    as region'),
                'workshop_communities.date',

                // Workshop specific type
                DB::raw("
                    CASE
                        WHEN workshop_communities.workshop_individual_type_id IS NOT NULL
                            AND workshop_communities.workshop_type_id = 6
                        THEN workshop_individual_types.english_name
                        ELSE 'Group'
                    END AS is_household
                "),
 
                // Households
                DB::raw("
                    CONCAT_WS(
                        ', ',
                        households.english_name,
                        GROUP_CONCAT(
                            DISTINCT group_households.english_name
                            SEPARATOR ', '
                        )
                    ) AS households
                "),

                'workshop_communities.number_of_hours',

                // Total participants
                DB::raw("
                    CASE
                        WHEN households.id IS NOT NULL
                            AND workshop_communities.workshop_type_id = 6
                        THEN
                            COALESCE(workshop_communities.number_of_male, 0)
                            + COALESCE(workshop_communities.number_of_female, 0)
                        ELSE
                            COALESCE(workshop_communities.number_of_male, 0)
                            + COALESCE(workshop_communities.number_of_female, 0)
                            + COALESCE(workshop_communities.number_of_youth, 0)
                    END AS total_participants
                "),

                // Number of male
                DB::raw("
                    CASE
                        WHEN households.id IS NOT NULL
                            AND workshop_communities.workshop_type_id = 6
                        THEN 1
                        ELSE workshop_communities.number_of_male
                    END AS number_of_male
                "),

                'workshop_communities.number_of_female',
                'workshop_communities.number_of_youth',

                'lead.name as lead_user_name',

                // Co-trainers
                DB::raw("
                    GROUP_CONCAT(DISTINCT co_trainers.name)
                    AS co_trainer
                "),

                'workshop_communities.lawyer',
                'workshop_communities.notes',
                'workshop_communities.stories'
            )

            ->groupBy('workshop_communities.id');

        // Filter by community
        if ($this->request->community_id) {
            $query->where(
                'communities.id',
                $this->request->community_id
            );
        }

        // Filter by workshop type
        if ($this->request->workshop_type_id) {
            $query->where(
                'workshop_types.id',
                $this->request->workshop_type_id
            );
        }

        // Filter by completed date
        if ($this->request->completed_date) {
            $query->where(
                'workshop_communities.date',
                '>=',
                $this->request->completed_date
            );
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'Workshop Type',
            'Community',
            'Coverage',
            'Place',
            'Compound',
            'Region',
            'Workshop Date',
            'Workshop Specific Type',
            'Household/s',
            '# of Hours',
            'Total Participants',
            '# of Male',
            '# of Female',
            '# of Youth',
            'Lead By',
            'Co-Trainers',
            'Lawyer',
            'Notes',
            'Focus group feedback/stories'
        ];
    }

    public function title(): string
    {
        return 'All Workshops';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();

                $highestRow = $sheet->getHighestRow();

                // Freeze header row
                $sheet->freezePane('A2');

                // Borders
                $sheet->getStyle("A1:S{$highestRow}")
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // Zebra striping
                for ($row = 2; $row <= $highestRow; $row++) {

                    if ($row % 2 == 0) {
                        $sheet->getStyle("A{$row}:S{$row}")
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setRGB('F7F9FC');
                    }
                }

                // Center numeric columns
                $sheet->getStyle("J2:P{$highestRow}")
                    ->getAlignment()
                    ->setHorizontal('center');

                // Highlight participant section
                $sheet->getStyle("K1:O{$highestRow}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB('8A6A0C');

                // Wrap notes and stories
                $sheet->getStyle("R2:S{$highestRow}")
                    ->getAlignment()
                    ->setWrapText(true);

                // Auto row height
                $sheet->getDefaultRowDimension()
                    ->setRowHeight(-1);

                // Vertical alignment
                $sheet->getStyle("A1:S{$highestRow}")
                    ->getAlignment()
                    ->setVertical('center');

                // Header height
                $sheet->getRowDimension(1)->setRowHeight(25);
            },
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->setAutoFilter('A1:S1');

        $sheet->getStyle('A1:S1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
                'color' => [
                    'rgb' => 'FFFFFF'
                ],
            ],

            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'rgb' => '1F4E78'
                ],
            ],

            'alignment' => [
                'horizontal' => 'center',
                'vertical' => 'center',
            ],
        ]);

        return [];
    }
}