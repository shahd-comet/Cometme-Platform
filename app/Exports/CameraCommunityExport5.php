<?php



namespace App\Exports;



use Maatwebsite\Excel\Concerns\FromCollection;

use Maatwebsite\Excel\Concerns\WithHeadings;

use App\Services\CameraStatisticsService;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

use Maatwebsite\Excel\Concerns\WithTitle;

use Maatwebsite\Excel\Concerns\WithStyles;

use Maatwebsite\Excel\Concerns\ShouldAutoSize;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

use DB; 



class CameraCommunityExport5 implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, 

    WithStyles, WithMultipleSheets

{

    protected $request;



    function __construct($request) {

        CameraExportDateRange::bounds($request);
        $this->request = $request;

    }



    /**

     * @return array

     */

    public function sheets(): array

    {

        return [

            'Summary' => new SummarySheet($this->request),

            'Installed Cameras' => new InstalledCamerasSheet($this->request),

            'Removed Cameras' => new ReturnedCamerasSheet($this->request),

            'Added Cameras' => new AddedCamerasSheet($this->request),

            'Camera Compounds' => new CameraCompoundsSheet($this->request),

            'Camera Incidents Summary' => new CameraIncidentsSummarySheet($this->request),

            'Cameras Incidents' => new CamerasIncidentsSheet($this->request),

        ];

    }



    public function collection()

    {

        return collect([]);

    }



    public function headings(): array

    {

        return [];

    }



    public function title(): string

    {

        return 'Camera Community Report';

    }



    public function styles(Worksheet $sheet)

    {

        // Keep the top rows bold
            return [
                1 => ['font' => ['bold' => true, 'size' => 12]],
            ];

    }

}


class CameraExportDateRange
{
    public static function bounds($request): array
    {
        $from = $request->input('date_from') ?: $request->input('date');
        $to = $request->input('date_to');
        $data = ['date_from' => $from, 'date_to' => $to];
        $rules = [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ];
        if ($from && $to) {
            $rules['date_to'][] = 'after_or_equal:date_from';
        }
        \Illuminate\Support\Facades\Validator::make($data, $rules)->validate();
        return [$from, $to];
    }

    public static function apply($query, $request, string $column): void
    {
        [$from, $to] = self::bounds($request);
        if ($from) {
            $query->whereDate($column, '>=', $from);
        }
        if ($to) {
            $query->whereDate($column, '<=', $to);
        }
    }

    public static function selected($request): bool
    {
        [$from, $to] = self::bounds($request);
        return (bool) ($from || $to);
    }
}

class SummarySheet implements FromCollection, WithTitle, ShouldAutoSize, WithStyles

{

    protected $incidentRowStart = null;
    protected $incidentRowCount = 0;
    protected $request;



    function __construct($request) {

        $this->request = $request;

    }



public function collection()
{
    $installedRows = (new InstalledCamerasSheet($this->request))->reportRecords();
    $sum = function (string $key) use ($installedRows) {
        return (int) $installedRows->sum(function ($row) use ($key) {
            return $row->report_totals[$key];
        });
    };
    $total_installed = $sum('initially_installed_cameras');
    $total_replaced = $sum('replaced_cameras');
    $total_added = $sum('added_cameras');
    $total_damaged = $sum('damaged_cameras');
    $total_removed = $sum('removed_cameras');
    $total_current = $sum('total_current');
    $total_installed_ever = $sum('total_ever');
    $returnedToComet = (int) DB::table('camera_community_returned')
        ->whereIn('camera_community_id', $installedRows->pluck('installation_id')->all())
        ->where('status', 2)->sum('number_of_cameras');
    $total_served_communities = $installedRows->pluck('report_community_id')->filter()->unique()->count();
    $repositoryRows = $installedRows->filter(function ($row) { return $row->report_repository_id !== null; });
    $total_served_repositories = $repositoryRows->pluck('report_repository_id')->unique()->count();
    $total_repository_cameras = $repositoryRows->sum(function ($row) {
        return $row->report_totals['initially_installed_cameras'];
    });
    $compoundRows = $installedRows->filter(function ($row) { return $row->report_compound_id !== null; })
        ->unique('report_compound_id');
    $total_beneficiaries = $compoundRows->sum('beneficiaries');
    $total_households = $compoundRows->sum('number_of_household');
    $total_installations = $installedRows->count();
    $total_compounds = $compoundRows->count();

    $incidentCamerasQuery = DB::table('all_camera_incidents')
        ->join('all_incidents', 'all_camera_incidents.all_incident_id', '=', 'all_incidents.id')
        ->join('incidents', 'all_incidents.incident_id', '=', 'incidents.id')
        ->join('all_camera_incident_damaged_equipment', 'all_camera_incidents.id', '=', 'all_camera_incident_damaged_equipment.all_camera_incident_id')
        ->where('all_camera_incident_damaged_equipment.incident_equipment_id', 31);

    if ($this->request->sub_region) {
        $incidentCamerasQuery
            ->leftJoin('communities', 'all_camera_incidents.community_id', '=', 'communities.id')
            ->leftJoin('repositories', 'all_camera_incidents.repository_id', '=', 'repositories.id')
            ->where(function ($q) {
                $q->where('communities.sub_region_id', $this->request->sub_region)
                  ->orWhere('repositories.sub_region_id', $this->request->sub_region);
            });
    }

    if ($this->request->community) {
        $incidentCamerasQuery->where('all_camera_incidents.community_id', $this->request->community);
    }

    CameraExportDateRange::apply($incidentCamerasQuery, $this->request, 'all_incidents.date');

    $incidentCameras = $incidentCamerasQuery
        ->select([
            DB::raw('SUM(CASE WHEN incidents.english_name = "Demolition" THEN COALESCE(all_camera_incident_damaged_equipment.count,0) ELSE 0 END) as demolition_cameras'),
            DB::raw('SUM(CASE WHEN incidents.english_name = "Settler Vandalism" THEN COALESCE(all_camera_incident_damaged_equipment.count,0) ELSE 0 END) as settler_vandalism_cameras'),
            DB::raw('SUM(CASE WHEN incidents.english_name = "Stolen" THEN COALESCE(all_camera_incident_damaged_equipment.count,0) ELSE 0 END) as stolen_cameras'),
            DB::raw('SUM(CASE WHEN incidents.english_name = "Damaged" THEN COALESCE(all_camera_incident_damaged_equipment.count,0) ELSE 0 END) as damaged_cameras'),
            DB::raw('SUM(COALESCE(all_camera_incident_damaged_equipment.count,0)) as total_replacement_incident_cameras'),
        ])
        ->first();

    $demolition_cameras = (int) ($incidentCameras->demolition_cameras ?? 0);
    $settler_vandalism_cameras = (int) ($incidentCameras->settler_vandalism_cameras ?? 0);
    $stolen_cameras = (int) ($incidentCameras->stolen_cameras ?? 0);
    $damaged_cameras = (int) ($incidentCameras->damaged_cameras ?? 0);
    $total_replacement_incident_cameras = (int) ($incidentCameras->total_replacement_incident_cameras ?? 0);

    $rows = [
        ['Date From', $this->request->input('date_from') ?: $this->request->input('date') ?: 'All'],
        ['Date To', $this->request->input('date_to') ?: 'All'],
        ['Summary Basis', 'Selected installation dates; equipment totals include their recorded history.'],
        ['History Sheets', 'Added / Returned / Incidents use their own event dates. Undated displacement removals are excluded from date-filtered Returned rows.'],
        ['Total Installed Ever', (int) $total_installed_ever],
        ['TOTAL Installations', (int) $total_installations],
        ['Total Current', (int) $total_current],
        ['Total Replaced', (int) $total_replaced],
        ['Total Added', (int) $total_added],
        ['Total Removed', (int) $total_removed],
        ['Returned to Comet', (int) $returnedToComet],
        ['Total Damaged', (int) $total_damaged],
        ['Total Served Communities', (int) $total_served_communities],
        ['Total Repository Cameras', (int) $total_repository_cameras],
        ['Total Served Repositories', (int) $total_served_repositories],
        ['Total Beneficiaries', (int) $total_beneficiaries],
        ['Total Households', (int) $total_households],
        ['Total Compounds', (int) $total_compounds],
        ['Total Replacement Incident Cameras', (int) $total_replacement_incident_cameras],
        [],
        ['Incident Type', 'Count'],
        ['Demolition', (int) $demolition_cameras],
        ['Settler Vandalism', (int) $settler_vandalism_cameras],
        ['Being Stolen', (int) $stolen_cameras],
        ['Being Damaged', (int) $damaged_cameras],
        ['TOTAL', (int) $total_replacement_incident_cameras],
    ];

    // Determine where the incidents table starts and how many rows it has
    $incidentIndex = null;
    foreach ($rows as $i => $r) {
        if (isset($r[0]) && $r[0] === 'Incident Type') {
            $incidentIndex = $i;
            break;
        }
    }

    if ($incidentIndex !== null) {
        // Excel rows are 1-based
        $this->incidentRowStart = $incidentIndex + 1;

        // Count subsequent non-empty rows belonging to the incidents table
        $count = 1; // include header
        for ($j = $incidentIndex + 1; $j < count($rows); $j++) {
            if (empty($rows[$j]) || !isset($rows[$j][0]) || $rows[$j][0] === '') {
                break;
            }
            $count++;
        }
        $this->incidentRowCount = $count;
    }

    return collect($rows);
}

    public function title(): string

    {

        return 'Summary';

    }



    public function styles(Worksheet $sheet)

    {

        // Keep the top rows bold
        $default = [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];

        if ($this->incidentRowStart && $this->incidentRowCount > 0) {
            $start = $this->incidentRowStart-1;
            $end = $start + $this->incidentRowCount - 1;
            $range = "A{$start}:B{$end}";

            // Apply background fill to the Incident Type column (A) for header + rows
            $sheet->getStyle("A{$start}:A{$end}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('FFD966');

            // Make header row bold (both columns)
            $sheet->getStyle("A{$start}:B{$start}")->getFont()->setBold(true);

            // Table borders for the whole incidents table
            $sheet->getStyle($range)->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            // Right align counts column
            $sheet->getStyle("B{$start}:B{$end}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        }

        return $default;

    }

}

class ReturnedCamerasSheet implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    protected $request;

    function __construct($request) {
        $this->request = $request;
    }

    public function collection()
    {
        $query = DB::table('camera_community_returned')
            ->join('camera_communities', 'camera_community_returned.camera_community_id', '=', 'camera_communities.id')

            ->leftJoin('communities', 'camera_communities.community_id', '=', 'communities.id')
            ->leftJoin('regions', 'communities.region_id', '=', 'regions.id')
            ->leftJoin('sub_regions', 'communities.sub_region_id', '=', 'sub_regions.id')
            ->leftJoin('repositories', 'camera_communities.repository_id', '=', 'repositories.id')
            ->leftJoin('regions as repository_regions', 'repositories.region_id', '=', 'repository_regions.id')
            ->leftJoin('sub_regions as repository_sub_regions', 'repositories.sub_region_id', '=', 'repository_sub_regions.id')

            ->leftJoin('compounds', 'camera_communities.compound_id', '=', 'compounds.id')
            ->leftJoin('households', 'camera_communities.household_id', '=', 'households.id')

            ->where('camera_communities.is_archived', 0)

            ->select([
                DB::raw('IFNULL(communities.english_name, CONCAT(repositories.name, " Warehouse")) as community'),
                DB::raw('IFNULL(regions.english_name, repository_regions.english_name) as region'),
                DB::raw('IFNULL(sub_regions.english_name, repository_sub_regions.english_name) as sub_region'),
                DB::raw('IFNULL(compounds.english_name, "") as compound'),

                DB::raw('CASE
                    WHEN camera_communities.community_id IS NOT NULL THEN "Community"
                    WHEN camera_communities.repository_id IS NOT NULL THEN "Comet warehouse"
                    ELSE "Unknown"
                END as community_type'),

                'camera_communities.date as initial_installation_date',
                'camera_community_returned.date as returned_date',
                'households.english_name as responsible',

                'camera_community_returned.number_of_cameras as returned_cameras',
                'camera_community_returned.number_of_nvr as returned_nvrs',
                'camera_community_returned.notes as returned_notes',

            ])
            ->orderBy('camera_communities.date', 'desc');

        if ($this->request->sub_region) {
            $query->where(function ($q) {
                $q->where('sub_regions.id', $this->request->sub_region)
                  ->orWhere('repository_sub_regions.id', $this->request->sub_region);
            });
        }

        if ($this->request->community) {
            $query->where('communities.id', $this->request->community);
        }

        CameraExportDateRange::apply($query, $this->request, 'camera_community_returned.date');

        $rows = $query->get()->map(function ($row) { return (array) $row; });
        foreach ((new InstalledCamerasSheet($this->request))->reportRecords() as $row) {
            if (CameraExportDateRange::selected($this->request)) {
                continue; // No recorded removal date for this report-only adjustment.
            }
            if ($row->displacement_removed_cameras <= 0 && $row->displacement_removed_nvrs <= 0) {
                continue;
            }
            $rows->push([
                'community' => $row->community,
                'region' => $row->region,
                'sub_region' => $row->sub_region,
                'compound' => $row->compound ?? '',
                'community_type' => $row->community_type,
                'initial_installation_date' => $row->initial_cameras_installation_date,
                'returned_date' => null,
                'responsible' => $row->responsible,
                'returned_cameras' => $row->displacement_removed_cameras,
                'returned_nvrs' => $row->displacement_removed_nvrs,
                'returned_notes' => 'Displacement: report-only removal; physical return is not confirmed.',
            ]);
        }
        return $rows;
    }

    public function headings(): array
    {
        return [
            'Community',
            'Region',
            'Sub Region',
            'Compound',
            'Community / Comet warehouse',
            'Initial Installation Date',
            'Returned Date',
            'Responsible',
            '# of Returned/Removed Cameras',
            '# of Returned/Removed NVRs',
            'Returned Notes',
        ];
    }

    public function title(): string
    {
        return 'Returned Cameras';
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->setAutoFilter('A1:K1');

        return [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}

class InstalledCamerasSheet implements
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

    public function reportRecords()
    {
        $cameraStatistics = app(CameraStatisticsService::class);

        $activeHouseholdsSub = DB::table('households')
            ->where('households.is_archived', 0)
            ->where('households.household_status_id', '!=', 6)
            ->where('households.out_of_comet', 0)
            ->select(
                'households.community_id',
                DB::raw('COUNT(*) as active_households_count')
            )
            ->groupBy('households.community_id');

        $query = DB::table('camera_communities')
            ->leftJoin(
                'communities',
                'camera_communities.community_id',
                '=',
                'communities.id'
            )

            ->leftJoinSub(
                $activeHouseholdsSub,
                'active_households',
                function ($join) {
                    $join->on(
                        'communities.id',
                        '=',
                        'active_households.community_id'
                    );
                }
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

            ->leftJoin(
                'repositories',
                'camera_communities.repository_id',
                '=',
                'repositories.id'
            )

            ->leftJoin(
                'regions as repository_regions',
                'repositories.region_id',
                '=',
                'repository_regions.id'
            )

            ->leftJoin(
                'sub_regions as repository_sub_regions',
                'repositories.sub_region_id',
                '=',
                'repository_sub_regions.id'
            )

            ->leftJoin(
                'towns',
                'camera_communities.town_id',
                '=',
                'towns.id'
            )

            ->leftJoin(
                'regions as town_regions',
                'towns.region_id',
                '=',
                'town_regions.id'
            )

            ->leftJoin(
                'households',
                'camera_communities.household_id',
                '=',
                'households.id'
            )

            ->leftJoin(
                'camera_community_types',
                'camera_communities.id',
                '=',
                'camera_community_types.camera_community_id'
            )

            ->leftJoin(
                'cameras',
                'camera_community_types.camera_id',
                '=',
                'cameras.id'
            )

            ->leftJoin(
                'nvr_community_types',
                'camera_communities.id',
                '=',
                'nvr_community_types.camera_community_id'
            )

            ->leftJoin(
                'nvr_cameras',
                'nvr_community_types.nvr_camera_id',
                '=',
                'nvr_cameras.id'
            )

            ->leftJoin(
                'camera_community_donors',
                'camera_communities.id',
                '=',
                'camera_community_donors.camera_community_id'
            )

            ->leftJoin(
                'donors',
                'camera_community_donors.donor_id',
                '=',
                'donors.id'
            )

            ->leftJoin(
                'compounds',
                'camera_communities.compound_id',
                '=',
                'compounds.id'
            )

            ->where('camera_communities.is_archived', 0)

            ->select([
                DB::raw('
                    CASE
                        WHEN camera_communities.community_id IS NOT NULL THEN
                            CASE
                                WHEN camera_communities.compound_id IS NOT NULL
                                THEN CONCAT(
                                    communities.english_name,
                                    " ( ",
                                    compounds.english_name,
                                    " )"
                                )
                                ELSE communities.english_name
                            END
                
                        WHEN camera_communities.repository_id IS NOT NULL
                        THEN CONCAT(repositories.name," - Repository")

                        WHEN camera_communities.town_id IS NOT NULL
                        THEN CONCAT(towns.english_name," - Town")
                
                        ELSE "Unknown"
                    END as community
                '),

                DB::raw('
                    COALESCE(
                        regions.english_name,
                        repository_regions.english_name,
                        town_regions.english_name
                    ) as region
                '),

                DB::raw('
                    COALESCE(
                        sub_regions.english_name,
                        repository_sub_regions.english_name
                    ) as sub_region
                '),

                DB::raw('
                    CASE
                        WHEN camera_communities.community_id IS NOT NULL
                            THEN "Community"
                        WHEN camera_communities.repository_id IS NOT NULL
                            THEN "Comet warehouse"
                        WHEN camera_communities.town_id IS NOT NULL
                            THEN "Town"
                        ELSE "Unknown"
                    END as community_type
                '),

                'camera_communities.date as initial_cameras_installation_date',

                'households.english_name as responsible',

                'households.phone_number as responsible_phone_number',

                DB::raw("
                    CASE
                        WHEN communities.community_status_id = 5
                        AND COALESCE(
                            active_households.active_households_count,
                            0
                        ) = 0
                        THEN 'Displaced'
                        ELSE 'No'
                    END as displaced
                "),

                DB::raw('
                    GROUP_CONCAT(
                        DISTINCT cameras.model
                    ) as camera_models
                '),

                DB::raw('
                    GROUP_CONCAT(
                        DISTINCT camera_community_types.number
                    ) as camera_numbers
                '),

                DB::raw('
                    SUM(
                        DISTINCT nvr_community_types.number
                    ) as nvr_count
                '),

                DB::raw('
                    GROUP_CONCAT(
                        DISTINCT nvr_cameras.model
                    ) as nvr_models
                '),

                DB::raw('
                    GROUP_CONCAT(
                        DISTINCT nvr_community_types.number
                    ) as nvr_numbers
                '),

                'compounds.number_of_household',

                'compounds.number_of_people as beneficiaries',

                DB::raw('
                    CASE
                        WHEN compounds.number_of_people > 0
                        THEN ROUND(
                            compounds.number_of_people * 0.5
                        )
                        ELSE 0
                    END as female_beneficiaries
                '),

                DB::raw('
                    CASE
                        WHEN compounds.number_of_people > 0
                        THEN ROUND(
                            compounds.number_of_people * 0.3
                        )
                        ELSE 0
                    END as children_beneficiaries
                '),

                DB::raw('
                    GROUP_CONCAT(
                        DISTINCT CASE
                            WHEN camera_community_donors.is_archived = 0
                            THEN donors.donor_name
                        END
                    ) as donors
                '),

                'camera_communities.notes',
                'compounds.english_name as compound',
                'camera_communities.id as installation_id',
                'camera_communities.community_id as report_community_id',
                'camera_communities.repository_id as report_repository_id',
                'camera_communities.compound_id as report_compound_id',
            ]);

        $equipmentSelects = [
            'initially_installed_cameras' => ['camera_community_types', 'number'],
            'added_cameras' => ['camera_community_additions', 'number_of_cameras'],
            'replaced_cameras' => ['camera_community_replacements', 'new_camera_count'],
            'removed_cameras' => ['camera_community_returned', 'number_of_cameras'],
            'initial_nvrs' => ['nvr_community_types', 'number'],
            'added_nvrs' => ['camera_community_additions', 'number_of_nvr'],
            'removed_nvrs' => ['camera_community_returned', 'number_of_nvr'],
        ];
        foreach ($equipmentSelects as $alias => [$table, $column]) {
            $query->selectSub(
                DB::table($table)
                    ->whereColumn("{$table}.camera_community_id", 'camera_communities.id')
                    ->selectRaw("COALESCE(SUM({$table}.{$column}), 0)"),
                $alias
            );
        }
        // Preserve the existing service's incident attribution for damage.
        $serviceSelects = $cameraStatistics->installedSelects();
        $query->addSelect($serviceSelects[count($serviceSelects) - 1]);

        if ($this->request->sub_region) {
            $query->where(function ($q) {
                $q->where(
                    'sub_regions.id',
                    $this->request->sub_region
                )->orWhere(
                    'repository_sub_regions.id',
                    $this->request->sub_region
                );
            });
        }

        if ($this->request->community) {
            $query->where(
                'communities.id',
                $this->request->community
            );
        }

        CameraExportDateRange::apply($query, $this->request, 'camera_communities.date');

        $rows = $query
            ->groupBy('camera_communities.id')
            ->orderBy('camera_communities.date', 'desc')
            ->get();

        return $rows->map(function ($row) use ($cameraStatistics) {
            $row->report_totals = $cameraStatistics->calculateTotals($row);
            $row->displacement_removed_cameras = 0;
            $row->displacement_removed_nvrs = 0;
            $row->current_nvrs = max(0,
                (int) $row->initial_nvrs + (int) $row->added_nvrs - (int) $row->removed_nvrs
            );
            if ($row->displaced === 'Displaced') {
                $row->displacement_removed_cameras = max(0, $row->report_totals['total_current']);
                $row->displacement_removed_nvrs = $row->current_nvrs;
                $row->report_totals['removed_cameras'] += $row->displacement_removed_cameras;
                $row->report_totals['total_current'] = 0;
                $row->current_nvrs = 0;
            }
            return $row;
        });
    }

    public function collection()
    {
        return $this->reportRecords()->map(function ($row) {
            $totals = $row->report_totals;
            return [
                $row->region, $row->sub_region, $row->community, $row->compound,
                $row->community_type,
                $row->initial_cameras_installation_date, $row->responsible,
                $row->responsible_phone_number,
                $totals['initially_installed_cameras'], $totals['added_cameras'],
                $totals['damaged_cameras'], $totals['replaced_cameras'],
                $totals['removed_cameras'], $totals['total_current'], $totals['total_ever'],
                $row->displaced === 'Displaced' ? 0 : $row->current_nvrs,
                (int) $row->removed_nvrs + $row->displacement_removed_nvrs,
                $row->displaced,
                $row->camera_models,
                $row->displaced === 'Displaced' ? 0 : $row->camera_numbers,
                $row->nvr_models,
                $row->displaced === 'Displaced' ? 0 : $row->nvr_numbers,
                (int) ($row->number_of_household ?? 0), (int) ($row->beneficiaries ?? 0),
                (int) ($row->female_beneficiaries ?? 0), (int) ($row->children_beneficiaries ?? 0),
                $row->donors, $row->notes,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Region',
            'Sub Region',
            'Community',
            'Compound',
            'Location Type',
            'Initial Cameras Installation Date',
            'Responsible',
            'Responsible Phone Number',
            'Initially Installed Cameras',
            'Added Cameras',
            'Damaged Cameras',
            'Replaced Cameras',
            'Removed Cameras',
            'Total Current',
            'Total Ever',
            '# of NVRs',
            'Removed NVRs',
            'Displaced?',
            'Camera Models',
            'Camera Number',
            'NVR Models',
            'NVR Number',
            '# of Households',
            '# of Beneficiaries',
            'Female',
            'Children',
            'Donors',
            'Notes',
        ];
    }

    public function title(): string
    {
        return 'Installed Cameras';
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->setAutoFilter('A1:AB1');
        $lastRow = $sheet->getHighestRow();
         $sheet->getStyle("N1:N{$lastRow}")
        ->getFill()
        ->setFillType(
            \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID
        )
        ->getStartColor()
        ->setRGB('C6EFCE');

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

class AddedCamerasSheet implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    protected $request;

    function __construct($request) {
        $this->request = $request;
    }

    public function collection()
    {
    $query = DB::table('camera_community_additions')
    ->join('camera_communities', 'camera_community_additions.camera_community_id', '=', 'camera_communities.id')

    ->leftJoin('communities', 'camera_communities.community_id', '=', 'communities.id')
    ->leftJoin('regions', 'communities.region_id', '=', 'regions.id')
    ->leftJoin('sub_regions', 'communities.sub_region_id', '=', 'sub_regions.id')

    ->leftJoin('repositories', 'camera_communities.repository_id', '=', 'repositories.id')
    ->leftJoin('regions as repository_regions', 'repositories.region_id', '=', 'repository_regions.id')
    ->leftJoin('sub_regions as repository_sub_regions', 'repositories.sub_region_id', '=', 'repository_sub_regions.id')

    ->leftJoin('towns', 'camera_communities.town_id', '=', 'towns.id')
    ->leftJoin('regions as town_regions', 'towns.region_id', '=', 'town_regions.id')

    ->leftJoin('compounds', 'camera_community_additions.compound_id', '=', 'compounds.id')

    ->leftJoin('households', 'camera_communities.household_id', '=', 'households.id')

    ->leftJoin('cameras', 'camera_community_additions.camera_id', '=', 'cameras.id')

    ->leftJoin('nvr_cameras', 'camera_community_additions.nvr_camera_id', '=', 'nvr_cameras.id')

    ->leftJoin('camera_community_addition_donors', 'camera_community_additions.id', '=', 'camera_community_addition_donors.camera_community_addition_id')
    ->leftJoin('donors', 'camera_community_addition_donors.donor_id', '=', 'donors.id')
    ->select([
            DB::raw('
                CASE
                    WHEN camera_communities.community_id IS NOT NULL THEN
                        communities.english_name
                    WHEN camera_communities.repository_id IS NOT NULL THEN
                        CONCAT(repositories.name, " - Repository")
                    WHEN camera_communities.town_id IS NOT NULL THEN
                        CONCAT(towns.english_name, " - Town")
                    ELSE "Unknown"
                END as community
            '),

            DB::raw('
                COALESCE(
                    regions.english_name,
                    repository_regions.english_name,
                    town_regions.english_name
                ) as region
            '),

            DB::raw('
                COALESCE(
                    sub_regions.english_name,
                    repository_sub_regions.english_name
                ) as sub_region
            '),

            DB::raw('IFNULL(compounds.english_name,"") as compound'),

            'camera_communities.date as original_installation_date',

            'camera_community_additions.date_of_addition',

            'cameras.model as camera_model',

            'camera_community_additions.number_of_cameras',

            'camera_community_additions.sd_card_number',

            'nvr_cameras.model as nvr_model',

            'camera_community_additions.number_of_nvr',

            'households.english_name as responsible',

            DB::raw('GROUP_CONCAT(DISTINCT donors.donor_name) as donors'),

            'camera_community_additions.notes',
        ])
        ->groupBy('camera_community_additions.id');

    CameraExportDateRange::apply($query, $this->request, 'camera_community_additions.date_of_addition');
    if ($this->request->sub_region) {
        $query->where(function ($q) {
            $q->where('communities.sub_region_id', $this->request->sub_region)
              ->orWhere('repositories.sub_region_id', $this->request->sub_region);
        });
    }
    if ($this->request->community) {
        $query->where('communities.id', $this->request->community);
    }
    return $query->get();
    }

    public function headings(): array
    {
        return [
            'Location',
            'Region',
            'Sub Region',
            'Compound',
            'Original Installation Date',
            'Addition Date',
            'Camera Model',
            '# of Added Cameras',
            '# of SD Cards',
            'NVR Model',
            '# of Added NVRs',
            'Responsible',
            'Donors',
            'Notes',
        ];
    }

    public function title(): string
    {
        return 'Added Cameras';
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->setAutoFilter('A1:N1');

        return [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}



class CameraCompoundsSheet implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles

{

    protected $request;



    function __construct($request) {

        $this->request = $request;

    }



    public function collection()

    {
        

        $query = DB::table('camera_communities')

            ->leftJoin('communities', 'camera_communities.community_id', 'communities.id')

            ->leftJoin('regions', 'communities.region_id', 'regions.id')

            ->leftJoin('sub_regions', 'communities.sub_region_id', 'sub_regions.id')

            ->leftJoin('compounds', 'camera_communities.compound_id', 'compounds.id')

            ->leftJoin('households', 'camera_communities.household_id', 'households.id')

            ->leftJoin('camera_community_types', 'camera_communities.id', 'camera_community_types.camera_community_id')

            ->leftJoin('cameras', 'camera_community_types.camera_id', 'cameras.id')

            ->leftJoin('nvr_community_types', 'camera_communities.id', 'nvr_community_types.camera_community_id')

            ->leftJoin('nvr_cameras', 'nvr_community_types.nvr_camera_id', 'nvr_cameras.id')

            ->leftJoin('camera_community_donors', 'camera_communities.id', 'camera_community_donors.camera_community_id')

            ->leftJoin('donors', 'camera_community_donors.donor_id', 'donors.id')

            ->leftJoin('camera_community_additions', 'camera_communities.id', 'camera_community_additions.camera_community_id')

            ->leftJoin('camera_community_replacements', 'camera_communities.id', 'camera_community_replacements.camera_community_id')

            ->where('camera_communities.is_archived', 0)

            ->whereNotNull('camera_communities.compound_id')

            ->select([

                DB::raw('IFNULL(compounds.english_name, "") as compound_name'),

                DB::raw('IFNULL(compounds.arabic_name, "") as compound_arabic_name'),

                DB::raw('IFNULL(communities.english_name, "") as community_name'),

                DB::raw('IFNULL(regions.english_name, "") as region'),

                DB::raw('IFNULL(sub_regions.english_name, "") as sub_region'),

                'camera_communities.date as initial_cameras_installation_date',

                'households.english_name as responsible',
                
                DB::raw('SUM(DISTINCT COALESCE(camera_community_replacements.new_camera_count, 0)) as replaced_cameras'),
                DB::raw('(SUM(DISTINCT camera_community_types.number) + 

                         SUM(DISTINCT COALESCE(camera_community_additions.number_of_cameras, 0)) - 

                         SUM(DISTINCT COALESCE(camera_community_replacements.damaged_camera_count, 0)) + 

                         SUM(DISTINCT COALESCE(camera_community_replacements.new_camera_count, 0))) as current_installed_cameras'),

                DB::raw('group_concat(DISTINCT cameras.model) as camera_models'),

                DB::raw('group_concat(DISTINCT camera_community_types.number) as camera_numbers'),

                DB::raw('SUM(DISTINCT nvr_community_types.number) as nvr_count'),

                DB::raw('group_concat(DISTINCT nvr_cameras.model) as nvr_models'),

                DB::raw('group_concat(DISTINCT nvr_community_types.number) as nvr_numbers'),

                DB::raw('compounds.number_of_household as compound_households'),

                DB::raw('compounds.number_of_people as compound_beneficiaries'),

                DB::raw('group_concat(DISTINCT CASE WHEN camera_community_donors.is_archived = 0 THEN donors.donor_name END) as donors'),

                'camera_communities.notes'

            ])

            ->groupBy('camera_communities.id')

            ->orderBy('camera_communities.date', 'desc');



        if($this->request->sub_region) {

            $query->where("sub_regions.id", $this->request->sub_region);

        }

        if($this->request->community) {

            $query->where("communities.id", $this->request->community);

        }

        CameraExportDateRange::apply($query, $this->request, 'camera_communities.date');



        return $query->get();

    }



    public function headings(): array

    {

        return [

            "Compound Name", "Compound Arabic Name", "Community", "Region", "Sub Region", 

            "Initial Cameras Installation Date", "Responsible","Responsible Phone Number", "# of currently installed cameras", 

            "Camera Models", "Camera Number", "# of NVRs", "NVR Models", "NVR Number", 

            "# of Compound Households", "# of Compound Beneficiaries", "Donors", "Notes"

        ];

    }



    public function title(): string

    {

        return 'Camera Compounds';

    }



    public function styles(Worksheet $sheet)

    {

        $sheet->setAutoFilter('A1:Q1');

        return [

            1 => ['font' => ['bold' => true, 'size' => 12]],

        ];

    }

}



class CameraIncidentsSummarySheet implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles

{

    protected $request;



    function __construct($request) {

        $this->request = $request;

    }



    public function collection()

    {

        $query = DB::table('all_camera_incidents')

            ->leftJoin('all_incidents', 'all_camera_incidents.all_incident_id', 'all_incidents.id')

            ->leftJoin('communities', 'all_camera_incidents.community_id', 'communities.id')

            ->leftJoin('repositories', 'all_camera_incidents.repository_id', 'repositories.id')

            ->leftJoin('regions as community_regions', 'communities.region_id', 'community_regions.id')

            ->leftJoin('regions as repository_regions', 'repositories.region_id', 'repository_regions.id')

            ->leftJoin('sub_regions as community_sub_regions', 'communities.sub_region_id', 'community_sub_regions.id')

            ->leftJoin('sub_regions as repository_sub_regions', 'repositories.sub_region_id', 'repository_sub_regions.id')

            ->leftJoin('incidents', 'all_incidents.incident_id', 'incidents.id')

            ->leftJoin('all_incident_occurred_statuses', 'all_incidents.id', 'all_incident_occurred_statuses.all_incident_id')

            ->leftJoin('all_incident_statuses', 'all_incident_occurred_statuses.all_incident_status_id', 'all_incident_statuses.id')

            ->where('all_incidents.is_archived', 0)

            ->select([

                'all_incidents.comet_id as ticket_id',



                DB::raw('COALESCE(communities.english_name, repositories.name) as location'),

                DB::raw('COALESCE(community_regions.english_name, repository_regions.english_name) as region'),

                DB::raw('COALESCE(community_sub_regions.english_name, repository_sub_regions.english_name) as sub_region'),

                'all_incidents.date as incident_date',

                'incidents.english_name as incident_type',

                'all_incidents.response_date',

                DB::raw("GROUP_CONCAT(
                    DISTINCT all_incident_statuses.status
                    ORDER BY all_incident_statuses.status
                    SEPARATOR ', '
                ) as incident_status"),

                'all_incidents.notes as incident_notes',

                'all_incidents.description',

                'all_incidents.manager_description',

            ])

            ->groupBy('all_camera_incidents.id')

            ->orderBy('all_incidents.date', 'desc');



        if($this->request->sub_region) {

            $query->where(function ($q) {

                $q->where('communities.sub_region_id', $this->request->sub_region)

                    ->orWhere('repositories.sub_region_id', $this->request->sub_region);

            });

        }

        if($this->request->community) {

            $query->where('communities.id', $this->request->community);

        }

        CameraExportDateRange::apply($query, $this->request, 'all_incidents.date');



        return $query->get();

    }



    public function headings(): array

    {

        return [

            'Ticket ID',


            'Location',

            'Region',

            'Sub Region',

            'Incident Date',

            'Incident Type',

            'Response Date',

            'Incident Status',

            'Incident Notes',

            'Description (User - USS)',

            'Description (Manager - USS)',

        ];

    }



    public function title(): string

    {

        return 'Camera Incidents Summary';

    }



    public function styles(Worksheet $sheet)

    {

        $sheet->setAutoFilter('A1:L1');

        return [

            1 => ['font' => ['bold' => true, 'size' => 12]],

        ];

    }

}



class CamerasIncidentsSheet implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles

{

    protected $request;



    function __construct($request) {

        $this->request = $request;

    }



    public function collection()

    {

        $query = DB::table('all_camera_incidents')

            ->leftJoin('all_incidents', 'all_camera_incidents.all_incident_id', 'all_incidents.id')

            ->leftJoin('communities', 'all_camera_incidents.community_id', 'communities.id')

            ->leftJoin('regions', 'communities.region_id', 'regions.id')

            ->leftJoin('sub_regions', 'communities.sub_region_id', 'sub_regions.id')

            ->leftJoin('all_camera_incident_damaged_equipment', 'all_camera_incidents.id', 'all_camera_incident_damaged_equipment.all_camera_incident_id')

            ->leftJoin('incident_equipment', 'all_camera_incident_damaged_equipment.incident_equipment_id', 'incident_equipment.id')

            ->leftJoin('incidents', 'all_incidents.incident_id', 'incidents.id')

            ->select([

                'all_incidents.comet_id as ticket_id',

                'communities.english_name as community',

                'regions.english_name as region',

                'sub_regions.english_name as sub_region',

                'all_incidents.date as incident_date',

                'incidents.english_name as incident_type',

                'incident_equipment.name as damaged_equipment',

                'all_camera_incident_damaged_equipment.count as equipment_count',

                'all_camera_incident_damaged_equipment.cost as equipment_cost',

                DB::raw('(all_camera_incident_damaged_equipment.count * all_camera_incident_damaged_equipment.cost) as total_cost'),

                'all_incidents.notes as incident_notes'

            ])

            ->orderBy('all_incidents.date', 'desc');



        if($this->request->sub_region) {

            $query->where("sub_regions.id", $this->request->sub_region);

        }

        if($this->request->community) {

            $query->where("communities.id", $this->request->community);

        }

        CameraExportDateRange::apply($query, $this->request, 'all_incidents.date');



        return $query->get();

    }



    public function headings(): array

    {

        return [

            "Ticket ID", "Community", "Region", "Sub Region", "Incident Date", "Incident Type", 

            "Damaged Equipment", "Equipment Count", "Equipment Cost", "Total Cost", "Incident Notes"

        ];

    }



    public function title(): string

    {

        return 'Cameras Incidents';

    }



    public function styles(Worksheet $sheet)

    {

        $sheet->setAutoFilter('A1:K1');

        return [

            1 => ['font' => ['bold' => true, 'size' => 12]],

        ];

    }

}
