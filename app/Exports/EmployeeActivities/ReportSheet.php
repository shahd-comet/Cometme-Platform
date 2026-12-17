<?php

namespace App\Exports\EmployeeActivities;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * One sheet of the employee activity report: rows as given, with bold heading rows,
 * fixed column widths and wrapped text, so long change lists stay readable.
 */
class ReportSheet implements FromArray, WithTitle, WithStyles, WithColumnWidths
{
    /** Excel refuses longer cells. */
    private const MAX_CELL = 32000;

    private string $title;
    private array $rows;
    private array $widths;
    private array $boldRows;
    private ?int $freezeBelow;

    /**
     * @param  array<int, array>  $rows
     * @param  array<string, int>  $widths  column letter => width
     * @param  int[]  $boldRows  1-based row numbers
     * @param  int|null  $freezeBelow  keep rows up to this one visible while scrolling
     */
    public function __construct(string $title, array $rows, array $widths, array $boldRows = [1], ?int $freezeBelow = 1)
    {
        $this->title = $title;
        $this->rows = array_map(function ($row) {
            return array_map([$this, 'cell'], $row);
        }, $rows);
        $this->widths = $widths;
        $this->boldRows = $boldRows;
        $this->freezeBelow = $freezeBelow;
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function columnWidths(): array
    {
        return $this->widths;
    }

    public function styles(Worksheet $sheet)
    {
        $lastColumn = array_key_last($this->widths) ?: 'A';
        $lastRow = max(1, count($this->rows));
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->getAlignment()
            ->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

        if ($this->freezeBelow) {
            $sheet->freezePane('A' . ($this->freezeBelow + 1));
        }

        $styles = [];
        foreach ($this->boldRows as $row) {
            $styles[$row] = ['font' => ['bold' => true]];
        }

        return $styles;
    }

    /**
     * Text typed by employees must never run as a formula (=, + ...).
     */
    private function cell($value)
    {
        if (!is_string($value)) {
            return $value;
        }
        if (mb_strlen($value) > self::MAX_CELL) {
            $value = mb_substr($value, 0, self::MAX_CELL) . ' …';
        }
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) && mb_strlen($value) > 1) {
            $value = ' ' . $value;
        }

        return $value;
    }
}
