<?php

namespace App\Exports\DataCollection\Partially;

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
                'regions.english_name as label:English (en)',
                'regions.arabic_name as label:Arabic (ar)',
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
                'sub_regions.english_name as label:English (en)',
                'sub_regions.arabic_name as label:Arabic (ar)',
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
                'communities.english_name as label:English (en)',
                'communities.arabic_name as label:Arabic (ar)',
                'regions.english_name as region',
                'sub_regions.english_name as sub_region',
                DB::raw('false as community')
            )
            ->get();

        $compounds = DB::table('compounds')
            ->join('communities', 'compounds.community_id', 'communities.id')
            ->where('compounds.is_archived', 0)
            ->select(
                DB::raw('"compound" as list_name'), 
                'compounds.english_name as name',
                'compounds.english_name as label:English (en)',
                'compounds.arabic_name as label:Arabic (ar)',
                DB::raw('false as region'),
                DB::raw('false as sub_region'),
                'communities.english_name as community'
            )
            ->get();

        $households = DB::table('households')
            ->join('communities', 'households.community_id', 'communities.id')
            ->join('regions', 'communities.region_id', 'regions.id')
            ->join('sub_regions', 'communities.sub_region_id', 'sub_regions.id')
            ->where('households.is_archived', 0)
            ->where('households.household_status_id', '!=', 9)
            ->select(
                DB::raw('"household" as list_name'), 
                'households.comet_id as name',
                'households.english_name as label:English (en)',
                'households.arabic_name as label:Arabic (ar)',
                'regions.english_name as region',
                'sub_regions.english_name as sub_region',
                'communities.english_name as community'
            )
            ->get();


        $mainUsers =  DB::table('all_energy_meters')
            ->join('households', 'all_energy_meters.household_id', 'households.id')
            ->join('communities', 'households.community_id', 'communities.id')
            ->join('regions', 'communities.region_id', 'regions.id')
            ->join('sub_regions', 'communities.sub_region_id', 'sub_regions.id')
            ->where('all_energy_meters.is_archived', 0)
            ->select(
                DB::raw('"main_user" as list_name'), 
                'all_energy_meters.id as name',
                'households.english_name as label:English (en)',
                'households.arabic_name as label:Arabic (ar)',
                'regions.english_name as region',
                'sub_regions.english_name as sub_region',
                'communities.english_name as community'
            )
            ->get();

        $meterCaseDescriptions = DB::table('meter_case_descriptions')
            ->select(
                DB::raw('"meter_case_description" as list_name'), 
                'meter_case_descriptions.english_name as name',
                'meter_case_descriptions.english_name as label:English (en)',
                'meter_case_descriptions.arabic_name as label:Arabic (ar)',
                DB::raw('false as region'),
                DB::raw('false as sub_region'),
                DB::raw('false as community')
            )
            ->get();

        $systemTypes = DB::table('energy_system_types')
            ->where('energy_system_types.is_archived', 0)
            ->select(
                DB::raw('"system_type" as list_name'), 
                'energy_system_types.name as name',
                'energy_system_types.name as label:English (en)',
                'energy_system_types.name as label:Arabic (ar)',
                DB::raw('false as region'),
                DB::raw('false as sub_region'),
                DB::raw('false as community')
            )
            ->get();

        $household_status = DB::table('displaced_household_statuses')
            ->select(
                DB::raw('"displaced_household_status" as list_name'), 
                'displaced_household_statuses.name as name',
                'displaced_household_statuses.name as label:English (en)',
                'displaced_household_statuses.arabic_name as label:Arabic (ar)',
                DB::raw('false as region'),
                DB::raw('false as sub_region'),
                DB::raw('false as community')
            )
            ->get();


        $new_regions = DB::table('sub_regions')
            ->where('sub_regions.is_archived', 0)
            ->select(
                DB::raw('"new_region" as list_name'), 
                'sub_regions.english_name as name',
                'sub_regions.english_name as label:English (en)',
                'sub_regions.arabic_name as label:Arabic (ar)',
                DB::raw('false as region'),
                DB::raw('false as sub_region'),
                DB::raw('false as community')
            )
            ->get();

        $fixedList = [
            [
                'list_name' => 'meter_bypass_times', 
                'name' => 'Once',
                'label:English (en)' => 'Once',
                'label:Arabic (ar)' => 'مرة',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'meter_bypass_times', 
                'name' => 'Twice',
                'label:English (en)' => 'Twice',
                'label:Arabic (ar)' => 'مرتين',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'meter_bypass_times', 
                'name' => 'More',
                'label:English (en)' => 'More',
                'label:Arabic (ar)' => 'أكثر من مرتين',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'is_live', 
                'name' => 'Live',
                'label:English (en)' => 'Live',
                'label:Arabic (ar)' => 'ساكن',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'is_live', 
                'name' => 'Move',
                'label:English (en)' => 'Move',
                'label:Arabic (ar)' => 'غادر التجمع',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'is_live', 
                'name' => 'Displaced',
                'label:English (en)' => 'Displaced',
                'label:Arabic (ar)' => 'رحل بفعل هجمات مستوطنين',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'herds', 
                'name' => 'Yes',
                'label:English (en)' => 'Yes',
                'label:Arabic (ar)' => 'نعم',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'herds', 
                'name' => 'No',
                'label:English (en)' => 'No',
                'label:Arabic (ar)' => 'لا',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'demolition', 
                'name' => 'Yes',
                'label:English (en)' => 'Yes',
                'label:Arabic (ar)' => 'نعم',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'demolition', 
                'name' => 'No',
                'label:English (en)' => 'No',
                'label:Arabic (ar)' => 'لا',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'meter_case', 
                'name' => 'High usage',
                'label:English (en)' => 'High usage',
                'label:Arabic (ar)' => 'استخدام عال',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'meter_case', 
                'name' => 'Regular usage',
                'label:English (en)' => 'Regular usage',
                'label:Arabic (ar)' => 'استخدام عادي',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'meter_case', 
                'name' => 'Low usage',
                'label:English (en)' => 'Low usage',
                'label:Arabic (ar)' => 'استخدام منخفض',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'meter_case', 
                'name' => 'Bypass meter',
                'label:English (en)' => 'Bypass meter',
                'label:Arabic (ar)' => 'لاغي الساعة',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'meter_case', 
                'name' => 'Left Comet',
                'label:English (en)' => 'Left Comet',
                'label:Arabic (ar)' => 'ترك كوميت',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'meter_case', 
                'name' => 'Not activated',
                'label:English (en)' => 'Not activated',
                'label:Arabic (ar)' => 'غير مفعلة',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'household_status', 
                'name' => 'Served',
                'label:English (en)' => 'Served',
                'label:Arabic (ar)' => 'ساعة باسمه',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'household_status', 
                'name' => 'Shared',
                'label:English (en)' => 'Shared',
                'label:Arabic (ar)' => 'مشترك',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'household_status', 
                'name' => 'Requested',
                'label:English (en)' => 'Requested',
                'label:Arabic (ar)' => 'يطلب نظام',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'household_status', 
                'name' => 'Shared & Requested',
                'label:English (en)' => 'Shared & Requested',
                'label:Arabic (ar)' => 'مشترك ويريد نظام',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'deactivate_meter', 
                'name' => 'Yes',
                'label:English (en)' => 'Yes',
                'label:Arabic (ar)' => 'نعم',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'deactivate_meter', 
                'name' => 'No',
                'label:English (en)' => 'No',
                'label:Arabic (ar)' => 'لا',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'reactivation', 
                'name' => 'Yes',
                'label:English (en)' => 'Yes',
                'label:Arabic (ar)' => 'نعم',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'reactivation', 
                'name' => 'No',
                'label:English (en)' => 'No',
                'label:Arabic (ar)' => 'لا',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [

                'list_name' => 'system_status', 
                'name' => 'Good',
                'label:English (en)' => 'Good',
                'label:Arabic (ar)' => 'جيد',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'system_status', 
                'name' => 'Bad',
                'label:English (en)' => 'Bad',
                'label:Arabic (ar)' => 'سئ',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'system_status', 
                'name' => 'Meduim',
                'label:English (en)' => 'Meduim',
                'label:Arabic (ar)' => 'مقبول',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'fine_paid', 
                'name' => 'Yes',
                'label:English (en)' => 'Yes',
                'label:Arabic (ar)' => 'نعم',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'fine_paid', 
                'name' => 'No',
                'label:English (en)' => 'No',
                'label:Arabic (ar)' => 'لا',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'area', 
                'name' => 'Area A',
                'label:English (en)' => 'Area A',
                'label:Arabic (ar)' => 'منطقة A',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'area', 
                'name' => 'Area B',
                'label:English (en)' => 'Area B',
                'label:Arabic (ar)' => 'منطقة B',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'area', 
                'name' => 'Area C',
                'label:English (en)' => 'Area C',
                'label:Arabic (ar)' => 'منطقة C',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'system_retrieved', 
                'name' => 'System Retrieved',
                'label:English (en)' => 'System Retrieved',
                'label:Arabic (ar)' => 'تم ارجاع النظام',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'system_retrieved', 
                'name' => 'System Not Retrieved',
                'label:English (en)' => 'System Not Retrieved',
                'label:Arabic (ar)' => 'لم يتم ارجاع النظام',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
            [
                'list_name' => 'system_retrieved', 
                'name' => 'System Destroyed',
                'label:English (en)' => 'System Destroyed',
                'label:Arabic (ar)' => 'تم تدمير النظام',
                'region' => false,
                'sub_region' => false,
                'community' => false,
            ],
        ];


        if($this->request->region) {

            $regions->where("regions.id", $this->request->region);
            $sub_regions->where("regions.id", $this->request->region);
            $communities->where("communities.region_id", $this->request->region);
            $households->where("regions.id", $this->request->region);
        }


        if($this->request->sub_region) {

            $sub_regions->where("sub_regions.id", $this->request->region);
            $communities->where("communities.sub_region_id", $this->request->sub_region);
            $households->where("sub_regions.id", $this->request->sub_region);
        }


        $query = collect($regions)
            ->merge($sub_regions)
            ->merge($communities)
            ->merge($compounds)
            ->merge($households)
            ->merge($mainUsers)
            ->merge($meterCaseDescriptions)
            ->merge($systemTypes)
            ->merge($household_status)
            ->merge($new_regions)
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

        return ['list_name', 'name', 'label:English (en)', 'label:Arabic (ar)', 'region', 'sub_region', 'community'];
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