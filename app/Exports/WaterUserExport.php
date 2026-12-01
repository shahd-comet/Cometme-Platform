<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class WaterUserExport implements WithMultipleSheets, ShouldAutoSize
{
    use Exportable;

    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function sheets(): array
    {
        $type = $this->request->file_type;

        if ($type === 'all') {
            return [
                new WaterUserHolder($this->request),
                new WaterCommunityHolder($this->request),
                new WaterCommunityNetwork($this->request),
                new WaterIncidentSummaryExport($this->request),
                new WaterIncidentExport($this->request),
            ];
        }

        if ($type === 'requested') {
            return [
                new WaterRequestSystemExport($this->request),
                new WaterIncidentSummaryExport($this->request),
                new WaterIncidentExport($this->request),
            ];
        }

        return [];
    }
}
