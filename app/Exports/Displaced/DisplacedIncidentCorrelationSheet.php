<?php

namespace App\Exports\Displaced;

use App\Services\DisplacedHouseholdInsights;
use App\Services\DisplacedIncidentCorrelation as Correlation;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Conditional;

/**
 * One line per displacement record: what happened (incidents) in the old community and to the household
 * itself in the 30 / 90 / 180 / 365 days BEFORE the displacement date, and in the year after.
 * "Pattern" is the one-word answer: was there an incident-driven lead-up to the displacement?
 */
class DisplacedIncidentCorrelationSheet implements FromCollection, WithHeadings, WithTitle, WithEvents
{
    private const LAST_COL = 'S';

    private const PATTERN_COLORS = [
        Correlation::CLASS_HOUSEHOLD => ['bg' => 'FDE2E1', 'fg' => 'B42318'],
        Correlation::CLASS_LEGAL     => ['bg' => 'EDE9FE', 'fg' => '6D28D9'],
        Correlation::CLASS_MANY      => ['bg' => 'FEF0C7', 'fg' => 'B54708'],
        Correlation::CLASS_SOME      => ['bg' => 'E0F2FE', 'fg' => '026AA2'],
        Correlation::CLASS_NONE      => ['bg' => 'DCFCE7', 'fg' => '15803D'],
        Correlation::CLASS_NO_LOG    => ['bg' => 'EEF0F3', 'fg' => '475467'],
    ];

    protected DisplacedHouseholdInsights $insights;

    public function __construct(DisplacedHouseholdInsights $insights)
    {
        $this->insights = $insights;
    }

    public function title(): string
    {
        return 'Incidents vs displacement';
    }

    public function headings(): array
    {
        return [
            'Household',                                         // A
            'Displacement No.',                                  // B
            'Status',                                            // C
            'Old Community',                                     // D
            'Region (Old)',                                      // E
            'Date of displacement',                              // F
            'Incidents on the household (12 months before)',     // G
            'Community incidents: 30 days before',               // H
            'Community incidents: 90 days before',               // I
            'Community incidents: 180 days before',              // J
            'Community incidents: 12 months before',             // K
            'Days from last community incident to displacement', // L
            'Last incident type',                                // M
            'Most frequent incident type (12 months)',           // N
            'Legal / demolition case before displacement',       // O
            'Community incidents: 12 months after',              // P
            'Incident data covers the 12 months before',         // Q
            'Pattern',                                           // R
            'Record',                                            // S
        ];
    }

    protected function baseUrl(): string
    {
        $root = app()->runningInConsole() ? config('app.url') : request()->root();

        return rtrim($root, '/') . '/displaced-household/';
    }

    public function collection()
    {
        $order = array_flip(array_merge(Correlation::CLASSES, [Correlation::CLASS_NO_DATE]));
        $base  = $this->baseUrl();

        $rows = $this->insights->correlation()->rows()->all();
        usort($rows, function ($a, $b) use ($order) {
            return ($order[$a['class']] <=> $order[$b['class']])
                ?: strcmp((string) $b['displacement_date'], (string) $a['displacement_date']);
        });

        return collect($rows)
            ->map(fn ($r) => [
                $r['household'],
                $r['displacement_number'],
                $r['status'],
                $r['old_community'],
                $r['region'],
                $r['displacement_date'],
                $r['household_incidents'],
                $r['c30'],
                $r['c90'],
                $r['c180'],
                $r['c365'],
                $r['days_since_last'],
                $r['last_type'],
                $r['main_type'],
                $r['legal'] === null ? null : ($r['legal'] ? 'Yes' : 'No'),
                $r['after'],
                $r['covered'] === null ? null : ($r['covered'] ? 'Yes' : 'No'),
                $r['class'],
                '=HYPERLINK("' . $base . $r['id'] . '/edit","Open")',
            ]);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $last  = max(2, $sheet->getHighestRow());
                $lc    = self::LAST_COL;

                $sheet->freezePane('B2');
                $sheet->setAutoFilter("A1:{$lc}{$last}");

                $sheet->getStyle("A1:{$lc}1")->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF2F5597']],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(62);

                $widths = ['A' => 26, 'B' => 13, 'C' => 22, 'D' => 22, 'E' => 18, 'F' => 16, 'G' => 18, 'H' => 14,
                           'I' => 14, 'J' => 14, 'K' => 15, 'L' => 20, 'M' => 28, 'N' => 28, 'O' => 18, 'P' => 15,
                           'Q' => 18, 'R' => 52, 'S' => 10];
                foreach ($widths as $col => $w) {
                    $sheet->getColumnDimension($col)->setWidth($w);
                }

                $sheet->getStyle("A2:{$lc}{$last}")->getAlignment()->setVertical('top')->setWrapText(true);
                $sheet->getStyle("A2:{$lc}{$last}")->getBorders()->getAllBorders()
                    ->setBorderStyle('hair')->getColor()->setRGB('E4E4E7');
                $sheet->getStyle("B2:B{$last}")->getAlignment()->setHorizontal('center');
                $sheet->getStyle("G2:L{$last}")->getAlignment()->setHorizontal('center');
                $sheet->getStyle("O2:Q{$last}")->getAlignment()->setHorizontal('center');
                $sheet->getStyle("S2:S{$last}")->getFont()->setUnderline('single')->getColor()->setRGB('2F5597');

                // One conditional-format rule per pattern instead of styling every cell.
                $rules = [];
                foreach (self::PATTERN_COLORS as $label => $colors) {
                    $rule = new Conditional();
                    $rule->setConditionType(Conditional::CONDITION_CELLIS)
                        ->setOperatorType(Conditional::OPERATOR_EQUAL)
                        ->addCondition('"' . $label . '"');
                    $rule->getStyle()->getFill()->setFillType('solid')->getEndColor()->setRGB($colors['bg']);
                    $rule->getStyle()->getFont()->setBold(true)->getColor()->setRGB($colors['fg']);
                    $rules[] = $rule;
                }
                $sheet->getStyle("R2:R{$last}")->setConditionalStyles($rules);
            },
        ];
    }
}