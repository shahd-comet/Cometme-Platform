<?php

namespace App\Exports;

use App\Models\AgricultureHolder;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Illuminate\Support\Facades\DB;

class AgricultureHolderSummaryExport implements FromArray, WithTitle, ShouldAutoSize, WithEvents
{
    protected $request;

    public function __construct($request = null)
    {
        $this->request = $request;
    }

    public function title(): string
    {
        return 'Summary';
    }

    public function array(): array
    {
        // Compute holders the same way the UI does so numbers match
        // Allow filtering by community when a `community` value is provided in the request
        $community = null;
        if ($this->request) {
            if (is_array($this->request)) {
                $community = $this->request['community'] ?? null;
            } elseif (is_object($this->request)) {
                if (method_exists($this->request, 'input')) {
                    $community = $this->request->input('community', null);
                } elseif (property_exists($this->request, 'community')) {
                    $community = $this->request->community ?? null;
                }
            }
            if ($community === '') $community = null;
        }
        $requestedHolders = AgricultureHolder::with(['community','agricultureHolderStatus'])
            ->whereHas('agricultureHolderStatus', function($q){ $q->where('english_name','Requested'); })
            ->where('is_archived',0)
            ->when($community, function($q, $c){ return $q->where('community_id', $c); })
            ->get();

        $confirmedHolders = AgricultureHolder::with(['community','agricultureHolderStatus'])
            ->whereHas('agricultureHolderStatus', function($q){ $q->where('english_name','Confirmed'); })
            ->where('is_archived',0)
            ->when($community, function($q, $c){ return $q->where('community_id', $c); })
            ->get();

        $progressHolders = AgricultureHolder::with(['community','agricultureHolderStatus'])
            ->whereHas('agricultureHolderStatus', function($q){ $q->where('english_name','In Progress'); })
            ->where('is_archived',0)
            ->when($community, function($q, $c){ return $q->where('community_id', $c); })
            ->get();

        $completedHolders = AgricultureHolder::with(['community','agricultureHolderStatus'])
            ->whereHas('agricultureHolderStatus', function($q){ $q->where('english_name','Completed'); })
            ->where('is_archived',0)
            ->when($community, function($q, $c){ return $q->where('community_id', $c); })
            ->get();

        // Main and Shared are both records in agriculture_holders.
        $completedMainHolders = $completedHolders
            ->where('is_main_mixer', 1)
            ->values();

        $completedSharedHolders = $completedHolders
            ->where('is_main_mixer', 0)
            ->values();

        $totalMain = $completedMainHolders->count();
        $sharedCount = $completedSharedHolders->count();
        $totalSheep = $completedHolders->sum('size_of_herds');

        // Compute mixing machines (re-use controller logic): count distinct holder-system pairs where a system component indicates mixing machine (model id 4 or component id 4)
        $totalMixingMachines = 0;

        try {
            $holderIds = $completedMainHolders
                ->pluck('id')
                ->toArray();

            if (!empty($holderIds)) {

                $latestMixingRows = DB::table(
                    'agriculture_system_component_holders as asch'
                )
                    ->join(
                        'agriculture_system_components as asc',
                        'asc.id',
                        '=',
                        'asch.agriculture_system_component_id'
                    )
                    ->join(
                        'agriculture_holder_systems as ahs',
                        function ($join) {
                            $join->on(
                                'ahs.agriculture_holder_id',
                                '=',
                                'asch.agriculture_holder_id'
                            )
                            ->on(
                                'ahs.agriculture_system_id',
                                '=',
                                'asc.agriculture_system_year_id'
                            );
                        }
                    )
                    ->whereIn('asch.agriculture_holder_id', $holderIds)
                    ->where('asch.is_archived', 0)
                    ->where('ahs.is_archived', 0)
                    ->where('asc.is_archived', 0)
                    ->where('asc.agriculture_component_model_id', 4)
                    ->selectRaw('
                        MAX(asch.id) AS latest_id
                    ')
                    ->groupBy(
                        'asch.agriculture_holder_id',
                        'asch.agriculture_system_component_id'
                    );

                $totalMixingMachines = DB::table(
                    'agriculture_system_component_holders as asch'
                )
                    ->joinSub(
                        $latestMixingRows,
                        'latest_mixing',
                        function ($join) {
                            $join->on(
                                'asch.id',
                                '=',
                                'latest_mixing.latest_id'
                            );
                        }
                    )
                    ->sum('asch.quantity');

                $totalMixingMachines = (int) $totalMixingMachines;
            }

        } catch (\Throwable $e) {
            $totalMixingMachines = 0;
        }
        $totalAzolla = $completedHolders->sum('azolla_unit');

        // Each status collection already contains both Main and Shared records.
        $statusCollections = [
            'Requested' => $requestedHolders,
            'Confirmed' => $confirmedHolders,
            'In Progress' => $progressHolders,
            'Completed' => $completedHolders,
        ];

        $statuses = [];
        foreach ($statusCollections as $name => $col) {
            $statuses[$name] = $col->count();
        }

        // Community counts include both Main and Shared completed holders.
        $communityCounts = $completedHolders
            ->filter(fn($holder) => $holder->community)
            ->groupBy(function ($holder) {
                return $holder->community->english_name
                    ?? $holder->community->name
                    ?? 'N/A';
            })
            ->map->count()
            ->sortDesc();

        $rows = [];
        $rows[] = ['Metric', 'Value'];
        $rows[] = ['Total main holders', $totalMain];
        $rows[] = ['Total shared holders', $sharedCount];
        $rows[] = ['Total current holders (main + shared)', ($totalMain + $sharedCount)];
        $rows[] = ['Total sheep (main + shared)', $totalSheep];
        $rows[] = ['Total Azolla units', $totalAzolla];
        $rows[] = ['Total Mixing Machines', $totalMixingMachines];
        $rows[] = ['', ''];
        $rows[] = ['Holders by Status', 'Count'];
        foreach ($statuses as $name => $count) {
            $rows[] = [$name, (int)$count];
        }

        $rows[] = ['', ''];
        $rows[] = ['Holders by Community (main + shared)', 'Count'];
        foreach ($communityCounts as $comm => $count) {
            $rows[] = [$comm, (int)$count];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();

                // Freeze top row
                try { $sheet->freezePane('A2'); } catch (\Exception $e) { }

                // Header style (Metric / Value)
                $sheet->getStyle('A1:B1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '2563EB']
                    ],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
                ]);

                // Apply thin borders to the data area
                $sheet->getStyle('A1:B' . $highestRow)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['rgb' => 'DDDDDD']
                        ]
                    ]
                ]);

                // Style section headings dynamically 
                for ($r = 1; $r <= $highestRow; $r++) {
                    $val = trim((string)$sheet->getCell('A' . $r)->getValue());
                    if (in_array($val, ['Holders by Status', 'Holders by Community (main + shared)'])) {
                        $sheet->getStyle('A' . $r . ':B' . $r)->applyFromArray([
                            'font' => ['bold' => true],
                            'fill' => [
                                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'FCD34D']
                            ],
                            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]
                        ]);
                    }
                }

                // Column widths and wrap
                try {
                    $sheet->getColumnDimension('A')->setWidth(50);
                    $sheet->getColumnDimension('B')->setWidth(20);
                    $sheet->getStyle('A1:A' . $highestRow)->getAlignment()->setWrapText(true);
                } catch (\Exception $e) { }
            },
        ];
    }
}
