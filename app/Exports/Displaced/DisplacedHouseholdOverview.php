<?php

namespace App\Exports\Displaced;

use App\Services\DisplacedHouseholdInsights;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

/**
 * Overview: five short sections, each heading in its own colour.
 *
 * Why this class writes the cells itself (instead of returning the rows from array()):
 * the exporter can drop empty spacer rows, and every row after a dropped one then received the
 * style and % format meant for the row above it (dark bar on the column headings, 2700.0%,
 * 0.353 ...). Here the row number is counted by this class and each cell is written to it,
 * so a style can never land on the wrong row.
 */
class DisplacedHouseholdOverview implements FromArray, WithTitle, WithEvents
{
    private const LAST_COL = 6; // A..F

    /** section number => [heading bar, column-heading tint, soft row tint] */
    private const THEMES = [
        1 => ['2F5597', 'D9E2F3', 'F3F6FB'], // blue
        2 => ['0E7490', 'CFEFF5', 'F0FAFC'], // teal
        3 => ['15803D', 'D3F0DD', 'F1FAF4'], // green
        4 => ['C2410C', 'FBDCCB', 'FEF4EE'], // orange
        5 => ['6D28D9', 'E4D8F9', 'F7F3FD'], // purple
    ];

    protected DisplacedHouseholdInsights $insights;
    protected array $lines = [];
    protected array $meta  = [];
    protected int $theme   = 1;

    public function __construct(DisplacedHouseholdInsights $insights)
    {
        $this->insights = $insights;
    }

    public function title(): string
    {
        return 'Overview';
    }

    /** Nothing is exported from here; the cells are written in AfterSheet (see class comment). */
    public function array(): array
    {
        return [];
    }

    protected function add(array $cells = [], string $type = 'row', array $pctCols = []): void
    {
        $this->lines[] = $cells;
        $this->meta[count($this->lines)] = ['type' => $type, 'pct' => $pctCols, 'theme' => $this->theme];
    }

    protected function section(int $number, string $title): void
    {
        $this->theme = $number;
        $this->add([$title], 'section');
    }

    protected function build(): void
    {
        $this->lines = [];
        $this->meta  = [];
        $this->theme = 1;

        $d = $this->insights->dashboard();
        $k = $d['kpis'];
        $t = $d['thresholds'];
        $p = fn ($v) => $v / 100; // dashboard gives 0-100, Excel % format wants a fraction

        $this->add(['Displaced Households - Overview'], 'title');
        $this->add(['Generated ' . $d['generated_at'] . '. Filters: ' . $this->insights->describeFilters()], 'subtitle');
        $this->add();

        // 1. Key figures -------------------------------------------------
        $this->section(1, '1. Key figures');
        $this->add(['', 'Count', '% of displaced'], 'head');
        $this->add(['Total displaced households', $k['total'], 1], 'strong', ['C']);
        foreach ($d['statuses'] as $s) {
            $this->add(['   ' . $s['name'], $s['count'], $p($s['pct'])], 'row', ['C']);
        }
        $this->add(['Displaced more than once', $k['repeat'], $k['households'] ? $k['repeat'] / $k['households'] : 0], 'strong', ['C']);
        $this->add(['Average days to reinstall', $k['avg_days'] ?? '-'], 'strong');
        $this->add(['Records with incomplete information', $k['incomplete'], $p($k['incomplete_pct'])], 'strong', ['C']);
        $this->add(['   Only old community and date filled', $k['minimal'], $p($k['minimal_pct'])], 'row', ['C']);
        $sum = $d['issue_summary'];
        $this->add(['Households with at least one issue', $sum['households'], $p($sum['households_pct'])], 'strong', ['C']);
        $this->add(['   Needing action (not counting Info)', $sum['households_action'], $k['households'] ? $sum['households_action'] / $k['households'] : 0], 'row', ['C']);
        $this->add(['Households are counted once each. The % in these two rows is of all displaced households ('
            . $k['households'] . '), not of records.'], 'note');
        $this->add(['Incomplete = date, area, region, system retrieved or status is empty. Lists are in sheet "Other data checks".'], 'note');
        $this->add();

        // 2. Time between displacement and reinstallation ----------------
        $this->section(2, '2. Time between displacement and reinstallation');
        $this->add(['Period', 'Households', '% of displaced'], 'head');
        foreach ($d['buckets'] as $b) {
            $this->add([$b['label'], $b['count'], $p($b['pct'])], 'row', ['C']);
        }
        $this->add();

        // 3. By region ----------------------------------------------------
        $this->section(3, '3. By region (old community)');
        $this->add(['Region', 'Displaced', 'Reconnected', '% reconnected', 'Open cases', 'Overdue'], 'head');
        foreach ($d['regions'] as $r) {
            $this->add([$r['name'], $r['total'], $r['reconnected'], $p($r['reconnected_pct']), $r['open'], $r['overdue']], 'row', ['D']);
        }
        $this->add();

        // 4. Action items -------------------------------------------------
        $this->section(4, '4. Action items (each group has its own sheet)');
        $sum = $d['issue_summary'];
        $this->add(['Group', 'Sheet', 'Records', '% of displaced'], 'head', ['D']);
        foreach ($d['sheets'] as $number => $sheet) {
            $count = $sum['by_group'][$number] ?? 0;
            $this->add([$sheet['heading'], $sheet['title'], $count, $k['total'] ? $count / $k['total'] : 0], $count > 0 ? 'row' : 'muted', ['D']);
        }
        $this->add(['Records with at least one issue', '', $sum['records'], $p($sum['records_pct'])], 'strong', ['D']);
        $this->add(['Records needing action (not counting Info)', '', $sum['action'], $p($sum['action_pct'])], 'strong', ['D']);
        $this->add(['Records are counted once each. A record with problems in two groups is in both groups but only once in the totals.'], 'note');
        $this->add(['"Unknown" is overdue after ' . $t['unknown_days'] . ' days and "Pending" after '
            . $t['pending_days'] . ' days (counted from the displacement date).'], 'note');
        $this->add();

        // 5. Trend --------------------------------------------------------
        $this->section(5, '5. Displacements by month (last 12 months with data)');
        $this->add(['Month', 'Displaced'], 'head');
        foreach ($d['months'] as $m) {
            $this->add([$m['label'], $m['count']], 'row');
        }
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $this->build();

                $sheet   = $event->sheet->getDelegate();
                $lastCol = Coordinate::stringFromColumnIndex(self::LAST_COL);

                $sheet->getColumnDimension('A')->setWidth(50);
                foreach (range('B', $lastCol) as $col) {
                    $sheet->getColumnDimension($col)->setWidth(20);
                }
                $sheet->getColumnDimension('B')->setWidth(28);
                $sheet->setShowGridlines(false);

                foreach ($this->lines as $index => $cells) {
                    $row = $index + 1; // this class owns the row number, blank lines included
                    $m   = $this->meta[$row];
                    [$bar, $tint, $soft] = self::THEMES[$m['theme']];

                    // Values: numbers are centred, text stays left so long text is never clipped.
                    foreach ($cells as $i => $value) {
                        if ($value === '' || $value === null) {
                            continue;
                        }
                        $coord = Coordinate::stringFromColumnIndex($i + 1) . $row;
                        $sheet->setCellValue($coord, $value);
                        if ($i > 0 && is_numeric($value)) {
                            $sheet->getStyle($coord)->getAlignment()->setHorizontal('center');
                        }
                    }

                    $range = "A{$row}:{$lastCol}{$row}";
                    $style = $sheet->getStyle($range);

                    switch ($m['type']) {
                        case 'title':
                            $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(18)->getColor()->setRGB('1F2937');
                            $sheet->getRowDimension($row)->setRowHeight(30);
                            break;

                        case 'subtitle':
                        case 'note':
                            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB('6B7280');
                            break;

                        case 'section':
                            $style->getFill()->setFillType('solid')->getStartColor()->setRGB($bar);
                            $style->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('FFFFFF');
                            $style->getAlignment()->setVertical('center');
                            $sheet->getRowDimension($row)->setRowHeight(26);
                            break;

                        case 'head':
                            $style->getFill()->setFillType('solid')->getStartColor()->setRGB($tint);
                            $style->getFont()->setBold(true)->getColor()->setRGB($bar);
                            $style->getBorders()->getBottom()->setBorderStyle('medium')->getColor()->setRGB($bar);
                            $sheet->getStyle("B{$row}:{$lastCol}{$row}")->getAlignment()->setHorizontal('center');
                            break;

                        case 'strong':
                            $style->getFont()->setBold(true);
                            $style->getFill()->setFillType('solid')->getStartColor()->setRGB($soft);
                            break;

                        case 'muted':
                            $style->getFont()->getColor()->setRGB('9CA3AF');
                            break;
                    }

                    if (in_array($m['type'], ['row', 'strong', 'muted'], true)) {
                        $style->getBorders()->getBottom()->setBorderStyle('hair')->getColor()->setRGB('D1D5DB');
                    }

                    foreach ($m['pct'] as $col) {
                        $sheet->getStyle("{$col}{$row}")->getNumberFormat()->setFormatCode('0.0%');
                    }
                }
            },
        ];
    }
}