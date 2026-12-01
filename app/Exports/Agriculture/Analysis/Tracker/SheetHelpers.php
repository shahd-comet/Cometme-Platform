<?php

namespace App\Exports\Agriculture\Analysis\Tracker;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

trait SheetHelpers
{
    /** Real Excel date (so the formulas can calculate with it) */
    protected function xlDate($value)
    {
        return $value ? Date::PHPToExcel(Carbon::parse($value)->startOfDay()) : null;
    }

    protected function headerStyle(Worksheet $sheet, string $range, int $height = 40): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2E6B3F']],
            'alignment' => ['wrapText' => true, 'vertical' => 'center', 'horizontal' => 'center'],
        ]);
        $sheet->getRowDimension((int) preg_replace('/\D/', '', explode(':', $range)[0]))->setRowHeight($height);
    }

    /** Red fill when cell equals one of the given texts */
    protected function redWhen(Worksheet $sheet, string $range, array $texts): void
    {
        $rules = [];
        foreach ($texts as $text) {
            $c = new Conditional();
            $c->setConditionType(Conditional::CONDITION_CELLIS)
              ->setOperatorType(Conditional::OPERATOR_EQUAL)
              ->addCondition('"' . $text . '"');
            $c->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setARGB('FFF8CBAD');
            $rules[] = $c;
        }
        $sheet->getStyle($range)->setConditionalStyles($rules);
    }
}