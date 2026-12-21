<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\{FromCollection, ShouldAutoSize, WithEvents, WithHeadings, WithStrictNullComparison, WithTitle};
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// WithStrictNullComparison makes zeros appear as 0 instead of blank cells.
class AllWorkshopsExport implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithEvents, WithStrictNullComparison
{
    private const HEADINGS = ['ID', 'Workshop Type', 'Individual / Group', 'Agriculture Type', 'Coverage',
        'Community / Town', 'Compound', 'Region', 'Place', 'Date', '# of Hours', '# of Male', '# of Female',
        '# of Youth', 'Total Participants', 'Individual Household', 'Household ID', 'Group Households',
        'Group Household IDs', 'Lead By', 'Co-Trainers', 'Submitted By', 'Updated By', 'Lawyer', 'Notes',
        'Feedback / Stories', 'Signature URL', 'Created At', 'Updated At'];

    public function __construct(protected $request) {}

    public function collection()
    {
        DB::statement('SET SESSION group_concat_max_len = 100000'); // default cuts long lists at 1024

        $places = fn (string $table) => "(SELECT GROUP_CONCAT(DISTINCT p.english_name SEPARATOR ', ')
            FROM workshop_multiple_locations m JOIN {$table} p ON p.id = m." . ($table === 'towns' ? 'town_id' : 'community_id') . "
            WHERE m.workshop_community_id = w.id AND m.is_archived = 0)";
        $households = fn (string $column) => "(SELECT GROUP_CONCAT(h.{$column} ORDER BY h.english_name SEPARATOR ', ')
            FROM workshop_group_households g JOIN households h ON h.id = g.household_id
            WHERE g.workshop_community_id = w.id)";
        $individual = '(w.household_id IS NOT NULL OR w.workshop_individual_type_id IS NOT NULL)';
        $multiCommunities = $places('communities');
        $multiTowns = $places('towns');

        $query = DB::table('workshop_communities as w')
            ->leftJoin('workshop_types as type', 'type.id', '=', 'w.workshop_type_id')
            ->leftJoin('workshop_individual_types as sub', 'sub.id', '=', 'w.workshop_individual_type_id')
            ->leftJoin('communities as c', 'c.id', '=', 'w.community_id')
            ->leftJoin('towns as t', 't.id', '=', 'w.town_id')
            ->leftJoin('regions as r', 'r.id', '=', DB::raw('COALESCE(c.region_id, t.region_id)'))
            ->leftJoin('compounds as cp', 'cp.id', '=', 'w.compound_id')
            ->leftJoin('households as hh', 'hh.id', '=', 'w.household_id')
            ->leftJoin('users as lead', 'lead.id', '=', 'w.lead_by')
            ->leftJoin('users as sb', 'sb.id', '=', 'w.submitted_by')
            ->leftJoin('users as ub', 'ub.id', '=', 'w.updated_by')
            ->where('w.is_archived', 0)
            ->orderByDesc('w.date')
            ->selectRaw("w.id, type.english_name AS type,
                IF({$individual}, 'Individual', 'Group') AS kind, sub.english_name AS subtype,
                CASE WHEN w.community_id IS NOT NULL THEN 'Single Community'
                     WHEN w.town_id IS NOT NULL THEN 'Single Town'
                     WHEN {$multiCommunities} IS NOT NULL THEN 'Multiple Communities'
                     WHEN {$multiTowns} IS NOT NULL THEN 'Multiple Towns' ELSE 'Unknown' END AS coverage,
                COALESCE(c.english_name, t.english_name, {$multiCommunities}, {$multiTowns}) AS location,
                cp.english_name AS compound, r.english_name AS region, w.workshop_place, w.date, w.number_of_hours,
                COALESCE(w.number_of_male, 0) AS male, COALESCE(w.number_of_female, 0) AS female,
                COALESCE(w.number_of_youth, 0) AS youth, 0 AS total,
                hh.english_name AS household, hh.comet_id AS household_comet_id,
                {$households('english_name')} AS group_households, {$households('comet_id')} AS group_ids,
                lead.name AS lead_name,
                (SELECT GROUP_CONCAT(DISTINCT u.name SEPARATOR ', ') FROM workshop_community_co_trainers ct
                    JOIN users u ON u.id = ct.user_id WHERE ct.workshop_community_id = w.id) AS co_trainers,
                sb.name AS submitted, ub.name AS updated, w.lawyer, w.notes, w.stories,
                w.household_signature_url, w.created_at, w.updated_at");

        foreach (['community_id', 'town_id'] as $column) {
            if ($ids = array_filter((array) $this->request->input($column))) {
                $query->where(fn ($q) => $q->whereIn("w.{$column}", $ids)->orWhereIn('w.id',
                    DB::table('workshop_multiple_locations')->whereIn($column, $ids)->where('is_archived', 0)->select('workshop_community_id')));
            }
        }
        foreach (['workshop_type_id', 'lead_by'] as $column) {
            if ($ids = array_filter((array) $this->request->input($column))) {
                $query->whereIn("w.{$column}", $ids);
            }
        }
        if ($from = $this->request->input('date_from')) {
            $query->whereDate('w.date', '>=', $from);
        }
        if ($to = $this->request->input('date_to')) {
            $query->whereDate('w.date', '<=', $to);
        }

        return $query->get()->values()->map(function ($record, $index) {
            // Typed text starting with "=" must not run as an Excel formula.
            $row = array_map(fn ($v) => is_string($v) && str_starts_with($v, '=') ? ' ' . $v : $v, (array) $record);
            $line = $index + 2;
            $row['total'] = "=L{$line}+M{$line}+N{$line}"; // male + female + youth

            return $row;
        });
    }

    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function title(): string
    {
        return 'All Workshops';
    }

    /** Same look as the original export file. */
    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet->getDelegate();
            $rows = $sheet->getHighestRow();
            $last = Coordinate::stringFromColumnIndex(count(self::HEADINGS));
            $all = "A1:{$last}{$rows}";

            $sheet->freezePane('A2');
            $sheet->setAutoFilter($all);
            $sheet->getStyle($all)->getBorders()->getAllBorders()->setBorderStyle('thin');
            $sheet->getStyle($all)->getAlignment()->setVertical('center');

            $sheet->getStyle("A1:{$last}1")->applyFromArray([
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F4E78']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ]);

            for ($row = 2; $row <= $rows; $row += 2) {
                $sheet->getStyle("A{$row}:{$last}{$row}")->getFill()
                    ->setFillType('solid')->getStartColor()->setRGB('F7F9FC');
            }

            // L to O: male, female, youth and total participants
            $sheet->getStyle("L1:O{$rows}")->getFill()->setFillType('solid')->getStartColor()->setRGB('8A6A0C');
            $sheet->getStyle("K1:O{$rows}")->getAlignment()->setHorizontal('center');

            foreach (['R', 'S', 'Y', 'Z'] as $column) { // long text
                $sheet->getColumnDimension($column)->setAutoSize(false)->setWidth(50);
                $sheet->getStyle("{$column}2:{$column}{$rows}")->getAlignment()->setWrapText(true);
            }

            $sheet->getRowDimension(1)->setRowHeight(25);
        }];
    }
}