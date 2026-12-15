<?php

namespace App\Exports\Energy\System;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * One workbook with three sheets: Summary, Installation and Upgrades.
 *
 *   new EnergySystemCostExport()                          -> all active systems
 *   new EnergySystemCostExport(['system_id' => $id])      -> one system
 *   new EnergySystemCostExport(['community_id' => .., 'energy_type_id' => .., 'year_from' => ..])
 */
class EnergySystemCostExport implements WithMultipleSheets
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        // the sheets share one data object, so each query runs only once
        $data = new EnergySystemExportData($this->filters);

        return [
            new SummarySheet($data),
            new InstallationSheet($data),
            new UpgradesSheet($data),
        ];
    }
}
