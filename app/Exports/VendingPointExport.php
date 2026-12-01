<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents; 
use Maatwebsite\Excel\Events\AfterSheet;
use DB;  

class VendingPointExport implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize,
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
        $data = DB::table('vendors')
            ->leftJoin('vendor_regions', 'vendors.vendor_region_id', 'vendor_regions.id')
            ->leftJoin('communities', 'vendors.community_id', 'communities.id')
            ->leftJoin('towns', 'vendors.town_id', 'towns.id')
            ->leftJoin('vendor_services', 'vendor_services.vendor_id', 'vendors.id')
            ->leftJoin('service_types', 'vendor_services.service_type_id', 'service_types.id')
            ->leftJoin('vendor_user_names', 'vendor_services.vendor_user_name_id', 'vendor_user_names.id')
            ->leftJoin('community_vendors', 'vendors.id', 'community_vendors.vendor_id')
            ->leftJoin('communities as served_communities', 'community_vendors.community_id', 'served_communities.id')
            ->leftJoin('towns as served_towns', 'community_vendors.town_id', 'served_towns.id')
            ->where('vendors.is_archived', 0)
            ->select(
                'vendors.english_name as english_name',
                'vendors.arabic_name as arabic_name',
                'vendors.status',
                'vendor_regions.english_name as region', 'vendors.phone_number',
                'vendors.additional_phone_number',
                DB::raw('IFNULL(communities.english_name, towns.english_name) 
                    as exported_value'),
                DB::raw("GROUP_CONCAT(DISTINCT COALESCE(service_types.service_name, '') SEPARATOR ', ') as service_name"),
                DB::raw("GROUP_CONCAT(DISTINCT COALESCE(vendor_user_names.name, '') SEPARATOR ', ') as username"),
                DB::raw("GROUP_CONCAT(DISTINCT COALESCE(served_communities.english_name, '') SEPARATOR ', ') 
                    as served_communities"),
                DB::raw("GROUP_CONCAT(DISTINCT COALESCE(served_towns.english_name, '') SEPARATOR ', ') 
                    as served_towns"),
            )->groupBy('vendors.id');


        if($this->request->region_id) {

            $data->where("vendor_regions.id", $this->request->region_id);
        } 
        if($this->request->community_id) {

            $data->where("communities.id", $this->request->community_id);
        } 
        if($this->request->town_id) {

            $data->where("towns.id", $this->request->town_id);
        } 
        if($this->request->service_id) {

            $data->where("service_types.id", $this->request->service_id);
        } 
        if($this->request->vendor_id) {

            $data->where("vendors.id", $this->request->vendor_id);
        } 

        return $data->get();
    }


    /**
     * Write code on Method
     *
     * @return response()
     */
    public function headings(): array
    {

        return ["Vendor (English)", "Vendor (Arabic)", "Status", "Region", "Phone Number",
            "Additional Phone Number", "Place", "Services", "Usernames", "Served Communities",
            "Served Towns"];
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
        $sheet->setAutoFilter('A1:K1');

        return [

            // Style the first row as bold text.
            1    => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }

    public function title(): string
    {
        return 'Vending Points';
    }
}