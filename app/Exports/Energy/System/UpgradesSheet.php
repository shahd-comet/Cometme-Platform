<?php

namespace App\Exports\Energy\System;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class UpgradesSheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnFormatting
{
    use StylesTable;

    protected $data;

    public function __construct(EnergySystemExportData $data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Upgrades';
    }

    public function headings(): array
    {
        return ['Energy system', 'Community', 'Year', 'Date', 'Description', 'Notes', 'Component',
            'Model', 'Brand', 'Units', 'Cost per unit (₪)', 'Line total (₪)'];
    }

    public function collection()
    {
        $grand = 0;

        $rows = $this->data->upgradeRows()->map(function ($r) use (&$grand) {
            $line = ($r['units'] === null) ? null : $r['units'] * $r['cost'];
            $grand += $line ?? 0;

            return [
                $r['system'], $r['community'], $r['year'], $r['date'],
                $r['description'], $r['notes'],
                $r['type'], $r['model'], $r['brand'],
                $r['units'], $r['cost'], $line,
            ];
        });

        $rows->push(['TOTAL', '', '', '', '', '', '', '', '', '', '', $grand]);

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'K' => '#,##0.00',
            'L' => '#,##0.00',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $last = $sheet->getHighestRow();

        // fixed widths: long text columns are wrapped instead of stretched
        foreach (['A' => 28, 'B' => 24, 'C' => 8, 'D' => 13, 'E' => 40, 'F' => 40, 'G' => 20,
                  'H' => 30, 'I' => 18, 'J' => 9, 'K' => 17, 'L' => 16] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->getStyle("A2:L{$last}")->getAlignment()->setVertical('top');
        $sheet->getStyle("E2:F{$last}")->getAlignment()->setWrapText(true);

        $this->styleTable($sheet, 'L');

        return [];
    }
}
