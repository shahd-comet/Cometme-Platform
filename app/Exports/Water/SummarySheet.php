<?php

namespace App\Exports\Water;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SummarySheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnFormatting, ShouldAutoSize
{
    protected $data;

    public function __construct(WaterSystemExportData $data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Summary';
    }

    public function headings(): array
    {
        return ['System', 'Community', 'System type', 'Installation year',
            'Installation cost (₪)', 'Upgrades', 'Upgrades cost (₪)', 'Lifetime total (₪)'];
    }

    public function collection()
    {
        $rows = $this->data->summaryRows();

        // total row
        $rows->push([
            'TOTAL', '', '', '',
            $rows->sum(4), $rows->sum(5), $rows->sum(6), $rows->sum(7),
        ]);

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'E' => '#,##0.00',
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