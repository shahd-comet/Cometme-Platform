<?php

namespace App\Exports\Maintenance;

use App\Models\AllMaintenanceTicket;
use App\Models\AllMaintenanceTicketAction;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Maatwebsite\Excel\Events\AfterSheet;

class MaintenanceSummary implements FromCollection, WithTitle, ShouldAutoSize, 
    WithStyles, WithCustomStartCell, WithEvents
{
    protected $request;

    // this is for all categories
    protected array $categoryKeywords = [
        'Social request' => 'SocialRequest',
        'Repair or Replacement' => 'RepairReplacement',
        'Upgrade' => 'Upgrade',
        'Setup' => 'Setup',
        'Comet policy' => 'CometPolicy',
        'User support' => 'UserSupport',
        'Routine' => 'Routine',
        'Software' => 'Software',
        'Safety' => 'Safety',
        'Updating' => 'Updating',
        'New cycle' => 'NewCycle',
        'PV action' => 'PvActions',
        'Charge batteries' => 'ChargeBatteries',
        'Refill battery water' => 'RefillBatteries',
        'Generator' => 'Generator',
        'Transfer' => 'Transfer',
        'All' => 'all'
    ];

    protected array $serviceNameToKey = [

        'Energy' => 'energy',
        'Refrigerator' => 'refrigerator',
        'Water' => 'water',
        'Internet' => 'internet',
        'All' => 'all'
    ];

    // this for not having a duplicated code
    protected array $services = [
        'energy' => [
            'issue_table' => 'energy_issues',
            'action_table' => 'energy_actions',
            'action_field' => 'energy_action_id',
            'prefix' => 'E',
        ],
        'refrigerator' => [
            'issue_table' => 'refrigerator_issues',
            'action_table' => 'refrigerator_actions',
            'action_field' => 'refrigerator_action_id',
            'prefix' => 'R',
        ],
        'water' => [
            'issue_table' => 'water_issues',
            'action_table' => 'water_actions',
            'action_field' => 'water_action_id',
            'prefix' => 'W',
        ],
        'internet' => [
            'issue_table' => 'internet_issues',
            'action_table' => 'internet_actions',
            'action_field' => 'internet_action_id',
            'prefix' => 'I',
        ],
    ];

    // This for response time 
    protected array $responseTimeBuckets = [
        '# of tickets resolved in under 1 day' => [0, 24],              // 0 to 24 hours
        '# of tickets resolved between 1-3 days' => [24, 72],           // 24 to 72 hours
        '# of tickets resolved between 3 days and 1 week' => [72, 168], // 72 to 168 hours
        '# of tickets resolved between 1 week and 2 weeks' => [168, 336], // 168 to 336 hours
        '# of tickets resolved between 2 weeks and 1 month' => [336, 720], // 336 to 720 hours
        '# of tickets resolved between 1 month and 2 months' => [720, 1440], // 720 to 1440 hours
        '# of tickets resolved between 2 months and 3 months' => [1440, 2160], // 1440 to 2160 hours
        '# of tickets resolved in over 3 months' => [2160, PHP_INT_MAX],    // 2160+ hours
    ];

    // This array is for created_by
    protected array $createdByGroups = [

        'Tickets uploaded by user' => [''],
        'Tickets entered by user support officer' => ['الدعم الفني'],
        'Tickets entered by team' => ['*'],
    ];

    // This array is for resolved method
    protected array $resolvedMethodGroups = [

        'Tickets resolved by visit' => 'Visit',
        'Tickets resolved remotely' => 'Phone',
        'Tickets resolved by chatbot' => 'Chatbot',
    ];

    protected array $responseTimeByCategoryCounts  = [];
    protected array $responseTimeByServiceCounts  = [];
    protected array $createdByServiceCounts = [];
    protected array $resolvedMethodCounts = [];
    protected array $counts = [];
    protected $reportTickets;

    public function __construct($request) {
        $this->request = $request;

        foreach (array_keys($this->services) as $service) {
            foreach ($this->categoryKeywords as $keyword => $property) {
                $this->counts[$service][$property] = 0;
            }
            $this->counts[$service]['Total'] = 0;
        }
    }

    // The log and every summary section share one filtered row per ticket.
    protected function reportTickets()
    {
        if ($this->reportTickets !== null) {
            return $this->reportTickets;
        }

        $query = DB::table('all_maintenance_tickets as t')
            ->join('service_types as st', 't.service_type_id', '=', 'st.id')
            ->join('communities as c', 't.community_id', '=', 'c.id')
            ->join('regions as r', 'c.region_id', '=', 'r.id')
            ->join('sub_regions as sr', 'c.sub_region_id', '=', 'sr.id')
            ->join('maintenance_types as mt', 't.maintenance_type_id', '=', 'mt.id')
            ->join('maintenance_statuses as ms', 't.maintenance_status_id', '=', 'ms.id')
            ->leftJoin('all_maintenance_ticket_actions as a', function ($join) {
                $join->on('a.all_maintenance_ticket_id', '=', 't.id')
                    ->where('a.is_archived', '=', 0);
            });

        foreach ($this->services as $config) {
            $issue = $config['issue_table'];
            $action = $config['action_table'];
            $category = $config['prefix'] . '_category';
            $query->leftJoin($issue, "$issue.comet_id", '=', 'a.action_id')
                ->leftJoin($action, "$issue.{$config['action_field']}", '=', "$action.id")
                ->leftJoin("action_categories as $category", "$category.id", '=', "$action.action_category_id");
        }

        $query->where('t.is_archived', 0);
        if ($this->request->community_id) {
            $query->where('t.community_id', $this->request->community_id);
        }
        if ($this->request->service_id) {
            $query->where('t.service_type_id', $this->request->service_id);
        }
        if ($this->request->maintenance_status_id) {
            $query->where('t.maintenance_status_id', $this->request->maintenance_status_id);
        }
        if ($this->request->maintenance_type_id) {
            $query->where('t.maintenance_type_id', $this->request->maintenance_type_id);
        }
        if ($this->request->completed_date_from) {
            $query->where('t.completed_date', '>=', $this->request->completed_date_from);
        }
        if ($this->request->completed_date_to) {
            $query->where('t.completed_date', '<=', $this->request->completed_date_to);
        }

        return $this->reportTickets = $query->select([
            't.id', 't.service_type_id', 'st.service_name', 't.maintenance_type_id',
            't.maintenance_status_id', 'mt.type', 't.created_by',
            't.support_created_at', 't.supported_updated_at',
            DB::raw("GROUP_CONCAT(DISTINCT COALESCE(E_category.english_name, R_category.english_name, W_category.english_name, I_category.english_name) SEPARATOR '||') as categories"),
        ])->groupBy('t.id', 't.service_type_id', 'st.service_name',
            't.maintenance_type_id', 't.maintenance_status_id', 'mt.type',
            't.created_by', 't.support_created_at', 't.supported_updated_at')->get();
    }

    protected function ticketService($ticket): ?string
    {
        $name = strtolower(trim($ticket->service_name));
        if (in_array($name, ['energy', 'electricity'], true)) return 'energy';
        if ($name === 'water') return 'water';
        if ($name === 'internet') return 'internet';
        if (in_array($name, ['refrigerator', 'fridge'], true)) return 'refrigerator';
        return null;
    }

    protected function ticketCategories($ticket): array
    {
        return $ticket->categories ? explode('||', $ticket->categories) : [];
    }

    protected function ticketBucket($ticket): ?string
    {
        if (!$ticket->support_created_at || !$ticket->supported_updated_at) return null;
        $hours = (strtotime($ticket->supported_updated_at) - strtotime($ticket->support_created_at)) / 3600;
        foreach ($this->responseTimeBuckets as $bucket => [$min, $max]) {
            if ($hours >= $min && $hours < $max) return $bucket;
        }
        return null;
    }

    protected function fetchTicketsAndCountCategories()
    {
        foreach ($this->reportTickets() as $ticket) {
            $service = $this->ticketService($ticket);
            if (!$service) continue;
            $this->counts[$service]['Total']++;
            $this->counts[$service]['all']++;
            foreach ($this->categoryKeywords as $keyword => $property) {
                if ($property === 'all') continue;
                foreach ($this->ticketCategories($ticket) as $category) {
                    if (stripos($category, $keyword) !== false) {
                        $this->counts[$service][$property]++;
                        break; // one ticket counts once within each category
                    }
                }
            }
        }
    }

    protected function fetchRoutineMaintenanceCounts()
    {
        $this->counts['routine'] = ['Energy' => 0, 'Water' => 0, 'Internet' => 0];
        foreach ($this->reportTickets() as $ticket) {
            $service = $this->ticketService($ticket);
            if ($ticket->maintenance_type_id == 2 && $ticket->maintenance_status_id == 3) {
                if ($service === 'energy') $this->counts['routine']['Energy']++;
                if ($service === 'water') $this->counts['routine']['Water']++;
                if ($service === 'internet') $this->counts['routine']['Internet']++;
            }
        }
    }

    protected function fetchResponseTimeCounts()
    {
        foreach ($this->responseTimeBuckets as $bucket => $range) {
            foreach ($this->categoryKeywords as $property) {
                $this->responseTimeByCategoryCounts[$bucket][$property] = 0;
            }
        }
        foreach ($this->reportTickets() as $ticket) {
            $bucket = $this->ticketBucket($ticket);
            if (!$bucket || !$this->ticketService($ticket)) continue;
            $this->responseTimeByCategoryCounts[$bucket]['all']++;
            foreach ($this->categoryKeywords as $keyword => $property) {
                if ($property === 'all') continue;
                foreach ($this->ticketCategories($ticket) as $category) {
                    if (stripos($category, $keyword) !== false) {
                        $this->responseTimeByCategoryCounts[$bucket][$property]++;
                        break;
                    }
                }
            }
        }
    }

    protected function fetchResponseTimeByServiceCounts()
    {
        foreach ($this->responseTimeBuckets as $bucket => $range) {
            foreach (array_keys($this->services) as $service) {
                $this->responseTimeByServiceCounts[$bucket][$service] = 0;
            }
            $this->responseTimeByServiceCounts[$bucket]['all'] = 0;
        }
        foreach ($this->reportTickets() as $ticket) {
            $bucket = $this->ticketBucket($ticket);
            $service = $this->ticketService($ticket);
            if (!$bucket || !$service) continue;
            $this->responseTimeByServiceCounts[$bucket][$service]++;
            $this->responseTimeByServiceCounts[$bucket]['all']++;
        }
    }

    protected function fetchCreatedByServiceCounts(): void
    {
        foreach ($this->createdByGroups as $method => $values) {
            foreach (array_keys($this->services) as $service) {
                $this->createdByServiceCounts[$method][$service] = 0;
            }
            $this->createdByServiceCounts[$method]['all'] = 0;
        }
        foreach ($this->reportTickets() as $ticket) {
            $service = $this->ticketService($ticket);
            if (!$service) continue;
            $createdBy = trim($ticket->created_by ?? '');
            $method = $createdBy === '' ? 'Tickets uploaded by user'
                : ($createdBy === 'الدعم الفني' ? 'Tickets entered by user support officer'
                : 'Tickets entered by team');
            $this->createdByServiceCounts[$method][$service]++;
            $this->createdByServiceCounts[$method]['all']++;
        }
    }

    protected function fetchResolvedMethodCounts(): void
    {
        foreach ($this->resolvedMethodGroups as $method => $type) {
            foreach (array_keys($this->services) as $service) {
                $this->resolvedMethodCounts[$method][$service] = 0;
            }
            $this->resolvedMethodCounts[$method]['all'] = 0;
        }
        foreach ($this->reportTickets() as $ticket) {
            $service = $this->ticketService($ticket);
            if (!$service) continue;
            foreach ($this->resolvedMethodGroups as $method => $type) {
                if (trim($ticket->type ?? '') === $type) {
                    $this->resolvedMethodCounts[$method][$service]++;
                    $this->resolvedMethodCounts[$method]['all']++;
                    break;
                }
            }
        }
    }

    public function collection()
    {
        $this->fetchTicketsAndCountCategories();
        $this->fetchRoutineMaintenanceCounts();
        $this->fetchResponseTimeByServiceCounts();
        $this->fetchResponseTimeCounts();
        $this->fetchCreatedByServiceCounts();
        $this->fetchResolvedMethodCounts();
        return collect([[]]);
    }

    protected function writeResponseTimeSection(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        array $arrayBuckets, array $counts, array $services, int $startRow): int {

        $totals = [];

        foreach ($arrayBuckets as $bucketLabel => $_) {

            $sheet->setCellValue("A{$startRow}", "# of {$bucketLabel}");

            foreach ($services as $i => $serviceKey) {

                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 2); // +2 since A is 1
                $value = $counts[$bucketLabel][$serviceKey] ?? 0;
                $sheet->setCellValue("{$colLetter}{$startRow}", $value);

                $totals[$colLetter] = ($totals[$colLetter] ?? 0) + $value;
            }

            
            $startRow++;
        }

        // Write Total row
        $sheet->setCellValue("A{$startRow}", 'Total');
        foreach ($totals as $col => $sum) {

            $sheet->setCellValue("{$col}{$startRow}", $sum);
        }

        // Bold the total row
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($services) + 1);
        $sheet->getStyle("A{$startRow}:{$lastCol}{$startRow}")->getFont()->setBold(true);

        return $startRow + 1;
    }

    public function styles(Worksheet $sheet)
    {
        // Write headers for main categories table
        $sheet->setCellValue('A1', 'Category Name');
        $sheet->setCellValue('B1', 'Energy');
        $sheet->setCellValue('C1', 'Water');
        $sheet->setCellValue('D1', 'Internet');
        $sheet->setCellValue('E1', 'Refrigerator');

        // Map columns to services
        $columns = ['B' => 'energy', 'C' => 'water', 'D' => 'internet', 'E' => 'refrigerator'];

        $row = 2;
        foreach ($this->categoryKeywords as $keyword => $property) {
            $sheet->setCellValue("A{$row}", "# of {$keyword}");

            foreach ($columns as $col => $service) {
                $value = $this->counts[$service][$property] ?? 0;
                $sheet->setCellValue("{$col}{$row}", $value);
            }
            $row++;
        }

        // Totals row (make it bold)
        $sheet->setCellValue("A{$row}", 'Total');
        foreach ($columns as $col => $service) {

            $total = $this->counts[$service]['Total'] ?? 0;
            $sheet->setCellValue("{$col}{$row}", $total);
        }
        $sheet->getStyle("A{$row}:E{$row}")->getFont()->setBold(true);


        // Response times by service
        $row = 22;
        $this->writeResponseTimeSection($sheet, $this->responseTimeBuckets, $this->responseTimeByServiceCounts, 
            ['energy', 'refrigerator', 'water', 'internet', 'all'], $row);

        // Response times by category
        $row = 33;
        $this->writeResponseTimeSection($sheet, $this->responseTimeBuckets, $this->responseTimeByCategoryCounts,
            array_values($this->categoryKeywords), $row);

        // Ticket upload method
        $row = 45;
        $this->writeResponseTimeSection($sheet, $this->createdByGroups, $this->createdByServiceCounts, 
            ['energy', 'refrigerator', 'water', 'internet', 'all'], $row);

        // Ticket resolved method
        $row = 51;
        $this->writeResponseTimeSection($sheet, $this->resolvedMethodGroups, $this->resolvedMethodCounts, 
            ['energy', 'refrigerator', 'water', 'internet', 'all'], $row);
       
        // Style headers and routine section header
        return [
            1 => ['font' => ['bold' => true]],
            44 => ['font' => ['bold' => true,]],
        ];
    }


    protected function writeResponseTimeMatrix(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        string $title, array $headerMap, array $dataCounts, int $startRow): int {

       // Write section title
        $sheet->setCellValue("A{$startRow}", $title);

        // Write header row
        $colCount = count($headerMap);
        $colIndex = 2;
        foreach ($headerMap as $header => $_) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue("{$col}{$startRow}", $header);
            $colIndex++;
        }

        // Apply styling to header row
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount + 1); // +1 because A=1 is label column
        $headerRange = "A{$startRow}:{$lastCol}{$startRow}";
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($headerRange)->getAlignment()->setWrapText(true); 
        $sheet->getRowDimension($startRow)->setRowHeight(-1); 

        // Write data rows
        $row = $startRow + 1;
        foreach ($dataCounts as $bucketName => $counts) {
            // Optional: add bucket name label in column A
            $sheet->setCellValue("A{$row}", $bucketName);

            $colIndex = 2;
            foreach ($headerMap as $_ => $key) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                $value = $counts[$key] ?? 0;
                $sheet->setCellValue("{$col}{$row}", $value);
                $colIndex++;
            }
            $row++;
        }

        return $row;
    }


    public function registerEvents(): array {

        return [
            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();

                // Center headers for main table (your existing code)
                $sheet->getStyle('A1:R1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('A1:R1')->getAlignment()->setWrapText(true); 
                $sheet->getRowDimension(32)->setRowHeight(-1);             

                $lastDataRow = count($this->categoryKeywords) + 2;
                for ($row = 2; $row <= $lastDataRow; $row++) {
                    $sheet->getStyle("A{$row}:R{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

     
                $this->writeResponseTimeMatrix(
                    $sheet,
                    'Response Times by service',
                    $this->serviceNameToKey,
                    $this->responseTimeByServiceCounts,
                    21
                );

                $this->writeResponseTimeMatrix(
                    $sheet,
                    'Response Times by category',
                    $this->categoryKeywords,
                    $this->responseTimeByCategoryCounts,
                    32
                );

                $this->writeResponseTimeMatrix(
                    $sheet,
                    'Ticket upload method',
                    $this->serviceNameToKey,
                    $this->createdByServiceCounts,
                    44
                );

                $this->writeResponseTimeMatrix(
                    $sheet,
                    'Tickets resolved by Visit vs. Remote vs. Chatbot',
                    $this->serviceNameToKey,
                    $this->resolvedMethodCounts,
                    50
                );
            }
        ];
    }



    public function title(): string
    {
        return 'Overview';
    }

    public function startCell(): string
    {
        return 'A2';
    }
}
