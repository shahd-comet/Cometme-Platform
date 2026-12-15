<?php

namespace App\Exports\Energy\System;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SummarySheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnFormatting, ShouldAutoSize
{
    use StylesTable;

    protected $data;

    public function __construct(EnergySystemExportData $data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Summary';
    }

    public function headings(): array
    {
        return ['Energy system', 'Community', 'System type', 'Status', 'Installation year',
            'Rated solar power (kW)', 'Installation cost (₪)', 'Upgrades', 'Last upgrade',
            'Upgrades cost (₪)', 'Lifetime total (₪)'];
    }

    public function collection()
    {
        $rows = $this->data->summaryRows();

        $rows->push([
            'TOTAL (' . $rows->count() . ' systems)', '', '', '', '', $rows->sum(5),
            $rows->sum(6), $rows->sum(7), '', $rows->sum(9), $rows->sum(10),
        ]);

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'F' => '#,##0.00',
            'G' => '#,##0.00',
            'J' => '#,##0.00',
            'K' => '#,##0.00',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $this->styleTable($sheet, 'K');

        return [];
    }
}
