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

use App\Models\HouseholdStatus;

use DB;
 


class EnergyCompoundHousehold implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, 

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

        $householdStatus = HouseholdStatus::where('status', "On Hold")->first();
        $cycleId = $this->request->energy_cycle_id;


        $queryCompounds = DB::table('compounds')

            ->join('communities', 'communities.id', 'compounds.community_id')

            ->join('regions', 'communities.region_id', 'regions.id')

            ->join('sub_regions', 'communities.sub_region_id', 'sub_regions.id')

            ->leftJoin('compound_households', 'compound_households.compound_id', 'compounds.id')

            ->join('households', 'compound_households.household_id', 'households.id')

            ->leftJoin('household_statuses', 'households.household_status_id', 

                'household_statuses.id')

            ->leftJoin('energy_system_types', 'households.energy_system_type_id', 'energy_system_types.id')

            ->leftJoin('all_energy_meters', 'all_energy_meters.household_id', 'households.id')

            ->leftJoin('energy_systems', 'all_energy_meters.energy_system_id', 'energy_systems.id')

            ->leftJoin('meter_cases', 'all_energy_meters.meter_case_id', 'meter_cases.id')

            ->leftJoin('grid_community_compounds', 'compounds.id',

                'grid_community_compounds.compound_id')

            ->leftJoin('all_energy_meter_donors', 'all_energy_meter_donors.all_energy_meter_id', 
                'all_energy_meters.id')
            ->leftJoin('donors', 'all_energy_meter_donors.donor_id', 'donors.id')

            ->leftJoin('energy_systems as energy_systems1', 'compounds.id', 'energy_systems1.compound_id')
            ->leftJoin('energy_system_statuses', 'energy_system_statuses.id', 'energy_systems1.energy_system_status_id')
            ->leftJoin('energy_systems as retrieved_energy_systems', 'retrieved_energy_systems.id', 
                'energy_systems1.retrieved_energy_system_id')

            ->where('communities.is_archived', 0)

            ->where('compounds.is_archived', 0)

            ->where('households.is_archived', 0)

            //->where('compound_households.is_archived', 0)

            //->where('all_energy_meters.is_archived', 0)

            ->where('households.household_status_id', '!=', $householdStatus->id)

            ->select(

                'households.english_name as household',

                'household_statuses.status as status',

                'communities.english_name as community_name',

                'compounds.english_name as compound_name',

                DB::raw("
                    CASE
                        WHEN EXISTS (
                            SELECT 1
                            FROM displaced_households
                            WHERE displaced_households.household_id = households.id
                            AND displaced_households.is_archived = 0
                        )
                        THEN 'Displaced'
                        ELSE 'New'
                    END AS household_type
                "),

                DB::raw("
                    CASE
                        WHEN energy_system_statuses.name = 'Old (Retrieved) System'
                        THEN CONCAT(
                            energy_system_statuses.name,
                            ' / ',
                            COALESCE(retrieved_energy_systems.name, '')
                        )
                        ELSE energy_system_statuses.name
                    END AS system_status
                "),

                'energy_systems.name as system_name', 

                'energy_system_types.name', 

                'all_energy_meters.meter_number', 

                'meter_cases.meter_case_name_english', 'all_energy_meters.meter_active', 

                'all_energy_meters.installation_date', 'all_energy_meters.daily_limit',

                DB::raw('
                    CASE
                        WHEN all_energy_meters.is_main = "No" THEN "Yes"
                        ELSE "No"
                    END as shared_user
                '),

                DB::raw('CASE WHEN households.number_of_male IS NULL 

                        OR households.number_of_female IS NULL 

                        OR households.number_of_adults IS NULL 

                        OR households.number_of_children IS NULL 

                    THEN "Missing Details" 

                    ELSE "Complete"  

                    END as details_status'),

                'households.number_of_male', 

                'households.number_of_female', 'households.number_of_adults', 

                'households.number_of_children', 

                DB::raw('CASE 

                    WHEN (households.number_of_male IS NOT NULL AND households.number_of_female IS NOT NULL 

                        AND households.number_of_adults IS NOT NULL AND households.number_of_children IS NOT NULL 

                        AND (households.number_of_adults + households.number_of_children) <> (households.number_of_male + households.number_of_female))

                    THEN "Discrepancy" 

                    ELSE "No Discrepancy" 

                    END as discrepancies_status'),

                'households.phone_number',

                DB::raw('group_concat(DISTINCT CASE WHEN all_energy_meter_donors.is_archived = 0 
                    THEN donors.donor_name END) as donors')

            ) 

            ->groupBy('households.english_name');

 

        $queryCommunities = DB::table('communities')

            ->join('regions', 'communities.region_id', 'regions.id')

            ->join('sub_regions', 'communities.sub_region_id', 'sub_regions.id')

            ->join('community_statuses', 'communities.community_status_id', 

                'community_statuses.id')

            ->join('households', 'households.community_id','communities.id')

            ->leftJoin('household_statuses', 'households.household_status_id', 

                'household_statuses.id')

            ->leftJoin('all_energy_meters', 'all_energy_meters.household_id', 'households.id')
            ->leftJoin('energy_system_statuses as energy_meter_statuses', 'energy_meter_statuses.id', 
                'all_energy_meters.energy_system_status_id')

            ->leftJoin('meter_cases', 'all_energy_meters.meter_case_id', 'meter_cases.id')

            ->leftJoin('energy_systems', 'all_energy_meters.energy_system_id', 'energy_systems.id')

            ->leftJoin('energy_system_types', 'energy_system_types.id',

                'households.energy_system_type_id')

            ->leftJoin('all_energy_meter_donors', 'all_energy_meter_donors.all_energy_meter_id', 
                'all_energy_meters.id')
            ->leftJoin('donors', 'all_energy_meter_donors.donor_id', 'donors.id')

            ->leftJoin('energy_systems as energy_systems1', 'communities.id', 'energy_systems1.community_id')
            ->leftJoin('energy_system_statuses', 'energy_system_statuses.id', 'energy_systems1.energy_system_status_id')
            ->leftJoin('energy_systems as retrieved_energy_systems', 'retrieved_energy_systems.id', 
                'energy_systems1.retrieved_energy_system_id')

            ->where('communities.is_archived', 0)

            ->where('households.is_archived', 0)

            ->whereNotNull('communities.energy_system_cycle_id')

            ->where('households.household_status_id', '!=', $householdStatus->id)


            ->whereNotExists(function ($query) {

                $query->select(DB::raw(1))

                    ->from('compounds')

                    ->whereRaw('compounds.community_id = communities.id');

            })

            ->whereNotExists(function ($query) {

                $query->select(DB::raw(1))

                    ->from('displaced_households')

                    ->whereRaw('displaced_households.household_id = households.id');

            })

            ->select(

                'households.english_name as household',

                'household_statuses.status as status',

                'communities.english_name as community_name',

                DB::raw('" " as space'),
                

                DB::raw("
                    CASE
                        WHEN EXISTS (
                            SELECT 1
                            FROM displaced_households
                            WHERE displaced_households.household_id = households.id
                            AND displaced_households.is_archived = 0
                        )
                        THEN 'Displaced'
                        ELSE 'New'
                    END AS household_type
                "),

                DB::raw("
                    CASE
                        WHEN energy_system_statuses.name IS NULL
                            THEN energy_meter_statuses.name

                        WHEN energy_system_statuses.name = 'Old (Retrieved) System'
                            THEN CONCAT(
                                energy_system_statuses.name,
                                ' / ',
                                COALESCE(retrieved_energy_systems.name, '')
                            )

                        ELSE energy_system_statuses.name
                    END AS system_status
                "),

                'energy_systems.name as system_name', 

                'energy_system_types.name', 

                'all_energy_meters.meter_number', 

                'meter_cases.meter_case_name_english', 'all_energy_meters.meter_active', 

                'all_energy_meters.installation_date', 'all_energy_meters.daily_limit',

                DB::raw('
                    CASE
                        WHEN all_energy_meters.is_main = "No" THEN "Yes"
                        ELSE "No"
                    END as shared_user
                '),

                DB::raw('CASE WHEN households.number_of_male IS NULL 

                        OR households.number_of_female IS NULL 

                        OR households.number_of_adults IS NULL 

                        OR households.number_of_children IS NULL 

                    THEN "Missing Details" 

                    ELSE "Complete" 

                    END as details_status'),

                'households.number_of_male', 

                'households.number_of_female', 'households.number_of_adults', 

                'households.number_of_children', 

                DB::raw('CASE 

                    WHEN (households.number_of_male IS NOT NULL AND households.number_of_female IS NOT NULL 

                        AND households.number_of_adults IS NOT NULL AND households.number_of_children IS NOT NULL 

                        AND (households.number_of_adults + households.number_of_children) <> (households.number_of_male + households.number_of_female))

                    THEN "Discrepancy" 

                    ELSE "No Discrepancy" 

                    END as discrepancies_status'),

                'households.phone_number',

                DB::raw('group_concat(DISTINCT CASE WHEN all_energy_meter_donors.is_archived = 0 
                    THEN donors.donor_name END) as donors')

            )

            ->groupBy('households.english_name');


            //die($queryCommunities->get());

            

        $queryPublics = DB::table('public_structures')

            ->join('communities', 'public_structures.community_id', 'communities.id')

            ->join('regions', 'communities.region_id', 'regions.id')

            ->join('sub_regions', 'communities.sub_region_id', 'sub_regions.id')                

            ->leftJoin('public_structure_statuses', 'public_structures.public_structure_status_id', 'public_structure_statuses.id')

            ->leftJoin('compounds', 'public_structures.compound_id', 'compounds.id')

            ->join('all_energy_meters', 'public_structures.id', 'all_energy_meters.public_structure_id')

            ->leftJoin('energy_systems', 'all_energy_meters.energy_system_id', 'energy_systems.id')

            ->leftJoin('energy_system_types', 'all_energy_meters.energy_system_type_id', 'energy_system_types.id')

            ->leftJoin('meter_cases', 'all_energy_meters.meter_case_id', 'meter_cases.id')

            ->leftJoin('all_energy_meter_donors', 'all_energy_meter_donors.all_energy_meter_id', 
                'all_energy_meters.id')
            ->leftJoin('donors', 'all_energy_meter_donors.donor_id', 'donors.id')

            ->where('communities.is_archived', 0)

            ->where('public_structures.is_archived', 0)

            ->select(

                'public_structures.english_name as household',

                'public_structure_statuses.status as status',

                'communities.english_name as community_name',

                'compounds.english_name as compound_name',

                DB::raw('" " as space'),

                DB::raw('" " as space'),

                'energy_systems.name as system_name', 

                'energy_system_types.name', 

                'all_energy_meters.meter_number', 

                'meter_cases.meter_case_name_english', 'all_energy_meters.meter_active', 

                'all_energy_meters.installation_date', 'all_energy_meters.daily_limit',

                DB::raw('
                    CASE
                        WHEN all_energy_meters.is_main = "No" THEN "Yes"
                        ELSE "No"
                    END as shared_user
                '),

                DB::raw('false as details_status'), 

                DB::raw('false as number_of_male'), 

                DB::raw('false as number_of_female'), 

                DB::raw('false as number_of_adults'), 

                DB::raw('false as number_of_children'), 

                DB::raw('false as discrepancies_status'), 

                'public_structures.phone_number',

                DB::raw('group_concat(DISTINCT CASE WHEN all_energy_meter_donors.is_archived = 0 
                    THEN donors.donor_name END) as donors')

            ) 

            ->groupBy('public_structures.english_name');





        if($this->request->energy_cycle_id) {
 


            $queryCommunities->where("communities.energy_system_cycle_id", $this->request->energy_cycle_id);

            $queryCompounds->where("compounds.energy_system_cycle_id", $this->request->energy_cycle_id);

            $queryPublics->where("all_energy_meters.energy_system_cycle_id", $this->request->energy_cycle_id);

            // $queryCommunities->where("all_energy_meters.energy_system_cycle_id", $this->request->energy_cycle_id);

            // $queryCompounds->where("all_energy_meters.energy_system_cycle_id", $this->request->energy_cycle_id);

            // $queryPublics->where("all_energy_meters.energy_system_cycle_id", $this->request->energy_cycle_id);

        }



        $communitiesCollection = collect($queryCommunities->get());

        $compoundsCollection = collect($queryCompounds->get());

        $publicsCollection = collect($queryPublics->get());



        return $compoundsCollection->merge($communitiesCollection)->merge($publicsCollection);

    } 



    /**

     * Write code on Method

     *

     * @return response()

     */

    public function headings(): array

    {

        return ["Holder (Household/Public)", "Status", "Community", "Compound", "Household (Displaced, New)",
        
            "System Status (Old/New)", "Energy System", "System Type", "Meter Number", "Meter Case", 
            
            "Meter Active", "Installation Date", "Daily Limit", "Shared User", "All Details", "Number of male", 
            
            "Number of Female", "Number of adults", "Number of children", "Discrepancy", "Phone number", "Donors"];

    }



    public function title(): string

    {

        return '(Households Publics) - New Community';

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

        $sheet->setAutoFilter('A1:V1');



        return [

            // Style the first row as bold text.

            1    => ['font' => ['bold' => true, 'size' => 12]],

        ];

    }

}