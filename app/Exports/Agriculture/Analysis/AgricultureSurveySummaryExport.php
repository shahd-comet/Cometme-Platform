<?php

namespace App\Exports\Agriculture\Analysis;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class AgricultureSurveySummaryExport extends StringValueBinder implements FromCollection, WithHeadings, WithTitle, WithCustomValueBinder, WithEvents
{
    use AgricultureSurveySheetStyle;

    protected function columnWidths(): array
    {
        return ['A' => 28, 'B' => 18, 'C' => 18, 'D' => 20, 'E' => 20];
    }

    public function __construct(private Collection $rows)
    {
    }

    public function title(): string
    {
        return 'Community Summary';
    }

    public function headings(): array
    {
        return ['Community', 'Responses', 'Farmers', 'Sheep added', 'Sheep removed'];
    }

    public function collection()
    {
        return $this->rows->groupBy('community_name')->map(function ($rows, $community) {
            $farmers = $rows->map(fn ($row) => filled($row['comet_id'])
                ? 'id:'.$row['comet_id']
                : json_encode([$row['subscriber_name_arabic'], $row['community_name_arabic']]))->unique()->count();

            return [$community, $rows->count(), $farmers,
                $rows->sum(fn ($row) => $this->countValue($row['sheep_added'])),
                $rows->sum(fn ($row) => $this->countValue($row['sheep_removed']))];
        })->values();
    }

    private function countValue($value): float
    {
        return is_numeric($value) && is_finite((float) $value) && (float) $value >= 0 ? (float) $value : 0;
    }

    public function bindValue(Cell $cell, $value = null): bool
    {
        if (is_int($value) || is_float($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);
            return true;
        }
        return parent::bindValue($cell, $value);
    }
}
