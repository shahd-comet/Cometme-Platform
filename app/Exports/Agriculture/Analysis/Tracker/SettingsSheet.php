<?php

namespace App\Exports\Agriculture\Analysis\Tracker;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SettingsSheet implements FromArray, WithTitle, WithStyles, WithColumnWidths
{
    use SheetHelpers;

    public function __construct(private Carbon $exportDate) {}

    public function title(): string
    {
        return 'Settings';
    }

    public function columnWidths(): array
    {
        return ['A' => 38, 'B' => 16, 'C' => 95];
    }

    public function array(): array
    {
        return [
            ['Settings'],
            ['Parameter', 'Value', 'Note'],
            ['Date of export', $this->xlDate($this->exportDate), 'Date this file was exported. Used for the overdue rules.'],
            ['USS upload overdue after (days)', 15, 'Last USS upload more than 15 days before export date.'],
            ['Monitoring overdue after (days)', 14, 'Last monitoring more than 2 weeks before export date.'],
            ['pH minimum', 0],
            ['pH maximum', 10],
            ['TDS maximum (mg/L)', 400],
            ['Colony count maximum (CFU/100 mL)', 5],
            ['Turbidity maximum (NTU)', 6],
            ['EC maximum (µS/cm)', 1500],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $this->headerStyle($sheet, 'A2:C2', 22);
        $sheet->getStyle('B3')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->getStyle('B4:B11')->getFont()->getColor()->setRGB('0000FF'); // editable inputs

        return [];
    }
}