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
    $installedItems = 0;
    foreach ($groups as $key => [$label, $rows]) {
        $quantity = $componentMeta[$key]['quantity'];
        $grandTotalCost += $rows->sum(fn($row) => ($row->{$quantity} ?? 0) * ($row->cost ?? 0));
        $installedItems += $rows->count();
    }

    // Upgrades
    $energySystemUpgrades = $energySystemUpgrades ?? collect();
    $upgradeModelOptions  = $upgradeModelOptions ?? [];
    $upgradesTotal = $energySystemUpgrades->sum('total_cost');
    $upgradeTotalsById = $energySystemUpgrades->mapWithKeys(fn ($u) => [$u->id => (float) $u->total_cost])->all();
    $activeUpgradeId = (int) request('upgrade') ?: optional($energySystemUpgrades->first())->id;
    if (!$energySystemUpgrades->contains('id', $activeUpgradeId)) {
        $activeUpgradeId = optional($energySystemUpgrades->first())->id;
    }

    $location = optional($energySystem->Community)->english_name;
    if ($energySystem->compound_id && optional($energySystem->Compound)->english_name) {
        $location .= ' - ' . $energySystem->Compound->english_name;
    }
    $statusName = optional($energySystem->EnergySystemStatus)->name;
@endphp

<style>
    .energy-show { --accent: #5b87e5; --ink: #344054; --muted: #8792a5; --line: #e8edf3; }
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

    /* ---- header, stat cards, tabs ---- */
    .energy-show .es-head-icon { width: 42px; height: 42px; border-radius: 10px; display: inline-flex; align-items: center;
        justify-content: center; font-size: 1.35rem; flex-shrink: 0; }
    .energy-show .es-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
    .energy-show .es-value { font-weight: 600; color: var(--ink); margin: 0; overflow-wrap: anywhere; }
    .energy-show .es-stat { border: 0; box-shadow: 0 2px 8px rgba(40, 44, 80, .08); height: 100%; }
    .energy-show .es-stat .amount { font-size: 1.45rem; font-weight: 700; line-height: 1.25; color: var(--ink); }
    .energy-show .es-stat.total { border: 1.5px solid #71dd37; background: linear-gradient(180deg, #fff 0%, #f4fcef 100%); }
    .energy-show .es-stat.total .amount { color: #1e8e5a; }
    .energy-show .es-tabs .nav-link { font-weight: 600; padding: .9rem 1.25rem; }
    .energy-show .es-tabs .nav-link.active { border-bottom: 3px solid var(--accent); }
    .energy-show .es-pane { padding: 1.5rem; }

    /* ---- upgrades: master / detail ---- */
    .energy-show .es-up-heading { font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em;
        color: var(--muted); margin-bottom: .75rem; }
    .energy-show .es-up-item { text-align: left; background: #fff; color: #566a7f; border: 1px solid #e6e8f0;
        border-radius: .75rem; padding: .9rem 1rem; margin-bottom: .75rem; width: 100%; transition: border-color .15s, box-shadow .15s; }
    .energy-show .es-up-item:hover { border-color: var(--accent); }
    .energy-show .es-up-item.active { background: #f1f5fe; color: #566a7f; border-color: var(--accent);
        box-shadow: 0 2px 8px rgba(91, 135, 229, .18); }
    .energy-show .es-up-year { font-size: 1.1rem; font-weight: 700; color: #2b2c40; }
    .energy-show .es-up-date { font-size: .8rem; color: var(--muted); margin-top: .15rem; }
    .energy-show .es-up-desc { font-size: .85rem; margin-top: .4rem; display: -webkit-box; -webkit-line-clamp: 2;
        -webkit-box-orient: vertical; overflow: hidden; }
    .energy-show .es-detail { border: 1px solid #e6e8f0; border-radius: .75rem; overflow: hidden; }
    .energy-show .es-detail-head { padding: 1.25rem 1.5rem; background: #fafbfd; border-bottom: 1px solid #e6e8f0; }
    .energy-show .es-detail-total { font-size: 1.5rem; font-weight: 700; color: #1e8e5a; }
    .energy-show .es-detail-body { padding: 1.25rem 1.5rem; }
    .energy-show .es-chip { display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .75rem;
        border-radius: 2rem; background: #f1f5fe; color: #365eaa; font-size: .8rem; font-weight: 600; }
    .energy-show .upgrade-table { border: 1px solid #eceef1; border-radius: .5rem; overflow: hidden; }
    .energy-show .upgrade-table th { color: #64748b; font-size: 11px; text-transform: uppercase; white-space: nowrap; background: #fafbfd; }
    .energy-show .upgrade-table td { vertical-align: middle; }
    .energy-show .upgrade-table tfoot { background: #f4f7fb; font-weight: 600; }
    .energy-show .upgrade-table .editor-host { min-width: 95px; }
    .energy-show .upgrade-table .catalogue-cell { min-width: 150px; }
    .energy-show .upgrade-table .comp-icon { width: 28px; height: 28px; border-radius: 7px; display: inline-flex;
        align-items: center; justify-content: center; background: #fff4de; color: #ffab00; flex-shrink: 0; }
    .energy-show .es-empty { text-align: center; color: var(--muted); padding: 3rem 1rem; }
    @media(max-width: 575px) {
        .energy-show .info-box { padding: 12px; gap: 9px; }
        .energy-show .info-icon { width: 36px; height: 36px; flex-basis: 36px; }
    }
</style>

<div class="energy-show">
    {{-- Page header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center py-3 mb-2 gap-2">
        <h4 class="breadcrumb-wrapper mb-0">
            <span class="text-muted fw-light" id="energy-breadcrumb">{{ $energySystem->name }}</span> Details
        </h4>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('energy-system.export-components', $energySystem->id) }}" class="btn btn-outline-success">
                <i class="bx bx-download me-1"></i> Export (Excel)
            </a>
            @if($canEdit)
                <a href="{{ action([\App\Http\Controllers\EnergySystemController::class, 'edit'], $energySystem->id) }}"
                   class="btn btn-outline-primary">
                    <i class="bx bx-cog me-1"></i> Manage components
                </a>
                <a href="{{ route('energy-system-upgrade.create', $energySystem->id) }}" class="btn btn-warning">
                    <i class="bx bx-trending-up me-1"></i> Add upgrade
                </a>
            @endif
        </div>
    </div>

    @if(session()->has('message'))
        <div class="alert alert-success d-flex align-items-center gap-2">
            <i class="bx bx-check-circle fs-4"></i>
            {{ session()->get('message') }}
        </div>
    @endif

    {{-- System at a glance --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                    <span class="es-head-icon bg-label-primary"><i class="bx bx-bolt-circle"></i></span>
                    <div class="min-w-0">
                        <div class="es-label">System</div>
                        <p class="es-value">{{ $energySystem->name }}</p>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                    <span class="es-head-icon bg-label-info"><i class="bx bx-map"></i></span>
                    <div class="min-w-0">
                        <div class="es-label">Community</div>
                        <p class="es-value">{{ $location ?: '-' }}</p>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                    <span class="es-head-icon bg-label-warning"><i class="bx bx-category"></i></span>
                    <div class="min-w-0">
                        <div class="es-label">Type · Status</div>
                        <p class="es-value">
                            {{ optional($energySystem->EnergySystemType)->name ?? '-' }}
                            @if($statusName)
                                <span class="badge bg-label-secondary ms-1">{{ $statusName }}</span>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                    <span class="es-head-icon bg-label-success"><i class="bx bx-calendar"></i></span>
                    <div class="min-w-0">
                        <div class="es-label">Installed · Last upgrade</div>
                        <p class="es-value">
                            {{ $energySystem->installation_year ?: '-' }}
                            <span class="text-muted fw-normal">·</span>
                            {{ $energySystemUpgrades->max('year') ?: 'never' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Cost summary --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card es-stat">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="es-head-icon bg-label-primary"><i class="bx bx-wrench"></i></span>
                    <div>
                        <div class="es-label">Installation cost</div>
                        <div class="amount"><span id="energy-grand-total">{{ number_format($grandTotalCost, 2) }}</span> ₪</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card es-stat">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="es-head-icon bg-label-info"><i class="bx bx-history"></i></span>
                    <div>
                        <div class="es-label">Upgrades recorded</div>
                        <div class="amount" id="energy-upgrades-count">{{ $energySystemUpgrades->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card es-stat">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="es-head-icon bg-label-warning"><i class="bx bx-trending-up"></i></span>
                    <div>
                        <div class="es-label">Upgrades cost</div>
                        <div class="amount"><span id="energy-upgrades-total">{{ number_format($upgradesTotal, 2) }}</span> ₪</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card es-stat total">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="es-head-icon bg-label-success"><i class="bx bx-wallet"></i></span>
                    <div>
                        <div class="es-label">Lifetime total</div>
                        <div class="amount"><span id="energy-lifetime-total">{{ number_format($grandTotalCost + $upgradesTotal, 2) }}</span> ₪</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="card mb-4">
        <ul class="nav nav-tabs es-tabs px-3 pt-2" role="tablist">
            <li class="nav-item">
                <button type="button" class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-details" role="tab">
                    <i class="bx bx-info-circle me-1"></i> Details
                </button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-install" role="tab">
                    <i class="bx bx-wrench me-1"></i> Installation
                    <span class="badge rounded-pill bg-label-primary ms-1">{{ $installedItems }}</span>
                </button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-upgrades" role="tab">
                    <i class="bx bx-trending-up me-1"></i> Upgrades
                    <span class="badge rounded-pill bg-label-warning ms-1">{{ $energySystemUpgrades->count() }}</span>
                </button>
            </li>
        </ul>

        <div class="tab-content p-0 shadow-none">
        {{-- TAB 1: DETAILS (inline editable) --}}
        <div class="tab-pane fade show active" id="tab-details" role="tabpanel">
        <div class="es-pane">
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

        </div>
        </div>

        {{-- TAB 2: INSTALLATION COMPONENTS (inline editable) --}}
        <div class="tab-pane fade" id="tab-install" role="tabpanel">
        <div class="es-pane">
            <div class="section-title d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa fa-cogs text-primary"></i>
                    <strong>Installed components</strong>
                    @if($energySystem->installation_year)
                        <span class="badge bg-label-secondary">{{ $energySystem->installation_year }}</span>
                    @endif
                </div>
                @if($canEdit)
                    <a href="{{ action([\App\Http\Controllers\EnergySystemController::class, 'edit'], $energySystem->id) }}"
                        class="btn btn-sm btn-outline-primary">
                        <i class="fa fa-cog me-1"></i> Manage Components <i class="fa fa-arrow-right ms-2"></i>
                    </a>
                @endif
            </div>
            @if($installedItems === 0)
                <div class="es-empty">
                    <i class="bx bx-package fs-1 d-block mb-2"></i>
                    No installation components recorded for this system.
                </div>
            @endif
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

        {{-- TAB 3: UPGRADES --}}
        <div class="tab-pane fade" id="tab-upgrades" role="tabpanel">
        <div class="es-pane">
            @if($energySystemUpgrades->isEmpty())
                <div class="es-empty">
                    <i class="bx bx-trending-up fs-1 d-block mb-2"></i>
                    No upgrades recorded for this system yet.
                    @if($canEdit)
                        <div class="mt-3">
                            <a href="{{ route('energy-system-upgrade.create', $energySystem->id) }}" class="btn btn-warning">
                                <i class="bx bx-plus me-1"></i> Add the first upgrade
                            </a>
                        </div>
                    @endif
                </div>
            @else
                <div class="row g-4">
                    {{-- history --}}
                    <div class="col-lg-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="es-up-heading">Upgrade history</div>
                            @if($canEdit)
                                <a href="{{ route('energy-system-upgrade.create', $energySystem->id) }}"
                                   class="btn btn-sm btn-outline-warning mb-2">
                                    <i class="bx bx-plus"></i> Add
                                </a>
                            @endif
                        </div>
                        <div class="nav flex-column nav-pills" role="tablist">
                            @foreach($energySystemUpgrades as $upgrade)
                                <button type="button"
                                        class="nav-link es-up-item {{ $upgrade->id == $activeUpgradeId ? 'active' : '' }}"
                                        data-bs-toggle="pill" data-bs-target="#upgrade-{{ $upgrade->id }}" role="tab">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="es-up-year">{{ $upgrade->year ?: '-' }}</span>
                                        <span class="badge bg-label-success">
                                            <span class="js-upgrade-total" data-upgrade="{{ $upgrade->id }}">{{ number_format($upgrade->total_cost, 2) }}</span> ₪
                                        </span>
                                    </div>
                                    @if(!empty($upgrade->date))
                                        <div class="es-up-date">
                                            <i class="bx bx-calendar"></i>
                                            {{ \Carbon\Carbon::parse($upgrade->date)->format('d M Y') }}
                                            · {{ $upgrade->items_count }} {{ \Illuminate\Support\Str::plural('component', $upgrade->items_count) }}
                                        </div>
                                    @endif
                                    @if(!empty($upgrade->description))
                                        <div class="es-up-desc">{{ $upgrade->description }}</div>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- detail --}}
                    <div class="col-lg-8">
                        <div class="tab-content p-0 shadow-none">
                            @foreach($energySystemUpgrades as $upgrade)
                                <div class="tab-pane fade {{ $upgrade->id == $activeUpgradeId ? 'show active' : '' }}"
                                     id="upgrade-{{ $upgrade->id }}" role="tabpanel">
                                    <div class="es-detail">
                                        <div class="es-detail-head d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                            <div>
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <h4 class="mb-0">{{ $upgrade->year ?: '-' }}</h4>
                                                    @if(!empty($upgrade->date))
                                                        <span class="badge bg-label-secondary">
                                                            <i class="bx bx-calendar me-1"></i>{{ \Carbon\Carbon::parse($upgrade->date)->format('d M Y') }}
                                                        </span>
                                                    @endif
                                                </div>
                                                @if($canEdit)
                                                    <div class="d-flex gap-2 mt-2">
                                                        <a href="{{ route('energy-system-upgrade.edit', [$energySystem->id, $upgrade->id]) }}"
                                                           class="btn btn-sm btn-outline-primary">
                                                            <i class="bx bx-edit me-1"></i> Edit upgrade
                                                        </a>
                                                        <form method="POST" class="js-delete-upgrade"
                                                              action="{{ route('energy-system-upgrade.destroy', [$energySystem->id, $upgrade->id]) }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button class="btn btn-sm btn-outline-danger">
                                                                <i class="bx bx-trash me-1"></i> Delete
                                                            </button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="text-end">
                                                <div class="es-label">Upgrade cost</div>
                                                <div class="es-detail-total">
                                                    <span class="js-upgrade-total" data-upgrade="{{ $upgrade->id }}">{{ number_format($upgrade->total_cost, 2) }}</span> ₪
                                                </div>
                                            </div>
                                        </div>

                                        <div class="es-detail-body">
                                            @if(!empty($upgrade->description))
                                                <div class="es-label mb-1">Description</div>
                                                <p class="mb-3">{!! nl2br(e($upgrade->description)) !!}</p>
                                            @endif
                                            @if(!empty($upgrade->notes))
                                                <div class="d-flex gap-2 p-3 rounded bg-label-warning mb-3">
                                                    <i class="bx bx-note fs-5"></i>
                                                    <div>
                                                        <div class="fw-semibold small text-uppercase">Notes</div>
                                                        {!! nl2br(e($upgrade->notes)) !!}
                                                    </div>
                                                </div>
                                            @endif

                                            <div class="d-flex flex-wrap gap-2 mb-3">
                                                @foreach($upgrade->grouped_items as $type => $typeItems)
                                                    <span class="es-chip">
                                                        <i class="bx {{ $typeItems->first()->icon }}"></i>
                                                        {{ $typeItems->first()->label }} · {{ (float) $typeItems->sum('units') }}
                                                    </span>
                                                @endforeach
                                            </div>

                                            @if($upgrade->items->isEmpty())
                                                <div class="text-muted py-3">No components recorded for this upgrade.</div>
                                            @else
                                                <div class="table-responsive">
                                                    <table class="table upgrade-table mb-0" data-upgrade="{{ $upgrade->id }}">
                                                        <thead><tr>
                                                            <th>Component</th><th>Model</th><th>Brand</th>
                                                            <th>Units</th><th>Cost per Unit (₪)</th><th class="text-end">Total (₪)</th>
                                                            @if($canEdit)<th></th>@endif
                                                        </tr></thead>
                                                        <tbody>
                                                        @foreach($upgrade->items as $item)
                                                            @php
                                                                $itemOptions = $upgradeModelOptions[$item->type] ?? [];
                                                                if ($item->catalog_id && !array_key_exists($item->catalog_id, $itemOptions)) {
                                                                    $itemOptions[$item->catalog_id] = $item->model . ' — ' . $item->brand;
                                                                }
                                                            @endphp
                                                            <tr data-upgrade-item="{{ $item->id }}" data-upgrade="{{ $upgrade->id }}"
                                                                data-units="{{ $item->units }}" data-cost="{{ $item->cost }}"
                                                                data-url="{{ route('energy-system-upgrade-item.update', [$energySystem->id, $upgrade->id, $item->id]) }}">
                                                                <td>
                                                                    <div class="d-flex align-items-center gap-2">
                                                                        <span class="comp-icon"><i class="bx {{ $item->icon }}"></i></span>
                                                                        <span class="fw-semibold">{{ $item->label }}</span>
                                                                    </div>
                                                                </td>
                                                                @foreach(['model' => $item->model, 'brand' => $item->brand] as $column => $shown)
                                                                    <td class="catalogue-cell"><div class="editor-host">
                                                                        @if($canEdit && $item->has_catalog)
                                                                            <button type="button" class="inline-value" data-scope="upgrade"
                                                                                data-field="catalogue" data-column="{{ $column }}" data-type="select"
                                                                                data-value="{{ $item->catalog_id }}" data-options="{{ json_encode($itemOptions) }}"
                                                                                data-label="{{ $item->label }} {{ $column }}" aria-label="Edit {{ $item->label }} {{ $column }}">
                                                                                <span class="inline-text">{{ $shown }}</span><i class="fa fa-pencil inline-pencil" aria-hidden="true"></i>
                                                                            </button>
                                                                        @else
                                                                            <span class="{{ $item->has_catalog ? '' : 'text-muted' }}">{{ $shown }}</span>
                                                                        @endif
                                                                    </div></td>
                                                                @endforeach
                                                                @foreach(['units' => $item->units, 'cost' => $item->cost] as $field => $value)
                                                                    <td><div class="editor-host">
                                                                        @if($canEdit)
                                                                            <button type="button" class="inline-value" data-scope="upgrade"
                                                                                data-field="{{ $field }}" data-type="number" data-value="{{ $value }}"
                                                                                data-precision="{{ $field === 'cost' ? 2 : '' }}" data-label="{{ $item->label }} {{ $field }}"
                                                                                aria-label="Edit {{ $item->label }} {{ $field }}">
                                                                                <span class="inline-text">{{ $field === 'cost' ? number_format($value, 2) : (float) $value }}</span><i class="fa fa-pencil inline-pencil" aria-hidden="true"></i>
                                                                            </button>
                                                                        @else
                                                                            {{ $field === 'cost' ? number_format($value, 2) : (float) $value }}
                                                                        @endif
                                                                    </div></td>
                                                                @endforeach
                                                                <td class="text-end fw-semibold row-total">{{ number_format($item->line, 2) }}</td>
                                                                @if($canEdit)
                                                                    <td class="text-end">
                                                                        <button type="button" class="btn btn-sm btn-icon btn-outline-danger js-remove-upgrade-item"
                                                                            data-url="{{ route('energy-system-upgrade-item.destroy', [$energySystem->id, $upgrade->id, $item->id]) }}"
                                                                            title="Remove this component">
                                                                            <i class="bx bx-x"></i>
                                                                        </button>
                                                                    </td>
                                                                @endif
                                                            </tr>
                                                        @endforeach
                                                        </tbody>
                                                        <tfoot><tr>
                                                            <td colspan="5">Total</td>
                                                            <td class="text-end"><span class="js-upgrade-total" data-upgrade="{{ $upgrade->id }}">{{ number_format($upgrade->total_cost, 2) }}</span></td>
                                                            @if($canEdit)<td></td>@endif
                                                        </tr></tfoot>
                                                    </table>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
        </div>
        </div>{{-- /tab-content --}}
    </div>{{-- /card --}}
</div>

<script>
// Tabs: open the one named in the URL hash (#tab-upgrades) and keep the hash in sync.
document.addEventListener('DOMContentLoaded', function () {
    if (!window.bootstrap) return;

    if (location.hash) {
        var btn = document.querySelector('.es-tabs [data-bs-target="' + location.hash + '"]');
        if (btn) new bootstrap.Tab(btn).show();
    }

    document.querySelectorAll('.es-tabs [data-bs-toggle="tab"]').forEach(function (b) {
        b.addEventListener('shown.bs.tab', function (e) {
            history.replaceState(null, '', location.pathname + location.search + e.target.dataset.bsTarget);
        });
    });
});
</script>

@if($canEdit)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.querySelector('.energy-show');
    const systemUrl = @json(route('energy-system.inline-update', $energySystem->id));
    const componentUrl = @json(route('energy-system.inline-component-update', $energySystem->id));
    const csrf = @json(csrf_token());
    const money = value => Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let active = null;

    // Upgrade totals (id => total), kept in step with in-place edits on the Upgrades tab
    const upgradeTotals = @json((object) $upgradeTotalsById);

    function refreshTotals() {
        const installation = Number(String(document.getElementById('energy-grand-total').textContent).replace(/,/g, '')) || 0;
        const upgrades = Object.values(upgradeTotals).reduce((sum, v) => sum + Number(v || 0), 0);
        document.getElementById('energy-upgrades-total').textContent = money(upgrades);
        document.getElementById('energy-lifetime-total').textContent = money(installation + upgrades);
    }

    function setUpgradeTotal(upgradeId, total) {
        upgradeTotals[upgradeId] = Number(total || 0);
        root.querySelectorAll('.js-upgrade-total[data-upgrade="' + upgradeId + '"]').forEach(el => el.textContent = money(total));
        refreshTotals();
    }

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
        refreshTotals();
    }

    root.addEventListener('click', function (event) {
        const button = event.target.closest('button.inline-value');
        if (!button || !root.contains(button)) return;
        if (active && active.saving) return;
        if (active) active.close();
        const type = button.dataset.type;
        const field = button.dataset.field;
        const isUpgrade = button.dataset.scope === 'upgrade';
        const row = button.closest(isUpgrade ? 'tr[data-upgrade-item]' : 'tr[data-component]');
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
                const response = await fetch(isUpgrade ? row.dataset.url : isComponent ? componentUrl : systemUrl, {
                    method: 'PATCH', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify(payload)
                });
                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Unable to save.');
                }
                if (isUpgrade) {
                    row.dataset.units = data.units ?? 0;
                    row.dataset.cost = data.cost ?? 0;
                    if (field === 'catalogue') {
                        row.querySelectorAll('[data-field="catalogue"]').forEach(item => display(item, data.value, data[item.dataset.column] ?? '-'));
                    } else display(button, data.value);
                    row.querySelector('.row-total').textContent = money(data.line);
                    setUpgradeTotal(row.dataset.upgrade, data.upgrade_total);
                } else if (isComponent) {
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

    function confirmAction(title, text) {
        if (window.Swal) {
            return Swal.fire({ icon: 'warning', title, text, showCancelButton: true,
                confirmButtonText: 'Yes, remove', confirmButtonColor: '#ff3e1d' }).then(r => r.isConfirmed);
        }
        return Promise.resolve(window.confirm(title));
    }

    // Remove one component from an upgrade
    root.addEventListener('click', async function (event) {
        const button = event.target.closest('.js-remove-upgrade-item');
        if (!button) return;
        const row = button.closest('tr[data-upgrade-item]');
        if (!(await confirmAction('Remove this component from the upgrade?'))) return;

        button.disabled = true;
        try {
            const response = await fetch(button.dataset.url, {
                method: 'DELETE', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
            });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Unable to remove.');
            row.remove();
            setUpgradeTotal(row.dataset.upgrade, data.upgrade_total);
            notify(true, 'Component removed');
        } catch (error) {
            button.disabled = false;
            notify(false, error.message || 'Unable to remove.');
        }
    });

    // Delete a whole upgrade (normal form post, after a confirmation)
    root.querySelectorAll('form.js-delete-upgrade').forEach(form => {
        form.addEventListener('submit', async function (event) {
            if (form.dataset.confirmed) return;
            event.preventDefault();
            if (await confirmAction('Delete this upgrade?', 'All its components will be removed too.')) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
    });
});
</script>
@endif
@endsection
