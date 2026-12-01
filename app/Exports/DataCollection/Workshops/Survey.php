<?php



namespace App\Exports\DataCollection\Workshops;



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
                'type' => 'select_one community_town', 
                'name' => 'select_community_town',
                'label:English (en)' => 'Choose community or Town',
                'label:Arabic (ar)' => 'هل الورشة لتجمع ام بلدة',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_one region', 
                'name' => 'select_region',
                'label:English (en)' => 'Choose region',
                'label:Arabic (ar)' => 'اختر المنطقة/المدينة',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],


            // Workshop coverage
            [
                'type' => 'select_one workshop_coverage',
                'name' => 'workshop_coverage',
                'label:English (en)' => 'Is this workshop conducted for one or multiple locations?',
                'label:Arabic (ar)' => 'هل تم تنفيذ الورشة لـ موقع واحد أم عدة مواقع؟',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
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
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => 'sub_region',
                'choice_filter' => '${select_region} = region',
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${workshop_coverage} = "single" and ${select_community_town} = "community"',
            ],

            // Multiple communities
            [
                'type' => 'select_multiple community_all',
                'name' => 'multiple_communities',
                'label:English (en)' => 'Select all communities',
                'label:Arabic (ar)' => 'اختر جميع التجمعات',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => '${select_region} = region',
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${workshop_coverage} = "multiple" and ${select_community_town} = "community"',
            ],

            // Multiple towns
            [
                'type' => 'select_multiple town_all',
                'name' => 'multiple_towns',
                'label:English (en)' => 'Select all towns',
                'label:Arabic (ar)' => 'اختر جميع البلدات',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => '${select_region} = region',
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${workshop_coverage} = "multiple" and ${select_community_town} = "town"',
            ],

            // Workshop location / venue
            [
                'type' => 'text',
                'name' => 'workshop_place',
                'label:English (en)' => 'Where did the workshop take place?',
                'label:Arabic (ar)' => 'أين تم تنفيذ الورشة؟',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${workshop_coverage} = "multiple"',
            ],
            [
                'type' => 'select_one community', 
                'name' => 'select_community',
                'label:English (en)' => 'Choose community',
                'label:Arabic (ar)' => 'اختر التجمع',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => '${select_sub_region} = sub_region',
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${workshop_coverage} = "single" and ${select_community_town} = "community"',
            ],

            [
                'type' => 'select_one compound', 
                'name' => 'select_compound',
                'label:English (en)' => 'Select compound',
                'label:Arabic (ar)' => 'اختر المنطقة داخل التجمع',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => 'compound',
                'choice_filter' => '${select_community} = community',
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${workshop_coverage} = "single" and ${select_community_town} = "community"',
            ],
            [
                'type' => 'select_one town',
                'name' => 'select_town',
                'label:English (en)' => 'Choose town',
                'label:Arabic (ar)' => 'اختر البلدة',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => 'town',
                'choice_filter' => '${select_region} = region',
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${workshop_coverage} = "single" and ${select_community_town} = "town"',
            ],

            [
                'type' => 'date', 
                'name' => 'workshop_date',
                'label:English (en)' => 'Workshop date',
                'label:Arabic (ar)' => 'تاريخ الطلب',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'text', 
                'name' => 'workshop_hours',
                'label:English (en)' => 'Workshop hours',
                'label:Arabic (ar)' => 'مدة الورشة',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_one lead_by', 
                'name' => 'select_lead_by',
                'label:English (en)' => 'Lead by',
                'label:Arabic (ar)' => 'المسؤول',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_multiple co_trainer', 
                'name' => 'select_co_trainer',
                'label:English (en)' => 'Co-trainers',
                'label:Arabic (ar)' => 'مدربين مساعدين',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => 'co_trainer',
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
            ],
            [
                'type' => 'select_one individual', 
                'name' => 'select_individual',
                'label:English (en)' => 'Is the workshop Individual?',
                'label:Arabic (ar)' => 'هل الورشة فردية؟',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_one workshop_type', 
                'name' => 'select_workshop_type',
                'label:English (en)' => 'Choose workshop type',
                'label:Arabic (ar)' => 'اختر نوع الورشة',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ],
            [
                'type' => 'select_one agriculture_workshop_type', 
                'name' => 'select_agriculture_workshop_type',
                'label:English (en)' => 'Choose agriculture workshop type',
                'label:Arabic (ar)' => 'اختر نوع ورشة الزراعة',
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${select_individual} = "Yes" and ${select_workshop_type} = "agriculture"',
            ],
            [
                'type' => 'select_one household',  
                'name' => 'select_household_individual',
                'label:English (en)' => 'Select household',
                'label:Arabic (ar)' => 'اختر العائلة',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => 'household',
                'choice_filter' => '${select_community} = community',
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_individual} = "Yes"',
            ],
            [
                'type' => 'integer',  
                'name' => 'attendance_female_agriculture',
                'label:English (en)' => 'Number of women',
                'label:Arabic (ar)' => 'عدد النساء المشاركات',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => '1',
                'required' => 'no',
                'relevant' => '${select_individual} = "Yes" and ${select_workshop_type} = "agriculture"',
            ],
            [
                'type' => 'image',
                'name' => 'household_signature',
                'label:English (en)' => 'Please provide your signature',
                'label:Arabic (ar)' => 'يرجى تقديم توقيعك',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false, 
                'choice_filter' => false, 
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_individual} = "Yes" and ${select_workshop_type} = "agriculture"',
            ],

            [
                'type' => 'select_one group_workshop', 
                'name' => 'select_group_workshop',
                'label:English (en)' => 'Choose group workshop type',
                'label:Arabic (ar)' => 'اختر نوع الورشة الجماعية',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' =>  '${select_individual} = "No" and ${select_workshop_type} = "agriculture"',
            ],
            [
                'type' => 'select_multiple household', 
                'name' => 'select_household_name',
                'label:English (en)' => 'Select households',
                'label:Arabic (ar)' => 'اختر العائلات',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => 'household', 
                'choice_filter' => '${select_community} = community',
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_individual} = "No" and ${select_workshop_type} = "agriculture" and 
                    (${select_group_workshop} = "Men" or ${select_group_workshop} = "Both")',
            ], 

            [
                'type' => 'begin_repeat',
                'name' => 'women_names_repeat',
                'label:English (en)' => 'Women participants',
                'label:Arabic (ar)' => 'أسماء المشاركات',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => '${select_individual} = "No" and ${select_workshop_type} = "agriculture" and (${select_group_workshop} = "Women" or ${select_group_workshop} = "Both")',
            ],
            [
                'type' => 'text',
                'name' => 'woman_name',
                'label:English (en)' => 'Enter woman name',
                'label:Arabic (ar)' => 'أدخل اسم المشاركة',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => false,
            ], 
            [
                'type' => 'end_repeat',
                'name' => false,
                'label:English (en)' => false,
                'label:Arabic (ar)' => false,
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => false,
                'relevant' => false,
            ],
            [
                'type' => 'integer', 
                'name' => 'attendance_male',
                'label:English (en)' => 'Attendance male',
                'label:Arabic (ar)' => 'الحضور الذكور',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${select_individual} = "No"',
            ],

            [
                'type' => 'integer', 
                'name' => 'attendance_female',
                'label:English (en)' => 'Attendance female',
                'label:Arabic (ar)' => 'الحضور الاناث',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${select_individual} = "No"',
            ],

            [
                'type' => 'integer', 
                'name' => 'attendance_youth',
                'label:English (en)' => 'Attendance youth',
                'label:Arabic (ar)' => 'الحضور الشباب',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'yes',
                'relevant' => '${select_individual} = "No"',
            ],

            [
                'type' => 'text', 
                'name' => 'lawyer',
                'label:English (en)' => 'Lawyer who deals with incidents',
                'label:Arabic (ar)' => 'اسم المحامي',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => '${select_workshop_type} = "legal"'
            ],

            [
                'type' => 'text', 
                'name' => 'feedback',
                'label:English (en)' => 'Focus group feedback/stories',
                'label:Arabic (ar)' => 'ملاحظات المجموعات البؤرية / قصص',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
                'appearance' => 'long-text'
            ],

            [
                'type' => 'text', 
                'name' => 'workshop_notes',
                'label:English (en)' => 'Notes',
                'label:Arabic (ar)' => 'ملاحظات اخرى',
                
                'hint::English (en)' => false,
                'hint::Arabic (ar)' => false,
                'choices' => false,
                'choice_filter' => false,
                'calculation' => false,
                'required' => 'no',
                'relevant' => false,
                'appearance' => 'long-text'

            ],

            [

                'type' => 'file', 

                'name' => 'uploaded_files',

                'label:English (en)' => 'Upload Files/Pictures',

                'label:Arabic (ar)' => 'رفع الملفات/الصور',

                
                'hint::English (en)' => 'Please upload valid files or images. You can select multiple.',
                'hint::Arabic (ar)' => 'الرجاء رفع ملفات من نوع صور فقط، بالامكان رفع اكثر من صورة',

                'choices' => false,

                'choice_filter' => false,

                'calculation' => false,

                'required' => 'no',

                'relevant' => true,

                'multiple' => true, 

                'file_types' => ['image/jpeg', 'image/png', 'image/gif', 'image/heic'], 

                'max_size' => '10MB',

            ],

            [

                'type' => 'text', 

                'name' => 'link',

                'label:English (en)' => 'Google Drive Link',

                'label:Arabic (ar)' => 'رابط صور (جوجل درايف)',
                
                'hint::English (en)' => 'Please provide a valid Google Drive link.',
                'hint::Arabic (ar)' => 'الرجاء رفع رابط صحيح',

                'choices' => false,

                'choice_filter' => false,

                'calculation' => false,

                'required' => 'no', 

                'relevant' => false,

            ]            

            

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

        return ['type', 'name', 'label:English (en)', 'label:Arabic (ar)', 'hint::English (en)',
            'hint::Arabic (ar)', 'choices', 'choice_filter', 'calculation', 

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