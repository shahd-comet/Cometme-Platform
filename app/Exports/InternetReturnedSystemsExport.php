<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;

use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use App\Models\InternetSystemReturn;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class InternetReturnedSystemsExport implements FromCollection, WithTitle, ShouldAutoSize, WithEvents
{
    protected $request;

    function __construct($request = null)
    {
        $this->request = $request;
    }

    public function collection()
    {
        // load returned systems with items and related models
        // Note: do NOT eager-load the polymorphic `items.component` here —
        // some stored `component_type` values use table names like 'switches'
        // which cause MorphTo to attempt to instantiate a non-class. We
        // will resolve components safely per-item below.
        $returns = InternetSystemReturn::with(['internetSystem', 'internetSystemCommunity.community', 'user', 'repository', 'reason'])
            ->where('is_archived', 0)
            ->orderBy('return_date', 'desc')
            ->get();

        $rows = new Collection();

        foreach ($returns as $ret) {
            $systemName = $ret->internetSystem->system_name ?? 'Unknown System';
            $reason = $ret->reason->english_name ?? '';
            $repo = $ret->repository->name ?? '';
            $date = $ret->return_date ? date('Y-m-d', strtotime($ret->return_date)) : '';
            $user = $ret->user->name ?? '';

            // Title row for the returned system
            $rows->push([
                "System: {$systemName} | Reason: {$reason} | Repository: {$repo} | Date: {$date} | User: {$user}",
                '', '', '', '', '', '', '', ''
            ]);

            // Header row for components
            $rows->push(['Component', 'Model', 'Unit Cost', 'Units', 'Retrieved by Comet', 'Date retrieved by Comet', 'Taken by Residents', 'Damaged', 'Monetary losses']);

            $systemTotal = 0;

            foreach ($ret->items as $it) {
                // Resolve component name and model safely without triggering morph resolution
                $compName = '';
                $modelName = '';

                $componentTypeMap = [
                    0 => 'Router',
                    1 => 'Switche',
                    2 => 'InternetPtp',
                    3 => 'InternetUisp',
                    4 => 'InternetAp',
                    5 => 'InternetConnector',
                    6 => 'NetworkCabinet',
                    7 => 'InternetElectrician',
                    8 => 'InternetSystemCable',
                ];

                $componentPivotMap = [
                    'Router' => [
                        'table' => 'router_internet_systems',
                        'fk' => 'router_id',
                        'model' => \App\Models\Router::class,
                    ],
                    'Switche' => [
                        'table' => 'switch_internet_systems',
                        'fk' => 'switch_id',
                        'model' => \App\Models\Switche::class,
                    ],
                    'InternetPtp' => [
                        'table' => 'ptp_internet_systems',
                        'fk' => 'internet_ptp_id',
                        'model' => \App\Models\InternetPtp::class,
                    ],
                    'InternetUisp' => [
                        'table' => 'uisp_internet_systems',
                        'fk' => 'internet_uisp_id',
                        'model' => \App\Models\InternetUisp::class,
                    ],
                    'InternetAp' => [
                        'table' => 'ap_internet_systems',
                        'fk' => 'internet_ap_id',
                        'model' => \App\Models\InternetAp::class,
                    ],
                    'InternetConnector' => [
                        'table' => 'connector_internet_systems',
                        'fk' => 'internet_connector_id',
                        'model' => \App\Models\InternetConnector::class,
                    ],
                    'InternetElectrician' => [
                        'table' => 'electrician_internet_systems',
                        'fk' => 'internet_electrician_id',
                        'model' => \App\Models\InternetElectrician::class,
                    ],
                    'NetworkCabinet' => [
                        'table' => 'network_cabinet_internet_systems',
                        'fk' => 'network_cabinet_id',
                        'model' => \App\Models\NetworkCabinet::class,
                    ],
                    'NetworkCabinetComponent' => [
                        'table' => 'network_cabinet_components',
                        'fk' => 'component_id',
                        'model' => \App\Models\NetworkCabinetComponent::class,
],
                ];

                // Try to resolve without calling morph relation
                $ctype = $it->component_type;
                // numeric codes
                if (is_numeric($ctype)) {
                    $ctype = $componentTypeMap[(int) $ctype] ?? $ctype;
                }

                $resolved = false;

                // If it looks like a full class name or contains backslash, try to load model by FQCN
                if (is_string($ctype) && str_contains($ctype, '\\')) {
                    if (class_exists($ctype)) {
                        try {
                            $m = $ctype::find($it->component_id);
                            if ($m) {
                                $compName = $m->name ?? ($m->model ?? ($m->english_name ?? '#'.$it->component_id));
                                $modelName = $m->model ?? '';
                                $resolved = true;
                            }
                        } catch (\Throwable $e) {
                            // ignore
                        }
                    }
                }

                // If not resolved, and ctype looks like table name (contains _ or ends with s), try to map to model
                if (!$resolved && is_string($ctype) && (str_contains($ctype, '_') || str_ends_with($ctype, 's'))) {
                    foreach ($componentTypeMap as $map) {
                        $fq = 'App\\Models\\' . $map;
                        if (class_exists($fq)) {
                            try {
                                $inst = new $fq();
                                if (method_exists($inst, 'getTable') && $inst->getTable() === $ctype) {
                                    $ctype = $map;
                                    break;
                                }
                            } catch (\Throwable $e) {
                                // ignore
                            }
                        }
                    }
                }
                // Handle Network Cabinet Components specially
if (!$resolved && $ctype === 'network_cabinet_components') {

    $ncc = \Illuminate\Support\Facades\DB::table('network_cabinet_components')
        ->where('id', $it->component_id)
        ->first();

    if ($ncc) {

        $type = strtolower($ncc->component_type);
        $componentLabel = null;
        $modelName = '';

        $map = [
            'app\\models\\patchpanel' => \App\Models\PatchPanel::class,
            'app\\models\\airpatchpanel' => \App\Models\AirPatchPanel::class,
            'app\\models\\internetap' => \App\Models\InternetAp::class,
            'app\\models\\router' => \App\Models\Router::class,
            'app\\models\\switche' => \App\Models\Switche::class,
        ];

        if (isset($map[$type])) {
            $m = $map[$type]::find($ncc->component_id);

            if ($m) {
                $componentLabel =
                    $m->name ??
                    $m->model ??
                    $m->english_name ??
                    class_basename($ncc->component_type);

                $modelName = $m->model ?? '';
            }
        }

        if (!$componentLabel) {
            $componentLabel = class_basename($ncc->component_type);
        }

        $compName = 'Cabinet Component - ' . $componentLabel;
        $resolved = true;
    }

                }
                // If ctype is now a model short name or FQCN
                if (!$resolved) {
                    $candidates = [$ctype, 'App\\Models\\' . $ctype];
                    foreach ($candidates as $cls) {
                        if (is_string($cls) && class_exists($cls)) {
                            try {
                                $m = $cls::find($it->component_id);
                                if ($m) {
                                    $compName = $m->name ?? ($m->model ?? ($m->english_name ?? '#'.$it->component_id));
                                    $modelName = $m->model ?? '';
                                    $resolved = true;
                                    break;
                                }
                            } catch (\Throwable $e) {
                                // ignore
                            }
                        }
                    }
                }

                // If still not resolved, maybe component_id is a pivot row id
                if (!$resolved) {
                    $typeKey = $ctype;
                    if (is_numeric($typeKey)) {
                        $typeKey = $componentTypeMap[(int) $typeKey] ?? $typeKey;
                    }
                    if (isset($componentPivotMap[$typeKey])) {
                        $p = $componentPivotMap[$typeKey];
                        try {
                            $pivot = \Illuminate\Support\Facades\DB::table($p['table'])->where('id', $it->component_id)->first();
                            if ($pivot && isset($pivot->{$p['fk']})) {
                                $realId = $pivot->{$p['fk']};
                                $mcls = $p['model'];
                                if (class_exists($mcls)) {
                                    $m = $mcls::find($realId);
                                    if ($m) {
                                        $compName = $m->name ?? ($m->model ?? ($m->english_name ?? '#'.$realId));
                                        $modelName = $m->model ?? '';
                                        $resolved = true;
                                    }
                                }
                            }
                        } catch (\Throwable $e) {
                            // ignore
                        }
                    }
                }

                // Fallbacks
                if (!$resolved) {
                    if (!empty($it->notes)) {
                        $compName = $it->notes;
                    } else {
                        $compName = '#'.$it->component_id;
                    }
                }

                $unitCost = $it->unit_cost ?? 0;
                $units = $it->units ?? $it->quantity ?? 0;
                $retrieved = $it->number_of_retrieved_by_us ?? 0;
                $taken = $it->number_of_taken_by_residents ?? 0;
                $damaged = $it->number_of_damaged ?? 0;
                $monetary = ($unitCost * ($damaged + $taken));
                $systemTotal += $monetary;

                // Coerce zero/empty numeric values to the visible string '0'
                $unitCostDisplay = ((float)$unitCost == 0) ? '0' : $unitCost;
                $unitsDisplay = ((int)$units == 0) ? '0' : $units;
                $retrievedDisplay = ((int)$retrieved == 0) ? '0' : $retrieved;
                $takenDisplay = ((int)$taken == 0) ? '0' : $taken;
                $damagedDisplay = ((int)$damaged == 0) ? '0' : $damaged;
                $monetaryDisplay = ((float)$monetary == 0) ? '0' : $monetary;

                $rows->push([
                    $compName,
                    $modelName,
                    $unitCostDisplay,
                    $unitsDisplay,
                    $retrievedDisplay,
                    $date,
                    $takenDisplay,
                    $damagedDisplay,
                    $monetaryDisplay
                ]);
            }

            // Total row for this returned system
            $rows->push(['Total Monetary Losses', '', '', '', '', '', '', '', $systemTotal]);
            // Blank separator row
            $rows->push(['', '', '', '', '', '', '', '', '']);
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Returned Systems';
    }

    public function registerEvents(): array
{
    return [
        AfterSheet::class => function(AfterSheet $event) {

            $sheet = $event->sheet->getDelegate();
            $highestRow = $sheet->getHighestRow();

            for ($r = 1; $r <= $highestRow; $r++) {

                $first = $sheet->getCell("A{$r}")->getValue();

                // System row
                if (is_string($first) && str_starts_with($first, 'System:')) {

                    $sheet->mergeCells("A{$r}:I{$r}");

                    $sheet->getStyle("A{$r}:I{$r}")
                        ->getFont()
                        ->setBold(true)
                        ->setSize(12);

                    $sheet->getStyle("A{$r}:I{$r}")
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setRGB('D9E1F2');

                    $sheet->getStyle("A{$r}:I{$r}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // Header row
                if ($first === 'Component') {

                    $sheet->getStyle("A{$r}:I{$r}")
                        ->getFont()
                        ->setBold(true);

                    $sheet->getStyle("A{$r}:I{$r}")
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setRGB('F2F2F2');

                    $sheet->getStyle("A{$r}:I{$r}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // Total row
                if ($first === 'Total Monetary Losses') {

                    $sheet->mergeCells("A{$r}:H{$r}");

                    $sheet->getStyle("A{$r}:I{$r}")
                        ->getFont()
                        ->setBold(true);

                    $sheet->getStyle("A{$r}:I{$r}")
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setRGB('FFF2CC');
                }
            }

            // Borders
            $sheet->getStyle("A1:I{$highestRow}")
                ->getBorders()
                ->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN);

            // Auto width
            foreach (range('A', 'I') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }
    ];
}
}
