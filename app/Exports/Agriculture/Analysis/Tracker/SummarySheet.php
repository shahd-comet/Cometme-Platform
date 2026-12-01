<?php

namespace App\Exports\Agriculture\Analysis\Tracker;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SummarySheet implements FromArray, WithTitle, WithStyles, WithColumnWidths
{
    use SheetHelpers;

    public function __construct(
        private int $trackerCount,
        private int $waterCount,
        private int $missingCount
    ) {}

    public function title(): string
    {
        return 'Summary';
    }

    public function columnWidths(): array
    {
        return ['A' => 55, 'B' => 16, 'C' => 14];
    }

    public function array(): array
    {
        $t = max($this->trackerCount, 1) + 1; // last Tracker row
        $w = max($this->waterCount, 1) + 1;   // last Water Samples row
        $m = max($this->missingCount, 1) + 1; // last Missing Data row

        // % of users = count / "Users in tracker" (B4)
        $pct = fn ($r) => "=IF(\$B\$4=0,\"\",B$r/\$B\$4)";

        // NOTE: no empty rows - Laravel Excel skips them and would shift every reference.
        return [
            /* 1 */ ['Project Monitoring Summary'],
            /* 2 */ ['Date of export', '=Settings!B3'],
            /* 3 */ ['Indicator', 'Count', '% of users'],
            /* 4 */ ['Users in tracker', "=COUNTA(Tracker!A2:A$t)"],
            /* 5 */ ['USS upload overdue (>15 days, incl. never uploaded)', "=COUNTIF(Tracker!F2:F$t,\"Yes\")", $pct(5)],
            /* 6 */ ['Water sampling overdue (>2 weeks, incl. none recorded)', "=COUNTIF(Tracker!I2:I$t,\"Yes\")", $pct(6)],
            /* 7 */ ['3-month questionnaire overdue', "=COUNTIF(Tracker!J2:J$t,\"Overdue\")", $pct(7)],
            /* 8 */ ['Water samples recorded', "=COUNTA('Water Samples'!A2:A$w)"],
            /* 9 */ ['Water samples needing action', "=COUNTIF('Water Samples'!M2:M$w,\"Action needed\")"],
            /* 10 */ ['Households missing data', 'Count', '% of users'],
            /* 11 */ ['No water sampling', "=COUNTIFS(Tracker!A2:A$t,\"<>\",Tracker!G2:G$t,\"\")", $pct(11)],
            /* 12 */ ['No USS upload', "=COUNTIFS(Tracker!A2:A$t,\"<>\",Tracker!E2:E$t,\"\")", $pct(12)],
            /* 13 */ ['No monitoring survey (3-month questionnaire)', "=COUNTIFS(Tracker!A2:A$t,\"<>\",Tracker!H2:H$t,\"\")", $pct(13)],
            /* 14 */ ['Missing at least one of the three', "=COUNTA('Missing Data'!A2:A$m)", $pct(14)],
            /* 15 */ ['Missing all three', "=COUNTIF('Missing Data'!H2:H$m,3)", $pct(15)],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('B2')->getNumberFormat()->setFormatCode('yyyy-mm-dd');

        $this->headerStyle($sheet, 'A3:C3', 22);
        $this->headerStyle($sheet, 'A10:C10', 22);

        $sheet->getStyle('C4:C15')->getNumberFormat()->setFormatCode('0.0%');
        $sheet->getStyle('A3:C15')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return [];
    }
}