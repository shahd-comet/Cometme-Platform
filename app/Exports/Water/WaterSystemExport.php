<?php

namespace App\Exports\Water;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * One workbook with three sheets: Summary, Installation and Upgrades.
 *
 *   new WaterSystemExport()      -> all systems
 *   new WaterSystemExport($id)   -> one system
 */
class WaterSystemExport implements WithMultipleSheets
{
    protected $systemId;

    public function __construct($systemId = null)
    {
        $this->systemId = $systemId;
    }

    public function sheets(): array
    {
        // the sheets share one data object, so each query runs only once
        $data = new WaterSystemExportData($this->systemId);

        return [
            new SummarySheet($data),
            new InstallationSheet($data),
            new UpgradesSheet($data),
        ];
    }
}