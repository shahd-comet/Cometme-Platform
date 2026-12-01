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

class InternetIncidentExport implements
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
            IncidentEquipmentQueryBuilder::getInternetEquipmentRowsSubquery();

        $query = DB::table('all_incidents')
            ->join(
                'all_internet_incidents',
                'all_incidents.id',
                '=',
                'all_internet_incidents.all_incident_id'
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
                'internet_users',
                'internet_users.id',
                '=',
                'all_internet_incidents.internet_user_id'
            )
            ->leftJoin(
                'households',
                'households.id',
                '=',
                'internet_users.household_id'
            )
            ->leftJoin(
                'public_structures',
                'public_structures.id',
                '=',
                'internet_users.public_structure_id'
            )
            ->leftJoin(
                'internet_system_communities',
                'internet_system_communities.community_id',
                '=',
                'all_internet_incidents.community_id'
            )
            ->leftJoin(
                'internet_systems',
                'internet_systems.id',
                '=',
                'internet_system_communities.internet_system_id'
            )
            ->leftJoinSub(
                $equipmentRowsSubquery,
                'damaged_equipment',
                function ($join) {
                    $join->on(
                        'all_internet_incidents.id',
                        '=',
                        'damaged_equipment.all_internet_incident_id'
                    );
                }
            )
            ->where('all_incidents.is_archived', 0)
            ->where('all_incidents.service_type_id', 3)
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

        $data = $query
            ->select([
                'all_incidents.comet_id',

                DB::raw("
                    CASE
                        WHEN households.id IS NOT NULL
                            THEN 'Internet User'
                        WHEN public_structures.id IS NOT NULL
                            THEN 'Internet Public Structure'
                        WHEN internet_systems.id IS NOT NULL
                            THEN 'Internet System'
                        ELSE 'Internet'
                    END AS agent_type
                "),

                DB::raw("
                    COALESCE(
                        households.english_name,
                        public_structures.english_name,
                        internet_systems.system_name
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
                'damaged_equipment.network_component_id',
                'damaged_equipment.network_component_type',
                'damaged_equipment.network_cabinet_model',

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

        return $data->map(function ($row) {
            $equipmentName = $row->equipment_name;

            if (
                $row->equipment_source === 'Network Cabinet' &&
                $row->network_component_id &&
                $row->network_component_type
            ) {
                $equipmentName = $this->formatNetworkEquipment($row);
            }

            return [
                $row->comet_id,
                $row->agent_type,
                $row->agent,
                $row->incident_date,
                $row->community,
                $row->region,
                $row->sub_region,
                $row->incident_type,
                $row->response_date,
                $row->incident_status,
                $row->equipment_source,
                $equipmentName,
                $row->equipment_count,
                $row->equipment_cost,
                $row->equipment_total_cost,

                $row->notes,
                $row->description,
                $row->manager_description,
                $row->number_of_adults,
                $row->number_of_children,
                $row->number_of_male,
                $row->number_of_female,
            ];
        });
    }

    private function formatNetworkEquipment($row): string
    {
        if (
            empty($row->network_component_id) ||
            empty($row->network_component_type)
        ) {
            return '';
        }

        $cabinetModel = $row->network_cabinet_model
            ?: 'Unknown Cabinet';

        $className = trim(
            str_replace('\\\\', '\\', $row->network_component_type)
        );

        try {
            if (!class_exists($className)) {
                return "{$cabinetModel} - " .
                    class_basename($className);
            }

            $component = app($className)->find(
                $row->network_component_id
            );

            if (!$component) {
                return "{$cabinetModel} - " .
                    class_basename($className);
            }

            $componentType = class_basename($className);
            $componentModel =
                $component->model ?? 'Unknown Model';

            return "{$cabinetModel} - {$componentModel} " .
                "({$componentType})";
        } catch (\Throwable $exception) {
            return "{$cabinetModel} - Error loading component";
        }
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
            'Internet Incident Status',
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
        return 'Internet Incidents';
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
