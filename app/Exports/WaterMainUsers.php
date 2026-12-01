<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WaterMainUsers implements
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
        $query = DB::table('h2o_system_incidents')
            ->join(
                'communities',
                'h2o_system_incidents.community_id',
                '=',
                'communities.id'
            )
            ->join(
                'regions',
                'communities.region_id',
                '=',
                'regions.id'
            )
            ->join(
                'sub_regions',
                'communities.sub_region_id',
                '=',
                'sub_regions.id'
            )
            ->leftJoin(
                'water_systems',
                'h2o_system_incidents.water_system_id',
                '=',
                'water_systems.id'
            )
            ->leftJoin(
                'all_water_holders',
                'h2o_system_incidents.all_water_holder_id',
                '=',
                'all_water_holders.id'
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
            ->join(
                'incidents',
                'h2o_system_incidents.incident_id',
                '=',
                'incidents.id'
            )
            ->leftJoin(
                'h2o_incident_statuses',
                function ($join) {
                    $join->on(
                        'h2o_system_incidents.id',
                        '=',
                        'h2o_incident_statuses.h2o_system_incident_id'
                    )->where(
                        'h2o_incident_statuses.is_archived',
                        '=',
                        0
                    );
                }
            )
            ->leftJoin(
                'incident_statuses',
                'h2o_incident_statuses.incident_status_id',
                '=',
                'incident_statuses.id'
            )
            ->leftJoin(
                'water_incident_equipment',
                'water_incident_equipment.h2o_system_incident_id',
                '=',
                'h2o_system_incidents.id'
            )
            ->leftJoin(
                'incident_equipment',
                'water_incident_equipment.incident_equipment_id',
                '=',
                'incident_equipment.id'
            )
            ->leftJoin(
                'all_water_holder_donors',
                'all_water_holders.id',
                '=',
                'all_water_holder_donors.all_water_holder_id'
            )
            ->leftJoin(
                'donors',
                'all_water_holder_donors.donor_id',
                '=',
                'donors.id'
            )
            ->where('h2o_system_incidents.is_archived', 0)
            ->select([
                DB::raw(
                    'COALESCE(
                        households.english_name,
                        public_structures.english_name,
                        water_systems.name
                    ) as exported_value'
                ),
                'all_water_holders.is_main',
                'communities.english_name as community_name',
                'regions.english_name as region',
                'sub_regions.english_name as sub_region',
                'households.number_of_male',
                'households.number_of_female',
                'households.number_of_children',
                'households.number_of_adults',
                'incidents.english_name as incident',
                'h2o_system_incidents.year',
                'h2o_system_incidents.date',
                DB::raw(
                    'GROUP_CONCAT(
                        DISTINCT incident_statuses.name
                        ORDER BY incident_statuses.name
                        SEPARATOR ", "
                    ) as incident_status'
                ),
                'h2o_system_incidents.monetary_losses',
                'h2o_system_incidents.response_date',
                'h2o_system_incidents.order_number',
                'h2o_system_incidents.order_date',
                'h2o_system_incidents.geolocation_lat',
                'h2o_system_incidents.geolocation_long',
                'h2o_system_incidents.hearing_date',
                'h2o_system_incidents.building_permit_request_number',
                'h2o_system_incidents.building_permit_request_submission_date',
                'h2o_system_incidents.illegal_construction_case_number',
                'h2o_system_incidents.district_court_case_number',
                'h2o_system_incidents.supreme_court_case_number',
                'h2o_system_incidents.case_chronology',
                'h2o_system_incidents.structure_description',
                DB::raw(
                    'GROUP_CONCAT(
                        DISTINCT donors.donor_name
                        ORDER BY donors.donor_name
                        SEPARATOR ", "
                    ) as donors'
                ),
                'incident_equipment.name as equipment',
                DB::raw(
                    'COALESCE(water_incident_equipment.count, 0)
                        as equipment_count'
                ),
                DB::raw(
                    'COALESCE(water_incident_equipment.cost, 0)
                        as equipment_cost'
                ),
                DB::raw(
                    'COALESCE(water_incident_equipment.count, 0) *
                     COALESCE(water_incident_equipment.cost, 0)
                        as equipment_total_cost'
                ),
                'h2o_system_incidents.notes',
            ])
            ->groupBy(
                'h2o_system_incidents.id',
                'water_incident_equipment.id'
            )
            ->orderBy('h2o_system_incidents.date', 'desc')
            ->orderBy('h2o_system_incidents.id', 'desc')
            ->orderBy('water_incident_equipment.id');

        if (!empty($this->request->community)) {
            $query->where(
                'communities.english_name',
                $this->request->community
            );
        }

        if (!empty($this->request->donor)) {
            $query->where(
                'all_water_holder_donors.donor_id',
                $this->request->donor
            );
        }

        if (!empty($this->request->date)) {
            $query->where(
                'h2o_system_incidents.date',
                '>=',
                $this->request->date
            );
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'Water Holder',
            'Main User',
            'Community',
            'Region',
            'Sub Region',
            '# of Male',
            '# of Female',
            '# of Children',
            '# of Adults',
            'Incident',
            'Incident Year',
            'Incident Date',
            'Status',
            'Monetary Losses',
            'Response Date',
            'Order Number',
            'Order Date',
            'Geolocation Lat',
            'Geolocation Long',
            'Date of hearing',
            'Building permit request Number',
            'Building permit request date',
            'Illegal Construction Case Number',
            'District Court Case Number',
            'Supreme Court Case Number',
            'Case Chronology',
            'Description of structure',
            'Donors',
            'Equipment Damaged',
            'Equipment Count',
            'Equipment Cost (ILS)',
            'Total Equipment Cost (ILS)',
            'Notes',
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
                ->setWidth(30);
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
