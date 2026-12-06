<?php

namespace App\Exports;

use App\Exports\Incidents\IncidentEquipmentQueryBuilder;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WaterIncidentExport implements
    FromCollection,
    WithHeadings,
    WithTitle,
    ShouldAutoSize,
    WithStyles
{
    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function collection()
    {
        $equipmentRowsSubquery =
            IncidentEquipmentQueryBuilder::getWaterEquipmentRowsSubquery();

        $query = DB::table('all_incidents')
            ->join(
                'all_water_incidents',
                'all_incidents.id',
                '=',
                'all_water_incidents.all_incident_id'
            )
            ->join(
                'communities',
                'all_incidents.community_id',
                '=',
                'communities.id'
            )
            ->leftJoin(
                'regions',
                'communities.region_id',
                '=',
                'regions.id'
            )
            ->leftJoin(
                'sub_regions',
                'communities.sub_region_id',
                '=',
                'sub_regions.id'
            )
            ->join(
                'incidents',
                'all_incidents.incident_id',
                '=',
                'incidents.id'
            )
            ->leftJoin(
                'all_incident_occurred_statuses',
                'all_incidents.id',
                '=',
                'all_incident_occurred_statuses.all_incident_id'
            )
            ->leftJoin(
                'all_incident_statuses',
                'all_incident_statuses.id',
                '=',
                'all_incident_occurred_statuses.all_incident_status_id'
            )
            ->leftJoin(
                'all_water_holders',
                'all_water_holders.id',
                '=',
                'all_water_incidents.all_water_holder_id'
            )
            ->leftJoin(
                'households',
                'all_water_holders.household_id',
                '=',
                'households.id'
            )
            ->leftJoin(
                'public_structures',
                'all_water_holders.public_structure_id',
                '=',
                'public_structures.id'
            )
            ->leftJoin(
                'water_systems',
                'water_systems.id',
                '=',
                'all_water_incidents.water_system_id'
            )
            ->leftJoinSub(
                $equipmentRowsSubquery,
                'damaged_equipment',
                function ($join) {
                    $join->on(
                        'all_water_incidents.id',
                        '=',
                        'damaged_equipment.all_water_incident_id'
                    );
                }
            )
            ->where('all_incidents.is_archived', 0)
            ->where('all_incidents.service_type_id', 2)
            ->where('all_incidents.incident_id', '!=', 4);

        $communityId =
            $this->request->community_id
            ?? $this->request->community
            ?? null;

        if ($communityId) {
            $query->where(
                'all_incidents.community_id',
                $communityId
            );
        }

        $subRegionId =
            $this->request->sub_region_id
            ?? $this->request->sub_region
            ?? null;

        if ($subRegionId) {
            $query->where(
                'communities.sub_region_id',
                $subRegionId
            );
        }

        $regionId = $this->request->region_id ?? null;


        if ($regionId) {

            $query->where('communities.region_id', $regionId);

        }


        $incidentId = $this->request->incident_id ?? null;

        if ($incidentId) {
            $query->where(
                'all_incidents.incident_id',
                $incidentId
            );
        }

        $dateFrom =
            $this->request->date_from
            ?? $this->request->date
            ?? null;

        if ($dateFrom) {
            $query->whereDate(
                'all_incidents.date',
                '>=',
                $dateFrom
            );
        }

        $dateTo = $this->request->date_to ?? null;

        if ($dateTo) {
            $query->whereDate(
                'all_incidents.date',
                '<=',
                $dateTo
            );
        }

        return $query
            ->select([
                'all_incidents.comet_id',

                DB::raw("
                    CASE
                        WHEN households.id IS NOT NULL
                            THEN 'Water User'
                        WHEN public_structures.id IS NOT NULL
                            THEN 'Water Public Structure'
                        WHEN water_systems.id IS NOT NULL
                            THEN 'Water System'
                        ELSE 'Water'
                    END AS agent_type
                "),

                DB::raw("
                    COALESCE(
                        households.english_name,
                        public_structures.english_name,
                        water_systems.name
                    ) AS agent
                "),

                'all_incidents.date as incident_date',
                'communities.english_name as community',
                'regions.english_name as region',
                'sub_regions.english_name as sub_region',
                'incidents.english_name as incident_type',
                'all_incidents.response_date',

                DB::raw("
                    GROUP_CONCAT(
                        DISTINCT all_incident_statuses.status
                        ORDER BY all_incident_statuses.status
                        SEPARATOR ', '
                    ) AS incident_status
                "),

                'damaged_equipment.equipment_source',
                'damaged_equipment.equipment_name',
                'damaged_equipment.equipment_count',
                'damaged_equipment.equipment_cost',
                'damaged_equipment.equipment_total_cost',

                'all_incidents.notes',
                'all_incidents.description',
                'all_incidents.manager_description',

                DB::raw(
                    'COALESCE(households.number_of_adults, 0)
                        as number_of_adults'
                ),

                DB::raw(
                    'COALESCE(households.number_of_children, 0)
                        as number_of_children'
                ),

                DB::raw(
                    'COALESCE(households.number_of_male, 0)
                        as number_of_male'
                ),

                DB::raw(
                    'COALESCE(households.number_of_female, 0)
                        as number_of_female'
                ),
            ])
            ->groupBy(
                'all_incidents.id',
                'damaged_equipment.equipment_row_id'
            )
            ->orderBy('all_incidents.date', 'desc')
            ->orderBy('all_incidents.id', 'desc')
            ->orderBy('damaged_equipment.equipment_row_id')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Ticket ID',
            'Agent Type',
            'User/Public/System',
            'Incident Date',
            'Community',
            'Region',
            'Sub Region',
            'Incident Type',
            'Response Date',
            'Water Incident Status',
            'Equipment Source',
            'Damaged Equipment',
            'Equipment Count',
            'Equipment Cost (ILS)',
            'Total Cost (ILS)',
            'Description of Incident',
            'Description (User - USS)',
            'Description (Manager - USS)',
            '# of Adults',
            '# of Children',
            '# of Males',
            '# of Females',
        ];
    }

    public function title(): string
    {
        return 'Water Incidents';
    }

    public function styles(Worksheet $sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();

        $sheet->setAutoFilter("A1:{$highestColumn}1");

        $sheet->getStyle("A1:{$highestColumn}{$highestRow}")
            ->getAlignment()
            ->setWrapText(true)
            ->setVertical(Alignment::VERTICAL_TOP);

        $highestColumnIndex =
            Coordinate::columnIndexFromString($highestColumn);

        for ($column = 1; $column <= $highestColumnIndex; $column++) {
            $columnLetter =
                Coordinate::stringFromColumnIndex($column);

            $sheet->getColumnDimension($columnLetter)
                ->setWidth(35);
        }

        for ($row = 1; $row <= $highestRow; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(-1);
        }

        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                ],
            ],
        ];
    }
}
