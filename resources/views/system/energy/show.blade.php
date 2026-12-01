@extends('layouts/layoutMaster')
@section('title', 'Energy System Details')
@include('layouts.all')

@section('content')
@php
    $canEdit = Auth::guard('user')->check() &&
        in_array(Auth::guard('user')->user()->user_type_id, [1, 2, 3, 4]);

    $sections = [
        'Basic Information' => ['fa-info-circle', [
            ['name', 'System Name', 'text', 'fa-bolt', 'primary'],
            ['energy_system_type_id', 'System Type', 'select', 'fa-cogs', 'info'],
            ['community_id', 'Community', 'select', 'fa-home', 'success'],
            ['compound_id', 'Compound', 'select', 'fa-building', 'warning'],
        ]],
        'Installation & Upgrade' => ['fa-calendar', [
            ['installation_year', 'Installation Year', 'number', 'fa-calendar', 'secondary', '', 0],
            ['energy_system_cycle_id', 'Cycle Year', 'select', 'fa-refresh', 'dark'],
            ['upgrade_year1', 'Upgrade Year 1', 'number', 'fa-level-up', 'warning', '', 0],
            ['upgrade_year2', 'Upgrade Year 2', 'number', 'fa-level-up', 'warning', '', 0],
        ]],
        'Power Information' => ['fa-bolt', [
            ['total_rated_power', 'Rated Solar Power', 'number', 'fa-sun-o', 'warning', 'kW'],
            ['generated_power', 'Generated Power', 'number', 'fa-flash', 'success', 'kW'],
            ['turbine_power', 'Turbine Power', 'number', 'fa-bolt', 'info', 'kW'],
        ]],
        'Electrical Safety Measurements' => ['fa-shield', [
            ['earth_resistance', 'Earth Resistance', 'number', 'fa-plug', 'success', 'Ω', 2],
            ['earth_leakage_breaker_test', 'RCD Test Result', 'select', 'fa-shield', 'info'],
            ['earth_leakage_trip_value', 'RCD Trip Current', 'number', 'fa-bolt', 'info', 'mA', 2],
            ['psc_value', 'PSC – Short-Circuit Current', 'number', 'fa-bolt', 'warning', '', 3],
            ['psc_unit', 'PSC Unit', 'select', 'fa-bolt', 'warning'],
            ['pfc_value', 'PFC – Fault Current', 'number', 'fa-exclamation-triangle', 'danger', '', 3],
            ['pfc_unit', 'PFC Unit', 'select', 'fa-bolt', 'danger'],
        ]],
        'System Status' => ['fa-sitemap', [
            ['energy_system_status_id', 'System Status', 'select', 'fa-info-circle', 'primary'],
            ['retrieved_energy_system_id', 'Retrieved From', 'select', 'fa-history', 'secondary'],
            ['notes', 'Notes', 'textarea', 'fa-sticky-note', 'secondary'],
        ]],
    ];

    $energyOptions['earth_leakage_breaker_test'] = ['' => 'Not Tested', 'passed' => 'Passed', 'failed' => 'Failed'];
    $energyOptions['psc_unit'] = $energyOptions['pfc_unit'] = ['' => 'Not Selected', 'A' => 'A', 'kA' => 'kA'];
    $required = ['name', 'energy_system_type_id', 'energy_system_status_id'];
    $relationshipLabels = [
        'energy_system_type_id' => optional($energySystem->EnergySystemType)->name,
        'energy_system_cycle_id' => optional($energySystem->EnergySystemCycle)->name,
        'energy_system_status_id' => optional($energySystem->EnergySystemStatus)->name,
        'community_id' => optional($energySystem->Community)->english_name,
        'compound_id' => optional($energySystem->Compound)->english_name,
        'retrieved_energy_system_id' => optional($energySystem->RetrievedEnergySystem)->name,
    ];

    $groups = [
        'battarySystems' => ['Batteries', $battarySystems],
        'battaryMountSystems' => ['Battery Mounts', $battaryMountSystems],
        'pvSystems' => ['Solar Panels', $pvSystems],
        'pvMountSystems' => ['Solar Panel Mounts', $pvMountSystems],
        'controllerSystems' => ['Charge Controllers', $controllerSystems],
        'inverterSystems' => ['Inverters', $inverterSystems],
        'btsSystems' => ['BTS', $btsSystems],
        'relayDriverSystems' => ['Relay Drivers', $relayDriverSystems],
        'loadRelaySystems' => ['Load Relays', $loadRelaySystems],
        'bspSystems' => ['Battery Status Processors', $bspSystems],
        'rccSystems' => ['RCC', $rccSystems],
        'loggerSystems' => ['Loggers', $loggerSystems],
        'generatorSystems' => ['Generators', $generatorSystems],
        'turbineSystems' => ['Wind Turbines', $turbineSystems],
        'pvMcbSystems' => ['PV MCB', $pvMcbSystems],
        'controllerMcbSystems' => ['Controller MCB', $controllerMcbSystems],
        'inventerMcbSystems' => ['Inverter MCB', $inventerMcbSystems],
        'airConditionerSystems' => ['Air Conditioners', $airConditionerSystems],
        'cables' => ['Cables', $cables],
        'fbsCabinets' => ['FBS Cabinets', $fbsCabinets],
        'fbsFans' => ['FBS Fans', $fbsFans],
        'fbsLocks' => ['FBS Locks', $fbsLocks],
        'fbsWirings' => ['FBS Wiring', $fbsWirings],
        'refrigerators' => ['Refrigerators', $refrigerators],
        'electricityRooms' => ['Electricity Rooms', $electricityRooms],
        'electricityBosRooms' => ['Electricity BOS Rooms', $electricityBosRooms],
        'communityGrids' => ['Community Grids', $communityGrids],
        'houseWirings' => ['House Wiring', $houseWirings],
    ];

    // Map existing view keys to the stable component_type values used by the API.
    $serialComponentTypes = [
        'battarySystems' => 'battery',
        'battaryMountSystems' => 'battery_mount',
        'pvSystems' => 'pv',
        'pvMountSystems' => 'pv_mount',
        'controllerSystems' => 'charge_controller',
        'inverterSystems' => 'inverter',
        'btsSystems' => 'bts',
        'relayDriverSystems' => 'relay_driver',
        'loadRelaySystems' => 'load_relay',
        'bspSystems' => 'bsp',
        'rccSystems' => 'rcc',
        'loggerSystems' => 'monitoring',
        'generatorSystems' => 'generator',
        'turbineSystems' => 'wind_turbine',
        'pvMcbSystems' => 'mcb_pv',
        'controllerMcbSystems' => 'mcb_controller',
        'inventerMcbSystems' => 'mcb_inverter',
        'airConditionerSystems' => 'air_conditioner',
        'cables' => 'cable',
        'fbsCabinets' => 'fbs_cabinet',
        'fbsFans' => 'fbs_fan',
        'fbsLocks' => 'fbs_lock',
        'fbsWirings' => 'fbs_wiring',
        'refrigerators' => 'refrigerator',
        'electricityRooms' => 'electricity_room',
        'electricityBosRooms' => 'electricity_bos_room',
        'communityGrids' => 'community_grid',
        'houseWirings' => 'house_wiring',
    ];

    $componentSerialNumbers = \Illuminate\Support\Facades\DB::table('energy_system_component_serials')
        ->where('energy_system_id', $energySystem->id)
        ->where('is_archived', 0)
        ->orderBy('serial_number')
        ->get(['component_type', 'component_row_id', 'serial_number'])
        ->groupBy(fn($item) => $item->component_type . ':' . $item->component_row_id)
        ->map(fn($items) => $items->pluck('serial_number'));

    $grandTotalCost = 0;
    foreach ($groups as $key => [$label, $rows]) {
        $quantity = $componentMeta[$key]['quantity'];
        $grandTotalCost += $rows->sum(fn($row) => ($row->{$quantity} ?? 0) * ($row->cost ?? 0));
    }
@endphp

<style>
    .energy-show { --accent: #5b87e5; --ink: #344054; --muted: #8792a5; --line: #e8edf3; }
    .energy-show .energy-header { background: var(--accent); color: white; padding: 20px 24px; }
    .energy-show .energy-header h5 { color: white; margin: 0; }
    .energy-show .energy-section { margin-bottom: 25px; }
    .energy-show .section-title { display: flex; align-items: center; gap: 9px; font-size: 15px; color: var(--ink); margin: 0 0 15px; padding-bottom: 10px; border-bottom: 1px solid var(--line); }
    .energy-show .info-box { position: relative; display: flex; align-items: center; gap: 13px; min-height: 95px; height: 100%; padding: 15px; background: #fff; border: 1px solid var(--line); border-radius: 10px; box-shadow: 0 2px 9px rgba(40,55,80,.04); }
    .energy-show .info-icon { display: flex; align-items: center; justify-content: center; width: 43px; height: 43px; flex: 0 0 43px; color: white; border-radius: 9px; font-size: 17px; }
    .energy-show .info-content { flex: 1; min-width: 0; }
    .energy-show .info-label { display: block; color: var(--muted); font-size: 11px; text-transform: uppercase; letter-spacing: .45px; margin-bottom: 4px; }
    .energy-show .info-value { font-size: 14px; color: var(--ink); font-weight: 600; }
    .energy-show .inline-value { display: flex; align-items: center; gap: 5px; min-width: 0; width: 100%; text-align: left; padding: 3px 0; border: 0; background: transparent; font: inherit; color: inherit; overflow-wrap: anywhere; }
    .energy-show button.inline-value { cursor: pointer; }
    .energy-show .inline-text { min-width: 0; white-space: pre-wrap; }
    .energy-show .inline-pencil { flex-shrink: 0; color: var(--accent); opacity: .45; font-size: 11px; margin-left: auto; }
    .energy-show .inline-value:hover .inline-pencil, .energy-show .inline-value:focus-visible .inline-pencil { opacity: 1; }
    .energy-show .inline-value:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; border-radius: 4px; }
    .energy-show .editor-host { position: relative; min-width: 0; }
    .energy-show .inline-editor { display: flex; align-items: flex-start; gap: 5px; width: 100%; padding: 2px 0; }
    .energy-show .inline-input { flex: 1; width: 0; min-width: 0; min-height: 34px; padding: 6px 8px; color: var(--ink); font-size: 13px; border: 1px solid #cbd5e1; border-radius: 6px; background: white; box-shadow: none; }
    .energy-show .inline-input:focus { border-color: var(--accent); outline: 0; box-shadow: 0 0 0 3px rgba(91,135,229,.11); }
    .energy-show textarea.inline-input { min-height: 65px; resize: vertical; }
    .energy-show .inline-action { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 29px; width: 29px; height: 34px; padding: 0; border: 0; border-radius: 6px; font-size: 13px; }
    .energy-show .inline-save { color: #198754; background: #e7f8ef; }
    .energy-show .inline-save:hover { background: #198754; color: white; }
    .energy-show .inline-cancel { color: #64748b; background: #f1f3f5; }
    .energy-show .inline-cancel:hover { color: #dc3545; background: #fff0f0; }
    .energy-show .inline-action:disabled { opacity: .5; cursor: wait; }
    .energy-show .cost-card { display: flex; align-items: center; gap: 16px; padding: 20px; background: linear-gradient(135deg,#198754,#24a568); color: white; border-radius: 10px; margin-bottom: 25px; }
    .energy-show .cost-card strong { display: block; font-size: 27px; line-height: 1.3; color: white; }
    .energy-show .cost-card small { opacity: .85; }
    .energy-show .cost-icon { width: 46px; height: 46px; border-radius: 50%; background: rgba(255,255,255,.2); display: grid; place-items: center; font-size: 21px; }
    .energy-show .component-card { border: 1px solid var(--line); border-radius: 9px; overflow: hidden; margin-bottom: 15px; }
    .energy-show .component-title { padding: 12px 15px; background: #f7f9fc; display: flex; align-items: center; justify-content: space-between; gap: 10px; font-weight: 600; color: var(--ink); }
    .energy-show .component-table { margin-bottom: 0; }
    .energy-show .component-table th { color: #64748b; font-size: 11px; text-transform: uppercase; white-space: nowrap; }
    .energy-show .component-table td { vertical-align: middle; }
    .energy-show .component-table tfoot { background: #f4f7fb; font-weight: 600; }
    .energy-show .component-table .editor-host { min-width: 115px; }
    .energy-show .component-table .catalogue-cell { min-width: 210px; }
    .energy-show .component-table .catalogue-cell .inline-input { min-width: 90px; }
    .energy-show .component-serial-cell { min-width: 190px; }
    .energy-show .component-serial-list { display: flex; flex-wrap: wrap; align-content: flex-start; gap: 5px; max-height: 112px; max-width: 360px; overflow-y: auto; }
    .energy-show .component-serial-badge { max-width: 100%; padding: 5px 7px; border-radius: 5px; background: #edf3ff; color: #365eaa; font-size: 11px; font-weight: 600; white-space: normal; overflow-wrap: anywhere; }
    .energy-show .empty-components { margin-top: 15px; color: var(--muted); }
    .energy-show .empty-components summary { cursor: pointer; font-size: 13px; }
    .energy-show .rcd-passed { color: #198754 !important; }
    .energy-show .rcd-failed { color: #dc3545 !important; }
    .energy-show .rcd-neutral { color: #64748b !important; }
    .energy-show .edit-hint { font-size: 12px; color: var(--muted); }
    @media(max-width: 575px) {
        .energy-show .info-box { padding: 12px; gap: 9px; }
        .energy-show .info-icon { width: 36px; height: 36px; flex-basis: 36px; }
        .energy-show .energy-header { padding: 16px; }
    }
</style>

<div class="energy-show">
    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <span class="text-muted fw-light" id="energy-breadcrumb">{{ $energySystem->name }}</span> Details
    </h4>
    <div class="card shadow-sm border-0 mb-4">
        <div class="energy-header d-flex align-items-center gap-3">
            <i class="fa fa-bolt fa-lg"></i>
            <div>
                <h5>Energy System Details</h5>
                <small class="text-white-50">System information and configuration</small>
            </div>
        </div>
        <div class="card-body">
            @if($canEdit)
                <p class="edit-hint mb-4"><i class="fa fa-pencil"></i> Click any editable value to update it. Changes are saved individually.</p>
            @endif
            @foreach($sections as $section => [$sectionIcon, $fields])
                <section class="energy-section">
                    <h6 class="section-title"><i class="fa {{ $sectionIcon }} text-primary"></i>{{ $section }}</h6>
                    <div class="row">
                        @foreach($fields as $definition)
                            @php
                                [$field, $label, $type, $icon, $color] = $definition;
                                $suffix = $definition[5] ?? '';
                                $precision = $definition[6] ?? null;
                                $value = $energySystem->{$field};
                                $options = $energyOptions[$field] ?? [];
                                if ($type === 'select' && !in_array($field, $required) && !array_key_exists('', $options)) {
                                    $options = ['' => 'Not Selected'] + $options;
                                }
                                if ($type === 'select' && $value !== null && !array_key_exists($value, $options)) {
                                    $options[$value] = $relationshipLabels[$field] ?? ('Current: ' . $value);
                                }
                                $display = $type === 'select'
                                    ? ($options[$value ?? ''] ?? '-')
                                    : ($value === null || $value === '' ? '-' : ($precision === 0 ? (string) $value : ($precision !== null ? number_format($value, $precision) : $value)));
                                $rcdClass = $field === 'earth_leakage_breaker_test' ? ($value === 'passed' ? 'rcd-passed' : ($value === 'failed' ? 'rcd-failed' : 'rcd-neutral')) : '';
                            @endphp
                            <div class="{{ $type === 'textarea' ? 'col-12' : 'col-xl-4 col-lg-6 col-md-6' }} mb-3">
                                <div class="info-box">
                                    <div class="info-icon bg-{{ $color }}"><i class="fa {{ $icon }}"></i></div>
                                    <div class="info-content">
                                        <span class="info-label">{{ $label }}</span>
                                        <div class="info-value editor-host">
                                            @if($canEdit)
                                                <button type="button" class="inline-value {{ $rcdClass }}"
                                                    data-scope="system" data-field="{{ $field }}" data-type="{{ $type }}"
                                                    data-value="{{ $value }}" data-options="{{ json_encode($options) }}"
                                                    data-suffix="{{ $suffix }}" data-precision="{{ $precision }}"
                                                    data-label="{{ $label }}" aria-label="Edit {{ $label }}">
                                                    <span class="inline-text">{{ $display }}{{ $suffix && $value !== null ? ' ' . $suffix : '' }}</span>
                                                    <i class="fa fa-pencil inline-pencil" aria-hidden="true"></i>
                                                </button>
                                            @else
                                                <span class="{{ $rcdClass }}">{{ $display }}{{ $suffix && $value !== null ? ' ' . $suffix : '' }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div class="cost-card">
                <div class="cost-icon"><i class="fa fa-money"></i></div>
                <div><small>TOTAL SYSTEM COST</small><strong><span id="energy-grand-total">{{ number_format($grandTotalCost, 2) }}</span> ₪</strong></div>
            </div>

            <div class="section-title d-flex justify-content-between align-items-center">

    <div class="d-flex align-items-center gap-2">
        <i class="fa fa-cogs text-primary"></i>
        <strong>System Components</strong>
    </div>

    @if($canEdit)
        <a href="{{ action([\App\Http\Controllers\EnergySystemController::class, 'edit'], $energySystem->id) }}"
            class="btn btn-sm btn-outline-primary">

            <i class="fa fa-cog me-1"></i>
            Manage Components
            <i class="fa fa-arrow-right ms-2"></i>

        </a>
    @endif

</div>
            @php $emptyGroups = []; @endphp
            @foreach($groups as $key => [$label, $rows])
                @if($rows->isEmpty())
                    @php $emptyGroups[] = $label; @endphp
                    @continue
                @endif
                @php
                    $meta = $componentMeta[$key];
                    $quantity = $meta['quantity'];
                    $hasCatalogue = $meta['catalogue'];
                @endphp
                <div class="component-card">
                    <div class="component-title">{{ $label }}</div>
                    <div class="table-responsive">
                        <table class="table component-table">
                            <thead><tr>
                                @if($hasCatalogue)<th>Model</th><th>Brand</th>@endif
                                <th>Units</th><th>Cost per Unit (₪)</th><th>Total Cost (₪)</th><th>Serial Numbers</th>
                            </tr></thead>
                            <tbody>
                            @foreach($rows as $row)
                                @php
                                    $units = $row->{$quantity} ?? 0;
                                    $cost = $row->cost ?? 0;
                                @endphp
                                <tr data-component="{{ $key }}" data-row-id="{{ $row->id }}" data-units="{{ $units }}" data-cost="{{ $cost }}">
                                    @if($hasCatalogue)
                                        @php
                                            $modelName = $row->{$meta['model']} ?? '-';
                                            $brandName = $row->{$meta['brand']} ?? '-';
                                            $selected = $meta['selected'][$row->id] ?? '';
                                            $catalogueOptions = $componentOptions[$key] ?? [];
                                            if ($selected !== '' && !array_key_exists($selected, $catalogueOptions)) {
                                                $catalogueOptions[$selected] = $modelName . ' — ' . $brandName;
                                            }
                                        @endphp
                                        @foreach(['model' => $modelName, 'brand' => $brandName] as $column => $display)
                                            <td class="catalogue-cell">
                                                <div class="editor-host">
                                                    @if($canEdit)
                                                        <button type="button" class="inline-value" data-scope="component"
                                                            data-field="catalogue" data-column="{{ $column }}" data-type="select"
                                                            data-value="{{ $selected }}" data-options="{{ json_encode($catalogueOptions) }}"
                                                            data-label="{{ $label }} {{ ucfirst($column) }}" aria-label="Edit {{ $label }} {{ $column }}">
                                                            <span class="inline-text">{{ $display }}</span><i class="fa fa-pencil inline-pencil" aria-hidden="true"></i>
                                                        </button>
                                                    @else
                                                        {{ $display }}
                                                    @endif
                                                </div>
                                            </td>
                                        @endforeach
                                    @endif
                                    @foreach(['units' => $units, 'cost' => $cost] as $field => $value)
                                        <td><div class="editor-host">
                                            @if($canEdit)
                                                <button type="button" class="inline-value" data-scope="component"
                                                    data-field="{{ $field }}" data-type="number" data-value="{{ $value }}"
                                                    data-precision="{{ $field === 'cost' ? 2 : '' }}" data-label="{{ $label }} {{ $field }}"
                                                    aria-label="Edit {{ $label }} {{ $field }}">
                                                    <span class="inline-text">{{ $field === 'cost' ? number_format($value, 2) : $value }}</span><i class="fa fa-pencil inline-pencil" aria-hidden="true"></i>
                                                </button>
                                            @else
                                                {{ $field === 'cost' ? number_format($value, 2) : $value }}
                                            @endif
                                        </div></td>
                                    @endforeach
                                    <td class="row-total">{{ number_format($units * $cost, 2) }}</td>
                                    <td class="component-serial-cell">
                                        <div class="component-serial-list">
                                            @forelse($componentSerialNumbers->get($serialComponentTypes[$key] . ':' . $row->id, collect()) as $serial)
                                                <span class="component-serial-badge">{{ $serial }}</span>
                                            @empty
                                                <span class="text-muted small">Not available</span>
                                            @endforelse
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot><tr>
                                @if($hasCatalogue)<td colspan="2">Total</td>@endif
                                <td class="group-units">{{ $rows->sum($quantity) }}</td>
                                <td>{{ $hasCatalogue ? '—' : 'Total' }}</td>
                                <td class="group-total">{{ number_format($rows->sum(fn($row) => ($row->{$quantity} ?? 0) * ($row->cost ?? 0)), 2) }}</td>
                                <td>—</td>
                            </tr></tfoot>
                        </table>
                    </div>
                </div>
            @endforeach
            @if(count($emptyGroups))
                <details class="empty-components">
                    <summary>{{ count($emptyGroups) }} component types not installed</summary>
                    <p class="mt-2">{{ implode(', ', $emptyGroups) }}</p>
                </details>
            @endif
        </div>
    </div>
</div>

@if($canEdit)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.querySelector('.energy-show');
    const systemUrl = @json(route('energy-system.inline-update', $energySystem->id));
    const componentUrl = @json(route('energy-system.inline-component-update', $energySystem->id));
    const csrf = @json(csrf_token());
    const money = value => Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let active = null;

    function notify(success, message) {
        if (window.Swal) {
            Swal.fire({ icon: success ? 'success' : 'error', title: message, toast: success,
                position: success ? 'top-end' : 'center', showConfirmButton: !success, timer: success ? 1600 : undefined });
        } else if (!success) window.alert(message);
    }

    function display(button, value, label) {
        button.dataset.value = value ?? '';
        const precision = button.dataset.precision;
        let text = label ?? value;
        if (text === null || text === undefined || text === '') text = '-';
        else if (precision !== undefined && precision !== '' && precision !== '0' && button.dataset.type === 'number')
            text = Number(value).toLocaleString('en-US', { minimumFractionDigits: Number(precision), maximumFractionDigits: Number(precision) });
        if (button.dataset.suffix && value !== null && value !== '') text += ' ' + button.dataset.suffix;
        button.querySelector('.inline-text').textContent = text;
        if (button.dataset.field === 'earth_leakage_breaker_test') {
            button.classList.remove('rcd-passed', 'rcd-failed', 'rcd-neutral');
            button.classList.add(value === 'passed' ? 'rcd-passed' : value === 'failed' ? 'rcd-failed' : 'rcd-neutral');
        }
    }

    function recalculate() {
        let grand = 0;
        root.querySelectorAll('.component-table').forEach(table => {
            let units = 0, total = 0;
            table.querySelectorAll('tbody tr').forEach(row => {
                const quantity = Number(row.dataset.units || 0);
                const cost = Number(row.dataset.cost || 0);
                units += quantity;
                total += quantity * cost;
                row.querySelector('.row-total').textContent = money(quantity * cost);
            });
            table.querySelector('.group-units').textContent = Number(units.toFixed(6));
            table.querySelector('.group-total').textContent = money(total);
            grand += total;
        });
        document.getElementById('energy-grand-total').textContent = money(grand);
    }

    root.addEventListener('click', function (event) {
        const button = event.target.closest('button.inline-value');
        if (!button || !root.contains(button)) return;
        if (active && active.saving) return;
        if (active) active.close();
        const type = button.dataset.type;
        const field = button.dataset.field;
        const row = button.closest('tr[data-component]');
        const isComponent = button.dataset.scope === 'component';
        const options = JSON.parse(button.dataset.options || '{}');
        const editor = document.createElement('div');
        editor.className = 'inline-editor';
        const input = document.createElement(type === 'select' ? 'select' : type === 'textarea' ? 'textarea' : 'input');
        input.className = 'inline-input';
        input.setAttribute('aria-label', button.dataset.label);
        if (type === 'select') {
            Object.entries(options).forEach(([key, label]) => input.add(new Option(label, key)));
        } else if (type !== 'textarea') {
            input.type = type;
            if (type === 'number') {
                input.step = button.dataset.precision === '0' ? '1' : 'any';
                input.min = button.dataset.precision === '0' ? '1900' : '0';
                if (button.dataset.precision === '0') input.max = '2100';
            }
        }
        input.value = button.dataset.value;
        function action(kind, title, icon) {
            const control = document.createElement('button');
            control.type = 'button';
            control.className = 'inline-action inline-' + kind;
            control.title = title;
            control.setAttribute('aria-label', title);
            control.innerHTML = '<i class="fa fa-' + icon + '" aria-hidden="true"></i>';
            return control;
        }
        const save = action('save', 'Save', 'check');
        const cancel = action('cancel', 'Cancel', 'times');
        editor.append(input, save, cancel);
        button.hidden = true;
        button.style.display = 'none';
        button.after(editor);
        const state = { saving: false, close() {
            editor.remove();
            button.hidden = false;
            button.style.display = '';
            active = null;
        }};
        active = state;
        input.focus();
        cancel.addEventListener('click', () => { if (!state.saving) { state.close(); button.focus(); } });
        save.addEventListener('click', async () => {
            if (state.saving || !input.reportValidity()) return;
            state.saving = true;
            input.disabled = save.disabled = cancel.disabled = true;
            const payload = { field, value: input.value === '' ? null : input.value };
            if (isComponent) Object.assign(payload, { component: row.dataset.component, row_id: row.dataset.rowId });
            try {
                const response = await fetch(isComponent ? componentUrl : systemUrl, {
                    method: 'PATCH', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify(payload)
                });
                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Unable to save.');
                }
                if (isComponent) {
                    row.dataset.units = data.units ?? 0;
                    row.dataset.cost = data.cost ?? 0;
                    if (field === 'catalogue') {
                        row.querySelectorAll('[data-field="catalogue"]').forEach(item => display(item, data.value, data[item.dataset.column] ?? '-'));
                    } else display(button, data.value);
                    recalculate();
                } else {
                    const label = type === 'select' ? (options[data.value ?? ''] ?? data.display ?? '-') : data.display;
                    display(button, data.value, label);
                    if (field === 'name') document.getElementById('energy-breadcrumb').textContent = data.value;
                }
                state.close();
                button.focus();
                notify(true, 'Updated successfully');
            } catch (error) {
                state.saving = false;
                input.disabled = save.disabled = cancel.disabled = false;
                notify(false, error.message || 'Unable to update.');
            }
        });
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !state.saving) { event.preventDefault(); cancel.click(); }
            if (event.key === 'Enter' && (type !== 'textarea' || event.ctrlKey)) { event.preventDefault(); save.click(); }
        });
    });
});
</script>
@endif
@endsection
