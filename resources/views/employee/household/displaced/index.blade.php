@extends('layouts/layoutMaster')

@section('title', 'displaced households')

@include('layouts.all')

@section('content')

<style>
    label, input { display: block; }
    label, table { margin-top: 20px; }

    /* --- Displaced dashboard (dh-) ------------------------------------ */
    .dh-filters label { margin-top: 0; font-size: .8rem; color: var(--bs-secondary-color, #8592a3); }
    .dh-loading { opacity: .55; pointer-events: none; transition: opacity .15s; }

    .dh-kpi { border-left: 4px solid var(--dh-tone, #8592a3); }
    .dh-kpi .dh-value { font-size: 1.9rem; font-weight: 600; line-height: 1.15; margin-top: .25rem; }
    .dh-tone-primary { --dh-tone: #696cff; }
    .dh-tone-warning { --dh-tone: #ffab00; }
    .dh-tone-success { --dh-tone: #71dd37; }
    .dh-tone-info    { --dh-tone: #03c3ec; }
    .dh-tone-danger  { --dh-tone: #ff3e1d; }
    .dh-tone-secondary { --dh-tone: #8592a3; }

    .dh-stack { display: flex; height: 18px; border-radius: 9px; overflow: hidden; background: rgba(133,146,163,.18); }
    .dh-seg { height: 100%; min-width: 2px; }
    .dh-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: .5rem; }
    .dh-row { display: flex; align-items: center; justify-content: space-between; padding: .35rem 0;
              border-bottom: 1px solid rgba(133,146,163,.18); }
    .dh-row:last-child { border-bottom: 0; }

    .dh-hbar { margin-bottom: .7rem; }
    .dh-hbar .dh-track { height: 8px; border-radius: 4px; background: rgba(133,146,163,.18); overflow: hidden; }
    .dh-hbar .dh-fill { height: 100%; border-radius: 4px; background: #696cff; }

    .dh-issue { display: flex; align-items: center; gap: .75rem; padding: .6rem .5rem; border-radius: .375rem; cursor: pointer; }
    .dh-issue:hover { background: rgba(105,108,255,.08); }
    .dh-issue.is-zero { opacity: .45; cursor: default; }
    .dh-issue.is-zero:hover { background: transparent; }

    .dh-trend { display: flex; align-items: flex-end; gap: .5rem; height: 190px; }
    .dh-col { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; min-width: 0; }
    .dh-colbar { width: 100%; max-width: 34px; background: #696cff; border-radius: 4px 4px 0 0; min-height: 2px; }

    /* Displacement by year / quarter, reconnection status by area */
    .dh-period { padding: .7rem 0; border-bottom: 1px solid rgba(133,146,163,.25); }
    .dh-period:first-child { padding-top: 0; }
    .dh-period-bar { height: 8px; border-radius: 4px; background: #696cff; margin: .4rem 0; }
    .dh-name { display: inline-block; padding: .1rem .55rem; margin: .15rem .25rem 0 0; border: 0; border-radius: .375rem;
               background: rgba(133,146,163,.16); color: inherit; font-size: .8rem; }
    button.dh-name { background: transparent; color: var(--bs-primary); font-weight: 600; }
    .dh-areas { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: .75rem; }
    .dh-area { padding: .75rem .9rem; border-radius: .5rem; background: rgba(133,146,163,.1); }
    .dh-area-pct { font-size: 1.4rem; font-weight: 600; line-height: 1.2; min-width: 4.2rem; }
    .dh-area-track { flex: 1; height: 8px; border-radius: 4px; background: rgba(133,146,163,.28); overflow: hidden; }
    .dh-area-track > div { height: 100%; border-radius: 4px; }

    #dhRegionTable td.details-control { width: 44px; cursor: pointer; }
    #dhRegionTable .dh-mini { height: 6px; border-radius: 3px; background: rgba(133,146,163,.18); overflow: hidden; min-width: 70px; }
    #dhRegionTable .dh-mini > div { height: 100%; background: #71dd37; }

    @media (prefers-reduced-motion: reduce) { .dh-loading { transition: none; } }
</style>

{{-- Page header --------------------------------------------------------}}
<div class="d-flex flex-wrap justify-content-between align-items-center py-3 mb-2">
    <div>
        <h4 class="mb-1">Displaced <span class="text-muted fw-light">Families</span></h4>
        <small class="text-muted">Updated <span id="dhUpdated"></span></small>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" id="dhRefresh">
            <i class="bx bx-refresh me-1"></i> Refresh
        </button>
        <button class="btn btn-primary" type="button" data-bs-toggle="collapse"
            data-bs-target="#collapseDisplacedHouseholdExport" aria-expanded="false"
            aria-controls="collapseDisplacedHouseholdExport">
            <i class="bx bx-export me-1"></i> Export report
        </button>
    </div>
</div>

@if(session()->has('message'))
    <div class="alert alert-success">{{ session()->get('message') }}</div>
@endif

{{-- Export ---------------------------------------------------------------}}
<div class="collapse mb-4" id="collapseDisplacedHouseholdExport">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-start">
            <div>
                <h5 class="mb-1">Export displaced families report</h5>
                <small class="text-muted">
                    One Excel file with four sheets: Overview (the numbers), Action Items (what to fix or chase),
                    Communities summary, and All households.
                </small>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="clearDisplacedHouseholdFiltersButton">
                <i class="fa-solid fa-eraser me-1"></i> Clear filters
            </button>
        </div>

        <form method="POST" enctype="multipart/form-data" id="dhExportForm"
            action="{{ route('displaced-household.export') }}">
            @csrf
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label mt-0">Area</label>
                        <select name="area" class="selectpicker form-control" data-live-search="true">
                            <option value="" selected>All areas</option>
                            <option value="A">Area A</option>
                            <option value="B">Area B</option>
                            <option value="C">Area C</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mt-0">Sub region</label>
                        <select class="selectpicker form-control" data-live-search="true" name="sub_region">
                            <option value="" selected>All sub regions</option>
                            @foreach($subRegions as $subRegion)
                                <option value="{{ $subRegion->id }}">{{ $subRegion->english_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mt-0">Old community</label>
                        <select name="community" class="selectpicker form-control" data-live-search="true">
                            <option value="" selected>All communities</option>
                            @foreach($communities as $community)
                                <option value="{{ $community->id }}">{{ $community->english_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mt-0">Displaced from</label>
                        <input type="date" name="date" id="displacedDate" class="form-control">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label mt-0">"Unknown" is overdue after (days)</label>
                        <input type="number" name="unknown_days" min="1" value="30" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mt-0">"Pending" is overdue after (days)</label>
                        <input type="number" name="pending_days" min="1" value="30" class="form-control">
                    </div>
                    <div class="col-md-6 d-flex align-items-end justify-content-end">
                        <button class="btn btn-info" type="submit">
                            <i class="fa-solid fa-file-excel me-1"></i> Download Excel
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Filters ----------------------------------------------------------------}}
<div class="card mb-3 dh-filters">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label>Old community</label>
                <select class="selectpicker form-control" data-live-search="true" id="filterByOldCommunity">
                    <option disabled selected>All</option>
                    @foreach($communities as $community)
                        <option value="{{ $community->id }}">{{ $community->english_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label>New region</label>
                <select name="region_id" class="selectpicker form-control" data-live-search="true" id="filterBySubRegion">
                    <option disabled selected>All</option>
                    @foreach($subRegions as $subRegion)
                        <option value="{{ $subRegion->id }}">{{ $subRegion->english_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label>New community</label>
                <select class="selectpicker form-control" data-live-search="true" id="filterByNewCommunity">
                    <option disabled selected>All</option>
                    @foreach($communities as $community)
                        <option value="{{ $community->id }}">{{ $community->english_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-outline-dark w-100" id="clearFiltersButton" type="button">
                    <i class="fa-solid fa-eraser me-1"></i> Clear filters
                </button>
            </div>
        </div>
    </div>
</div>

{{-- KPI cards (rendered by JS) --------------------------------------------}}
<div class="row g-3 mb-4" id="dhKpis"></div>

{{-- Tabs -------------------------------------------------------------------}}
<div class="card">
    <div class="card-body" id="dhBody">
        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#dh-overview" role="tab">
                    <i class="bx bx-pie-chart-alt-2 me-2"></i>Overview
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#dh-worklist" role="tab">
                    <i class="bx bx-list-check me-2"></i>Work list
                    <span id="dhIssueBadge" class="badge bg-label-danger ms-2"></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#dh-regions" role="tab">
                    <i class="bx bx-map-alt me-2"></i>By region
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#dh-incidents" role="tab">
                    <i class="bx bx-pulse me-2"></i>Incidents by community
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#dh-families" role="tab">
                    <i class="bx bx-group me-2"></i>Displaced families
                    <span id="displacedCount" class="badge ms-2" style="background-color: #d6f7fa; color: #00cfdd;"></span>
                </a>
            </li>
        </ul>

        <div class="tab-content mt-4 p-0 shadow-none">

            {{-- Overview --}}
            <div class="tab-pane fade show active" id="dh-overview" role="tabpanel">
                {{-- Filled by incidents.blade.php once the incident data has loaded --}}
                <div id="dhIncidentLine" class="d-none mb-4">
                    <i class="bx bx-pulse text-primary me-1"></i>
                    <span class="me-2"></span>
                    <button type="button" class="btn btn-link btn-sm p-0 fw-semibold">See each community <i class="bx bx-right-arrow-alt"></i></button>
                </div>
                <div class="row g-4">
                    <div class="col-lg-5">
                        <h6 class="mb-3">Where families stand</h6>
                        <div id="dhStatusBar" class="dh-stack mb-3"></div>
                        <div id="dhStatusList"></div>
                    </div>
                    <div class="col-lg-4">
                        <h6 class="mb-3">Time from displacement to reinstallation</h6>
                        <div id="dhBuckets"></div>
                    </div>
                    <div class="col-lg-3">
                        <h6 class="mb-3">System retrieved</h6>
                        <div id="dhRetrieved"></div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Displacement by <span id="dhPeriodName">year</span></h6>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Period" id="dhPeriodSwitch">
                                <button type="button" class="btn btn-outline-primary active" data-value="year">Year</button>
                                <button type="button" class="btn btn-outline-primary" data-value="quarter">Quarter</button>
                            </div>
                        </div>
                        <div id="dhPeriods"></div>
                    </div>
                    <div class="col-lg-6">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Reconnection status by area <small class="text-muted fw-normal">(old community)</small></h6>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Area" id="dhAreaSwitch">
                                <button type="button" class="btn btn-outline-primary active" data-value="regions">Region</button>
                                <button type="button" class="btn btn-outline-primary" data-value="sub_regions">Sub region</button>
                            </div>
                        </div>
                        <div id="dhAreas"></div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="d-flex justify-content-between align-items-baseline mb-2">
                            <h6 class="mb-0">Needs attention</h6>
                            <small class="text-muted" id="dhThresholds"></small>
                        </div>
                        <div id="dhIssueSummary" class="mb-1 small"></div>
                        <div id="dhIssues"></div>
                    </div>
                    <div class="col-lg-5">
                        <h6 class="mb-3">Displacements by month</h6>
                        <div id="dhTrend" class="dh-trend"></div>
                    </div>
                </div>

                <hr class="my-4">

                <h6 class="mb-1">Longest-open cases</h6>
                <small class="text-muted">Unknown or pending, oldest first</small>
                <div class="table-responsive">
                    <table class="table table-sm" id="dhOldest">
                        <thead>
                            <tr><th>Household</th><th>Status</th><th>Old community</th><th>New community</th><th class="text-end">Days open</th></tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            {{-- Work list --}}
            <div class="tab-pane fade" id="dh-worklist" role="tabpanel">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="mt-0">Priority</label>
                        <select class="form-select" id="dhSeverityFilter">
                            <option value="">All priorities</option>
                            <option>High</option><option>Medium</option><option>Low</option><option>Info</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="mt-0">Issue</label>
                        <select class="form-select" id="dhIssueFilter"><option value="">All issues</option></select>
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="dhWorkTable" class="table table-striped w-100">
                        <thead>
                            <tr>
                                <th>Priority</th><th>Issue</th><th>Household</th><th>Phone</th>
                                <th>Status</th><th>Old to new community</th><th class="text-end">Days</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            {{-- Regions --}}
            <div class="tab-pane fade" id="dh-regions" role="tabpanel">
                <small class="text-muted">Select + to see the communities in a region.</small>
                <div class="table-responsive">
                    <table id="dhRegionTable" class="table table-bordered w-100">
                        <thead>
                            <tr>
                                <th></th><th>Region</th><th>Energy holders</th><th>Displaced</th>
                                <th>Reconnected</th><th>Connected to grid</th><th>Pending (old)</th>
                                <th>Pending (new)</th><th>Unknown</th><th>Overdue</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            {{-- Incidents before / after displacement, community by community --}}
            <div class="tab-pane fade" id="dh-incidents" role="tabpanel">
                @include('employee.household.displaced.incidents')
            </div>

            {{-- Families --}}
            <div class="tab-pane fade" id="dh-families" role="tabpanel">
                @if(!in_array(Auth::guard('user')->user()->user_type_id, [7, 11]))
                    <div>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal"
                            data-bs-target="#createDisplacedHousehold">
                            Create new displaced families
                        </button>
                    </div>
                    @include('employee.household.displaced.create')
                @endif
                <div id="dhIncompleteBanner" class="alert alert-warning d-none mt-3 mb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <span id="dhIncompleteText"></span>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="dhClearIncomplete">Show all families</button>
                    </div>
                </div>
                <table id="displacedHouseholdsTable" class="table table-striped data-table-displaced-household my-2 w-100">
                    <thead>
                        <tr>
                            <th class="text-center">Household name</th>
                            <th class="text-center">Old community</th>
                            <th class="text-center">New region</th>
                            <th class="text-center">New community</th>
                            <th class="text-center">Missing information</th>
                            <th class="text-center">Options</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
$(function () {

    const DH = {
        data: @json($dashboard),
        url: "{{ route('displaced-summary.index') }}",
        period: 'year', area: 'regions', allAreas: false, allPeriods: false, openPeriods: {},
        statusColors: {1: '#03c3ec', 2: '#ffab00', 3: '#fd7e14', 4: '#71dd37', 5: '#ff3e1d'},
        sevTone: {High: 'danger', Medium: 'warning', Low: 'info', Info: 'secondary'},
    };
    const tables = {};

    // ---- helpers ------------------------------------------------------
    const esc = s => $('<div>').text(s == null ? '' : s).html();
    const num = v => Number(v || 0).toLocaleString();
    const color = id => DH.statusColors[id] || '#a1acb8';
    const statusBadge = (id, name) =>
        `<span class="badge" style="background:${color(id)}26;color:${color(id)}">${esc(name || 'No status')}</span>`;
    const days = v => (v == null ? '-' : num(v));

    function filters() {
        return {
            filter: $('#filterByOldCommunity').val(),
            second_filter: $('#filterByNewCommunity').val(),
            third_filter: $('#filterBySubRegion').val(),
        };
    }

    function updateCountValue() {
        $.get("{{ route('displaced-summary.counts') }}", r => $('#displacedCount').text(r.displacedCount));
    }

    // ---- KPI cards ----------------------------------------------------
    function renderKpis(d) {
        const k = d.kpis;
        const card = (icon, tone, label, value, sub, extra = '', attrs = '') => `
            <div class="col-6 col-md-4 col-xl-3">
                <div class="card dh-kpi dh-tone-${tone} h-100" ${attrs}>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <small class="text-muted fw-semibold">${label}</small>
                            <span class="badge bg-label-${tone} p-1"><i class="bx ${icon} fs-5"></i></span>
                        </div>
                        <div class="dh-value">${value}</div>
                        <small class="text-muted">${sub}</small>${extra}
                    </div>
                </div>
            </div>`;

        const bar = `<div class="progress mt-2" style="height:6px"><div class="progress-bar bg-success" style="width:${k.reconnect_rate}%"></div></div>`;
        const overdue = k.stale > 0
            ? `<span class="text-danger fw-semibold">${num(k.stale)} overdue</span>`
            : 'none overdue';

        $('#dhKpis').html(
            card('bx-home-alt', 'primary', 'Displaced', num(k.total), `${num(k.households)} distinct households`) +
            card('bx-time-five', 'warning', 'Open cases', num(k.open), `Unknown or pending, ${overdue}`) +
            card('bx-error-circle', 'danger', 'Households with issues', num(d.issue_summary.households),
                `${d.issue_summary.households_pct}% of households<br>` +
                `<strong>${num(d.issue_summary.households_action)}</strong> need action (not counting Info). ` +
                `${num(d.issue_summary.records)} records`,
                d.issue_summary.households > 0 ? '<div class="mt-2 small text-primary fw-semibold">Show the issues <i class="bx bx-right-arrow-alt"></i></div>' : '',
                d.issue_summary.households > 0 ? 'data-goto="issues" role="button" style="cursor:pointer" title="Open the Work list"' : '') +
            card('bx-check-circle', 'success', 'Reconnected', num(k.reconnected), `${k.reconnect_rate}% of displaced`, bar) +
            card('bx-buildings', 'info', 'Moved to grid', num(k.grid), 'Connected to the grid in town') +
            card('bx-revision', 'danger', 'Displaced again', num(k.repeat), `${k.repeat_pct}% of households`) +
            card('bx-edit-alt', 'warning', 'Incomplete records', num(k.incomplete),
                `${k.incomplete_pct}% of displaced` +
                (k.minimal > 0
                    ? `<br><a href="#" class="dh-goto-minimal"><strong>${num(k.minimal)}</strong> have only old community + date</a>`
                    : ''),
                k.incomplete > 0 ? '<div class="mt-2 small text-primary fw-semibold">Show the households <i class="bx bx-right-arrow-alt"></i></div>' : '',
                k.incomplete > 0 ? 'data-goto="incomplete" role="button" style="cursor:pointer" title="Show these households in the list"' : '') +
            card('bx-timer', 'secondary', 'Avg. time to reinstall',
                k.avg_days == null ? '-' : `${k.avg_days} d`,
                k.median_days == null ? 'No reinstallations yet' : `median ${k.median_days} days`)
        );
    }

    // ---- Overview panels ----------------------------------------------
    function renderStatus(d) {
        const rows = d.statuses;
        $('#dhStatusBar').html(rows.filter(s => s.count > 0).map(s =>
            `<div class="dh-seg" style="width:${s.pct}%;background:${color(s.id)}" title="${esc(s.name)}: ${num(s.count)} (${s.pct}%)"></div>`
        ).join(''));
        $('#dhStatusList').html(rows.map(s => `
            <div class="dh-row">
                <span><span class="dh-dot" style="background:${color(s.id)}"></span>${esc(s.name)}</span>
                <span><strong>${num(s.count)}</strong> <small class="text-muted ms-1">${s.pct}%</small></span>
            </div>`).join(''));
    }

    function hbars(items, tone) {
        return items.map(b => `
            <div class="dh-hbar">
                <div class="d-flex justify-content-between mb-1">
                    <small>${esc(b.label)}</small>
                    <small><strong>${num(b.count)}</strong> <span class="text-muted">${b.pct}%</span></small>
                </div>
                <div class="dh-track"><div class="dh-fill" style="width:${b.pct}%;${tone(b)}"></div></div>
            </div>`).join('');
    }

    function renderBuckets(d) {
        $('#dhBuckets').html(hbars(d.buckets, b => b.label === 'Not reinstalled' ? 'background:#ffab00' : ''));
    }

    function renderRetrieved(d) {
        const tones = {Yes: '#71dd37', No: '#ff3e1d', Destroyed: '#233446', 'Not set': '#a1acb8'};
        $('#dhRetrieved').html(hbars(d.retrieved, b => `background:${tones[b.label] || '#696cff'}`));
    }

    function renderIssues(d) {
        $('#dhThresholds').text(`Unknown after ${d.thresholds.unknown_days} d, pending after ${d.thresholds.pending_days} d`);
        const sum = d.issue_summary;
        $('#dhIssueBadge').text(sum.urgent || '');
        $('#dhIssueSummary').html(
            `<strong>${num(sum.records)}</strong> of ${num(d.kpis.total)} records have at least one issue (${sum.records_pct}%). ` +
            `<strong>${num(sum.action)}</strong> need action <span class="text-muted">(not counting Info)</span>. ` +
            `<span class="text-muted">A record with several problems is counted once.</span>`);

        const groups = {};
        d.issue_counts.forEach(i => (groups[i.sheet] = groups[i.sheet] || []).push(i));

        const html = Object.keys(groups).map(n => {
            const total = sum.by_group[n] || 0;
            return `
                <div class="d-flex justify-content-between align-items-center mt-3 mb-1">
                    <span class="fw-semibold text-uppercase small text-muted">${esc(d.sheets[n].heading)}</span>
                    <span class="badge bg-label-${total ? 'danger' : 'secondary'}">${num(total)}</span>
                </div>` + groups[n].map(i => `
                <div class="dh-issue ${i.count ? '' : 'is-zero'}" data-key="${esc(i.key)}">
                    <span class="badge bg-label-${DH.sevTone[i.severity]}" style="min-width:64px">${i.severity}</span>
                    <div class="flex-grow-1">
                        <div>${esc(i.label)}</div>
                        <small class="text-muted">${esc(i.action)}</small>
                    </div>
                    <span class="fw-semibold">${num(i.count)}</span>
                </div>`).join('');
        }).join('');
        $('#dhIssues').html(html);

        // Issue dropdown on the Work list tab, grouped like the Excel sheets
        const current = $('#dhIssueFilter').val();
        const incompleteTotal = d.issue_counts.filter(i => i.key === 'minimal_record' || i.key === 'incomplete_record')
            .reduce((a, i) => a + i.count, 0);
        $('#dhIssueFilter').html('<option value="">All issues</option>' +
            (incompleteTotal ? `<option value="incomplete">Incomplete records - all (${incompleteTotal})</option>` : '') +
            Object.keys(groups).map(n => {
                const opts = groups[n].filter(i => i.count)
                    .map(i => `<option value="${esc(i.key)}">${esc(i.label)} (${i.count})</option>`).join('');
                return opts ? `<optgroup label="${esc(d.sheets[n].heading)}">${opts}</optgroup>` : '';
            }).join(''))
            .val(current);
    }

    function renderTrend(d) {
        if (!d.months.length) { $('#dhTrend').html('<small class="text-muted">No displacement dates in this selection.</small>'); return; }
        const max = Math.max(...d.months.map(m => m.count), 1);
        $('#dhTrend').html(d.months.map(m => `
            <div class="dh-col" title="${esc(m.label)}: ${m.count}">
                <small class="mb-1">${num(m.count)}</small>
                <div class="dh-colbar" style="height:${Math.round(m.count / max * 130)}px"></div>
                <small class="text-muted mt-1 text-nowrap" style="font-size:.7rem">${esc(m.label)}</small>
            </div>`).join(''));
    }

    // One block per year / quarter, newest first, with the names of the communities that were emptied.
    function renderPeriods(d) {
        const TOP = 5, NAMES = 6;
        const {periods, outside} = d.periods[DH.period];
        const list = periods.slice().reverse();
        const shown = DH.allPeriods ? list : list.slice(0, TOP);
        const max = Math.max(...periods.map(p => p.households), 1);
        const count = (n, one, many) => `<strong>${num(n)}</strong> ${n === 1 ? one : many}`;

        const notes = [`${num(d.periods.full_communities)} of ${num(d.periods.communities)} communities are fully displaced (no household left), listed when the last household left.`];
        if (d.periods.no_date) notes.push(`${num(d.periods.no_date)} records without a displacement date are not counted.`);
        if (outside) notes.push(`${num(outside)} records are older than this list or dated in the future.`);

        $('#dhPeriodName').text(DH.period);
        $('#dhPeriods').html('<div>' + shown.map(p => {
            const names = DH.openPeriods[p.label] ? p.names : p.names.slice(0, NAMES);
            return `
            <div class="dh-period">
                <div class="d-flex flex-wrap align-items-baseline gap-2">
                    <span class="fs-5 fw-semibold">${esc(p.label)}</span>
                    ${p.households || p.communities
                        ? `<span>${count(p.households, 'household', 'households')}${p.communities ? `, ${count(p.communities, 'full community', 'full communities')}` : ''}</span>`
                        : '<span class="text-muted">No displacement recorded</span>'}
                </div>
                ${p.households ? `<div class="dh-period-bar" style="width:${Math.max(1, p.households / max * 100)}%"></div>` : ''}
                ${names.map(n => `<span class="dh-name">${esc(n)}</span>`).join('')}${p.names.length > NAMES
                    ? `<button type="button" class="dh-name" data-period="${esc(p.label)}">${DH.openPeriods[p.label] ? 'Show fewer' : `+${p.names.length - NAMES} more`}</button>` : ''}
            </div>`;
        }).join('') + '</div>' +
            (list.length > TOP ? `<button type="button" class="btn btn-link btn-sm px-0 mt-1" id="dhPeriodsMore">${DH.allPeriods ? 'Show fewer' : `Show all ${list.length} ${DH.period}s`}</button>` : '') +
            `<small class="text-muted d-block mt-2">${notes.join(' ')}</small>`);
    }

    // One card per region / sub region of the old community, largest first.
    function renderAreas(d) {
        const TOP = 6;
        const rows = d[DH.area];
        const shown = DH.allAreas ? rows : rows.slice(0, TOP);

        $('#dhAreas').html(!rows.length ? '<small class="text-muted">No records in this selection.</small>' :
            '<div class="dh-areas">' + shown.map(r => {
                const pending = r.pending_old + r.pending_new;
                const none = r.total - r.reconnected - r.grid - pending - r.unknown;
                const rest = [[pending, 'pending'], [r.grid, 'on grid'], [r.unknown, 'unknown'], [none, 'without status']]
                    .filter(([n]) => n > 0).map(([n, label]) => `${num(n)} ${label}`).join(', ');
                return `
                <div class="dh-area" title="Pending (old system): ${num(r.pending_old)}, pending (new system): ${num(r.pending_new)}">
                    <div class="fw-semibold">${esc(r.name === '-' ? 'Not set' : r.name)}</div>
                    <div class="d-flex align-items-center gap-2 my-1">
                        <span class="dh-area-pct">${r.reconnected_pct}%</span>
                        <div class="dh-area-track"><div style="width:${r.reconnected_pct}%;background:${color(4)}"></div></div>
                    </div>
                    <small class="d-block">${num(r.reconnected)} of ${num(r.total)} reconnected</small>
                    <small class="d-block text-muted">${rest}</small>
                </div>`;
            }).join('') + '</div>' +
            (rows.length > TOP ? `<button type="button" class="btn btn-link btn-sm px-0 mt-2" id="dhAreasMore">${DH.allAreas ? 'Show fewer' : `Show all ${num(rows.length)}`}</button>` : ''));
    }

    function renderOldest(d) {
        const body = d.oldest_open.length ? d.oldest_open.map(r => `
            <tr>
                <td><a href="/displaced-household/${r.id}/edit" target="_blank">${esc(r.household)}</a></td>
                <td>${statusBadge(r.status_id, r.status)}</td>
                <td>${esc(r.old_community)}</td>
                <td>${esc(r.new_community) || '<span class="text-muted">-</span>'}</td>
                <td class="text-end fw-semibold">${num(r.days)}</td>
            </tr>`).join('') : '<tr><td colspan="5" class="text-muted">No open cases.</td></tr>';
        $('#dhOldest tbody').html(body);
    }

    // ---- Work list ----------------------------------------------------
    function initWorkTable() {
        const display = fn => (v, type, row) => type === 'display' ? fn(v, row) : v;
        tables.work = $('#dhWorkTable').DataTable({
            data: [], pageLength: 25, order: [],
            columns: [
                {data: 'severity', render: display(v => `<span class="badge bg-label-${DH.sevTone[v]}">${v}</span>`)},
                {data: 'label', render: display((v, r) => `<div class="fw-semibold">${esc(v)}</div><small class="text-muted">${esc(r.detail)}</small>`)},
                {data: 'household', render: display((v, r) => `<a href="/displaced-household/${r.id}/edit?issue=${encodeURIComponent(r.key)}" target="_blank">${esc(v)}</a>`)},
                {data: 'phone', defaultContent: '', render: display(v => esc(v))},
                {data: 'status', render: display(v => esc(v))},
                {data: null, render: display((v, r) => `${esc(r.old_community)} <i class="bx bx-right-arrow-alt text-muted"></i> ${esc(r.new_community) || '<span class="text-muted">-</span>'}`)},
                {data: 'days', className: 'text-end', render: display(v => days(v))},
            ],
        });
    }

    function refreshWorkTable() {
        const sev = $('#dhSeverityFilter').val();
        const key = $('#dhIssueFilter').val();
        const wanted = key === 'incomplete' ? ['minimal_record', 'incomplete_record'] : (key ? [key] : null);
        const rows = DH.data.issues.filter(i => (!sev || i.severity === sev) && (!wanted || wanted.indexOf(i.key) !== -1));
        tables.work.clear().rows.add(rows).draw();
    }

    // ---- Regions ------------------------------------------------------
    function initRegionTable() {
        tables.regions = $('#dhRegionTable').DataTable({
            data: [], pageLength: 25, order: [[3, 'desc']],
            columns: [
                {className: 'details-control', orderable: false, data: null,
                 defaultContent: '<button type="button" class="btn btn-sm btn-outline-primary">+</button>'},
                {data: 'name', render: (v, t, r) => t === 'display'
                    ? `<strong>${esc(v)}</strong><div class="dh-mini mt-1" title="${r.reconnected_pct}% reconnected"><div style="width:${r.reconnected_pct}%"></div></div>` : v},
                {data: 'energy_holders'},
                {data: 'total'},
                {data: 'reconnected'},
                {data: 'grid'},
                {data: 'pending_old'},
                {data: 'pending_new'},
                {data: 'unknown'},
                {data: 'overdue', render: (v, t) => t === 'display' && v > 0 ? `<span class="badge bg-label-danger">${v}</span>` : v},
            ],
        });
    }

    function childTable(rows) {
        if (!rows.length) return '<div class="p-2 text-muted">No communities.</div>';
        return `<table class="table table-sm table-bordered mb-0">
            <thead><tr><th>Community</th><th>Energy holders</th><th>Displaced</th><th>Reconnected</th>
            <th>Grid</th><th>Pending (old)</th><th>Pending (new)</th><th>Unknown</th><th>Overdue</th></tr></thead><tbody>` +
            rows.map(c => `<tr><td>${esc(c.name)}</td><td>${c.energy_holders}</td><td>${c.total}</td><td>${c.reconnected}</td>
                <td>${c.grid}</td><td>${c.pending_old}</td><td>${c.pending_new}</td><td>${c.unknown}</td><td>${c.overdue}</td></tr>`).join('') +
            '</tbody></table>';
    }

    $('#dhRegionTable tbody').on('click', 'td.details-control', function () {
        const tr = $(this).closest('tr');
        const row = tables.regions.row(tr);

        if (row.child.isShown()) {
            row.child.hide();
            tr.removeClass('shown');
            return;
        }
        $.getJSON('/displaced-summary/communities/' + encodeURIComponent(row.data().name), filters(), rows => {
            row.child(childTable(rows)).show();
            tr.addClass('shown');
        });
    });

    // ---- Displaced families list (server side, unchanged) -------------
    function initFamiliesTable() {
        if (tables.families) return;
        tables.families = $('.data-table-displaced-household').DataTable({
            processing: true,
            serverSide: true,
            searchDelay: 500,   // wait for the user to stop typing before querying
            pageLength: 25,
            order: [],          // keep "newest first" until the user sorts a column
            deferRender: true,
            ajax: {
                url: "{{ route('displaced-household.index') }}",
                data: d => Object.assign(d, filters(), {incomplete: DH.incomplete || ''}),
            },
            columns: [
                {data: 'english_name', name: 'english_name'},
                {data: 'old_community', name: 'old_community'},
                {data: 'region', name: 'region'},
                {data: 'new_community', name: 'new_community'},
                {data: 'missing_fields', orderable: false, className: 'text-center', render: (v, type) => {
                    if (type !== 'display') return v;
                    return v ? v.split(', ').map(x => `<span class="badge bg-label-warning me-1">${esc(x)}</span>`).join('')
                             : '<span class="text-muted">-</span>';
                }},
                {data: 'action'},
            ],
        });
    }

    // ---- Render + load ------------------------------------------------
    function renderAll() {
        const d = DH.data;
        $('#dhUpdated').text(d.generated_at);
        renderKpis(d);
        renderStatus(d);
        renderBuckets(d);
        renderRetrieved(d);
        renderIssues(d);
        renderPeriods(d);
        renderAreas(d);
        renderTrend(d);
        renderOldest(d);
        refreshWorkTable();
        tables.regions.clear().rows.add(d.regions).draw();
    }

    function load() {
        $(document).trigger('dh:reload'); // the "Incidents by community" tab reloads itself
        $('#dhBody, #dhKpis').addClass('dh-loading');
        $.getJSON(DH.url, filters())
            .done(d => {
                DH.data = d;
                renderAll();
                if (tables.families) tables.families.ajax.reload();
                updateCountValue();
            })
            .fail(() => Swal.fire({icon: 'error', title: 'Could not load the summary', text: 'Refresh the page and try again.'}))
            .always(() => $('#dhBody, #dhKpis').removeClass('dh-loading'));
    }

    // ---- Events -------------------------------------------------------
    $('#filterByOldCommunity, #filterBySubRegion, #filterByNewCommunity').on('change', load);
    $('#dhRefresh').on('click', load);

    $('#dhPeriodSwitch, #dhAreaSwitch').on('click', 'button', function () {
        $(this).addClass('active').siblings().removeClass('active');
        DH[this.parentNode.id === 'dhPeriodSwitch' ? 'period' : 'area'] = $(this).data('value');
        renderPeriods(DH.data);
        renderAreas(DH.data);
    });
    $('#dhPeriods').on('click', '#dhPeriodsMore', () => { DH.allPeriods = !DH.allPeriods; renderPeriods(DH.data); });
    $('#dhPeriods').on('click', 'button.dh-name', function () {
        const label = $(this).data('period');
        DH.openPeriods[label] = !DH.openPeriods[label];
        renderPeriods(DH.data);
    });
    $('#dhAreas').on('click', '#dhAreasMore', () => { DH.allAreas = !DH.allAreas; renderAreas(DH.data); });

    $('#clearFiltersButton').on('click', function () {
        DH.incomplete = '';
        $('#dhIncompleteBanner').addClass('d-none');
        $('#filterBySubRegion, #filterByNewCommunity, #filterByOldCommunity').prop('selectedIndex', 0);
        $('.selectpicker').selectpicker('refresh');
        load();
    });

    $('#clearDisplacedHouseholdFiltersButton').on('click', function () {
        const form = $('#dhExportForm');
        form.find('select').prop('selectedIndex', 0);
        form.find('input[type=date]').val('');
        form.find('input[name=unknown_days], input[name=pending_days]').val(30);
        $('.selectpicker').selectpicker('refresh');
    });

    $('#dhSeverityFilter, #dhIssueFilter').on('change', refreshWorkTable);

    // Works on every Bootstrap 5 version (getOrCreateInstance only exists from 5.1): click the tab link.
    function showTab(href) {
        $('a[data-bs-toggle="tab"][href="' + href + '"]')[0].click();
    }

    function openWorkList(key) {
        $('#dhSeverityFilter').val('');
        $('#dhIssueFilter').val(key);
        refreshWorkTable();
        showTab('#dh-worklist');
        $('#dh-worklist')[0].scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    // Households list, filtered to incomplete records ('1' = any field empty, 'minimal' = only old community + date)
    function showIncomplete(mode) {
        DH.incomplete = mode || '';
        $('#dhIncompleteText').html(mode === 'minimal'
            ? '<i class="bx bx-filter-alt me-1"></i> Showing only households with <strong>just the old community and date</strong>.'
            : '<i class="bx bx-filter-alt me-1"></i> Showing <strong>incomplete records</strong>: date, area, region, system retrieved or status is empty.');
        $('#dhIncompleteBanner').toggleClass('d-none', !mode);

        if (tables.families) { tables.families.ajax.reload(); }
        showTab('#dh-families'); // first visit builds the table
        $('#dh-families')[0].scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    $('#dhClearIncomplete').on('click', function () { showIncomplete(''); });

    // "Households with issues" card -> the Work list
    $('#dhKpis').on('click', '[data-goto="issues"]', function () { openWorkList(''); });

    // "Incomplete records" card -> the households list with those records
    $('#dhKpis').on('click', '[data-goto="incomplete"]', function () { showIncomplete('1'); });
    $('#dhKpis').on('click', '.dh-goto-minimal', function (e) {
        e.preventDefault();
        e.stopPropagation();
        showIncomplete('minimal');
    });

    // Click an issue in "Needs attention" -> open the work list filtered to it
    $('#dhIssues').on('click', '.dh-issue:not(.is-zero)', function () {
        $('#dhSeverityFilter').val('');
        $('#dhIssueFilter').val($(this).data('key'));
        refreshWorkTable();
        showTab('#dh-worklist');
    });

    $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        const target = $(e.target).attr('href');
        if (target === '#dh-families') initFamiliesTable();
        if (target === '#dh-worklist') tables.work.columns.adjust();
        if (target === '#dh-regions') tables.regions.columns.adjust();
        if ($('.selectpicker').length && typeof $('.selectpicker').selectpicker === 'function') {
            $('.selectpicker').selectpicker('refresh');
        }
    });

    // Family list actions
    $('#displacedHouseholdsTable').on('click', '.updateDisplacedHousehold', function () {
        window.open('/displaced-household/' + $(this).data('id') + '/edit', '_blank');
    });

    $('#displacedHouseholdsTable').on('click', '.viewDisplacedHouseholdButton', function () {
        window.open('/displaced-household/' + $(this).data('id'), '_blank');
    });

    $('#displacedHouseholdsTable').on('click', '.deleteDisplacedHousehold', function () {
        const id = $(this).data('id');

        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this displaced household?',
            showDenyButton: true,
            confirmButtonText: 'Confirm',
        }).then(result => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: "{{ route('deleteDisplacedHousehold') }}",
                type: 'get',
                data: {id: id},
                success: function (response) {
                    if (response.success == 1) {
                        Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'}).then(load);
                    } else {
                        Swal.fire({icon: 'error', title: 'Invalid ID.'});
                    }
                },
            });
        });
    });

    // ---- Start --------------------------------------------------------
    initWorkTable();
    initRegionTable();
    renderAll();
    updateCountValue();
});
</script>

@endsection