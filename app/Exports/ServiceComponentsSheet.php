<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ServiceComponentsSheet implements
    FromCollection,
    WithHeadings,
    WithTitle,
    ShouldAutoSize,
    WithStyles,
    WithEvents
{
    protected $service;
    protected $components;

    public function __construct($service, $components)
    {
        $this->service = $service;
        $this->components = $components;
    }

    /**
     * Sheet Name
     */
    public function title(): string
    {
        return $this->service;
    }

    /**
     * Table Headings
     */
    public function headings(): array
    {
        return [
            'Category',
            'Model',
            'Brand',
            'Serial Number',
        ];
    }

    /**
     * Data
     */
    public function collection()
    {
        $rows = collect();

        foreach ($this->components as $component) {

            $modelClass = $component['model'];

            $query = $modelClass::where('is_archived', 0);

            // Agriculture
            if (isset($component['category_id'])) {

                $query->whereHas('agricultureComponent', function ($q) use ($component) {

                    $q->where(
                        'agriculture_component_category_id',
                        $component['category_id']
                    );
                });
            }

            $items = $query->get();

            foreach ($items as $item) {

                $rows->push([
                    $component['title'],
                    $item->{$component['model_column']} ?? '',
                    $item->{$component['brand_column']} ?? '',
                    $item->serial_number ?? '',
                ]);
            }
        }

        return $rows;
    }

    /**
     * Header Style
     */
    public function styles(Worksheet $sheet)
    {
        return [

            1 => [

                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => [
                        'rgb' => 'FFFFFF'
                    ]
                ],

                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'rgb' => '0D6EFD'
                    ]
                ],

                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]
        ];
    }

    /**
     * Events
     */
    public function registerEvents(): array
    {
        return [

            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();

                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();

                /*
                 * Freeze Header
                 */
                $sheet->freezePane('A2');

                /*
                 * Auto Filter
                 */
                $sheet->setAutoFilter(
                    "A1:{$highestColumn}{$highestRow}"
                );

                /*
                 * Header Height
                 */
                $sheet->getRowDimension(1)->setRowHeight(25);

                /*
                 * Borders
                 */
                $sheet->getStyle("A1:{$highestColumn}{$highestRow}")
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                /*
                 * Vertical Alignment
                 */
                $sheet->getStyle("A1:{$highestColumn}{$highestRow}")
                    ->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER);

                /*
                 * Alternate Row Colors
                 */
                for ($row = 2; $row <= $highestRow; $row++) {

                    if ($row % 2 == 0) {

                        $sheet->getStyle("A{$row}:{$highestColumn}{$row}")
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setRGB('F8F9FA');
                    }
                }

                /*
                 * Worksheet Tab Color
                 */
                switch ($this->service) {

                    case 'Energy':
                        $tabColor = 'FFC107'; // Yellow
                        break;

                    case 'Water':
                        $tabColor = '0DCAF0'; // Blue
                        break;

                    case 'Internet':
                        $tabColor = '6F42C1'; // Purple
                        break;

                    case 'Agriculture':
                        $tabColor = '198754'; // Green
                        break;

                    default:
                        $tabColor = '6C757D'; // Gray
                        break;
                }

                $sheet->getTabColor()->setRGB($tabColor);

            },

        ];
    }
}