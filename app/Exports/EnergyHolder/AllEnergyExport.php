<?php

namespace App\Exports\EnergyHolder;

use App\Exports\EnergyIncidentExport;
use App\Exports\EnergyIncidentSummaryExport;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AllEnergyExport implements WithMultipleSheets, ShouldAutoSize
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
            // new EnergySummary($this->request),
            new EnergyHolders($this->request),
            new HouseholdMeters($this->request),
            new ActiveEnergyUsers($this->request),
            // new EnergyUsers($this->request),
            // new PublicMeters($this->request),
            // new VendingMeters($this->request),
            new EnergyIncidentSummaryExport($this->request),
            new EnergyIncidentExport($this->request),
        ];
    }
}
