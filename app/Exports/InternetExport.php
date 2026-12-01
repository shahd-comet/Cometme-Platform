<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class InternetExport implements WithMultipleSheets, ShouldAutoSize
{
    use Exportable;

    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function sheets(): array
    {
        return [
            new newInternetreportfordonors($this->request),
            new InternetMetricsExport($this->request),
            new InternetClustersExport($this->request),
            new InternetContractExport($this->request),
            new InternetUserExport($this->request),
            new InternetIncidentSummaryExport($this->request),
            new InternetIncidentExport($this->request),
        ];
    }
}
