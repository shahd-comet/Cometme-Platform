<?php

namespace App\Exports\Displaced;

use App\Services\DisplacedHouseholdInsights;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Conditional;

/**
 * One sheet per action-item group (see DisplacedHouseholdInsights::SHEETS).
 * One line per household per issue, most urgent first.
 * The "Record" link opens displaced-household/{id}/edit?issue=... on the real site.
 */
class DisplacedActionItems implements FromCollection, WithHeadings, WithTitle, WithEvents
{
    private const LAST_COL = 'P';

    private const SEVERITY_COLORS = [
        'High'   => ['bg' => 'FDE2E1', 'fg' => 'B42318'],
        'Medium' => ['bg' => 'FEF0C7', 'fg' => 'B54708'],
        'Low'    => ['bg' => 'E0F2FE', 'fg' => '026AA2'],
        'Info'   => ['bg' => 'EEF0F3', 'fg' => '475467'],
    ];

    protected DisplacedHouseholdInsights $insights;
    protected int $sheet;

    /** @param int $sheet key of DisplacedHouseholdInsights::SHEETS */
    public function __construct(DisplacedHouseholdInsights $insights, int $sheet = 1)
    {
        $this->insights = $insights;
        $this->sheet    = $sheet;
    }

    public function title(): string
    {
        return DisplacedHouseholdInsights::SHEETS[$this->sheet]['title'];
    }

    public function headings(): array
    {
        return [
            'Priority',                 // A
            'Issue',                    // B
            'Household',                // C
            'Phone Number',             // D
            'Status',                   // E
            'Household Status',         // F
            'Meter Case',               // G
            'Old Community',            // H
            'New Community',            // I
            'Date of displacement',     // J
            'Days since displacement',  // K
            'Details',                  // L
            'Suggested action',         // M
            'Fields to update',         // N
            'Notes',                    // O
            'Record',                   // P
        ];
    }

    /**
     * Site address used in the links. A web request uses the address the user is on (so the link
     * is right on the live server whatever APP_URL says); a queued or console export falls back
     * to APP_URL, which must be the live address.
     */
    protected function baseUrl(): string
    {
        $root = app()->runningInConsole() ? config('app.url') : request()->root();

        return rtrim($root, '/') . '/displaced-household/';
    }

    public function collection()
    {
        $list = $this->insights->issueList()->where('sheet', $this->sheet);

        // Duplicates and repeat displacements read best with each household's records together.
        if (in_array($this->sheet, [4, 5], true)) {
            $list = $list->sortBy([['household', 'asc'], ['displacement_date', 'asc'], ['id', 'asc']]);
        }

        $base = $this->baseUrl();

        return $list->values()->map(fn ($i) => [
            $i['severity'],
            $i['label'],
            $i['household'],
            $i['phone'],
            $i['status'],
            $i['household_status'],
            $i['meter_case'],
            $i['old_community'],
            $i['new_community'],
            $i['displacement_date'],
            $i['days'],
            $i['detail'],
            $i['action'],
            $i['fields'],
            $i['notes'],
            '=HYPERLINK("' . $base . $i['id'] . '/edit?issue=' . $i['key'] . '","Open")',
        ]);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $last  = max(2, $sheet->getHighestRow());
                $lc    = self::LAST_COL;

                $sheet->freezePane('C2');
                $sheet->setAutoFilter("A1:{$lc}{$last}");

                $sheet->getStyle("A1:{$lc}1")->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF2F5597']],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(34);

                $widths = ['A' => 11, 'B' => 42, 'C' => 26, 'D' => 16, 'E' => 24, 'F' => 18, 'G' => 18, 'H' => 22,
                           'I' => 22, 'J' => 16, 'K' => 14, 'L' => 46, 'M' => 44, 'N' => 44, 'O' => 30, 'P' => 10];
                foreach ($widths as $col => $w) {
                    $sheet->getColumnDimension($col)->setWidth($w);
                }

                $sheet->getStyle("A2:{$lc}{$last}")->getAlignment()->setVertical('top')->setWrapText(true);
                $sheet->getStyle("A2:{$lc}{$last}")->getBorders()->getAllBorders()
                    ->setBorderStyle('hair')->getColor()->setRGB('E4E4E7');
                $sheet->getStyle("K2:K{$last}")->getAlignment()->setHorizontal('center');
                $sheet->getStyle("P2:P{$last}")->getFont()->setUnderline('single')->getColor()->setRGB('2F5597');

                // Four conditional-format rules instead of styling thousands of cells one by one.
                $rules = [];
                foreach (self::SEVERITY_COLORS as $label => $colors) {
                    $rule = new Conditional();
                    $rule->setConditionType(Conditional::CONDITION_CELLIS)
                        ->setOperatorType(Conditional::OPERATOR_EQUAL)
                        ->addCondition('"' . $label . '"');
                    $rule->getStyle()->getFill()->setFillType('solid')->getEndColor()->setRGB($colors['bg']);
                    $rule->getStyle()->getFont()->setBold(true)->getColor()->setRGB($colors['fg']);
                    $rules[] = $rule;
                }
                $sheet->getStyle("A2:A{$last}")->setConditionalStyles($rules);
                $sheet->getStyle("A2:A{$last}")->getAlignment()->setHorizontal('center');
            },
        ];
    }
}