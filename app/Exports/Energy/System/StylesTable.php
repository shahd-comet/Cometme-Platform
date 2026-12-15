<?php

namespace App\Exports\Energy\System;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Shared look of the energy export sheets: coloured header, bold total row,
 * frozen header and an auto filter over the data rows.
 */
trait StylesTable
{
    protected function styleTable(Worksheet $sheet, string $lastCol, bool $hasTotalRow = true): void
    {
        $last = $sheet->getHighestRow();

        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => '5B87E5']],
            'alignment' => ['vertical' => 'center'],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        if ($hasTotalRow && $last > 1) {
            $sheet->getStyle("A{$last}:{$lastCol}{$last}")->applyFromArray([
                'font'    => ['bold' => true],
                'fill'    => ['fillType' => 'solid', 'startColor' => ['rgb' => 'EEF3FC']],
                'borders' => ['top' => ['borderStyle' => 'thin']],
            ]);
        }

        $sheet->freezePane('A2');

        $dataEnd = $hasTotalRow ? $last - 1 : $last;
        if ($dataEnd >= 2) {
            $sheet->setAutoFilter("A1:{$lastCol}{$dataEnd}");
        }
    }
}
