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
                'label:English (en)' => 'Select region',
                'label:Arabic (ar)' => 'اختر المدينة',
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
                'label:English (en)' => 'Select sub region',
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
                'label:English (en)' => 'Select community',
                'label:Arabic (ar)' => 'اختر التجمع',
                'hint' => false,
                'choices' => 'community',
                'choice_filter' => '${select_sub_region} = sub_region',
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_one compound', 
                'name' => 'select_compound',
                'label:English (en)' => 'Select compound',
                'label:Arabic (ar)' => 'اختر المنطقة داخل التجمع',
                'hint' => false,
                'choices' => 'compound',
                'choice_filter' => '${select_community} = community',
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'select_one household', 
                'name' => 'select_household_name',
                'label:English (en)' => 'Select household',
                'label:Arabic (ar)' => 'اختر العائلة',
                'hint' => false,
                'choices' => 'household', 
                'choice_filter' => '${select_community} = community',
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_one is_live', 
                'name' => 'select_is_live',
                'label:English (en)' => 'Do the household still live in the community, or move?',
                'label:Arabic (ar)' => 'هل العائلة موجودة بالتجمع أم رحلت/انتقلت؟',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],

            // Main Group
            [
                'type' => 'begin group', 
                'name' => 'live_left',
                'label:English (en)' => false,
                'label:Arabic (ar)' => false,
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => '${select_is_live} = "Live"',
            ],

            // First Group
            [
                'type' => 'begin group', 
                'name' => 'personal_details',
                'label:English (en)' => 'Personal Details',
                'label:Arabic (ar)' => 'المعلومات الشخصية',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => false,
            ],
            [
                'type' => 'text', 
                'name' => 'household_status',
                'label:English (en)' => 'Household Status',
                'label:Arabic (ar)' => 'حالة المستخدم',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => 'pulldata("households", "household_status", "name", ${select_household_name})',
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'integer', 
                'name' => 'phone_number',
                'label:English (en)' => 'Enter phone number',
                'label:Arabic (ar)' => 'ادخل رقم الهاتف',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'end group', 
                'name' => false,
                'label:English (en)' => false,
                'label:Arabic (ar)' => false,
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => false,
            ],
            
            // Second Group
            [
                'type' => 'begin group', 
                'name' => 'family_members',
                'label:English (en)' => 'Family Members',
                'label:Arabic (ar)' => 'اعضاء الأسرة',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => false,
            ],
            [
                'type' => 'integer', 
                'name' => 'number_of_male',
                'label:English (en)' => 'Enter number of male',
                'label:Arabic (ar)' => 'عدد الذكور',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'integer', 
                'name' => 'number_of_female',
                'label:English (en)' => 'Enter number of female',
                'label:Arabic (ar)' => 'عدد الاناث',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'integer', 
                'name' => 'number_of_adults',
                'label:English (en)' => 'Enter number of adults',
                'label:Arabic (ar)' => 'عدد الكبار',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'integer', 
                'name' => 'number_of_children',
                'label:English (en)' => 'Enter number of children',
                'label:Arabic (ar)' => 'عدد الأطفال (أقل من 16 سنة)',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'end group', 
                'name' => false,
                'label:English (en)' => false,
                'label:Arabic (ar)' => false,
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => false,
            ],		

            // Third Group
            [
                'type' => 'begin group', 
                'name' => 'services_status',
                'label:English (en)' => 'Services Status',
                'label:Arabic (ar)' => 'الخدمات',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => false,
            ],
            [
                'type' => 'select_one household_status', 
                'name' => 'select_household_status',
                'label:English (en)' => 'Select energy status',
                'label:Arabic (ar)' => 'اختر حالة المستخدم',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'text', 
                'name' => 'meter_number',
                'label:English (en)' => 'Meter number',
                'label:Arabic (ar)' => 'رقم الساعة',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => 'pulldata("households", "meter_number", "name", ${select_household_name})',
                'required' => 'no',
                'relevant' => '${select_household_status} = "Served"',
            ],
            [
                'type' => 'select_one meter_case', 
                'name' => 'select_meter_case',
                'label:English (en)' => 'Select meter case',
                'label:Arabic (ar)' => 'اختر حالة ساعة الكهرباء',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_household_status} = "Served"',
            ],
            [
                'type' => 'select_one meter_case_description', 
                'name' => 'select_meter_case_description',
                'label:English (en)' => 'Select meter case description',
                'label:Arabic (ar)' => 'اختر السبب',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_meter_case} = "Low usage" or ${select_meter_case} = "Not used"  or ${select_meter_case} = "Bypass meter" or ${select_meter_case} = "Left Comet"',
            ],
            
            [
                'type' => 'select_one meter_bypass_times', 
                'name' => 'select_meter_bypass_times',
                'label:English (en)' => 'How many times was the meter declined?',
                'label:Arabic (ar)' => 'كم مرة تم الغاء الساعة؟',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_meter_case} = "Bypass meter"',
            ],
            [
                'type' => 'select_one deactivate_meter', 
                'name' => 'select_deactivate_meter',
                'label:English (en)' => 'Deactivation after the war?',
                'label:Arabic (ar)' => 'هل تم الغاء الساعة بعد الحرب؟',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_meter_case} = "Bypass meter"',
            ],
            [
                'type' => 'select_one reactivation', 
                'name' => 'select_reactivation',
                'label:English (en)' => 'Interested in reactivation?',
                'label:Arabic (ar)' => 'هل المستخدم مهتم باعادة تفعيل الساعة؟',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_meter_case} = "Bypass meter"',
            ],
            [
                'type' => 'date', 
                'name' => 'reactivation_date',
                'label:English (en)' => 'Reactivation date',
                'label:Arabic (ar)' => 'تاريخ التفعيل',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_reactivation} = "Yes" and ${select_meter_case} = "Bypass meter"',
            ],
            [
                'type' => 'select_one fine_paid', 
                'name' => 'select_fine_paid',
                'label:English (en)' => 'Fine Paid?',
                'label:Arabic (ar)' => 'هل تم دفع الغرامة؟',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_reactivation} = "Yes" and ${select_meter_case} = "Bypass meter"',
            ],
            [
                'type' => 'text', 
                'name' => 'exemption_reason',
                'label:English (en)' => 'Reason for exemption from Comet.',
                'label:Arabic (ar)' => 'سبب الاعفاء من الغرامة',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' =>  '${select_fine_paid} = "No" and ${select_meter_case} = "Bypass meter"',
            ],
            [
                'type' => 'integer', 
                'name' => 'amount',
                'label:English (en)' => 'Fine amount',
                'label:Arabic (ar)' => 'كم الغرامة؟',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_fine_paid} = "Yes" and ${select_meter_case} = "Bypass meter"',
            ], 
            [
                'type' => 'select_one system_status', 
                'name' => 'select_system_status',
                'label:English (en)' => 'State of batteries/system?',
                'label:Arabic (ar)' => 'حالة البطاريات/النظام؟',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' =>  '${select_meter_case} = "Bypass meter"',
            ],


            [
                'type' => 'select_one main_user', 
                'name' => 'select_main_user',
                'label:English (en)' => 'Select main user',
                'label:Arabic (ar)' => 'اختر مشترك مع من',
                'hint' => false,
                'choices' => 'main_user',
                'choice_filter' => '${select_community} = community',
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_household_status} = "Shared" or ${select_household_status} = "Shared & Requested"',
            ],
            [
                'type' => 'select_one system_type', 
                'name' => 'select_system_type',
                'label:English (en)' => 'Select System type',
                'label:Arabic (ar)' => 'نوع النظام الذي يطلبه',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_household_status} = "Requested" or ${select_household_status} = "Shared & Requested"',
            ],
            [
                'type' => 'end group', 
                'name' => false,
                'label:English (en)' => false,
                'label:Arabic (ar)' => false,
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => false,
            ],
				
            
            [
                'type' => 'end group', 
                'name' => false,
                'label:English (en)' => false,
                'label:Arabic (ar)' => false,
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => false,
            ],	


            // Displaced Group
            [
                'type' => 'begin group', 
                'name' => 'displaced',
                'label:English (en)' => false,
                'label:Arabic (ar)' => false,
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => '${select_is_live} = "Displaced"',
            ],
            [
                'type' => 'date', 
                'name' => 'displacement_date',
                'label:English (en)' => 'Displacement date',
                'label:Arabic (ar)' => 'اختر تاريخ الترحيل',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_one area', 
                'name' => 'select_area',
                'label:English (en)' => 'Area',
                'label:Arabic (ar)' => 'منطقة a/b/c',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'select_one new_region', 
                'name' => 'select_new_region',
                'label:English (en)' => 'New region',
                'label:Arabic (ar)' => 'اين رحل؟',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'select_one system_retrieved', 
                'name' => 'select_system_retrieved',
                'label:English (en)' => 'System retrieved',
                'label:Arabic (ar)' => 'ماذا حدث لنظام الكهرباء؟',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_one displaced_household_status', 
                'name' => 'select_displaced_household_status',
                'label:English (en)' => 'Displaced Household status',
                'label:Arabic (ar)' => 'اختر واحد من التالي',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'text', 
                'name' => 'displacement_notes',
                'label:English (en)' => 'Notes',
                'label:Arabic (ar)' => ' ملاحظات عن الرحيل',
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
                'appearance' => 'long-text'
            ],
            [
                'type' => 'end group', 
                'name' => false,
                'label:English (en)' => false,
                'label:Arabic (ar)' => false,
                'hint' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => false,
            ],

            // Fourth Group
            [
                'type' => 'text', 
                'name' => 'household_notes',
                'label:English (en)' => 'Enter notes',
                'label:Arabic (ar)' => 'ملاحظات',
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
        return ['type', 'name', 'label:English (en)', 'label:Arabic (ar)', 'hint', 'choices', 
            'choice_filter', 'calculation', 'required', 'relevant', 'appearance'];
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