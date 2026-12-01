<?php

namespace App\Exports\Water;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class UpgradesSheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnFormatting
{
    protected $data;

    public function __construct(WaterSystemExportData $data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Upgrades';
    }

    public function headings(): array
    {
        return ['System', 'Community', 'Year', 'Date', 'Description', 'Notes', 'Component',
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

        // total row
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

        // column widths (long text columns are wrapped)
        foreach (['A' => 28, 'B' => 20, 'C' => 8, 'D' => 13, 'E' => 40, 'F' => 40, 'G' => 12,
                  'H' => 30, 'I' => 18, 'J' => 9, 'K' => 17, 'L' => 16] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->getStyle('A1:L1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '696CFF']],
        ]);

        // data rows: top aligned, long text wrapped
        $sheet->getStyle("A2:L{$last}")->getAlignment()->setVertical('top');
        $sheet->getStyle("E2:F{$last}")->getAlignment()->setWrapText(true);

        $sheet->getStyle("A{$last}:L{$last}")->applyFromArray([
            'font'    => ['bold' => true],
            'borders' => ['top' => ['borderStyle' => 'thin']],
        ]);

        $sheet->freezePane('A2');

        if ($last > 2) {
            $sheet->setAutoFilter('A1:L' . ($last - 1));
        }

        return [];
    }
}