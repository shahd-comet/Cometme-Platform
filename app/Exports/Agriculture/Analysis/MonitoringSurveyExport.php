<?php

namespace App\Exports\Agriculture\Analysis;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use DB;

class MonitoringSurveyExport implements FromCollection, WithHeadings, WithTitle, WithEvents
{
    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    /**
     * Get monitoring survey records.
     */
    public function collection()
    {
        // Aggregate survey reasons separately
        $reasons = DB::table('agriculture_monitoring_survey_answers')
            ->select('agriculture_monitoring_survey_id',
                DB::raw("
                    GROUP_CONCAT(
                        DISTINCT answer
                        SEPARATOR ', '
                    ) AS reasons
                ")
            )
            ->groupBy('agriculture_monitoring_survey_id');

        // Main query: one row per survey
        $query = DB::table('agriculture_monitoring_surveys')
            ->join('agriculture_holders', 'agriculture_holders.id', 'agriculture_monitoring_surveys.agriculture_holder_id')
            ->join('communities', 'agriculture_holders.community_id', 'communities.id')
            ->join( 'regions', 'communities.region_id', 'regions.id')
            ->join('sub_regions', 'communities.sub_region_id', 'sub_regions.id')
            ->join('households', 'agriculture_holders.household_id', 'households.id')
            ->join('users', 'agriculture_monitoring_surveys.user_id', 'users.id')
            ->leftJoinSub($reasons, 'survey_reasons', function ($join) {
                $join->on(
                    'survey_reasons.agriculture_monitoring_survey_id',
                    '=',
                    'agriculture_monitoring_surveys.id'
                );
            })
            ->where('agriculture_monitoring_surveys.is_archived', 0)
            ->select(
                'households.english_name as household',
                'communities.english_name as community',
                'regions.english_name as region',
                'sub_regions.english_name as sub_region',
                'agriculture_monitoring_surveys.question',
                'agriculture_monitoring_surveys.answer',
                'survey_reasons.reasons',
                'agriculture_monitoring_surveys.submission_time',
                'users.name as submitted_by',
                'agriculture_monitoring_surveys.notes'
            )
            ->orderBy(
                'agriculture_monitoring_surveys.submission_time',
                'desc'
            );

        return $query->get();
    }

    /**
     * Excel column headings.
     */
    public function headings(): array
    {
        return [
            'Agriculture Holder',
            'Community',
            'Region',
            'Sub Region',
            'Question',
            'Answer',
            'Reason/s',
            'Submission Time',
            'Submission By',
            'Notes'
        ];
    }

    /**
     * Excel worksheet title.
     */
    public function title(): string
    {
        return 'Monitoring Survey';
    }

    /**
     * Excel styling and formatting.
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();

                $highestRow = $sheet->getHighestRow();

                // Freeze the header row
                $sheet->freezePane('A2');

                // Enable filters
                $sheet->setAutoFilter("A1:J{$highestRow}");

                // Custom column widths
                $widths = [
                    'A' => 28,
                    'B' => 22,
                    'C' => 18,
                    'D' => 20,
                    'E' => 40,
                    'F' => 25,
                    'G' => 40,
                    'H' => 23,
                    'I' => 25,
                    'J' => 40,
                ];

                foreach ($widths as $column => $width) {
                    $sheet->getColumnDimension($column)
                        ->setWidth($width);
                }

                // Header styling
                $sheet->getStyle('A1:J1')->applyFromArray([

                    'font' => [
                        'bold' => true,
                        'size' => 11,
                        'color' => [
                            'rgb' => 'FFFFFF'
                        ],
                    ],

                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => [
                            'rgb' => '17365D'
                        ],
                    ],

                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],

                    'borders' => [
                        'bottom' => [
                            'borderStyle' => Border::BORDER_MEDIUM,
                            'color' => [
                                'rgb' => '4472C4'
                            ],
                        ],
                    ],

                ]);

                // Header height
                $sheet->getRowDimension(1)->setRowHeight(35);

                // Body styling
                if ($highestRow > 1) {

                    $sheet->getStyle("A2:J{$highestRow}")
                        ->applyFromArray([

                            'font' => [
                                'name' => 'Calibri',
                                'size' => 10,
                                'color' => [
                                    'rgb' => '333333'
                                ],
                            ],

                            'alignment' => [
                                'vertical' => Alignment::VERTICAL_CENTER,
                                'wrapText' => true,
                            ],

                            'borders' => [
                                'allBorders' => [
                                    'borderStyle' => Border::BORDER_HAIR,
                                    'color' => [
                                        'rgb' => 'D9E2F3'
                                    ],
                                ],
                            ],

                        ]);

                    // Zebra striping
                    for ($row = 2; $row <= $highestRow; $row++) {

                        if ($row % 2 == 0) {

                            $sheet->getStyle("A{$row}:J{$row}")
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setRGB('F2F6FC');

                        }

                        // Row height
                        $sheet->getRowDimension($row)
                            ->setRowHeight(35);
                    }

                    // Center location columns
                    $sheet->getStyle("C2:D{$highestRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Center submission information
                    $sheet->getStyle("H2:I{$highestRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Top alignment for long text
                    $sheet->getStyle("E2:G{$highestRow}")
                        ->getAlignment()
                        ->setVertical(Alignment::VERTICAL_TOP);

                    $sheet->getStyle("J2:J{$highestRow}")
                        ->getAlignment()
                        ->setVertical(Alignment::VERTICAL_TOP);

                }

            },
        ];
    }
}
