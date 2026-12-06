<?php

namespace App\Exports\Agriculture\Analysis;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class WaterSamplingExport implements FromCollection, WithHeadings, WithTitle, WithEvents, ShouldAutoSize
{
    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    /**
     * One row per (non-archived) water quality sample.
     */
    public function collection()
    {
        $query = DB::table('agriculture_water_qualities')
            ->join('agriculture_holders', 'agriculture_holders.id', 'agriculture_water_qualities.agriculture_holder_id')
            ->leftJoin('households', 'agriculture_holders.household_id', 'households.id')
            ->leftJoin('communities', 'agriculture_holders.community_id', 'communities.id')
            ->leftJoin('regions', 'communities.region_id', 'regions.id')
            ->where('agriculture_water_qualities.is_archived', 0)
            ->where('agriculture_holders.is_archived', 0);

        if ($this->request->filled('community_id')) {
            $query->where('agriculture_holders.community_id', $this->request->community_id);
        }
        if ($this->request->filled('holder_id')) {
            $query->where('agriculture_holders.id', $this->request->holder_id);
        }
        if ($this->request->filled('from_date')) {
            $query->whereDate('agriculture_water_qualities.date', '>=', $this->request->from_date);
        }
        if ($this->request->filled('to_date')) {
            $query->whereDate('agriculture_water_qualities.date', '<=', $this->request->to_date);
        }

        return $query->select(
                'households.english_name as holder',
                'communities.english_name as community',
                'regions.english_name as region',
                DB::raw('DATE(agriculture_water_qualities.date) as sample_date'),
                'agriculture_water_qualities.ph',
                'agriculture_water_qualities.ec',
                'agriculture_water_qualities.tds',
                'agriculture_water_qualities.colony',
                'agriculture_water_qualities.turbidity',
                'agriculture_water_qualities.notes'
            )
            ->orderBy('communities.english_name')
            ->orderBy('households.english_name')
            ->orderByDesc('agriculture_water_qualities.date')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Holder', 'Community', 'Region', 'Sample Date',
            'pH', 'EC (µS/cm)', 'TDS (mg/L)', 'Colony (CFU/100 mL)', 'Turbidity (NTU)',
            'Notes',
        ];
    }

    public function title(): string
    {
        return 'Water Sampling';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max($sheet->getHighestRow(), 2);

                $sheet->getStyle('A1:J1')->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2E6B3F']],
                    'alignment' => [
                        'wrapText'   => true,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(32);
                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:J$lastRow");
                $sheet->getStyle("D2:I$lastRow")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
            },
        ];
    }
}
