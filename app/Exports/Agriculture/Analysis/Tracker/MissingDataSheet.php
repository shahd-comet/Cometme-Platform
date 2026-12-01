<?php

namespace App\Exports\Agriculture\Analysis\Tracker;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MissingDataSheet implements FromArray, WithHeadings, WithTitle, WithStyles, WithColumnFormatting, ShouldAutoSize
{
    use SheetHelpers;

    public function __construct(private array $rows) {}

    public function title(): string
    {
        return 'Missing Data';
    }

    public function headings(): array
    {
        return [
            'User',
            'Community',
            'Installation date',
            'Reporting Cohort',
            'Water sampling',
            'USS upload',
            'Monitoring survey (3-month questionnaire)',
            'Items missing',
        ];
    }

    public function array(): array
    {
        $out = [];
        foreach ($this->rows as $i => $r) {
            $n = $i + 2;

            $out[] = [
                $r['user'],
                $r['community'],
                $this->xlDate($r['installation']),
                $r['cohort'],
                $r['last_water']  ? 'OK' : 'Missing',
                $r['last_uss']    ? 'OK' : 'Missing',
                $r['last_survey'] ? 'OK' : 'Missing',
                "=IF(\$A$n=\"\",\"\",COUNTIF(\$E$n:\$G$n,\"Missing\"))",
            ];
        }
        return $out;
    }

    public function columnFormats(): array
    {
        return ['C' => 'yyyy-mm-dd'];
    }

    public function styles(Worksheet $sheet)
    {
        $last = max(count($this->rows) + 1, 2);

        $this->headerStyle($sheet, 'A1:H1', 48);
        $sheet->freezePane('B2');
        $sheet->setAutoFilter("A1:H$last");
        $sheet->getStyle("E2:H$last")->getAlignment()->setHorizontal('center');
        $this->redWhen($sheet, "E2:G$last", ['Missing']);

        return [];
    }
}