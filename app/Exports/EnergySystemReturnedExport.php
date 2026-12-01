<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class EnergySystemReturnedExport implements FromCollection, WithEvents
{
    protected $systems;

    public function __construct($systems)
    {
        $this->systems = $systems;
    }

    public function collection()
    {
        // Empty collection, everything handled in AfterSheet
        return collect([]);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();
                $rowIndex = 1;

                foreach ($this->systems as $system) {

                    $sheet->mergeCells("A{$rowIndex}:I{$rowIndex}");
                    $sheet->setCellValue(
                        "A{$rowIndex}",
                        "System: {$system->system_name} | Reason: {$system->reason_name} | Repository: {$system->repository_name} | Date: {$system->returned_date} | Registered By: {$system->user_name}"
                    );
                    $sheet->getStyle("A{$rowIndex}")->getFont()->setBold(true)->setSize(12);
                    $sheet->getStyle("A{$rowIndex}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9E1F2');
                    $sheet->getStyle("A{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $rowIndex += 2;

                    $headers = [
                        'Component', 'Model', 'Unit Cost', 'Units',
                        'Retrieved by Comet', 'Date retrieved by Comet',
                        'Taken by Residents', 'Damaged', 'Monetary losses'
                    ];

                    $col = 'A';
                    foreach ($headers as $header) {

                        $sheet->setCellValue("{$col}{$rowIndex}", $header);
                        $sheet->getStyle("{$col}{$rowIndex}")->getFont()->setBold(true);
                        $sheet->getStyle("{$col}{$rowIndex}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F2F2');
                        $sheet->getStyle("{$col}{$rowIndex}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                        $sheet->getStyle("{$col}{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $col++;
                    }

                    $rowIndex++;

                    $alternate = false;
                    $totalMonetaryLoss = 0;

                    foreach ($system->components as $component) {

                        $monetaryLoss = ($component->unit_cost ?? 0) * 
                            (($component->number_of_taken_by_residents ?? 0) + ($component->number_of_damaged ?? 0));
                        $totalMonetaryLoss += $monetaryLoss;

                        $col = 'A';
                        $values = [
                            $component->component_type,
                            $component->component_name ?? '-',
                            $component->unit_cost ?? 0,
                            $component->unit ?? 0,
                            $component->number_of_retrieved_by_us ?? 0,
                            $component->date_retrieved_by_us ?? $system->returned_date,
                            $component->number_of_taken_by_residents ?? 0,
                            $component->number_of_damaged ?? 0,
                            $monetaryLoss
                        ];

                        foreach ($values as $val) {
                            $sheet->setCellValue("{$col}{$rowIndex}", $val);

                            $sheet->getStyle("{$col}{$rowIndex}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                            if (is_numeric($val)) {
                                $sheet->getStyle("{$col}{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                            }

                            $col++;
                        }


                        if ($alternate) {
                            $sheet->getStyle("A{$rowIndex}:I{$rowIndex}")
                                ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F9F9F9');
                        }

                        $alternate = !$alternate;
                        $rowIndex++;
                    }

                    $sheet->mergeCells("A{$rowIndex}:H{$rowIndex}");
                    $sheet->setCellValue("A{$rowIndex}", "Total Monetary Losses");
                    $sheet->setCellValue("I{$rowIndex}", $totalMonetaryLoss);


                    $sheet->getStyle("A{$rowIndex}:I{$rowIndex}")->getFont()->setBold(true);
                    $sheet->getStyle("A{$rowIndex}:I{$rowIndex}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF2CC');
                    $sheet->getStyle("I{$rowIndex}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    $rowIndex += 2; 

                    foreach (range('A', 'I') as $col) {
                        $sheet->getColumnDimension($col)->setAutoSize(true);
                    }
                }
            }
        ];
    }
}