<?php

namespace App\Exports\Water;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InstallationSheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnFormatting, ShouldAutoSize
{
    protected $data;

    public function __construct(WaterSystemExportData $data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Installation';
    }

    public function headings(): array
    {
        return ['System', 'Community', 'Component', 'Model', 'Brand', 'Units',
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

        // total row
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
        $last = $sheet->getHighestRow();

        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '696CFF']],
        ]);

        $sheet->getStyle("A{$last}:H{$last}")->applyFromArray([
            'font'    => ['bold' => true],
            'borders' => ['top' => ['borderStyle' => 'thin']],
        ]);

        $sheet->freezePane('A2');

        if ($last > 2) {
            $sheet->setAutoFilter('A1:H' . ($last - 1));
        }

        return [];
    }
}