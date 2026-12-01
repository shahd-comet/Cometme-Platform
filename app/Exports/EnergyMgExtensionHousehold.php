<?php


namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents; 
use Maatwebsite\Excel\Events\AfterSheet;
use \Carbon\Carbon;
use DB;


class EnergyMgExtensionHousehold implements FromCollection, WithHeadings, WithTitle,
    ShouldAutoSize, WithStyles, WithEvents
{

    protected $request;

    public function __construct($request)
    {

        $this->request = $request;
    }


    public function collection()
    {
        $cycleId = $this->request->energy_cycle_id;

        $data = DB::table('all_energy_meters')
            ->join('households', 'households.id', 'all_energy_meters.household_id')
            ->join('household_statuses', 'household_statuses.id', 'households.household_status_id')
            ->join('communities', 'households.community_id', 'communities.id')
            ->join('meter_cases', 'all_energy_meters.meter_case_id', 'meter_cases.id')
            ->leftJoin('energy_systems', 'all_energy_meters.energy_system_id', 'energy_systems.id')
            ->leftJoin('all_energy_meter_donors', 'all_energy_meters.id', 'all_energy_meter_donors.all_energy_meter_id')
            ->leftJoin('donors', 'all_energy_meter_donors.donor_id', 'donors.id')
            ->where('all_energy_meters.installation_type_id', 3)
            ->where('all_energy_meters.is_archived', 0)
            ->where('households.is_archived', 0)
            ->where('all_energy_meters.energy_system_cycle_id', $cycleId)
            ->select(
                'households.english_name as household',
                'communities.english_name as community_name',
                'household_statuses.status',
                'energy_systems.name as energy_system',
                'all_energy_meters.meter_number', 
                'meter_cases.meter_case_name_english',
                'all_energy_meters.meter_active',
                'all_energy_meters.installation_date',
                'all_energy_meters.daily_limit',
                'households.number_of_male',
                'households.number_of_female',
                'households.number_of_adults',
                'households.number_of_children',
                'households.phone_number',
                DB::raw('group_concat(DISTINCT donors.donor_name) as donors')
            );


        return $data->get();
    }


    public function headings(): array
    {
        return [
            'Household',
            'Community',
            'Status',
            'System Name',
            'Meter Number',
            'Meter Case',
            'Meter Active',
            'Installation Date',
            'Daily Limit',
            'Number of Male',
            'Number of Female',
            'Number of Adults',
            'Number of Children',
            'Phone Number',
            'Donors',
        ];
    }


    public function title(): string
    {

        return 'MG Extension Users';
    }


    public function registerEvents(): array
    {
        return [
            AfterSheet::class => fn ($event) =>
                $event->sheet->getDelegate()->freezePane('A2'),
        ];
    }


    public function styles(Worksheet $sheet)
    {

        $sheet->setAutoFilter('A1:U1');

        return [

            1 => ['font' => ['bold' => true]],
        ];
    }
}