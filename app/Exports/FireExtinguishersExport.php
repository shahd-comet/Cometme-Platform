<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use DB;

class FireExtinguishersExport implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, 
WithStyles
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
        $data = DB::table('fire_extinguisher_installations')
            ->leftJoin('energy_systems', 'fire_extinguisher_installations.energy_system_id', 'energy_systems.id')
            ->leftJoin('energy_system_types', 'energy_systems.energy_system_type_id', 'energy_system_types.id')
            ->leftJoin('repositories', 'fire_extinguisher_installations.repository_id', 'repositories.id')
            ->leftJoin('fire_extinguisher_installation_teams', 'fire_extinguisher_installations.id', 
                'fire_extinguisher_installation_teams.fire_extinguisher_installation_id')
            ->leftJoin('users', 'fire_extinguisher_installation_teams.user_id', 'users.id')
            ->leftJoin('fire_extinguisher_installation_types', 'fire_extinguisher_installations.id', 
                'fire_extinguisher_installation_types.fire_extinguisher_installation_id')
            ->leftJoin('energy_fire_extinguishers', 'energy_fire_extinguishers.id', 
                'fire_extinguisher_installation_types.energy_fire_extinguisher_id')
            ->where('fire_extinguisher_installations.is_archived', 0)
            ->groupBy('fire_extinguisher_installations.id')
            ->select(
                DB::raw('IFNULL(energy_systems.name, repositories.name) as agent'),
                'fire_extinguisher_installations.quantity', 
                DB::raw("
                    GROUP_CONCAT(
                        DISTINCT CONCAT(
                            energy_fire_extinguishers.model,
                            ' (',
                            fire_extinguisher_installation_types.quantity,
                            ')'
                        )
                        SEPARATOR ', '
                    ) as model
                "),
                'fire_extinguisher_installations.installation_date', 
                DB::raw("
                    GROUP_CONCAT(DISTINCT users.name SEPARATOR ', ') as users
                "),
                'fire_extinguisher_installations.notes', 
            ); 

        return $data->get();
    }

    /**
     * Write code on Method
     *
     * @return response()
     */
    public function headings(): array
    {
        return ["Location", "Total quantity", "Models (#)", "Installation Date", "Installed By", "Notes"];
    }

    public function title(): string
    {
        return 'Installed Fire Extinguishers';
    }

    /**
     * Styling
     *
     * @return response()
     */
    public function styles(Worksheet $sheet)
    {
        $sheet->setAutoFilter('A1:E1');

        return [
            // Style the first row as bold text.
            1    => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}