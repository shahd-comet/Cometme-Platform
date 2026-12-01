<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Facades\DB;
use App\Models\InternetSystem;

class InternetSystemFullExport implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    /**
     * Return a collection of rows for export
     */
    public function collection()
    {
        $systems = InternetSystem::all();

        $rows = $systems->map(function ($s) {
            $community = $s->Community ? $s->Community->english_name : '';

            // Routers
            $routers = DB::table('router_internet_systems')
                ->join('routers', 'router_internet_systems.router_id', '=', 'routers.id')
                ->where('router_internet_systems.internet_system_id', $s->id)
                ->select(DB::raw("CONCAT(COALESCE(routers.brand_name,''),' ',COALESCE(routers.model,''),' (units:',COALESCE(router_internet_systems.router_units,0),')') as description"))
                ->pluck('description')->toArray();

            // Switches
            $switches = DB::table('switch_internet_systems')
                ->join('switches', 'switch_internet_systems.switch_id', '=', 'switches.id')
                ->where('switch_internet_systems.internet_system_id', $s->id)
                ->select(DB::raw("CONCAT(COALESCE(switches.brand_name,''),' ',COALESCE(switches.model,''),' (units:',COALESCE(switch_internet_systems.switch_units,0),')') as description"))
                ->pluck('description')->toArray();

            // Controllers
            $controllers = DB::table('controller_internet_systems')
                ->join('internet_controllers', 'controller_internet_systems.internet_controller_id', '=', 'internet_controllers.id')
                ->where('controller_internet_systems.internet_system_id', $s->id)
                ->select(DB::raw("CONCAT(COALESCE(internet_controllers.brand,''),' ',COALESCE(internet_controllers.model,''),' (units:',COALESCE(controller_internet_systems.controller_units,0),')') as description"))
                ->pluck('description')->toArray();

            // PTPs
            $ptps = DB::table('ptp_internet_systems')
                ->join('internet_ptps', 'ptp_internet_systems.internet_ptp_id', '=', 'internet_ptps.id')
                ->where('ptp_internet_systems.internet_system_id', $s->id)
                ->select(DB::raw("CONCAT(COALESCE(internet_ptps.brand,''),' ',COALESCE(internet_ptps.model,''),' (units:',COALESCE(ptp_internet_systems.ptp_units,0),')') as description"))
                ->pluck('description')->toArray();

            // APs
            $aps = DB::table('ap_internet_systems')
                ->join('internet_aps', 'ap_internet_systems.internet_ap_id', '=', 'internet_aps.id')
                ->where('ap_internet_systems.internet_system_id', $s->id)
                ->select(DB::raw("CONCAT(COALESCE(internet_aps.brand,''),' ',COALESCE(internet_aps.model,''),' (units:',COALESCE(ap_internet_systems.ap_units,0),')') as description"))
                ->pluck('description')->toArray();

            // AP Lites
            $apLites = DB::table('ap_lite_internet_systems')
                ->join('internet_aps', 'ap_lite_internet_systems.internet_ap_id', '=', 'internet_aps.id')
                ->where('ap_lite_internet_systems.internet_system_id', $s->id)
                ->select(DB::raw("CONCAT(COALESCE(internet_aps.brand,''),' ',COALESCE(internet_aps.model,''),' (units:',COALESCE(ap_lite_internet_systems.ap_lite_units,0),')') as description"))
                ->pluck('description')->toArray();

            // UISPs
            $uisps = DB::table('uisp_internet_systems')
                ->join('internet_uisps', 'uisp_internet_systems.internet_uisp_id', '=', 'internet_uisps.id')
                ->where('uisp_internet_systems.internet_system_id', $s->id)
                ->select(DB::raw("CONCAT(COALESCE(internet_uisps.brand,''),' ',COALESCE(internet_uisps.model,''),' (units:',COALESCE(uisp_internet_systems.uisp_units,0),')') as description"))
                ->pluck('description')->toArray();

            // Connectors
            $connectors = DB::table('connector_internet_systems')
                ->join('internet_connectors', 'connector_internet_systems.internet_connector_id', '=', 'internet_connectors.id')
                ->where('connector_internet_systems.internet_system_id', $s->id)
                ->select(DB::raw("CONCAT(COALESCE(internet_connectors.brand,''),' ',COALESCE(internet_connectors.model,''),' (units:',COALESCE(connector_internet_systems.connector_units,0),')') as description"))
                ->pluck('description')->toArray();

            // Electricians
            $electricians = DB::table('electrician_internet_systems')
                ->join('internet_electricians', 'electrician_internet_systems.internet_electrician_id', '=', 'internet_electricians.id')
                ->where('electrician_internet_systems.internet_system_id', $s->id)
                ->select(DB::raw("CONCAT(COALESCE(internet_electricians.brand,''),' ',COALESCE(internet_electricians.model,''),' (units:',COALESCE(electrician_internet_systems.electrician_units,0),')') as description"))
                ->pluck('description')->toArray();

            // Cables
            $cables = DB::table('internet_system_cables')
                ->where('internet_system_cables.internet_system_id', $s->id)
                ->select(DB::raw("CONCAT(COALESCE(internet_system_cables.unit,0),' units') as description"))
                ->pluck('description')->toArray();

            // Network Cabinets
            $cabinets = DB::table('network_cabinet_internet_systems')
                ->join('network_cabinets', 'network_cabinet_internet_systems.network_cabinet_id', '=', 'network_cabinets.id')
                ->where('network_cabinet_internet_systems.internet_system_id', $s->id)
                ->select(DB::raw("COALESCE(network_cabinets.model,'') as description"))
                ->pluck('description')->toArray();

            // Network Cabinet Components
            $cabinetComponents = DB::table('network_cabinet_components')
                ->join('network_cabinet_internet_systems', 'network_cabinet_components.network_cabinet_internet_system_id', '=', 'network_cabinet_internet_systems.id')
                ->join('network_cabinets', 'network_cabinet_internet_systems.network_cabinet_id', '=', 'network_cabinets.id')
                ->where('network_cabinet_internet_systems.internet_system_id', $s->id)
                ->select(DB::raw("CONCAT(COALESCE(network_cabinet_components.component_type,''),' - ',COALESCE(network_cabinets.model,''),' (units:',COALESCE(network_cabinet_components.unit,0),')') as description"))
                ->pluck('description')
                ->map(function ($d) {
                    // Remove common namespace prefix and any remaining backslashes so only the model short name shows
                    if (is_null($d)) return $d;
                    $d = str_replace('App\\Models\\', '', $d);
                    return preg_replace('/\\\\/', '', $d);
                })->toArray();

            return [
                'system_name' => $s->system_name,
                'start_year' => $s->start_year,
                'community' => $community,
                'routers' => implode('; ', $routers),
                'switches' => implode('; ', $switches),
                'controllers' => implode('; ', $controllers),
                'ptps' => implode('; ', $ptps),
                'aps' => implode('; ', $aps),
                'ap_lites' => implode('; ', $apLites),
                'uisps' => implode('; ', $uisps),
                'connectors' => implode('; ', $connectors),
                'electricians' => implode('; ', $electricians),
                'cables' => implode('; ', $cables),
                'network_cabinets' => implode('; ', $cabinets),
                'network_cabinet_components' => implode('; ', $cabinetComponents),
                'notes' => $s->notes ?? ''
            ];
        });

        return collect($rows);
    }

    public function headings(): array
    {
        return [
            'System Name', 'Start Year', 'Community', 'Routers', 'Switches', 'Controllers', 'PTPs', 'APs', 'AP Lites', 'UISPs', 'Connectors', 'Electricians', 'Cables', 'Network Cabinets', 'Network Cabinet Components', 'Notes'
        ];
    }

    public function title(): string
    {
        return 'Internet Systems';
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->setAutoFilter('A1:P1');
        return [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}
