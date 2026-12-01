<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class EnergyRequestSystemExport implements WithMultipleSheets, ShouldAutoSize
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
            new EnergyRequestedSummary($this->request),
            new EnergyCompoundHousehold($this->request),
            new EnergyMISCFbs($this->request),
            new FBSUpgradetoMGUsers($this->request),
            new EnergyRelocatedHousehold($this->request),
            new EnergyIncidentExport($this->request),
        ];
    }
}