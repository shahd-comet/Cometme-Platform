<?php

namespace App\Exports\Displaced;

use App\Services\CommunityStatusSync;
use App\Services\DisplacedHouseholdInsights;
use App\Services\DisplacedMeterSync;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DisplacedHouseholdExport implements WithMultipleSheets
{
    use Exportable;

    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    /**
     * Overview, then one sheet per action-item group, then the community summary and full detail.
     * Sheets that use the insights object share one query.
     */
    public function sheets(): array
    {
        // Reconnected records with an empty new meter / energy system take them from all_energy_meters
        // (and are saved) before any sheet reads the data.
        (new DisplacedMeterSync())->run();

        // Communities become Active / Displaced from the status of their households.
        (new CommunityStatusSync())->syncAll();

        $insights = DisplacedHouseholdInsights::fromRequest($this->request);

        $sheets = [new DisplacedHouseholdOverview($insights)];

        foreach (array_keys(DisplacedHouseholdInsights::SHEETS) as $number) {
            $sheets[] = new DisplacedActionItems($insights, $number);
        }

        $sheets[] = new DisplacedIncidentCorrelationSheet($insights);
        $sheets[] = new DisplacedCommunitySummary($this->request);
        $sheets[] = new DisplacedHouseholdAll($insights);

        return $sheets;
    }
}