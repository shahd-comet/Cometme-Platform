<?php

namespace App\Exports\Energy\System;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InstallationSheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnFormatting, ShouldAutoSize
{
    use StylesTable;

    protected $data;

    public function __construct(EnergySystemExportData $data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Installation';
    }

    public function headings(): array
    {
        return ['Energy system', 'Community', 'Component', 'Model', 'Brand', 'Units',
            'Cost per unit (₪)', 'Line total (₪)'];
    }

    public function collection()
    {
        $grand = 0;

        $rows = $this->data->installationRows()->map(function ($r) use (&$grand) {
            $line = $r['units'] * $r['cost'];
            $grand += $line;

            return [$r['system'], $r['community'], $r['type'], $r['model'], $r['brand'],
                $r['units'], $r['cost'], $line];
        });

        $rows->push(['TOTAL', '', '', '', '', '', '', $grand]);

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'G' => '#,##0.00',
            'H' => '#,##0.00',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $this->styleTable($sheet, 'H');

        return [];
    }
}
