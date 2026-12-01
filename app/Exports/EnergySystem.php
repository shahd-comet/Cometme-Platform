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

use DB;



class EnergySystem implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, 

    WithStyles, WithEvents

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

        $query = DB::table('energy_systems')
            ->join('energy_system_types', 'energy_systems.energy_system_type_id', 'energy_system_types.id')
            ->leftJoin('energy_system_statuses', 'energy_systems.energy_system_status_id', 'energy_system_statuses.id')
            ->leftJoin('energy_systems as retrieved_energy_systems', 'energy_systems.retrieved_energy_system_id', 
                'retrieved_energy_systems.id')
            ->leftJoin('communities', 'energy_systems.community_id', 'communities.id')
            ->leftJoin('compounds', 'energy_systems.compound_id', 'compounds.id')
            ->where('energy_systems.is_archived', 0)
            ->select(
                'energy_systems.name', 
                DB::raw("
                    CASE
                        WHEN compounds.english_name IS NOT NULL
                            THEN CONCAT(
                                communities.english_name,
                                ' - ',
                                compounds.english_name
                            )
                        ELSE communities.english_name
                    END AS location
                "),
                'energy_systems.installation_year',
                'energy_system_types.name as type', 'energy_system_statuses.name as status', 
                'retrieved_energy_systems.name as retrieved', 'energy_systems.total_rated_power', 
                'energy_systems.generated_power', 'energy_systems.turbine_power', 
                'energy_systems.total_costs'
            );



       // die($query->get());



        if($this->request->community_id) {



            $query->LeftJoin('communities', 'energy_systems.community_id', '=', 

                'communities.id')

                ->where("energy_systems.community_id", $this->request->community_id);

        }

        if($this->request->energy_type_id) {



            $query->where("energy_systems.energy_system_type_id", $this->request->energy_type_id);

        }

        if($this->request->year_from) {



            $query->where("energy_systems.installation_year", ">=", $this->request->year_from);

        }



        return $query->get();

    } 



    /**

     * Write code on Method

     *

     * @return response()

     */

    public function headings(): array

    {

        return ["Energy System", "Community", "Installation Year", "Energy System Type", "Energy (New/Old)", 
        
            "Retrieved System From", "Total Rated Power", "Generated Power", "Turbine Power", "Total Cost"

        ];

    }



    public function title(): string

    {

        return 'Energy Systems';

    }



    /**

     * Write code on Method

     *

     * @return response()

     */

    public function registerEvents(): array

    {

        return [

            AfterSheet::class => function (AfterSheet $event) {

              

                $event->sheet->getDelegate()->freezePane('A2');  

            },

        ];

    }



    /**

     * Styling

     *

     * @return response()

     */

    public function styles(Worksheet $sheet)

    {

        $sheet->setAutoFilter('A1:J1');



        return [

            // Style the first row as bold text.

            1    => ['font' => ['bold' => true, 'size' => 12]],

        ];

    }

}