<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TownHolderExport implements
    FromCollection,
    WithHeadings,
    WithTitle,
    ShouldAutoSize,
    WithStyles,
    WithStrictNullComparison
{
    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function collection()
    {
        return DB::table('town_holders')
            ->join('towns', 'town_holders.town_id', 'towns.id')
            ->where('town_holders.is_archived', 0)
            ->select(
                'town_holders.english_name',
                'town_holders.arabic_name',
                'town_holders.phone_number',
                'towns.english_name as town_english',
                'towns.arabic_name as town_arabic',
                DB::raw(
                    "CASE WHEN town_holders.has_internet = 1
                    THEN 'Yes' ELSE 'No' END as has_internet"
                ),
                DB::raw(
                    "CASE WHEN town_holders.has_refrigerator = 1
                    THEN 'Yes' ELSE 'No' END as has_refrigerator"
                ),
                'town_holders.number_of_people',
                'town_holders.number_of_male',
                'town_holders.number_of_female',
                'town_holders.number_of_adults',
                'town_holders.number_of_children',
                'town_holders.school_students',
                'town_holders.university_students'
            )
            ->get();
    }

    public function headings(): array
    {
        return [
            'Holder (English)',
            'Holder (Arabic)',
            'Phone Number',
            'Town (English)',
            'Town (Arabic)',
            'Has Internet',
            'Has Refrigerator',
            'Total Beneficiaries',
            'Male',
            'Female',
            'Adults',
            'Children',
            'School Students',
            'University Students',
        ];
    }

    public function title(): string
    {
        return 'Town Holders';
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->setAutoFilter('A1:N1');

        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                ],
            ],
        ];
    }
}