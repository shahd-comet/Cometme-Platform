@extends('layouts/layoutMaster')

@section('title', 'water-system')

@include('layouts.all')

@section('content')

<meta name="csrf-token" content="{{ csrf_token() }}">

@php
    $canManage = in_array(Auth::guard('user')->user()->user_type_id, [1, 2, 5, 11]);
@endphp

<style>
    .ws-head-icon { width: 44px; height: 44px; border-radius: 10px; display: inline-flex; align-items: center;
        justify-content: center; font-size: 1.4rem; flex-shrink: 0; }
    .ws-info-label{ font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #8592a3; }
    .ws-stat { border: 0; box-shadow: 0 2px 8px rgba(40, 44, 80, .08); height: 100%; }
    .ws-stat .amount { font-size: 1.7rem; font-weight: 700; line-height: 1.2; }

    .ws-toolbar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; padding: 1rem 1.25rem;
        border-bottom: 1px solid #eceef1; }
    .ws-search { position: relative; flex: 1 1 260px; max-width: 380px; }
    .ws-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #8592a3; }
    .ws-search input { padding-left: 36px; }

    #systemWaterTable thead th { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em;
        color: #8592a3; background: #fafbfd; border-bottom: 0; white-space: nowrap; }
    #systemWaterTable td  { vertical-align: middle; }
    #systemWaterTable tbody tr:hover { background: #f8f9fc; }

    .ws-act { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;
        border-radius: 8px; font-size: 1.1rem; margin-left: 4px; transition: filter .15s; cursor: pointer; }
    .ws-act:hover { filter: brightness(.93); text-decoration: none; }
    .ws-act.view { color: #03c3ec; background: #e8fafd; }
    .ws-act.edit { color: #71dd37; background: #eafbe3; }
    .ws-act.upgrade{ color: #ffab00; background: #fff4de; }
    .ws-act.export { color: #696cff; background: #ececff; }
    .ws-act.delete { color: #ff3e1d; background: #ffe5e0; }

    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate {
        padding: .75rem 1.25rem;
    }
</style>


{{-- Page header --}}
<div class="d-flex flex-wrap justify-content-between align-items-center py-3 mb-2 gap-2">
    <h4 class="breadcrumb-wrapper mb-0">
        <span class="text-muted fw-light">All </span> Water Systems
    </h4>

    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-secondary" id="toggleVisual">
            <i class="bx bx-bar-chart-alt-2 me-1"></i> Visualize
        </button>

        <a href="{{ route('water-systems.export') }}" class="btn btn-outline-success">
            <i class="bx bx-download me-1"></i> Export all (Excel)
        </a>

        @if($canManage)
            <a class="btn btn-success" href="{{ url('water-system', 'create') }}">
                <i class="bx bx-plus me-1"></i> New water system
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


<div class="container-fluid px-0">
    {{-- Summary cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card ws-stat">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="ws-head-icon bg-label-primary"><i class="bx bx-water"></i></span>
                    <div>
                        <div class="ws-info-label">Water systems</div>
                        <div class="amount">{{ number_format($systemsCount) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card ws-stat">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="ws-head-icon bg-label-warning"><i class="bx bx-trending-up"></i></span>
                    <div>
                        <div class="ws-info-label">Systems upgraded</div>
                        <div class="amount">{{ number_format($upgradedSystems) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card ws-stat">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="ws-head-icon bg-label-success"><i class="bx bx-wrench"></i></span>
                    <div>
                        <div class="ws-info-label">Upgrades recorded</div>
                        <div class="amount">{{ number_format($upgradesCount) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    {{-- Chart (opens with the Visualize button) --}}
    <div class="card mb-4 d-none" id="visualPanel">
        <div class="card-header">
            <h5 class="mb-0">System by type</h5>
        </div>
        <div class="card-body">
            <div id="waterSystemTypeChart"></div>
        </div>
    </div>


    <!-- Tabs Navigation -->
    <ul class="nav nav-tabs" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" data-ws-tab href="#ws-pane-summary" role="tab">
                <i class='fas fa-list-alt me-2'></i>
                Summary
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-ws-tab href="#ws-pane-systems" role="tab">
                <i class='fas fa-tint me-2'></i>
                Water Systems
                <span class="badge ms-2" style="background-color: #d6f7fa; color: #00cfdd;">
                    {{ number_format($systemsCount) }}
                </span>
            </a>
        </li>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content bg-white p-4 shadow-sm" style="border-radius: 0 0 .5rem .5rem;">

    <!-- Summary Tab -->
    <div class="tab-pane show active" id="ws-pane-summary" role="tabpanel">

        <h5 class="card-title">Summary of Water Systems</h5>
        @php
            $typeColors = ['bg-primary', 'bg-info', 'bg-success', 'bg-warning', 'bg-secondary', 'bg-danger', 'bg-dark'];
        @endphp
        <div class="row">
            @foreach($systemsByType as $index => $item)
                <div class="col-md-4">
                    <div class="card text-white {{ $typeColors[$index % count($typeColors)] }} mb-3 text-center">
                        <div class="card-body">
                            <h5 class="card-title text-white">Total {{ $item->type }} Systems</h5>
                            <p class="card-text display-2">{{ number_format($item->number) }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <hr>

        <h5 class="card-title">Summary of Water Holders</h5>
        <div class="row text-center">
            <div class="col-md-3">
                <div class="card text-white bg-primary mb-3">
                    <div class="card-body">
                        <h5 class="card-title text-white" style="font-size: 1rem;">Total Water Holders</h5>
                        <p class="card-text" style="font-size: 1.5rem;">{{ number_format($summaryHolders['total_holders']) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-info mb-3">
                    <div class="card-body">
                        <h5 class="card-title text-white" style="font-size: 1rem;">H2O Holders</h5>
                        <p class="card-text" style="font-size: 1.5rem;">{{ number_format($summaryHolders['h2o_users']) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-success mb-3">
                    <div class="card-body">
                        <h5 class="card-title text-white" style="font-size: 1rem;">Grid Integration Holders</h5>
                        <p class="card-text" style="font-size: 1.5rem;">{{ number_format($summaryHolders['grid_users']) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-dark mb-3">
                    <div class="card-body">
                        <h5 class="card-title text-white" style="font-size: 1rem;">Network Holders</h5>
                        <p class="card-text" style="font-size: 1.5rem;">{{ number_format($summaryHolders['network_users']) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-secondary mb-3">
                    <div class="card-body">
                        <h5 class="card-title text-white" style="font-size: 1rem;">H2O Systems Installed</h5>
                        <p class="card-text" style="font-size: 1.5rem;">{{ number_format($summaryHolders['h2o_systems']) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-warning mb-3">
                    <div class="card-body">
                        <h5 class="card-title text-white" style="font-size: 1rem;">Grid Large</h5>
                        <p class="card-text" style="font-size: 1.5rem;">{{ number_format($summaryHolders['grid_large']) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-danger mb-3">
                    <div class="card-body">
                        <h5 class="card-title text-white" style="font-size: 1rem;">Grid Small</h5>
                        <p class="card-text" style="font-size: 1.5rem;">{{ number_format($summaryHolders['grid_small']) }}</p>
                    </div>
                </div>
            </div>
        </div>
        <hr>

        <h5 class="card-title">Summary of Water Incidents</h5>
        <div class="row g-2 mb-0">
            @foreach([
                ['label' => 'Total Incidents',           'value' => $summaryIncidents['total'],            'color' => 'danger',    'icon' => 'bx bx-error'],
                ['label' => 'System Incidents',          'value' => $summaryIncidents['systems'],          'color' => 'warning',   'icon' => 'bx bx-water'],
                ['label' => 'Holder Incidents',          'value' => $summaryIncidents['holders'],          'color' => 'info',      'icon' => 'bx bx-home'],
                ['label' => 'Systems Affected',          'value' => $summaryIncidents['systems_affected'], 'color' => 'secondary', 'icon' => 'bx bx-cog'],
            ] as $stat)
                <div class="col-md-3">
                    <div class="card shadow-sm mb-0">
                        <div class="card-body py-2 d-flex align-items-center">
                            <span class="ws-head-icon bg-label-{{ $stat['color'] }}"><i class="{{ $stat['icon'] }}"></i></span>
                            <div class="ms-3">
                                <h6 class="mb-1 text-muted">{{ $stat['label'] }}</h6>
                                <h3 class="mb-0">{{ number_format($stat['value']) }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Water Systems Tab -->
    <div class="tab-pane" id="ws-pane-systems" role="tabpanel">

    {{-- Systems list --}}
    <div class="card mb-4">

        <div class="ws-toolbar">

            <div class="ws-search">
                <i class="bx bx-search"></i>
                <input type="text" id="systemSearch" class="form-control" placeholder="Search name, type, year...">
            </div>

            <select id="typeFilter" class="form-select" style="max-width: 220px">
                <option value="">All types</option>
                @foreach($waterSystemTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->type }}</option>
                @endforeach
            </select>

            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="upgradedFilter">
                <label class="form-check-label" for="upgradedFilter">Upgraded only</label>
            </div>

            <button type="button" class="btn btn-sm btn-text-secondary ms-auto" id="clearFilters">
                <i class="bx bx-x me-1"></i> Clear
            </button>
        </div>

        <div class="table-responsive">
            <table id="systemWaterTable" class="table data-table-water-system mb-0">
                <thead>
                    <tr>
                        <th>System</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Year</th>
                        <th class="text-center">Upgrades</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    </div>{{-- /Water Systems Tab --}}

    </div>{{-- /tab-content --}}
</div>

@include('system.water.system_holder')

<script type="text/javascript">

    $(function () {

        //  table (created the first time the Water Systems tab is opened)
        var table = null;
        function initWaterSystemTable() {
        if (table) return;
        table = $('.data-table-water-system').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 10,
            order: [[3, 'desc']], // newest first (by year)
            dom: 'rt<"d-flex flex-wrap justify-content-between align-items-center"lip>',
            language: {
                emptyTable: 'No water systems found.',
                zeroRecords: 'No water systems match your filters.'
            },
            ajax: {
                url: "{{ route('water-system.index') }}",
                data: function (d) {
                    d.search   = $('#systemSearch').val();
                    d.type_id  = $('#typeFilter').val();
                    d.upgraded = $('#upgradedFilter').is(':checked') ? 1 : 0;
                }
            },
            columns: [
                {data: 'systemName', name: 'systemName'},
                {data: 'type', name: 'type'},
                {data: 'description', name: 'description'},
                {data: 'year', name: 'year'},
                {data: 'upgrades', name: 'upgrades', className: 'text-center'},
                {data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-end text-nowrap'}
            ]
        });
        }

        // Switch tabs (handled here, not by Bootstrap: the page loads several Bootstrap
        // versions that fight over the tab classes). Only the opened pane stays visible.
        $('a[data-ws-tab]').on('click', function (e) {
            e.preventDefault();
            var target = $(this).attr('href');

            $(this).closest('.nav').find('.nav-link').removeClass('active');
            $(this).addClass('active');
            $(target).addClass('show active').siblings('.tab-pane').removeClass('show active');

            if (target == '#ws-pane-systems') initWaterSystemTable();
        });

        //  filters
        var searchTimer;
        $('#systemSearch').on('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () { if (table) table.draw(); }, 300);
        });

        $('#typeFilter, #upgradedFilter').on('change', function () { if (table) table.draw(); });

        $('#clearFilters').on('click', function () {
            $('#systemSearch').val('');
            $('#typeFilter').val('');
            $('#upgradedFilter').prop('checked', false);
            if (table) table.draw();
        });

        //  chart (drawn the first time the panel is opened) 
        var chartDrawn = false;
        $('#toggleVisual').on('click', function () {
            $('#visualPanel').toggleClass('d-none');

            if (!chartDrawn && !$('#visualPanel').hasClass('d-none')) {
                chartDrawn = true;

                var analytics = {!! $waterSystemTypeData !!};

                google.charts.load('current', {'packages': ['bar']});
                google.charts.setOnLoadCallback(function () {
                    var data  = google.visualization.arrayToDataTable(analytics);
                    var chart = new google.charts.Bar(document.getElementById('waterSystemTypeChart'));
                    chart.draw(data);
                });
            }
        });

        //  water holders modal (system name) 
        $('#systemWaterTable').on('click', '.getWaterHolders', function () {
            var id = $(this).data('id');

            $.ajax({
                url: '/water-system/getHolders/' + id,
                type: 'get',
                dataType: 'json',
                success: function (response) {

                    $("#waterSystemId").val(response['waterSystem'].id);
                    $("#exportingDiv").css("visibility", "visible");
                    $("#exportingDiv").css("display", "block");
                    if (response['waterSystem'].id == 4) {

                        $("#exportingDiv").css("visibility", "hidden");
                        $("#exportingDiv").css("display", "none");
                    }
                    $('#systemModalTitle').html(" ");
                    $('#systemModalTitle').html(response['waterSystem'].name);
                    $('#systemHoldersTable tbody').html(" ");

                    $.each(response['data'], function (index, d) {
                        $('#systemHoldersTable tbody').append(
                            '<tr>' +
                                '<td>' + d.community + '</td>' +
                                '<td>' + d.total_number_of_holders + '</td>' +
                            '</tr>'
                        );
                    });
                }
            });
        });

        //  delete 
        $('#systemWaterTable').on('click', '.deleteWaterSystem', function (e) {
            e.preventDefault();
            var id = $(this).data('id');

            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to delete this system?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('deleteWaterSystem') }}",
                        type: 'get',
                        data: {id: id},
                        success: function (response) {
                            if (response.success == 1) {
                                Swal.fire({
                                    icon: 'success',
                                    title: response.msg,
                                    confirmButtonText: 'Okay!'
                                }).then(() => { table.draw(false); });
                            } else {
                                alert("Invalid ID.");
                            }
                        }
                    });
                } else if (result.isDenied) {
                    Swal.fire('Changes are not saved', '', 'info');
                }
            });
        });
    });
</script>
@endsection