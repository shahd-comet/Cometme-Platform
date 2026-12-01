<?php

namespace App\Exports; 


use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use DB; 

class DisplacedHouseholdAll implements FromCollection, WithHeadings, WithTitle, WithStyles
{

    protected $request;

    function __construct($request) {

        $this->request = $request;
    } 


    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $latestHistory = DB::table('all_energy_meter_history_cases as h1')
            ->whereRaw("
                h1.id = (
                    SELECT h2.id
                    FROM all_energy_meter_history_cases as h2
                    WHERE h2.all_energy_meter = h1.all_energy_meter
                    ORDER BY h2.last_update_date DESC, h2.id DESC
                    LIMIT 1
                )
            ")
            ->select(
                'h1.all_energy_meter',
                'h1.last_update_date'
            );
        $oldCompound = DB::table('compound_households as old_ch')
            ->join('compounds as old_c', 'old_c.id', '=', 'old_ch.compound_id')
            ->where('old_ch.is_archived', 1)
            ->select(
                'old_ch.household_id',
                DB::raw('MAX(old_c.english_name) as old_compound_name')
            )
            ->groupBy('old_ch.household_id');

        $newCompound = DB::table('compound_households as new_ch')
            ->join('compounds as new_c', 'new_c.id', '=', 'new_ch.compound_id')
            ->where('new_ch.is_archived', 0)
            ->select(
                'new_ch.household_id',
                DB::raw('MAX(new_c.english_name) as new_compound_name')
            )
            ->groupBy('new_ch.household_id');

        $data = DB::table('displaced_households')
            ->join(
                'households',
                'displaced_households.household_id',
                '=',
                'households.id'
            )
            ->join(
                'communities as old_communities',
                'displaced_households.old_community_id',
                '=',
                'old_communities.id'
            )
            ->leftJoin(
                'communities as new_communities',
                'displaced_households.new_community_id',
                '=',
                'new_communities.id'
            )
            ->leftJoin(
                'displaced_household_statuses',
                'displaced_household_statuses.id',
                '=',
                'displaced_households.displaced_household_status_id'
            )
            ->leftJoin(
                'energy_systems as old_energy_systems',
                'old_energy_systems.id',
                '=',
                'displaced_households.old_energy_system_id'
            )
->leftJoin('all_energy_meters', function ($join) {
    $join->on(
        'all_energy_meters.meter_number',
        '=',
        'displaced_households.new_meter_number'
    )
    ->where('all_energy_meters.is_archived', 0)
    ->whereNotNull('displaced_households.new_meter_number')
    ->where('displaced_households.new_meter_number', '<>', '')
    ->where('displaced_households.new_meter_number', '<>', '0');
})
            ->leftJoin(
                'energy_systems as new_energy_systems',
                'new_energy_systems.id',
                '=',
                'all_energy_meters.energy_system_id'
            )
            ->leftJoin(
                'meter_cases',
                'meter_cases.id',
                '=',
                'all_energy_meters.meter_case_id'
            )
            ->leftJoinSub($latestHistory, 'latest_history', function ($join) {
                $join->on(
                    'latest_history.all_energy_meter',
                    '=',
                    'all_energy_meters.id'
                );
            })
            ->leftJoinSub($oldCompound, 'old_compound', function ($join) {
                $join->on(
                    'old_compound.household_id',
                    '=',
                    'displaced_households.household_id'
                );
            })
            ->leftJoinSub($newCompound, 'new_compound', function ($join) {
                $join->on(
                    'new_compound.household_id',
                    '=',
                    'displaced_households.household_id'
                );
            })
            ->leftJoin(
                'regions as old_regions',
                'old_regions.id',
                '=',
                'old_communities.region_id'
            )
            ->leftJoin(
                'regions as new_regions',
                'new_regions.id',
                '=',
                'new_communities.region_id'
            )
            ->leftJoin(
                'sub_regions as old_sub_regions',
                'old_sub_regions.id',
                '=',
                'displaced_households.sub_region_id'
            )
            ->leftJoin(
                'sub_regions as new_sub_regions',
                'new_sub_regions.id',
                '=',
                'new_communities.sub_region_id'
            )
            ->where('displaced_households.is_archived', 0)
            ->select(
                DB::raw("
                    COALESCE(
                        households.english_name,
                        displaced_households.household_name
                    ) as household_name
                "),

                'displaced_household_statuses.name as status',

                'old_communities.english_name as old_community_name',

                'new_communities.english_name as new_community_name',

                'old_compound.old_compound_name',

                'new_compound.new_compound_name',

                'displaced_households.displacement_date',

                DB::raw("
                    COALESCE(
                        NULLIF(latest_history.last_update_date, '0000-00-00'),
                        NULLIF(
                            displaced_households.reconnection_date,
                            '0000-00-00'
                        )
                    ) as reinstallation_date
                "),

                'displaced_households.old_meter_number',

                DB::raw("
                    COALESCE(
                        all_energy_meters.meter_number,
                        displaced_households.new_meter_number
                    ) as new_meter_number
                "),

                'old_energy_systems.name as old_energy_system',

                'new_energy_systems.name as new_energy_system',

                DB::raw("
                    CASE
                        WHEN displaced_households
                            .displaced_household_status_id = 4
                            AND (
                                all_energy_meters.meter_case_id IS NULL
                                OR all_energy_meters.meter_case_id = 1
                            )
                        THEN 'Yes'
                        ELSE 'No'
                    END as reconnected_not_activated
                "),

                'meter_cases.meter_case_name_english as meter_case',

                DB::raw("
                    CASE
                        WHEN displaced_households.displacement_date IS NULL
                            OR displaced_households.displacement_date
                                = '0000-00-00'
                        THEN 'No Displacement Date'

                        WHEN COALESCE(
                            NULLIF(latest_history.last_update_date, '0000-00-00'),
                            NULLIF(displaced_households.reconnection_date, '0000-00-00')
                        ) IS NULL
                        THEN 'Not Reinstalled'

                        ELSE DATEDIFF(
                            COALESCE(
                                NULLIF(latest_history.last_update_date, '0000-00-00'),
                                NULLIF(displaced_households.reconnection_date, '0000-00-00')
                            ),
                            displaced_households.displacement_date
                        )
                    END as reconnection_days_flag
                "),

                DB::raw("
                    CASE
                        WHEN displaced_households.displacement_date IS NULL
                            OR displaced_households.displacement_date
                                = '0000-00-00'
                        THEN 'No Displacement Date'

                        WHEN COALESCE(
                            NULLIF(latest_history.last_update_date, '0000-00-00'),
                            NULLIF(displaced_households.reconnection_date, '0000-00-00')
                        ) IS NULL
                        THEN 'Not Reinstalled'

                        WHEN DATEDIFF(
                            COALESCE(
                                NULLIF(latest_history.last_update_date, '0000-00-00'),
                                NULLIF(displaced_households.reconnection_date, '0000-00-00')
                            ),
                            displaced_households.displacement_date
                        ) <= 1
                        THEN 'less than 1 day'

                        WHEN DATEDIFF(
                            COALESCE(
                                NULLIF(latest_history.last_update_date, '0000-00-00'),
                                NULLIF(displaced_households.reconnection_date, '0000-00-00')
                            ),
                            displaced_households.displacement_date
                        ) <= 7
                        THEN '2 days to 1 week'

                        WHEN DATEDIFF(
                            COALESCE(
                                NULLIF(latest_history.last_update_date, '0000-00-00'),
                                NULLIF(displaced_households.reconnection_date, '0000-00-00')
                            ),
                            displaced_households.displacement_date
                        ) <= 30
                        THEN '1 week to 1 month'

                        WHEN DATEDIFF(
                            COALESCE(
                                NULLIF(latest_history.last_update_date, '0000-00-00'),
                                NULLIF(displaced_households.reconnection_date, '0000-00-00')
                            ),
                            displaced_households.displacement_date
                        ) <= 90
                        THEN '1 month + 1 day to 3 months'

                        WHEN DATEDIFF(
                            COALESCE(
                                NULLIF(latest_history.last_update_date, '0000-00-00'),
                                NULLIF(displaced_households.reconnection_date, '0000-00-00')
                            ),
                            displaced_households.displacement_date
                        ) <= 180
                        THEN '3 months + 1 day to 6 months'

                        WHEN DATEDIFF(
                            COALESCE(
                                NULLIF(latest_history.last_update_date, '0000-00-00'),
                                NULLIF(displaced_households.reconnection_date, '0000-00-00')
                            ),
                            displaced_households.displacement_date
                        ) <= 360
                        THEN '6 months to 1 year'

                        ELSE 'More than 1 year'
                    END as reconnection_days
                "),
                    'displaced_households.area',

                    'displaced_households.system_retrieved',

                    'old_regions.english_name as old_region',

                    'new_regions.english_name as new_region',

                    'old_sub_regions.english_name as old_sub_region',

                    'new_sub_regions.english_name as new_sub_region',

                    'households.number_of_male',

                    'households.number_of_female',

                    'households.number_of_adults',

                    'households.number_of_children',

                    DB::raw("
                        CASE
                            WHEN households.number_of_male IS NOT NULL
                                AND households.number_of_female IS NOT NULL
                                AND households.number_of_adults IS NOT NULL
                                AND households.number_of_children IS NOT NULL
                                AND (
                                    households.number_of_adults
                                    + households.number_of_children
                                ) <> (
                                    households.number_of_male
                                    + households.number_of_female
                                )
                            THEN 'Discrepancy'
                            ELSE 'No Discrepancy'
                        END as discrepancies_status
                    "),

                    'households.phone_number',

                    'displaced_households.notes'
            );

        if ($this->request->filled('area')) {
            $data->where(
                'displaced_households.area',
                $this->request->area
            );
        }

        if ($this->request->filled('sub_region')) {
            $data->where(
                'displaced_households.sub_region_id',
                $this->request->sub_region
            );
        }

        if ($this->request->filled('community')) {
            $data->where(
                'old_communities.id',
                $this->request->community
            );
        }

        if ($this->request->filled('date')) {
            $data->where(
                'displaced_households.displacement_date',
                '>=',
                $this->request->date
            );
        }

        return $data->get();
    }

    /**
     * Write code on Method
     *
     * @return response()
     */
public function headings(): array
{
    return [
        'Household',
        'Status',
        'Old Community',
        'New Community',
        'Old Compound',
        'New Compound',
        'Date of displacement',
        'Reinstallation Date',
        'Old Meter Number',
        'New Meter Number',
        'Old Energy System',
        'New Energy System',
        'Reconnected but Not Activated (Discrepancy)',
        'Meter Case',
        'Time between displacement and reconnection (Days)',
        'Time between displacement and reconnection (Period)',
        'Area',
        'System Retrieved',
        'Old Region',
        'New Region',
        'Old Sub Region',
        'New Sub Region',
        'Number of Male',
        'Number of Female',
        'Number of Adults',
        'Number of Children',
        'Discrepancy',
        'Phone Number',
        'Notes',
    ];
}


    public function title(): string
    {

        return 'Displaced Households'; 
    }


    /**
     * Styling
     *
     * @return response()
     */
public function styles(Worksheet $sheet)
{
    $highestRow = $sheet->getHighestRow();
    $fullRange = 'A1:AC' . $highestRow;

    $sheet->setAutoFilter('A1:AC1');
    $sheet->freezePane('A2');

    $sheet->getStyle($fullRange)->getAlignment()->setVertical('top');
    $sheet->getStyle($fullRange)->getAlignment()->setWrapText(true);

    $sheet->getStyle('A1:AC1')->applyFromArray([
        'font' => [
            'bold' => true,
            'size' => 11,
            'color' => ['argb' => 'FFFFFFFF'],
        ],
        'fill' => [
            'fillType' => 'solid',
            'startColor' => ['argb' => 'FF2F5597'],
        ],
        'alignment' => [
            'horizontal' => 'center',
            'vertical' => 'center',
            'wrapText' => true,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => 'thin',
                'color' => ['argb' => 'FFD4D4D8'],
            ],
        ],
    ]);

    $sheet->getRowDimension(1)->setRowHeight(65);

    for ($columnIndex = 1; $columnIndex <= 29; $columnIndex++) {
        $column = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex);
        $sheet->getColumnDimension($column)->setAutoSize(false);
        $sheet->getColumnDimension($column)->setWidth(18);
    }

    $oldColumns = ['C', 'E', 'I', 'K', 'S', 'U'];
    $newColumns = ['D', 'F', 'J', 'L', 'T', 'V'];

    foreach ($oldColumns as $column) {
        $sheet->getStyle($column . '2:' . $column . $highestRow)
            ->getFill()
            ->setFillType('solid')
            ->getStartColor()
            ->setARGB('FFFFF1E6');

        $sheet->getStyle($column . '2')
            ->getFill()
            ->getStartColor()
            ->setARGB('FFF9DCC4');
    }

    foreach ($newColumns as $column) {
        $sheet->getStyle($column . '2:' . $column . $highestRow)
            ->getFill()
            ->setFillType('solid')
            ->getStartColor()
            ->setARGB('FFE8F5E9');

        $sheet->getStyle($column . '2')
            ->getFill()
            ->getStartColor()
            ->setARGB('FFCDECCF');
    }

    $sheet->getStyle('A2:AC' . $highestRow)->getBorders()->getAllBorders()
        ->setBorderStyle('hair')
        ->getColor()
        ->setARGB('FFE4E4E7');

    $sheet->getColumnDimension('A')->setWidth(27);
    $sheet->getColumnDimension('B')->setWidth(21);
    $sheet->getColumnDimension('G')->setWidth(19);
    $sheet->getColumnDimension('H')->setWidth(24);
    $sheet->getColumnDimension('M')->setWidth(25);
    $sheet->getColumnDimension('N')->setWidth(19);
    $sheet->getColumnDimension('O')->setWidth(30);
    $sheet->getColumnDimension('P')->setWidth(24);
    $sheet->getColumnDimension('AC')->setWidth(38);

    return [];
}
}
