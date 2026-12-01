<?php

namespace App\Exports\Agriculture\Analysis;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class AgricultureSurveyExport extends StringValueBinder implements FromCollection, WithHeadings, WithMapping, WithCustomValueBinder, WithEvents, WithTitle
{
    use AgricultureSurveySheetStyle;

    protected function columnWidths(): array
    {
        return ['A' => 28, 'B' => 22, 'C' => 18, 'D' => 20, 'E' => 23,
            'F' => 25, 'G' => 18, 'H' => 18, 'I' => 20, 'J' => 25];
    }

    public function __construct(private Collection $rows)
    {
    }

    public function collection()
    {
        return $this->rows;
    }

    public function title(): string
    {
        return 'Survey Responses';
    }

    public function headings(): array
    {
        return ['Farmer', 'Community', 'Comet ID', 'Meter number', 'Survey date',
            'Milk amount rating', 'Sheep added', 'Sheep removed', 'Sheep weight (kg)', 'Submitted at'];
    }

    public function map($row): array
    {
        return [$row['farmer_name'], $row['community_name'], $row['comet_id'],
            $row['meter_number'], $row['survey_date'], $row['milk_amount_arabic'] ?: $row['milk_amount'],
            $this->number($row['sheep_added']), $this->number($row['sheep_removed']),
            $this->number($row['sheep_weight']), $row['submitted_at']];
    }

    public function bindValue(Cell $cell, $value = null): bool
    {
        if (is_int($value) || is_float($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);
            return true;
        }
        return parent::bindValue($cell, $value);
    }

    private function number($value)
    {
        return is_numeric($value) && is_finite((float) $value) ? (float) $value : $value;
    }
}
