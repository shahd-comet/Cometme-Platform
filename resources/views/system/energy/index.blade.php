 @php
  $pricingModal = true;
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Energy Systems')

@include('layouts.all')

@section('content')
 
<style>

    label, input {
        display: block;
    }
    
    label, table {
        margin-top: 20px;
    }

    .component-grid div {
        background: #f5f5f5;
        padding: 8px;
        border-radius: 4px;
    }

    .component-grid label {
        margin-left: 5px;
        font-size: 15px;
    }

    /* ---- Installed energy systems tab ---- */
    .es-head-icon { width: 44px; height: 44px; border-radius: 10px; display: inline-flex; align-items: center;
        justify-content: center; font-size: 1.4rem; flex-shrink: 0; }
    .es-info-label { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #8592a3; }
    .es-stat { border: 0; box-shadow: 0 2px 8px rgba(40, 44, 80, .08); height: 100%; }
    .es-stat .amount { font-size: 1.6rem; font-weight: 700; line-height: 1.2; }
    .es-list { border: 0; box-shadow: 0 2px 8px rgba(40, 44, 80, .08); }
    .es-toolbar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; padding: 1rem 1.25rem;
        border-bottom: 1px solid #eceef1; }
    .es-toolbar-filters { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; flex: 1 1 auto; }
    .es-search { position: relative; flex: 0 1 320px; min-width: 220px; }
    .es-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #8592a3; }
    .es-search input { padding-left: 36px; }
    /* this page styles every label / input as a block with a top margin: undo that here */
    .es-list label { display: inline-block; margin-top: 0; }
    .es-list .form-check-input { display: inline-block; }
    .es-list .dataTables_wrapper .dataTables_length,
    .es-list .dataTables_wrapper .dataTables_info,
    .es-list .dataTables_wrapper .dataTables_paginate { padding: .75rem 1.25rem; }
    .es-list .dataTables_length label { display: inline-flex; align-items: center; gap: .4rem; }
    .es-list .dataTables_length select { display: inline-block; width: auto; }

    #energySystemTable { margin-top: 0 !important; }
    #energySystemTable thead th { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em;
        color: #8592a3; background: #fafbfd; border-bottom: 0; white-space: nowrap; }
    #energySystemTable td { vertical-align: middle; }
    #energySystemTable tbody tr:hover { background: #f8f9fc; }

    .es-act { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;
        border-radius: 8px; font-size: 1.1rem; margin-left: 4px; transition: filter .15s; cursor: pointer; }
    .es-act:hover { filter: brightness(.93); text-decoration: none; }
    .es-act.view    { color: #03c3ec; background: #e8fafd; }
    .es-act.edit    { color: #71dd37; background: #eafbe3; }
    .es-act.upgrade { color: #ffab00; background: #fff4de; }
    .es-act.copy    { color: #8592a3; background: #f0f2f4; }
    .es-act.export  { color: #696cff; background: #ececff; }
    .es-act.delete  { color: #ff3e1d; background: #ffe5e0; }
</style>

@php
    $canManageEnergy = in_array(Auth::guard('user')->user()->user_type_id, [1, 2, 3, 4]);
@endphp

{{-- Page header (same layout as the water systems page) --}}
<div class="d-flex flex-wrap justify-content-between align-items-center py-3 mb-2 gap-2">
    <h4 class="breadcrumb-wrapper mb-0">
        <span class="text-muted fw-light">All </span> Energy Systems
    </h4>

    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-secondary" id="toggleVisual">
            <i class="bx bx-bar-chart-alt-2 me-1"></i> Visualize
        </button>

        <a href="{{ route('energy-systems.export') }}" class="btn btn-outline-success" id="exportAllEnergySystems"
           title="Summary, installation and upgrades of every system that matches the filters">
            <i class="bx bx-download me-1"></i> Export all (Excel)
        </a>


    </div>
</div>
 

{{-- Chart (opens with the Visualize button) --}}
<div class="card mb-4 d-none" id="visualPanel">
    <div class="card-header">
        <h5 class="mb-0">System by type</h5>
    </div>
    <div class="card-body">
        <div id="energySystemTypeChart"></div>
    </div>
</div>

{{-- Used by the export buttons on the Returned / Fire Extinguishers tabs --}}
<form method="POST" action="{{ route('energy-system-summary.export') }}" id="tabExportForm" class="d-none">
    @csrf
    <input type="hidden" name="file_type">
    <input type="hidden" name="community_id">
    <input type="hidden" name="energy_type_id">
    <input type="hidden" name="year_from">
</form>



@if(session()->has('message'))
    <div class="alert alert-success d-flex align-items-center gap-2">
        <i class="bx bx-check-circle fs-4"></i>
        {{ session()->get('message') }}
    </div>
@endif

{{-- Summary cards --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card es-stat">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="es-head-icon bg-label-primary"><i class="bx bx-bolt-circle"></i></span>
                <div>
                    <div class="es-info-label">Energy systems</div>
                    <div class="amount">{{ number_format($upgradeStats['systems']) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card es-stat">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="es-head-icon bg-label-warning"><i class="bx bx-trending-up"></i></span>
                <div>
                    <div class="es-info-label">Systems upgraded</div>
                    <div class="amount">{{ number_format($upgradeStats['upgraded']) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card es-stat">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="es-head-icon bg-label-success"><i class="bx bx-wrench"></i></span>
                <div>
                    <div class="es-info-label">Upgrades recorded</div>
                    <div class="amount">{{ number_format($upgradeStats['upgrades']) }}</div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="container-fluid px-0">
    <div class="card my-2">
        <div class="card-body">
            <div class="row">
                <div class="col-xl-3 col-lg-3 col-md-3">
                    <fieldset class="form-group">
                        <label class='col-md-12 control-label'>Filter By Community</label>
                        <select name="community_id" class="selectpicker form-control" 
                            data-live-search="true" id="filterByCommunity">
                            <option disabled selected>Choose one...</option>
                            @foreach($communities as $community)
                                <option value="{{$community->id}}">{{$community->english_name}}</option>
                            @endforeach
                        </select> 
                    </fieldset>
                </div>
                <div class="col-xl-3 col-lg-3 col-md-3">
                    <fieldset class="form-group">
                        <label class='col-md-12 control-label'>Filter By System Type</label>
                        <select name="energy_type_id" id="filterByType"
                            class="selectpicker form-control" data-live-search="true">
                            <option disabled selected>Search System Type</option>
                            @foreach($energyTypes as $energyType)
                                <option value="{{$energyType->id}}">
                                    {{$energyType->name}}
                                </option>
                            @endforeach
                        </select> 
                    </fieldset>
                </div>
                <div class="col-xl-3 col-lg-3 col-md-3">
                    <fieldset class="form-group">
                        <label class='col-md-12 control-label'>Filter By Installation Year</label>
                        <select name="year_from" class="selectpicker form-control" 
                            data-live-search="true" id="filterByYear">
                            <option disabled selected>Filter by Year</option>
                            @php
                                $startYear = 2010; // C
                                $currentYear = date("Y");
                            @endphp
                            @for ($year = $currentYear; $year >= $startYear; $year--)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endfor
                        </select> 
                    </fieldset>
                </div>
                <div class="col-xl-3 col-lg-3 col-md-3">
                    <fieldset class="form-group">
                        <label class='col-md-12 control-label'>Clear All Filters</label>
                        <button class="btn btn-dark" id="clearFiltersButton">
                            <i class='fa-solid fa-eraser'></i>
                            Clear Filters
                        </button>
                    </fieldset>
                </div>
            </div>
                
            <!-- Tabs Navigation -->
            <ul class="nav nav-tabs" role="tablist" style="padding-top:25px">

                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#energy-summary" role="tab">
                        <i class='fas fa-list-alt me-2'></i>
                        Summary
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#energy-system" role="tab">
                        <i class='fas fa-lightbulb me-2'></i>
                        Installed Energy Systems
                        <span id="energySystemCount" class="badge ms-2" style="background-color: #d6f7fa; color: #00cfdd;">
                     
                        </span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#returned-system" role="tab">
                        <i class='fas fa-store me-2'></i> 
                        Returned Energy Systems
                        <span id="returnedEnergySystemCount" class="badge ms-2" style="background-color: #e2e20bff; color: #767607ff;">
                     
                        </span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#fire-extinguisher" role="tab">
                        <i class='fas fa-fire-extinguisher me-2'></i> 
                        Fire Extinguishers
                        <span id="fireExtinguisherCount" class="badge ms-2" style="background-color: #a00b26ff; color: #e2a8bfff;">
                     
                        </span>
                    </a>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content mt-3">
                <!-- Summary Tab -->
                <div class="tab-pane fade show active" id="energy-summary" role="tabpanel"
                    aria-labelledby="summary-tab">
                    <h5 class="card-title">Summary of Installed Energy Systems</h5>
                   
                    <div class="row text">
                        @foreach($systems as $type => $number)
                            @php
                                $colorClass = $systemColors[$type] ?? 'bg-secondary';
                            @endphp

                            <div class="col-md-4">
                                <div class="card text-white {{ $colorClass }} mb-3 text-center">
                                    <div class="card-body">
                                        <h5 class="card-title">Total {{ $type }} Energy Systems</h5>
                                        <p class="card-text display-2">
                                            {{ $number }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <hr>

                    <h5 class="card-title">Summary of Returned Energy Systems</h5>
                   
                    <div class="row text-center">
                        <div class="col-md-3">
                            <div class="card text-white bg-success mb-3">
                                <div class="card-body">
                                    <h5 class="card-title" style="font-size: 1rem;">Total Units Retrieved</h5>
                                    <p class="card-text" style="font-size: 1.5rem;">{{ $summary['total_retrieved'] }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-primary mb-3">
                                <div class="card-body">
                                    <h5 class="card-title" style="font-size: 1rem;">Taken by Residents</h5>
                                    <p class="card-text" style="font-size: 1.5rem;">{{ $summary['total_taken'] }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-warning mb-3">
                                <div class="card-body">
                                    <h5 class="card-title" style="font-size: 1rem;">Damaged Units</h5>
                                    <p class="card-text" style="font-size: 1.5rem;">{{ $summary['total_damaged'] }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-dark mb-3">
                                <div class="card-body">
                                    <h5 class="card-title text-white " style="font-size: 1rem;">Total Cost</h5>
                                    <p class="card-text" style="font-size: 1.5rem;">₪ {{ number_format($summary['total_cost'], 2) }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-info mb-3">
                                <div class="card-body">
                                    <h5 class="card-title" style="font-size: 1rem;">Cost Saved</h5>
                                    <p class="card-text" style="font-size: 1.5rem;">₪ {{ number_format($summary['cost_saved'], 2) }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-danger mb-3">
                                <div class="card-body">
                                    <h5 class="card-title" style="font-size: 1rem;">Total Monetary losses</h5>
                                    <p class="card-text" style="font-size: 1.5rem;">₪ {{ number_format($summary['total_monetary_losses'], 2) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h5 class="card-title">Summary of Installed Fire Extinguishers</h5>
                
                    <div class="row g-2 mb-0">
                        <div class="col-md-3">
                            <div class="card shadow-sm mb-0">
                                <div class="card-body py-2 d-flex align-items-center">

                                    <div class="avatar avatar-lg bg-label-primary rounded">
                                        <div class="avatar-content">
                                            <i class="fa fa-fire-extinguisher fa-2x"></i>
                                        </div>
                                    </div>

                                    <div class="ms-3">
                                        <h6 class="mb-1 text-muted">
                                            Total Installations
                                        </h6>

                                        <h3 class="mb-0">
                                            {{ $summaryFire['total_installations'] }}
                                        </h3>
                                    </div>

                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card shadow-sm mb-0">
                                <div class="card-body py-2 d-flex align-items-center">

                                    <div class="avatar avatar-lg bg-label-success rounded">
                                        <div class="avatar-content">
                                            <i class="fa fa-shield fa-2x"></i>
                                        </div>
                                    </div>

                                    <div class="ms-3">
                                        <h6 class="mb-1 text-muted">
                                            Total Fire Extinguishers
                                        </h6>

                                        <h3 class="mb-0">
                                            {{ $summaryFire['total_extinguishers'] }}
                                        </h3>
                                    </div>

                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card shadow-sm mb-0">
                                <div class="card-body py-2 d-flex align-items-center">

                                    <div class="avatar avatar-lg bg-label-warning rounded">
                                        <div class="avatar-content">
                                            <i class="fa fa-list fa-2x"></i>
                                        </div>
                                    </div>

                                    <div class="ms-3">
                                        <h6 class="mb-1 text-muted">
                                            Fire Extinguisher Types
                                        </h6>

                                        <h3 class="mb-0">
                                            {{ $summaryFire['total_types'] }}
                                        </h3>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="card shadow-sm mb-0">
                                <div class="card-body py-2 d-flex align-items-center">

                                    <div class="avatar avatar-lg bg-label-info rounded">
                                        <div class="avatar-content">
                                            <i class="fa fa-bolt fa-2x"></i>
                                        </div>
                                    </div>

                                    <div class="ms-3">
                                        <h6 class="mb-1 text-muted">
                                            Energy System Rooms
                                        </h6>

                                        <h3 class="mb-0">
                                            {{ $summaryFire['total_energy_systems'] }}
                                        </h3>
                                    </div>

                                </div>
                            </div>
                        </div>


                        <div class="col-md-3">
                            <div class="card shadow-sm mb-0">
                                <div class="card-body py-2 d-flex align-items-center">

                                    <div class="avatar avatar-lg bg-label-secondary rounded">
                                        <div class="avatar-content">
                                            <i class="fa fa-building fa-2x"></i>
                                        </div>
                                    </div>

                                    <div class="ms-3">
                                        <h6 class="mb-1 text-muted">
                                            Repositories
                                        </h6>

                                        <h3 class="mb-0">
                                            {{ $summaryFire['total_repositories'] }}
                                        </h3>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Installed Systems Tab -->
                <div class="tab-pane fade" id="energy-system" role="tabpanel"
                    aria-labelledby="energySystem-tab">

                    {{-- Systems list (same layout as the water systems list) --}}
                    <div class="card es-list mb-2">
                        <div class="es-toolbar">
                            {{-- Filters on the left --}}
                            <div class="es-toolbar-filters">
                                <div class="es-search">
                                    <i class="bx bx-search"></i>
                                    <input type="text" id="systemSearch" class="form-control"
                                        placeholder="Search name, type, community, year...">
                                </div>

                                <select id="esTypeFilter" class="form-select" style="width: 200px">
                                    <option value="">All types</option>
                                    @foreach($energyTypes as $energyType)
                                        <option value="{{ $energyType->id }}">{{ $energyType->name }}</option>
                                    @endforeach
                                </select>

                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="upgradedFilter">
                                    <label class="form-check-label" for="upgradedFilter">Upgraded only</label>
                                </div>
                            </div>

                            {{-- New system on the right --}}
                            @if($canManageEnergy)
                                <a class="btn btn-success ms-auto" href="{{ url('energy-system', 'create') }}">
                                    <i class="bx bx-plus me-1"></i> New energy system
                                </a>
                            @endif
                        </div>

                        <div class="table-responsive">
                            <table id="energySystemTable" class="table data-table-energy-system mb-0">
                                <thead>
                                    <tr>
                                        <th>System</th>
                                        <th>Type</th>
                                        <th>Community</th>
                                        <th>Year</th>
                                        <th class="text-end">Rated power (kW)</th>
                                        <th class="text-center">Upgrades</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- All Returned Systems Tab -->
                <div class="tab-pane fade" id="returned-system" role="tabpanel" aria-labelledby="returnedSystem-tab">
                    <div class="d-flex flex-wrap gap-2">
                        @if($canManageEnergy)
                            <a type="button" class="btn btn-success" target="_blank"
                                href="{{url('energy-system-returned', 'create')}}" >
                                Create New Returned System
                            </a>
                        @endif
                        <button type="button" class="btn btn-outline-success js-tab-export" data-file-type="returned">
                            <i class="bx bx-download me-1"></i> Export returned systems (Excel)
                        </button>
                    </div>
                    <table id="returnedSystemTable" class="table table-striped data-table-energy-system-returned my-2">
                        <thead>
                            <tr>
                                <th class="text-center">Returned Energy System</th>
                                <th class="text-center">Date</th>
                                <th class="text-center">Reason</th>
                                <th class="text-center">Registered By</th>
                                <th class="text-center">Options</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>

                <!-- All Fire Extinguishers Tab -->
                <div class="tab-pane fade" id="fire-extinguisher" role="tabpanel" aria-labelledby="fireExtinguisherSystem-tab">

                    <div class="d-flex justify-content-end mb-3">
                        <button type="button" class="btn btn-outline-success js-tab-export" data-file-type="fire">
                            <i class="bx bx-download me-1"></i> Export fire extinguishers (Excel)
                        </button>
                    </div>

                    <div class="row mb-4">
                        @if(in_array(Auth::guard('user')->user()->user_type_id,[1,2,3,4]))
                        <div class="col-lg-4 mb-3">
                            <div class="card shadow-sm border-0 h-100">
                                <div class="card-body text-center">
                                    <i class="fa-solid fa-fire-extinguisher fa-3x text-danger mb-3"></i>
                                    <h5>Create Fire Extinguisher Installation</h5>
                                    <p class="text-muted">
                                        Manually create a new fire extinguisher installation record.
                                    </p>
                                   <button type="button" class="btn btn-success" data-bs-toggle="modal"
                                        data-bs-target="#createFireExtinguisherModal">
                                        <i class="fa-solid fa-plus"></i>
                                        Create New
                                    </button>
                                </div>
                            </div>
                        </div>
                        @endif

                        @if(in_array(Auth::guard('user')->user()->user_type_id,[1,2]))
                        <div class="col-lg-8">
                            <div class="card shadow-sm border-0">

                                <div class="card-header bg-success text-white">
                                    <i class="fa-solid fa-file-excel"></i>
                                    Import Fire Extinguisher Installations
                                </div>

                                <div class="card-body">

                                    <form action="{{ route('fire-extinguisher.import') }}"
                                        method="POST"
                                        enctype="multipart/form-data">

                                        @csrf

                                        <div class="row align-items-end">
                                            <div class="col-md-8">
                                                <label class="form-label">
                                                    Excel File
                                                </label>
                                                <input
                                                    type="file"
                                                    class="form-control"
                                                    name="excel_file"
                                                    accept=".xlsx,.xls,.csv"
                                                    required>
                                                <small class="text-muted">
                                                    Supported formats:
                                                    XLSX, XLS and CSV
                                                </small>
                                                @error('excel_file')
                                                <div class="text-danger mt-2">
                                                    {{ $message }}
                                                </div>
                                                @enderror
                                            </div>
                                            <div class="col-md-4">
                                                <button class="btn btn-success w-100">
                                                    <i class="fa-solid fa-upload"></i>
                                                    Import Excel
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>

                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">
                                <i class="fa-solid fa-list"></i>
                                Fire Extinguisher Installations
                            </h5>
                        </div>

                        <div class="card-body">
                            <table id="fireExtinguisherSystemTable"
                                class="table table-hover table-bordered align-middle data-table-fire">
                                <thead class="table-success">
                                    <tr>
                                        <th class="text-center">Energy System/Repository</th>
                                        <th class="text-center">Installation Date</th>
                                        <th class="text-center">Quantity</th>
                                        <th class="text-center">Types</th>
                                        <th class="text-center">Options</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('system.energy.returned.show')
@include('system.energy.extinguisher.create')
@include('system.energy.extinguisher.show')

<script>
 
    $('#exportFromEnergySystem').on('submit', function (event) {

        event.preventDefault(); 

        let valid = true;

        var fileTypeValue = $('#fileType').val();

        if (fileTypeValue == null) {

            $('#file_type_error').html('Please select a type!'); 
            return false;
        } else  if (fileTypeValue != null) {

            $('#file_type_error').empty();
        }

        $('#file_type_error').empty();

        if (valid) {

            $(this).addClass('was-validated');
            this.submit(); 
        }
    });

    $(function () {

        // Export buttons on the Returned / Fire Extinguishers tabs: post the file type + current filters
        $('.js-tab-export').on('click', function () {
            var form = $('#tabExportForm');
            form.find('[name=file_type]').val($(this).data('file-type'));
            form.find('[name=community_id]').val($('#filterByCommunity').val() || '');
            form.find('[name=energy_type_id]').val($('#filterByType').val() || '');
            form.find('[name=year_from]').val($('#filterByYear').val() || '');
            form[0].submit();
        });

        // Chart: drawn the first time the Visualize panel is opened (like the water page)
        var chartDrawn = false;
        $('#toggleVisual').on('click', function () {
            $('#visualPanel').toggleClass('d-none');

            if (!chartDrawn && !$('#visualPanel').hasClass('d-none')) {
                chartDrawn = true;

                var analytics = <?php echo $energySystemData; ?>;

                google.charts.load('current', {'packages': ['bar']});
                google.charts.setOnLoadCallback(function () {
                    var data = google.visualization.arrayToDataTable(analytics);
                    var chart = new google.charts.Bar(document.getElementById('energySystemTypeChart'));
                    chart.draw(data);
                });
            }
        });
    });

    $('#exportVendingHistoryButton').on('submit', function (event) {

        event.preventDefault(); 

        let valid = true;

        var fileTypeValue = $('#fileType').val();

        if (fileTypeValue == null) {

            $('#file_type_error').html('Please select a type!'); 
            return false;
        } else  if (fileTypeValue != null) {

            $('#file_type_error').empty();
        }

        $('#file_type_error').empty();

        if (valid) {

            $(this).addClass('was-validated');
            this.submit(); 
        }
    });

    // Update the countable values for water 
    function updateCountValue() {

        $.ajax({
            url: "{{ route('energy-system.counts') }}",
            type: "GET",
            success: function(response) {

                $("#energySystemCount").text(response.energySystemCount);
                $("#returnedEnergySystemCount").text(response.energySystemReturnedCount);
                $("#fireExtinguisherCount").text(response.fireExtinguisherCount);
            }
        });
    }

    // Clear Filters for Export
    $('#clearEnergyHolderFiltersButton').on('click', function() {

        $('.selectpicker').prop('selectedIndex', 0);
        $('.selectpicker').selectpicker('refresh');
    });

    $(function () {

        // keep track of initialized tables
        var tables = {};

        function initSummaryTable() {

            if (tables.summary) return;
            tables.summary = $('.data-table-system-summary').DataTable({
                processing: true,
                serverSide: true,
                ajax: { 
                    url: "{{ route('energy-system-summary.index') }}",
                    data: function (d) {
                        d.community_filter = $('#filterByCommunity').val();
                        d.type_filter = $('#filterByType').val();
                        d.year_filter = $('#filterByYear').val();
                    }
                },
                columns: [
                    {data: 'name', name: 'name'},
                    {data: 'type', name: 'type'},
                    {data: 'installation_year', name: 'installation_year'},
                    {data: 'total_rated_power', name: 'total_rated_power'},
                    {data: 'action'},
                ]
            });
        }

        function initEnergySystemTable() {

            if (tables.energySystem) return;
            var esc = function (v) { return $('<div>').text(v == null ? '' : v).html(); };
            var typeColors = ['primary', 'info', 'success', 'warning', 'secondary', 'danger'];

            tables.energySystem = $('.data-table-energy-system').DataTable({
                processing: true,
                serverSide: true,
                pageLength: 10,
                order: [],
                // no built-in search box: the toolbar search above the table is used
                dom: 'rt<"d-flex flex-wrap justify-content-between align-items-center"lip>',
                language: {
                    emptyTable: 'No energy systems found.',
                    zeroRecords: 'No energy systems match your filters.'
                },
                ajax: {
                    url: "{{ route('energy-system.index') }}",
                    data: function (d) {
                        d.community_filter = $('#filterByCommunity').val();
                        // the toolbar type wins over the type filter above the tabs
                        d.type_filter = $('#esTypeFilter').val() || $('#filterByType').val();
                        d.year_filter = $('#filterByYear').val();
                        d.upgraded = $('#upgradedFilter').is(':checked') ? 1 : 0;
                    }
                },
                columns: [
                    {data: 'name', name: 'name', render: function (v, t, row) {
                        return "<a href='/energy-system/" + row.id + "' target='_blank' class='text-info fw-semibold'>" + esc(v) + "</a>";
                    }},
                    {data: 'type', name: 'type', render: function (v, t, row) {
                        return v ? "<span class='badge bg-label-" + typeColors[(row.type_id || 0) % typeColors.length] + "'>" + esc(v) + "</span>" : '-';
                    }},
                    {data: 'community', name: 'community', orderable: false, render: function (v) { return v ? esc(v) : '-'; }},
                    {data: 'installation_year', name: 'installation_year', render: function (v) { return v ? esc(v) : '-'; }},
                    {data: 'total_rated_power', name: 'total_rated_power', className: 'text-end',
                        render: function (v) { return v === null || v === '' ? '-' : esc(v); }},
                    {data: 'upgrades', name: 'upgrades', className: 'text-center'},
                    {data: 'action', orderable: false, searchable: false, className: 'text-end text-nowrap'},
                ]
            });
        }

        // Toolbar of the Installed systems list: search, type, upgraded only, clear
        var searchTimer;
        $('#systemSearch').on('input', function () {
            var value = this.value;
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                if (tables.energySystem) tables.energySystem.search(value).draw();
            }, 300);
        });

        $('#esTypeFilter, #upgradedFilter').on('change', function () {
            if (tables.energySystem) tables.energySystem.draw();
        });

        // "Export all (Excel)" downloads the systems that match the current filters
        $('#exportAllEnergySystems').on('click', function () {
            var params = {
                community_id: $('#filterByCommunity').val() || '',
                energy_type_id: $('#esTypeFilter').val() || $('#filterByType').val() || '',
                year_from: $('#filterByYear').val() || ''
            };
            this.href = "{{ route('energy-systems.export') }}?" + $.param(params);
        });

        // action links that are handled in JS (copy / delete) must not follow href="#"
        $('#energySystemTable').on('click', 'a.es-act[href="#"]', function (e) { e.preventDefault(); });

        function initReturnedSystemTable() {

            if (tables.returnedSystem) return;
            tables.returnedSystem = $('.data-table-energy-system-returned').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('energy-system-returned.index') }}",
                    data: function (d) {
                        d.community_filter = $('#filterByCommunity').val();
                        d.type_filter = $('#filterByType').val();
                        d.year_filter = $('#filterByYear').val();
                    }
                },
                columns: [
                    {data: 'energy_system', name: 'energy_system'},
                    {data: 'date', name: 'date'},
                    {data: 'reason', name: 'reason'},
                    {data: 'user', name: 'user'},
                    {data: 'action'},
                ]
            });
        }

        function initFireTable() {

            if (tables.fireSystem) return;
            tables.fireSystem = $('.data-table-fire').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('fire-extinguisher.index') }}",
                    data: function (d) {
                        d.community_filter = $('#filterByCommunity').val();
                        d.type_filter = $('#filterByType').val();
                        d.year_filter = $('#filterByYear').val();
                    }
                },
                columns: [
                    {data: 'agent', name: 'agent'},
                    {data: 'installation_date', name: 'installation_date'},
                    {data: 'quantity', name: 'quantity'},
                    {data: 'model', name: 'model'},
                    {data: 'action'},
                ]
            });
        }


        initSummaryTable();
        updateCountValue();

        // This function called after deletion
        function resetDataForAllTables() {

            $('#energySystemTable').DataTable().draw();
            $('#returnedSystemTable').DataTable().draw();
            $('#fireExtinguisherSystemTable').DataTable().draw();
            updateCountValue();
        }

        // On tab shown, lazy-init the target table
        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {

            var target = $(e.target).attr('href');
            if (target == '#fire-extinguisher') initFireTable();
            if (target == '#returned-system') initReturnedSystemTable();
            if (target == '#energy-system') initEnergySystemTable();
            if (target == '#summary') initSummaryTable();

            if ($('.selectpicker').length && typeof $('.selectpicker').selectpicker === 'function') {

                $('.selectpicker').selectpicker('refresh');
            }
        });

        // Reload initialized tables when any filter changes
        function reloadInitializedTables() {

            if (tables.fireSystem) tables.fireSystem.ajax.reload();
            if (tables.returnedSystem) tables.returnedSystem.ajax.reload();
            if (tables.energySystem) tables.energySystem.ajax.reload();
            if (tables.summary) tables.summary.ajax.reload();
            updateCountValue();
        }

        $('#filterByCommunity, #filterByType, #filterByYear').on('change', function () {

            reloadInitializedTables();
            updateCountValue();
        });

        // Clear filters
        $(document).on('click', '#clearFiltersButton', function () {

            $('#filterByCommunity').prop('selectedIndex', 0);
            $('#filterByType').prop('selectedIndex', 0);
            $('#filterByYear').prop('selectedIndex', 0);
            $('.selectpicker').selectpicker('refresh');

            reloadInitializedTables();
            updateCountValue();
        });


        // View record update page
        $('#energySystemTable').on('click', '.updateEnergySystem',function() {

            var id = $(this).data('id');
            var url = '/energy-system/' + id + '/edit';
    
            window.open(url, "_blank"); 
        }); 


        // View record details
        $('#energySystemTable').on('click', '.viewEnergySystem',function() {

            var id = $(this).data('id');
            var url = '/energy-system/' + id ;
    
            window.open(url, "_blank"); 
        });


        // Delete record
        $('#energySystemTable').on('click', '.deleteEnergySystem', function() {

            var id = $(this).data('id');

            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to delete this energy system?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {
                if(result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('deleteEnergySystem') }}",
                        type: 'get',
                        data: {id: id},
                        success: function(response) {
                            if(response.success == 1) {
                                Swal.fire({
                                    icon: 'success',
                                    title: response.msg,
                                    showDenyButton: false,
                                    showCancelButton: false,
                                    confirmButtonText: 'Okay!'
                                }).then((result) => {

                                    reloadInitializedTables();
                                });
                            } else {

                                alert("Invalid ID.");
                            }
                        }
                    });
                } else if (result.isDenied) {

                    Swal.fire('Changes are not saved', '', 'info')
                }
            });
        });


        // Delete record for returned system
        $('#returnedSystemTable').on('click', '.deleteEnergySystemReturned', function() {

            var id = $(this).data('id');

            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to delete this record?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {
                if(result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('deleteEnergySystemReturned') }}",
                        type: 'get',
                        data: {id: id},
                        success: function(response) {
                            if(response.success == 1) {
                                Swal.fire({
                                    icon: 'success',
                                    title: response.msg,
                                    showDenyButton: false,
                                    showCancelButton: false,
                                    confirmButtonText: 'Okay!'
                                }).then((result) => {

                                    reloadInitializedTables();
                                });
                            } else {

                                alert("Invalid ID.");
                            }
                        }
                    });
                } else if (result.isDenied) {

                    Swal.fire('Changes are not saved', '', 'info')
                }
            });
        });

        
        // View record details for returned system
        $('#returnedSystemTable').on('click', '.viewEnergySystemReturned',function() {

            var id = $(this).data('id');
        
            // AJAX request
            $.ajax({
                url: 'energy-system-returned/' + id,
                type: 'get',
                dataType: 'json', 
                success: function(response) { 

                    $('#energySystemReturnedModalTitle').html(" ");
                    $('#energySystemReturnedModalTitle').html(response['energySystem'].name);
                    $('#energySystemName').html(" ");
                    $('#energySystemName').html(response['energySystem'].name);
                    $('#communityName').html(" ");
                    $('#communityName').html(response['community'].english_name);
                    $('#returnedSystemReason').html(" ");
                    $('#returnedSystemReason').html(response['reason'].english_name);
                    $('#returnedSystemRepository').html(" ");
                    $('#returnedSystemRepository').html(response['repository'].name);
                    $('#returnedSystemDate').html(" ");
                    $('#returnedSystemDate').html(response['energySystemReturned'].date);
                    $('#returnedSystemRegistered').html(" ");
                    $('#returnedSystemRegistered').html(response['user'].name);
                    $('#returnedSystemComponenets').html(" ");

                    if(response['returnedSystemComponents'] && response['returnedSystemComponents'].length > 0) {

                        var tableHtml = `
                            <table style="border-collapse: collapse; width: 100%; font-family: Arial, sans-serif;">
                                <thead style="color: white; font-size:13px" class="bg-danger">
                                    <tr>
                                        <th style="padding: 8px; font-size:13px; text-align: left;">Type (Model)</th>
                                        <th style="padding: 8px; font-size:13px; text-align: right;">Total Units</th>
                                        <th style="padding: 8px; font-size:13px; text-align: right;">Unit</th>
                                        <th style="padding: 8px; font-size:13px; text-align: right;">Unit Cost</th>
                                        <th style="padding: 8px; font-size:13px; text-align: right;">Total Cost</th>
                                        <th style="padding: 8px; font-size:13px; text-align: right;">Retrieved by Us</th>
                                        <th style="padding: 8px; font-size:13px; text-align: right;">Taken by Residents</th>
                                        <th style="padding: 8px; font-size:13px; text-align: right;">Damaged</th>
                                    </tr>
                                </thead>
                                <tbody>
                        `;

                        let totalMonetaryLoss = 0; // <-- Initialize total

                        response['returnedSystemComponents'].forEach(function(component, index) {
                            
                            var totalUnits = component.number_of_retrieved_by_us + component.number_of_taken_by_residents + component.number_of_damaged;

                            // Corrected total cost: only taken by residents + damaged
                            var totalCost = (component.number_of_taken_by_residents + component.number_of_damaged) * component.unit_cost;

                            totalMonetaryLoss += totalCost; 

                            // Alternating row colors
                            var rowColor = index % 2 === 0 ? '#f9f9f9' : '#ffffff';

                            tableHtml += `
                                <tr style="background-color: ${rowColor};">
                                    <td style="padding: 8px;">${component.component_type} (${component.component_name})</td>
                                    <td style="padding: 8px; text-align: right;">${totalUnits}</td>
                                    <td style="padding: 8px; text-align: right;">${component.unit}</td>
                                    <td style="padding: 8px; text-align: right;">${component.unit_cost.toLocaleString()}</td>
                                    <td style="padding: 8px; text-align: right;">${totalCost.toLocaleString()}</td>
                                    <td style="padding: 8px; text-align: right;">${component.number_of_retrieved_by_us}</td>
                                    <td style="padding: 8px; text-align: right;">${component.number_of_taken_by_residents}</td>
                                    <td style="padding: 8px; text-align: right;">${component.number_of_damaged}</td>
                                </tr>
                            `;
                        });

                        // Add a total row
                        tableHtml += `
                            <tr style="font-weight: bold; background-color: #e6e6e6;">
                                <td style="padding: 8px; text-align: right;" colspan="4">Total Monetary Loss</td>
                                <td style="padding: 8px; text-align: right;">${totalMonetaryLoss.toLocaleString()}</td>
                                <td colspan="3"></td>
                            </tr>
                        `;

                        tableHtml += `</tbody></table>`;

                        $("#returnedSystemComponenets").html(tableHtml);

                    }
                }
            });
        }); 

        // View record update page for returned system
        $('#returnedSystemTable').on('click', '.updateEnergySystemReturned',function() {

            var id = $(this).data('id');
            var url = '/energy-system-returned/' + id + '/edit';
    
            window.open(url, "_blank"); 
        }); 

        // view record details
        $('#fireExtinguisherSystemTable').on('click', '.viewFireExtinguisher', function() {

            var id = $(this).data('id');

            $.ajax({
                url: 'fire-extinguisher/' + id,
                type: 'get',
                dataType: 'json',

                success: function(response) {

                    // Location title
                    $('#fireExtinguisherModalTitle').html(
                        response.location?.name ?? ''
                    );
                    $('#energySystemRepositoryName').html(
                        response.location?.name ?? ''
                    );
                    $('#typeQuantity').html(
                        response.fireExtinguisherInstallation?.quantity ?? ''
                    );
                    $('#FireExtinguisherDate').html(
                        response.fireExtinguisherInstallation?.installation_date ?? ''
                    );
                    $('#FireExtinguisherNotes').html(
                        response.fireExtinguisherInstallation?.notes ?? ''
                    );

                    // Teams
                    if (response.teams && response.teams.length > 0) {

                        let teamNames = [];

                        response.teams.forEach(function(team) {
                            teamNames.push(team.user.name);
                        });

                        $('#teams').html(teamNames.join(', '));

                    } else {
                        $('#teams').html('No team assigned');
                    }


                    // Types
                    let typesHtml = '';

                    if (response.types && response.types.length > 0) {

                        response.types.forEach(function(type) {

                            typesHtml += `
                                <div>
                                    ${type.energy_fire_extinguisher.model}
                                    : ${type.quantity}
                                </div>
                            `;

                        });

                    } else {
                        typesHtml = 'No types';
                    }

                    $('#typeModel').html(typesHtml);


                    $('#viewFireExtinguisherModal').modal('show');
                }
            });
        });

        // View record update page
        $('#fireExtinguisherSystemTable').on('click', '.updateFireExtinguisher',function() {

            var id = $(this).data('id');
            var url = '/fire-extinguisher/' + id + '/edit';
    
            window.open(url, "_blank"); 
        });

         // Delete record
        $('#fireExtinguisherSystemTable').on('click', '.deleteFireExtinguisher', function() {

            var id = $(this).data('id');

            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to delete this fire extinguisher?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {
                if(result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('deleteFire') }}",
                        type: 'get',
                        data: {id: id},
                        success: function(response) {
                            if(response.success == 1) {
                                Swal.fire({
                                    icon: 'success',
                                    title: response.msg,
                                    showDenyButton: false,
                                    showCancelButton: false,
                                    confirmButtonText: 'Okay!'
                                }).then((result) => {

                                    reloadInitializedTables();
                                    resetDataForAllTables();
                                });
                            } else {

                                alert("Invalid ID.");
                            }
                        }
                    });
                } else if (result.isDenied) {

                    Swal.fire('Changes are not saved', '', 'info')
                }
            });
        });
    });
</script>
@endsection
