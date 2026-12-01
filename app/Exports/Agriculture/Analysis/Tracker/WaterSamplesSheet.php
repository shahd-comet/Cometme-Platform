<?php

namespace App\Exports\Agriculture\Analysis\Tracker;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WaterSamplesSheet implements FromArray, WithHeadings, WithTitle, WithStyles, WithColumnFormatting, ShouldAutoSize
{
    use SheetHelpers;

    public function __construct(private array $rows) {}

    public function title(): string
    {
        return 'Water Samples';
    }

    public function headings(): array
    {
        return ['User', 'Sample date', 'pH', 'EC (µS/cm)', 'TDS (mg/L)', 'Colony (CFU/100 mL)', 'Turbidity (NTU)',
            'pH check', 'EC check', 'TDS check', 'Colony check', 'Turbidity check', 'Overall'];
    }

    public function array(): array
    {
        $out = [];
        foreach ($this->rows as $i => $r) {
            $n = $i + 2;

            $out[] = [
                $r['user_name'],
                $this->xlDate($r['date']),
                $r['ph'], $r['ec'], $r['tds'], $r['colony'], $r['turbidity'],
                "=IF(\$C$n=\"\",\"\",IF(OR(\$C$n<Settings!\$B\$6,\$C$n>Settings!\$B\$7),\"Fail\",\"OK\"))",
                "=IF(\$D$n=\"\",\"\",IF(\$D$n>Settings!\$B\$11,\"Fail\",\"OK\"))",
                "=IF(\$E$n=\"\",\"\",IF(\$E$n>Settings!\$B\$8,\"Fail\",\"OK\"))",
                "=IF(\$F$n=\"\",\"\",IF(\$F$n>Settings!\$B\$9,\"Fail\",\"OK\"))",
                "=IF(\$G$n=\"\",\"\",IF(\$G$n>Settings!\$B\$10,\"Fail\",\"OK\"))",
                "=IF(\$A$n=\"\",\"\",IF(COUNTIF(\$H$n:\$L$n,\"Fail\")>0,\"Action needed\",IF(COUNTIF(\$H$n:\$L$n,\"OK\")=0,\"No data\",\"OK\")))",
            ];
        }
        return $out;
    }

    public function columnFormats(): array
    {
        return ['B' => 'yyyy-mm-dd'];
    }

    public function styles(Worksheet $sheet)
    {
        $last = max(count($this->rows) + 1, 2);

        $this->headerStyle($sheet, 'A1:M1', 36);
        $sheet->freezePane('B2');
        $sheet->setAutoFilter("A1:M$last");
        $sheet->getStyle("H2:M$last")->getAlignment()->setHorizontal('center');
        $this->redWhen($sheet, "H2:L$last", ['Fail']);
        $this->redWhen($sheet, "M2:M$last", ['Action needed']);

        return [];
    }
}