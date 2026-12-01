<?php

namespace App\Exports\Agriculture\Analysis\Tracker;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TrackerSheet implements FromArray, WithHeadings, WithTitle, WithStyles, WithColumnFormatting, ShouldAutoSize
{
    use SheetHelpers;

    public function __construct(private array $rows) {}

    public function title(): string
    {
        return 'Tracker';
    }

    public function headings(): array
    {
        return [
            'User',
            'Community',
            'Installation date',
            'Reporting Cohort',
            'Last USS upload',
            'Last USS upload >15 days before date of export',
            'Last water sampling',
            '3-month questionnaire submission date',
            'Last monitoring >2 weeks',
            '3-month questionnaire check',
        ];
    }

    public function array(): array
    {
        $out = [];
        foreach ($this->rows as $i => $r) {
            $n = $i + 2; // row number in Excel

            $out[] = [
                $r['user'],
                $r['community'],
                $this->xlDate($r['installation']),
                $r['cohort'],
                $this->xlDate($r['last_uss']),
                // never uploaded (blank) counts as overdue
                "=IF(\$A$n=\"\",\"\",IF(\$E$n=\"\",\"Yes\",IF(Settings!\$B\$3-\$E$n>Settings!\$B\$4,\"Yes\",\"No\")))",
                $this->xlDate($r['last_water']),
                $this->xlDate($r['last_survey']),
                // based on Last water sampling (G); never sampled counts as overdue
                "=IF(\$A$n=\"\",\"\",IF(\$G$n=\"\",\"Yes\",IF(Settings!\$B\$3-\$G$n>Settings!\$B\$5,\"Yes\",\"No\")))",
                // 3-month questionnaire check: due = installation date + 3 months
                "=IF(\$A$n=\"\",\"\",IF(\$H$n<>\"\",\"Submitted\",IF(\$C$n=\"\",\"No installation date\",IF(Settings!\$B\$3>=EDATE(\$C$n,3),\"Overdue\",\"Not due yet\"))))",
            ];
        }
        return $out;
    }

    public function columnFormats(): array
    {
        return [
            'C' => 'yyyy-mm-dd',
            'E' => 'yyyy-mm-dd',
            'G' => 'yyyy-mm-dd',
            'H' => 'yyyy-mm-dd',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $last = max(count($this->rows) + 1, 2);

        $this->headerStyle($sheet, 'A1:J1', 48);
        $sheet->freezePane('B2');
        $sheet->setAutoFilter("A1:J$last");
        $sheet->getStyle("F2:F$last")->getAlignment()->setHorizontal('center');
        $sheet->getStyle("I2:J$last")->getAlignment()->setHorizontal('center');
        $this->redWhen($sheet, "F2:F$last", ['Yes']);
        $this->redWhen($sheet, "I2:I$last", ['Yes']);
        $this->redWhen($sheet, "J2:J$last", ['Overdue']);

        return [];
    }
}