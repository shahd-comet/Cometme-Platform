<?php

namespace App\Exports\Displaced;

use App\Services\DisplacedHouseholdInsights;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Full detail, one row per displaced household.
 * Derived columns (days, period, discrepancies) now come from DisplacedHouseholdInsights,
 * so they match the dashboard and the Action Items sheet.
 */
class DisplacedHouseholdAll implements FromCollection, WithHeadings, WithTitle, WithStyles
{
    private const COLUMN_COUNT = 31; // A..AE

    protected DisplacedHouseholdInsights $insights;

    public function __construct(DisplacedHouseholdInsights $insights)
    {
        $this->insights = $insights;
    }

    public function title(): string
    {
        return 'Displaced Households';
    }

    public function headings(): array
    {
        return [
            'Household',                                          // A
            'Status',                                             // B
            'Old Community',                                      // C
            'New Community',                                      // D
            'Old Compound',                                       // E
            'New Compound',                                       // F
            'Date of displacement',                               // G
            'Reinstallation Date',                                // H
            'Old Meter Number',                                   // I
            'New Meter Number',                                   // J
            'Old Energy System',                                  // K
            'New Energy System',                                  // L
            'Meter Case',                                         // M
            'Household Status',                                   // N
            'Time between displacement and reconnection (Days)',  // O
            'Time between displacement and reconnection (Period)',// P
            'Times Displaced',                                    // Q
            'Displacement No.',                                   // R (1 = first, 2 = second ...)
            'Open Issues',                                        // S
            'Area',                                               // T
            'System Retrieved',                                   // U
            'Old Region',                                         // V
            'New Region',                                         // W
            'Old Sub Region',                                     // X
            'New Sub Region',                                     // Y
            'Number of Male',                                     // Z
            'Number of Female',                                   // AA
            'Number of Adults',                                   // AB
            'Number of Children',                                 // AC
            'Phone Number',                                       // AD
            'Notes',                                              // AE
        ];
    }

    public function collection()
    {
        return $this->insights->rows()->map(function ($r) {
            $issues = collect($r->issues)
                ->map(fn ($i) => DisplacedHouseholdInsights::ISSUES[$i['key']]['label'])
                ->implode('; ');

            return [
                $r->household,
                $r->status ?? 'No status',
                $r->old_community,
                $r->new_community,
                $r->old_compound_name,
                $r->new_compound_name,
                $r->displaced_on?->format('Y-m-d'),
                $r->reinstalled_on?->format('Y-m-d'),
                $r->old_meter_number,
                $r->new_meter_number,
                $r->old_energy_system,
                $r->new_energy_system,
                $r->meter_case,
                $r->household_status,
                $r->days_to_reconnect ?? $r->period,
                $r->period,
                $r->times_displaced,
                $r->displacement_number,
                $issues,
                $r->area,
                $r->system_retrieved,
                $r->old_region,
                $r->new_region,
                $r->old_sub_region,
                $r->new_sub_region,
                $r->number_of_male,
                $r->number_of_female,
                $r->number_of_adults,
                $r->number_of_children,
                $r->phone_number,
                $r->notes,
            ];
        });
    }

    public function styles(Worksheet $sheet)
    {
        $lastCol = Coordinate::stringFromColumnIndex(self::COLUMN_COUNT); // AE
        $last    = max(2, $sheet->getHighestRow());
        $full    = "A1:{$lastCol}{$last}";

        $sheet->setAutoFilter("A1:{$lastCol}1");
        $sheet->freezePane('B2'); // keep the household name visible while scrolling

        $sheet->getStyle($full)->getAlignment()->setVertical('top')->setWrapText(true);

        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF2F5597']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['argb' => 'FFD4D4D8']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(65);

        for ($i = 1; $i <= self::COLUMN_COUNT; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(false)->setWidth(18);
        }
        foreach (['A' => 27, 'B' => 21, 'G' => 19, 'H' => 24, 'M' => 22, 'N' => 22, 'O' => 30, 'P' => 24, 'Q' => 12, 'R' => 12, 'S' => 48, 'AE' => 38] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        // Old-location columns in orange, new-location columns in green.
        $old = ['C', 'E', 'I', 'K', 'V', 'X'];
        $new = ['D', 'F', 'J', 'L', 'W', 'Y'];
        foreach ([['FFFFF1E6', 'FFF9DCC4', $old], ['FFE8F5E9', 'FFCDECCF', $new]] as [$body, $head, $cols]) {
            foreach ($cols as $col) {
                $sheet->getStyle("{$col}2:{$col}{$last}")->getFill()->setFillType('solid')->getStartColor()->setARGB($body);
                $sheet->getStyle("{$col}1")->getFill()->setFillType('solid')->getStartColor()->setARGB($head);
                $sheet->getStyle("{$col}1")->getFont()->getColor()->setARGB('FF1F2937');
            }
        }

        $sheet->getStyle("A2:{$lastCol}{$last}")->getBorders()->getAllBorders()
            ->setBorderStyle('hair')->getColor()->setARGB('FFE4E4E7');

        // "Times Displaced" and "Displacement No." are small numbers: centre them.
        $sheet->getStyle("Q2:R{$last}")->getAlignment()->setHorizontal('center');

        // Highlight rows that have open issues (non-empty "Open Issues" cell).
        $flag = new Conditional();
        $flag->setConditionType(Conditional::CONDITION_CELLIS)
            ->setOperatorType(Conditional::OPERATOR_NOTEQUAL)
            ->addCondition('""');
        $flag->getStyle()->getFill()->setFillType('solid')->getEndColor()->setARGB('FFFDE2E1');
        $flag->getStyle()->getFont()->getColor()->setARGB('FFB42318');
        $sheet->getStyle("S2:S{$last}")->setConditionalStyles([$flag]);

        return [];
    }
}