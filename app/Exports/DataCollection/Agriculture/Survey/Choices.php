<?php

namespace App\Exports\DataCollection\Agriculture\Survey;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Events\AfterSheet;
use DB;

class Choices implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, 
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

        $regions = DB::table('regions')
            ->where('regions.is_archived', 0)
            ->select(
                DB::raw('"region" as list_name'), 
                'regions.english_name as name',
                'regions.arabic_name as label:Arabic (ar)',
                'regions.english_name as label:English (en)',
                DB::raw('false as region'),
                DB::raw('false as sub_region'),
                DB::raw('false as community')
            )
            ->get();

        $sub_regions = DB::table('sub_regions')
            ->join('regions', 'sub_regions.region_id', 'regions.id')
            ->where('sub_regions.is_archived', 0)
            ->select(
                DB::raw('"sub_region" as list_name'), 
                'sub_regions.english_name as name',
                'sub_regions.arabic_name as label:Arabic (ar)',
                'sub_regions.english_name as label:English (en)',
                'regions.english_name as region',
                DB::raw('false as sub_region'),
                DB::raw('false as community')
            )
            ->get();

        $communities = DB::table('communities')
            ->join('regions', 'communities.region_id', 'regions.id')
            ->join('sub_regions', 'communities.sub_region_id', 'sub_regions.id')
            ->where('communities.is_archived', 0)
            ->select(
                DB::raw('"community" as list_name'), 
                'communities.english_name as name',
                'communities.arabic_name as label:Arabic (ar)',
                'communities.english_name as label:English (en)',
                'regions.english_name as region',
                'sub_regions.english_name as sub_region',
                DB::raw('false as community')
            )
            ->get();

        $households = DB::table('households')
            ->join('communities', 'communities.id', 'households.community_id')
            ->join('agriculture_holders', 'households.id', 'agriculture_holders.household_id')
            ->where('households.is_archived', 0)
            ->where('agriculture_holders.agriculture_holder_status_id', 4)
            ->select(
                DB::raw('"household" as list_name'), 
                'households.comet_id as name',
                'households.arabic_name as label:Arabic (ar)',
                'households.english_name as label:English (en)',
                DB::raw('false as region'),
                DB::raw('false as sub_region'),
                'communities.english_name as community'
            )
            ->get(); 


        $fixedList = [
            [
                'list_name' => 'cost_reduced', 
                'name' => 'Yes',
                'label:Arabic (ar)' => 'نعم',
                'label:English (en)' => 'Yes',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'cost_reduced', 
                'name' => 'No',
                'label:Arabic (ar)' => 'لا',
                'label:English (en)' => 'No',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'cost_reduced_reasons', 
                'name' => '1',
                'label:Arabic (ar)' => 'شراء كميات أقل من الأعلاف',
                'label:English (en)' => 'Buying smaller quantities of feed',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'cost_reduced_reasons', 
                'name' => '2',
                'label:Arabic (ar)' => 'التحول إلى أنواع أعلاف أقل تكلفة',
                'label:English (en)' => 'Switching to cheaper feed types',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'cost_reduced_reasons', 
                'name' => '3',
                'label:Arabic (ar)' => 'انخفاض أسعار الأعلاف في السوق',
                'label:English (en)' => 'Market prices of feed decreased',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'cost_reduced_reasons', 
                'name' => '4',
                'label:Arabic (ar)' => 'انخفاض الحاجة إلى المكملات الغذائية',
                'label:English (en)' => 'Reduced need for supplements',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'cost_reduced_reasons', 
                'name' => 'other',
                'label:Arabic (ar)' => 'أسباب أخرى',
                'label:English (en)' => 'Other',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            
            [
                'list_name' => 'cost_not_reduced_reasons', 
                'name' => '1',
                'label:Arabic (ar)' => 'ارتفاع أسعار الأعلاف في السوق',
                'label:English (en)' => 'Market prices of feed increased',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'cost_not_reduced_reasons', 
                'name' => '2',
                'label:Arabic (ar)' => 'الاستمرار في شراء نفس كمية الأعلاف',
                'label:English (en)' => 'Still purchasing the same quantity of feed',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'cost_not_reduced_reasons', 
                'name' => '3',
                'label:Arabic (ar)' => 'التحول إلى أنواع أعلاف أكثر تكلفة',
                'label:English (en)' => 'Switching to more expensive feed types',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'cost_not_reduced_reasons', 
                'name' => '4',
                'label:Arabic (ar)' => 'وجود تكاليف إضافية ألغت أي وفورات',
                'label:English (en)' => 'Additional costs offset savings',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'cost_not_reduced_reasons', 
                'name' => 'other',
                'label:Arabic (ar)' => 'أسباب اخرى',
                'label:English (en)' => 'Other',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
        ];


        $query = collect($regions)
            ->merge($sub_regions)
            ->merge($communities)
            ->merge($households)
            ->merge($fixedList); 

        return $query;
    }


    /**
     * Write code on Method
     *
     * @return response()
     */
    public function headings(): array
    {

        return ['list_name', 'name', 'label:Arabic (ar)', 'label:English (en)', 'region', 'sub_region', 'community'];
    }

    public function title(): string
    {

        return 'choices';
    }

    public function startCell(): string
    {

        return 'A1';
    } 


    /**
     * Styling
     *
     * @return response()
     */
    public function styles(Worksheet $sheet)
    {
        $sheet->setAutoFilter('A1:H1');

        return [

            // Style the first row as bold text.
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}