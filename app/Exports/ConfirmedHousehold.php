<?php

namespace App\Exports;

use App\Models\HouseholdStatus;
use App\Models\PublicStructureStatus;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Illuminate\Support\Facades\DB;

class ConfirmedHousehold implements
    FromCollection,
    WithHeadings,
    WithTitle,
    ShouldAutoSize,
    WithStyles,
    WithEvents
{
    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function collection()
    {
        $statusHousehold = HouseholdStatus::where(
            'status',
            'like',
            '%Confirmed%'
        )->first();

        $statusPublic = PublicStructureStatus::where(
            'status',
            'like',
            '%Confirmed%'
        )->first();

        $query = DB::table('households')
            ->join(
                'communities',
                'households.community_id',
                'communities.id'
            )
            ->join(
                'regions',
                'communities.region_id',
                'regions.id'
            )
            ->leftJoin(
                'all_energy_meters',
                'all_energy_meters.household_id',
                'households.id'
            )
            ->leftJoin(
                'energy_system_types',
                'all_energy_meters.energy_system_type_id',
                'energy_system_types.id'
            )
            ->leftJoin(
                'household_meters',
                'household_meters.household_id',
                'households.id'
            )
            ->leftJoin(
                'all_energy_meters as energy_users',
                'energy_users.id',
                'household_meters.energy_user_id'
            )
            ->leftJoin(
                'meter_cases',
                'energy_users.meter_case_id',
                'meter_cases.id'
            )
            ->leftJoin(
                'households as main_users',
                'energy_users.household_id',
                'main_users.id'
            )
            ->leftJoin(
                'household_meters as main_meters',
                'main_meters.energy_user_id',
                'energy_users.id'
            )
            ->leftJoin(
                'users',
                'households.referred_by_id',
                'users.id'
            )
            ->where('households.is_archived', 0)
            ->where('households.internet_holder_young', 0)
            ->where(
                'households.household_status_id',
                $statusHousehold ? $statusHousehold->id : -1
            )
            ->select(
                'households.english_name as english_name',
                'households.arabic_name as arabic_name',
                'communities.english_name as community_name',
                'regions.english_name as region_name',
                DB::raw("
                    CASE
                        WHEN households.request_date IS NOT NULL
                            THEN households.request_date
                        ELSE DATE(households.created_at)
                    END as created_at
                "),
                'users.name as referred_by',
                DB::raw("
                    CASE
                        WHEN all_energy_meters.is_main = 'No'
                            THEN 'Served'
                        ELSE 'Service requested'
                    END as status
                "),
                'households.number_of_people',
                'households.phone_number',
                'energy_system_types.name as type',
                'main_users.english_name as main_holder',
                'energy_users.meter_number',
                'meter_cases.meter_case_name_english',
                DB::raw(
                    'COUNT(main_meters.id) as energy_user_id_count'
                ),
                'households.confirmation_notes as confirmed_notes'
            )
            ->groupBy(
                'households.english_name',
                'households.arabic_name',
                'communities.english_name',
                'regions.english_name',
                'households.request_date',
                'households.created_at',
                'users.name',
                'all_energy_meters.is_main',
                'households.number_of_people',
                'households.phone_number',
                'energy_system_types.name',
                'main_users.english_name',
                'energy_users.meter_number',
                'meter_cases.meter_case_name_english',
                'households.confirmation_notes'
            );

        $queryPublic = DB::table('public_structures')
            ->join(
                'communities',
                'public_structures.community_id',
                'communities.id'
            )
            ->join(
                'regions',
                'communities.region_id',
                'regions.id'
            )
            ->leftJoin(
                'all_energy_meters',
                'all_energy_meters.public_structure_id',
                'public_structures.id'
            )
            ->leftJoin(
                'energy_system_types',
                'all_energy_meters.energy_system_type_id',
                'energy_system_types.id'
            )
            ->leftJoin(
                'household_meters',
                'household_meters.public_structure_id',
                'public_structures.id'
            )
            ->leftJoin(
                'all_energy_meters as energy_users',
                'energy_users.id',
                'household_meters.energy_user_id'
            )
            ->leftJoin(
                'meter_cases',
                'energy_users.meter_case_id',
                'meter_cases.id'
            )
            ->leftJoin(
                'households as main_users',
                'energy_users.household_id',
                'main_users.id'
            )
            ->leftJoin(
                'users',
                'public_structures.referred_by_id',
                'users.id'
            )
            ->where('public_structures.is_archived', 0)
            ->where(
                'public_structures.public_structure_status_id',
                $statusPublic ? $statusPublic->id : -1
            )
            ->select(
                'public_structures.english_name as english_name',
                'public_structures.arabic_name as arabic_name',
                'communities.english_name as community_name',
                'regions.english_name as region_name',
                'public_structures.created_at as created_at',
                'users.name as referred_by',
                DB::raw("
                    CASE
                        WHEN all_energy_meters.is_main = 'No'
                            THEN 'Served'
                        ELSE 'Service requested'
                    END as status
                "),
                DB::raw('false as number_of_people'),
                'public_structures.phone_number',
                'energy_system_types.name as type',
                'main_users.english_name as main_holder',
                'energy_users.meter_number',
                'meter_cases.meter_case_name_english',
                DB::raw('false as energy_user_id_count'),
                'public_structures.notes as confirmed_notes'
            );

        if ($this->request->community_id) {
            $query->where(
                'communities.id',
                $this->request->community_id
            );

            $queryPublic->where(
                'communities.id',
                $this->request->community_id
            );
        }

        if ($this->request->status === 'served') {
            $query->where('all_energy_meters.is_main', 'No');
            $queryPublic->where('all_energy_meters.is_main', 'No');
        } elseif ($this->request->status === 'service_requested') {
            $filter = function ($q) {
                $q->where('all_energy_meters.is_main', '!=', 'No')
                    ->orWhereNull('all_energy_meters.is_main');
            };

            $query->where($filter);
            $queryPublic->where($filter);
        }

        if ($this->request->energy_system_type_id) {
            $query->where(
                'energy_system_types.id',
                $this->request->energy_system_type_id
            );

            $queryPublic->where(
                'energy_system_types.id',
                $this->request->energy_system_type_id
            );
        }

        if ($this->request->request_date) {
            $requestDate = $this->request->request_date;

            $query->where(function ($q) use ($requestDate) {
                $q->whereRaw(
                    'DATE(households.created_at) >= ?',
                    [$requestDate]
                )->orWhereRaw(
                    'households.request_date >= ?',
                    [$requestDate]
                );
            });

            $queryPublic->whereRaw(
                'DATE(public_structures.created_at) >= ?',
                [$requestDate]
            );
        }

        return $query
            ->unionAll($queryPublic)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Household/Public (English)',
            'Household/Public (Arabic)',
            'Community',
            'Region',
            'Request Date',
            'Referred By',
            'Household/Public Status',
            'Number of People',
            'Phone Number',
            'Energy Type',
            'Meter Holder',
            'Meter Number',
            'Meter Case',
            'Number of people linked to shared meter',
            'Confirmed Notes',
        ];
    }

    public function title(): string
    {
        return 'MISC Confirmed Households/Publics';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->freezePane('A2');
            },
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->setAutoFilter('A1:O1');

        $lastRow = $sheet->getHighestRow();

        foreach (range('A', 'O') as $column) {
            $color = in_array(
                $column,
                ['A', 'B', 'C', 'D', 'E', 'F', 'G'],
                true
            ) ? 'ADD8E6' : '86af49';

            $sheet
                ->getStyle($column . '1:' . $column . $lastRow)
                ->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['argb' => $color],
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => '000000'],
                        ],
                    ],
                ]);
        }

        $sheet
            ->getStyle('O1:O' . $lastRow)
            ->getAlignment()
            ->setWrapText(true);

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