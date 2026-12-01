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

class Survey implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, 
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

        $fixedList = [
            [
                'type' => 'select_one region', 
                'name' => 'select_region',
                'label:English (en)' => 'choose region',
                'label:Arabic (ar)' => 'اختر المنطقة/المدينة',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_one sub_region', 
                'name' => 'select_sub_region',
                'label:English (en)' => 'Choose sub region',
                'label:Arabic (ar)' => 'اختر البلدة/القرية',
                'hint' => false,
                'choices' => 'sub_region',
                'choice_filter' => '${select_region} = region',
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_one community', 
                'name' => 'select_community',
                'label:English (en)' => 'Choose community',
                'label:Arabic (ar)' => 'اختر التجمع',
                'hint' => false,
                'choices' => false,
                'choice_filter' => '${select_sub_region} = sub_region',
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_one household', 
                'name' => 'select_household_name',
                'label:English (en)' => 'Choose household',
                'label:Arabic (ar)' => 'اختر اسم العائلة',
                'hint' => false,
                'choices' => 'household', 
                'choice_filter' => '${select_community} = community',
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],

            [
                'type' => 'select_one cost_reduced', 
                'name' => 'select_cost_reduced',
                'label:English (en)' => 'Has the cost of animal feed for your household decreased compared to before?',
                'label:Arabic (ar)' => 'هل انخفضت تكلفة الأعلاف الخاصة بالثروة الحيوانية لدى أسرتك مقارنة بالسابق؟',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_multiple cost_reduced_reasons', 
                'name' => 'select_cost_reduced_reasons',
                'label:English (en)' => 'Please select the reasons',
                'label:Arabic (ar)' => 'الرجاء اختيار الاسباب',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${select_cost_reduced} = "Yes"',
            ],
            [
                'type' => 'select_multiple cost_not_reduced_reasons', 
                'name' => 'select_cost_not_reduced_reasons',
                'label:English (en)' => 'Please select the reasons',
                'label:Arabic (ar)' => 'الرجاء اختيار الاسباب',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${select_cost_reduced} = "No"',
            ],
            [
                'type' => 'text', 
                'name' => 'other_reduced_reasons',
                'label:English (en)' => 'Please specify other reasons',
                'label:Arabic (ar)' => 'اذكر الأسباب الاخرى',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => 'selected(${select_cost_reduced_reasons}, "other")',
                'appearance' => 'long-text'
            ],
            [
                'type' => 'text', 
                'name' => 'other_not_reduced_reasons',
                'label:English (en)' => 'Please specify other reasons',
                'label:Arabic (ar)' => 'اذكر الأسباب الاخرى',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => 'selected(${select_cost_not_reduced_reasons}, "other")',
                'appearance' => 'long-text'
            ],
            [
                'type' => 'text', 
                'name' => 'agriculture_survey_notes',
                'label:English (en)' => 'Notes',
                'label:Arabic (ar)' => 'ملاحظات اخرى',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
                'appearance' => 'long-text'
            ],	
        ];

        $fixedListCollection = collect($fixedList);

        return $fixedListCollection;
    }

    /**
     * Write code on Method
     *
     * @return response()
     */
    public function headings(): array
    {
        return ['type', 'name', 'label:English (en)', 'label:Arabic (ar)', 'hint', 'choices', 'choice_filter', 'calculation', 
            'required', 'relevant', 'appearance'];
    }

    public function title(): string
    {

        return 'survey';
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
        $sheet->setAutoFilter('A1:I1');

        return [

            // Style the first row as bold text.
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}