<?php

namespace App\Exports\Agriculture\Analysis;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AgricultureSurveyWorkbook implements WithMultipleSheets
{
    public function __construct(private Collection $rows)
    {
    }

    public function sheets(): array
    {
        return [new AgricultureSurveySummaryExport($this->rows), new AgricultureSurveyExport($this->rows)];
    }
}
