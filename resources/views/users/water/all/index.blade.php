@php
  $pricingModal = true;
@endphp

@extends('layouts/layoutMaster')

@section('title', 'water-users')

@include('layouts.all')

@section('content')
 
<p>
    <a class="btn btn-primary" data-toggle="collapse" href="#collapseWaterHolderVisualData" 
        role="button" aria-expanded="false" aria-controls="collapseWaterHolderVisualData">
        <i class="menu-icon tf-icons bx bx-show-alt"></i>
        Visualize Data
    </a>
    <button class="btn btn-primary" type="button" data-toggle="collapse" 
        data-target="#collapseWaterHolderExport" aria-expanded="false" 
        aria-controls="collapseWaterHolderExport">
        <i class="menu-icon tf-icons bx bx-export"></i>
        Export  
    </button>
    <button class="btn btn-primary" type="button" data-toggle="collapse" 
        data-target=".multi-collapse" aria-expanded="false" 
        aria-controls="collapseWaterHolderVisualData collapseWaterHolderExport">
        <i class="menu-icon tf-icons bx bx-expand-alt"></i>
        Toggle All
    </button>
</p> 

<div class="collapse multi-collapse mb-4" id="collapseWaterHolderVisualData">
    <div class="container mb-4">
        <div class="col-lg-12 col-12">
            <div class="row">
                <div class="col-6 col-md-3 col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="avatar mx-auto mb-2">
                                <span class="avatar-initial rounded-circle bg-label-primary">
                                <i class="bx bx-water fs-4"></i></span>
                            </div>
                            <span class="d-block text-nowrap">H2O Users</span>
                            <h2 class="mb-0">{{$h2oUsers}}</h2>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="avatar mx-auto mb-2">
                                <span class="avatar-initial rounded-circle bg-label-primary">
                                <i class="bx bx-water fs-4"></i></span>
                            </div>
                            <span class="d-block text-nowrap">Shared H2O</span>
                            <h2 class="mb-0">{{$h2oSharedUsers}}</h2>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-3 mb-4"> 
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="avatar mx-auto mb-2">
                                <span class="avatar-initial rounded-circle bg-label-info">
                                <i class="bx bx-droplet fs-4"></i></span>
                            </div>
                            <span class="d-block text-nowrap">Integration Users</span>
                            <h2 class="mb-0">{{$gridUsers}}</h2>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="avatar mx-auto mb-2">
                                <span class="avatar-initial rounded-circle bg-label-info">
                                <i class="bx bx-cloud-rain fs-4"></i></span>
                            </div>
                            <span class="d-block text-nowrap">Grid Users</span>
                            <h2 class="mb-0">{{$networkUsers}}</h2>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="avatar mx-auto mb-2">
                                <span class="avatar-initial rounded-circle bg-label-info">
                                <i class="bx bx-group fs-4"></i></span>
                            </div>
                            <span class="d-block text-nowrap">Water beneficiaries</span>
                            <h2 class="mb-0">{{$totalWaterHouseholds->number_of_people}}</h2>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="avatar mx-auto mb-2">
                                <span class="avatar-initial rounded-circle bg-label-success">
                                    <i class="bx bx-male fs-4"></i>
                                </span>
                            </div>
                            <span class="d-block text-nowrap">Male</span>
                            <h2 class="mb-0">{{$totalWaterMale ?? 0}}</h2>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="avatar mx-auto mb-2">
                                <span class="avatar-initial rounded-circle bg-label-danger">
                                    <i class="bx bx-female fs-4"></i>
                                </span>
                            </div>
                            <span class="d-block text-nowrap">Female</span>
                            <h2 class="mb-0">{{$totalWaterFemale ?? 0}}</h2>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="avatar mx-auto mb-2">
                                <span class="avatar-initial rounded-circle bg-label-secondary">
                                    <i class="bx bx-male fs-4"></i>
                                    <i class="bx bx-female fs-4"></i>
                                </span>
                            </div>
                            <span class="d-block text-nowrap">Adults</span>
                            <h2 class="mb-0">{{$totalWaterAdults ?? 0}}</h2>
                        </div>
                    </div>
                </div>   
                <div class="col-6 col-md-3 col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="avatar mx-auto mb-2">
                                <span class="avatar-initial rounded-circle bg-label-dark">
                                    <i class="bx bx-face fs-4"></i>
                                </span>
                            </div>
                            <span class="d-block text-nowrap">Children</span>
                            <h2 class="mb-0">{{$totalWaterChildren ?? 0}}</h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="card my-2">
            <div class="card-header">
                <h5>Water System Type Chart</h5>
                <div class="container mb-4">
                    <div class="row">
                        <div class="col-xl-6 col-lg-6 col-md-6">
                            <fieldset class="form-group">
                                <label class='col-md-12 control-label'>Water System Type</label>
                                <select name="water_type" id="selectedWaterSystemType" 
                                    class="form-control" required>
                                    <option disabled selected>Choose one...</option>
                                    <option value="h2o">Classic H2O System</option>
                                    <option value="grid">Grid Integration</option>
                                </select>
                            </fieldset>
                        </div>
                        <div class="col-xl-6 col-lg-6 col-md-6">
                            <fieldset class="form-group">
                                <label class='col-md-12 control-label'>Status</label>
                                <select name="status" id="selectedWaterStatus" 
                                class="form-control" disabled required>
                                    <option disabled selected>Choose one...</option>
                                    <option value="0">Complete</option>
                                    <option value="1">Not Complete</option>
                                    <option value="2">Delivery</option>
                                    <option value="3">Not Delivery</option>
                                </select>
                            </fieldset>
                        </div>
                    </div>
                </div>
            </div>
            <div>
                <div class="container mb-4" id="chartWaterSystem" style="visiblity:hidden; display:none">
                    <div class="row">
                        <div class="col-md-12">
                            <h5 id="chartWaterSystemTitle"></h5>
                            <div id="waterUserChart"></div>
                        </div>
                    </div> 
                </div>
            </div>
        </div>
    </div>
</div>
<br>

<div class="collapse multi-collapse mb-4" id="collapseWaterHolderExport">
    <div class="container mb-4">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="row">
                            <div class="col-xl-10 col-lg-10 col-md-10">
                                <h5>
                                Export Water Report
                                    <i class='fa-solid fa-file-excel text-info'></i>
                                </h5>
                            </div>
                            <div class="col-xl-2 col-lg-2 col-md-2">
                                <fieldset class="form-group">
                                    <button class="" id="clearAllWaterFiltersButton">
                                    <i class='fa-solid fa-eraser'></i>
                                        Clear Filters
                                    </button>
                                </fieldset>
                            </div>
                        </div>
                    </div>
                    <form method="POST" enctype='multipart/form-data' id="exportFormWaterHolder"
                        action="{{ route('water-user.export') }}">
                        @csrf
                        <div class="card-body"> 
                            <div class="row">
                                <div class="col-xl-3 col-lg-3 col-md-3">
                                    <fieldset class="form-group">
                                        <label class='col-md-12 control-label'>File Type</label>
                                        <select name="file_type" required id="fileType"
                                            class="selectpicker form-control" data-live-search="true" >
                                            <option disabled selected>Select File Type</option>
                                            <option value="requested">Requested Water Holders</option>
                                            <option value="all">All Water Holders</option>
                                        </select> 
                                        <div id="file_type_error" style="color: red;"></div>
                                    </fieldset>
                                </div>
                                <div class="col-xl-3 col-lg-3 col-md-3">
                                    <fieldset class="form-group">
                                        <label class='col-md-12 control-label'>Region</label>
                                        <select name="region_id" class="selectpicker form-control" 
                                            data-live-search="true">
                                            <option disabled selected>Select Region</option>
                                            @foreach($regions as $region)
                                                <option value="{{$region->id}}">{{$region->english_name}}</option>
                                            @endforeach
                                        </select> 
                                    </fieldset>
                                </div>
                                <div class="col-xl-3 col-lg-3 col-md-3">
                                    <fieldset class="form-group">
                                        <label class='col-md-12 control-label'>Community</label>
                                        <select name="community_id" class="selectpicker form-control" 
                                            data-live-search="true">
                                            <option disabled selected>Select Community</option>
                                            @foreach($communities as $community)
                                                <option value="{{$community->id}}">{{$community->english_name}}</option>
                                            @endforeach
                                        </select>
                                    </fieldset>
                                </div>
                                <!-- Only for "Requested Water Holders" -->
                                <div class="col-xl-3 col-lg-3 col-md-3 export-requested-only" style="display:none">
                                    <fieldset class="form-group">
                                        <label class='col-md-12 control-label'>Holder Status</label>
                                        <select name="holder_status" class="selectpicker form-control">
                                            <option value="" selected>All Statuses</option>
                                            <option value="1">Requested</option>
                                            <option value="2">Confirmed</option>
                                            <option value="5">Completed</option>
                                        </select>
                                    </fieldset>
                                </div>
                            </div>
                            <!-- Only for "All Water Holders" -->
                            <div class="row export-all-only" style="margin-top:20px; display:none">
                                <div class="col-xl-3 col-lg-3 col-md-3">
                                    <fieldset class="form-group">
                                        <label class='col-md-12 control-label'>System Type</label>
                                        <select name="water_system_id" class="selectpicker form-control">
                                            <option value="" selected>All Systems</option>
                                            <option value="1">H2O</option>
                                            <option value="2">Grid Integration</option>
                                            <option value="4">Network</option>
                                            <option value="3">Community Tank</option>
                                        </select>
                                    </fieldset>
                                </div>
                                <div class="col-xl-3 col-lg-3 col-md-3">
                                    <fieldset class="form-group">
                                        <label class='col-md-12 control-label'>Delivery</label>
                                        <select name="delivery_status" class="selectpicker form-control">
                                            <option value="" selected>All</option>
                                            <option value="Yes">Delivered</option>
                                            <option value="No">Not Delivered</option>
                                        </select>
                                    </fieldset>
                                </div>
                                <div class="col-xl-3 col-lg-3 col-md-3">
                                    <fieldset class="form-group">
                                        <label class='col-md-12 control-label'>Completion</label>
                                        <select name="complete" class="selectpicker form-control">
                                            <option value="" selected>All</option>
                                            <option value="Yes">Completed</option>
                                            <option value="No">Not Completed</option>
                                        </select>
                                    </fieldset>
                                </div>
                                <div class="col-xl-3 col-lg-3 col-md-3">
                                    <fieldset class="form-group">
                                        <label class='col-md-12 control-label'>Installation Date (From - To)</label>
                                        <div class="d-flex gap-1">
                                            <input type="date" name="h2o_installation_date_from" class="form-control">
                                            <input type="date" name="h2o_installation_date" class="form-control">
                                        </div>
                                    </fieldset>
                                </div>
                            </div>
                            <div class="row" style="margin-top:20px">
                                <div class="col-xl-3 col-lg-3 col-md-3">
                                    <button class="btn btn-info" type="submit">
                                        <i class='fa-solid fa-file-excel'></i>
                                        Export Excel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>  
            </div>
        </div> 
    </div> 
</div>


<h4 class="py-3 breadcrumb-wrapper mb-4">
  <span class="text-muted fw-light">All </span> Water System Requested / Holders
</h4>

@if(session()->has('message'))
    <div class="row">
        <div class="alert alert-success">
            {{ session()->get('message') }}
        </div>
    </div>
@endif

@if(session()->has('warning'))
    <div class="row">
        <div class="alert alert-warning">
            {{ session()->get('warning') }}
        </div>
    </div>
@endif



<div class="container">
    <div class="card my-2">
        <div class="card-body">
            <div class="row">
                <div class="col-xl-3 col-lg-3 col-md-3">
                    <fieldset class="form-group">
                        <label class='col-md-12 control-label'>Filter By Region</label>
                        <select name="community_id" class="selectpicker form-control" 
                            data-live-search="true" id="filterByRegion">
                            <option disabled selected>Search Region</option>
                            @foreach($regions as $region)
                                <option value="{{$region->id}}">{{$region->english_name}}</option>
                            @endforeach
                        </select> 
                    </fieldset>
                </div>
                <div class="col-xl-3 col-lg-3 col-md-3">
                    <fieldset class="form-group">
                        <label class='col-md-12 control-label'>Filter By Community</label>
                        <select name="community_id" class="selectpicker form-control" 
                            data-live-search="true" id="filterByCommunity">
                            <option disabled selected>Search Community</option>
                            @foreach($communities as $community)
                                <option value="{{$community->id}}">{{$community->english_name}}</option>
                            @endforeach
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
            <ul class="nav nav-tabs" role="tablist" id="inProgressTabs" style="padding-top:25px">
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#water-service-summary" role="tab">
                        <i class='fas fa-list me-2'></i>
                        Summary
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#requested-water-holders" role="tab">
                        <i class='fas fa-clock me-2'></i>
                        Requested
                        <span id="requestedWaterCount" class="badge ms-2" style="background-color: #d6f7fa; color: #00cfdd;">
                     
                        </span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#confirmed-water-holders" role="tab">
                        <i class='fas fa-check me-2'></i> 
                        Confirmed
                        <span id="confirmedWaterCount" class="badge ms-2" style="background-color: #e7ebef; color: #69809a;">
                     
                        </span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#completed-water-holders" role="tab">
                        <i class='fas fa-circle-check me-2'></i>
                        All Completed
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#shared-water-holders" role="tab">
                        <i class='fas fa-share-nodes me-2'></i>
                        Shared Water Holders
                    </a>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content mt-3" id="waterUserTabContent">
                <!-- Summary Tab -->
                <div class="tab-pane fade show active" id="water-service-summary" role="tabpanel" aria-labelledby="summary-tab">
                    <h5 class="card-title">Summary of Water Service</h5>
                    @php
                        // [id, title, color, tab to open on click, completed-tab filter]
                        $summaryCards = [
                            ['completed_holders', 'Completed Holders', 'primary', '#completed-water-holders', null],
                            ['people_served', 'People Served', 'success', null, null],
                            ['communities_served', 'Communities Served', 'dark', null, null],
                            ['requested', 'Requested', 'info', '#requested-water-holders', null],
                            ['confirmed', 'Confirmed (In Progress)', 'secondary', '#confirmed-water-holders', null],
                            ['h2o_holders', 'H2O Holders', 'info', null, null],
                            ['grid_holders', 'Grid Integration Holders', 'primary', null, null],
                            ['network_holders', 'Water Network Holders', 'success', null, null],
                            ['shared_holders', 'Shared Holders', 'secondary', '#shared-water-holders', null],
                            ['not_delivered', 'Not Delivered', 'warning', '#completed-water-holders', ['#filterByDelivery', 'No']],
                            ['not_completed', 'Not Completed', 'danger', '#completed-water-holders', ['#filterByCompletion', 'No']],
                            ['completion_rate', 'Fully Completed', 'success', null, null],
                        ];
                    @endphp
                    <div class="row g-4">
                        @foreach($summaryCards as [$key, $title, $color, $goto, $filter])
                            <div class="col-sm-6 col-md-4 col-lg-3">
                                <div class="card text-center shadow-sm h-100 border-0 {{ $goto ? 'water-summary-card' : '' }}"
                                    @if($goto) role="button" title="Open list" data-goto="{{ $goto }}" @endif
                                    @if($filter) data-filter="{{ $filter[0] }}" data-filter-value="{{ $filter[1] }}" @endif>
                                    <div class="card-body">
                                        <h5 class="card-title fw-bold">{{ $title }}</h5>
                                        <p class="card-text display-4 text-{{ $color }} mb-1" id="summary-{{ $key }}">–</p>
                                        <small class="text-muted" id="summary-{{ $key }}-sub">&nbsp;</small>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <hr class="my-4">
                    <h5 class="card-title">Water Service By Region</h5>
                    <small class="text-muted">Click a region to see its communities.</small>
                    <div class="table-responsive">
                        <table id="waterSummaryTable" class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th>Region</th>
                                    <th>Communities Served</th>
                                    <th>Completed Holders</th>
                                    <th>People Served</th>
                                    <th>Requested</th>
                                    <th>Confirmed</th>
                                    <th>H2O (Units)</th>
                                    <th>Grid (Large / Small)</th>
                                    <th>Network</th>
                                    <th>Shared</th>
                                    <th>Not Delivered</th>
                                    <th>Not Completed</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot class="fw-bold"></tfoot>
                        </table>
                    </div>
                </div>

                <!-- All Requested Holders Tab -->
                <div class="tab-pane fade" id="requested-water-holders" role="tabpanel"
                    aria-labelledby="requested-tab">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex gap-2">
                            <div style="margin-top:18px">
                                <a type="button" class="btn btn-success" 
                                    href="{{url('water-request', 'create')}}" >
                                    Create New Request System
                                </a>
                            </div>
                        </div>
                    </div>
                    <table id="requestedHoldersTable" class="table table-striped my-2 data-table-water-request">
                        <thead>
                            <tr>
                                <th class="text-center">Requested Household/Public Structure</th>
                                <th class="text-center">Community</th>
                                <th class="text-center">Requested Date</th>
                                <th class="text-center">Requested System Type</th>
                                <th class="text-center">Main Energy User?</th>
                                <th class="text-center">Has Water System?</th>
                                <th class="text-center">Options</th>
                            </tr>
                        </thead>
                        <tbody>
                            
                        </tbody>
                    </table>
                </div>

                <!-- All confirmed Tab -->
                <div class="tab-pane fade" id="confirmed-water-holders" role="tabpanel" aria-labelledby="confirmed-tab">
                    <table id="condirmedHoldersTable" class="table table-striped my-2 data-table-confirmed-users">
                        <thead>
                            <tr>
                                <th class="text-center">Confirmed Household/Public Structure</th>
                                <th class="text-center">Community</th>
                                <th class="text-center">Requested Date</th>
                                <th class="text-center">Requested System Type</th>
                                <th class="text-center">Options</th>
                            </tr>
                        </thead>
                        <tbody>
                            
                        </tbody>
                    </table>
                </div>


                <!-- All completed holders Tab -->
                <div class="tab-pane fade" id="completed-water-holders" role="tabpanel" aria-labelledby="completed-tab">
                    <div class="row mb-3">
                        <div class="col-xl-3 col-lg-3 col-md-4">
                            <label class="form-label">Delivery</label>
                            <select class="form-select" id="filterByDelivery">
                                <option value="">All</option>
                                <option value="Yes">Delivered</option>
                                <option value="No">Not Delivered</option>
                            </select>
                        </div>
                        <div class="col-xl-3 col-lg-3 col-md-4">
                            <label class="form-label">Completion</label>
                            <select class="form-select" id="filterByCompletion">
                                <option value="">All</option>
                                <option value="Yes">Completed</option>
                                <option value="No">Not Completed</option>
                            </select>
                        </div>
                    </div>
                    <table id="completedHoldersTable" class="table table-striped my-2 data-table-completed-users">
                        <thead>
                            <tr>
                                <th class="text-center">Water Holder</th>
                                <th class="text-center">Community</th>
                                <th class="text-center">Grid Holder Type</th>
                                <th class="text-center">Installed Systems</th>
                                <th class="text-center">Delivered</th>
                                <th class="text-center">Completed</th>
                                <th class="text-center">Options</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <!-- All shared water holders Tab -->
                <div class="tab-pane fade" id="shared-water-holders" role="tabpanel" aria-labelledby="shared-tab">
                    <div class="mb-3" style="max-width: 300px">
                        <label class="form-label">Shared Type</label>
                        <select class="form-select" id="filterBySharedType">
                            <option value="">All Shared Holders</option>
                            <option value="h2o">Shared H2O Users</option>
                            <option value="public">Shared H2O Public Structures</option>
                            <option value="grid">Shared Grid Holders</option>
                        </select>
                    </div>
                    <table id="sharedHoldersTable" class="table table-striped my-2 data-table-shared-holders">
                        <thead>
                            <tr>
                                <th class="text-center">Shared Holder</th>
                                <th class="text-center">Main Holder</th>
                                <th class="text-center">Community</th>
                                <th class="text-center">Shared Type</th>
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

@include('request.water.show')
<script>
 
    $('#exportFormWaterHolder').on('submit', function (event) {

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
            url: "{{ route('water.counts') }}",
            type: "GET",
            success: function(response) {

                $("#requestedWaterCount").text(response.requested);
                $("#h2oWaterCount").text(response.h2o);
                $("#gridWaterCount").text(response.grid);
                $("#networkWaterCount").text(response.network);
                $("#confirmedWaterCount").text(response.confirmed);
            }
        });
    }


    // Visulize data
    $(document).on('change', '#selectedWaterSystemType', function () {
        water_type = $(this).val();

        if(water_type == "h2o") {
            $("#chartWaterSystem").css("visibility", "visible");
            $("#chartWaterSystem").css('display', 'block');
            $("#chartWaterSystemTitle").html("Classic H2O System");

            var analytics = <?php echo $h2oChartStatus; ?>;

            google.charts.load('current', {'packages':['bar']});
            google.charts.setOnLoadCallback(drawChart);

            function drawChart() {
                var data = google.visualization.arrayToDataTable(analytics);
                
                var chart = new google.charts.Bar(document.getElementById('waterUserChart'));
                chart.draw(
                    data
                );

                google.visualization.events.addListener(chart,'select',function() {
                    var row = chart.getSelection()[0].row;
                    var selected_data=data.getValue(row,0);
                   
                    $.ajax({
                    url: "{{ route('waterChartDetails') }}",
                    type: 'get',
                    data: {
                        selected_data: selected_data
                    },
                    success: function(response) {
                        $('#h2oDetailsModal').modal('toggle');
                        $('#h2oDetailsTitle').html(selected_data);
                        $('#contentH2oTable').find('tbody').html('');
                        response.forEach(refill_table);
                        function refill_table(item, index){
                            $('#contentH2oTable').find('tbody').append('<tr><td>'+item.english_name+'</td><td>'+item.community_name+'</td><td>'+item.number_of_h20+'</td><td>'+ item.number_of_bsf +'</td></tr>');
                        }
                    }
                    });
                });
            }
        }
        if(water_type == "grid") {
            $('#selectedWaterStatus').prop('disabled', false);
            
            $(document).on('change', '#selectedWaterStatus', function () {
                water_status = $(this).val();

                $.ajax({
                    url: "{{ route('chartWater') }}",
                    type: 'get',
                    data: {
                        water_type: water_type,
                        water_status:water_status
                    },
                    success: function(data) {
           
                        $("#chartWaterSystem").css("visibility", "visible");
                        $("#chartWaterSystem").css('display', 'block');
                        $("#chartWaterSystemTitle").html("Grid Integration System");
                        var analyticsGrid = data;

                        google.charts.load('current', {'packages':['bar']});
                        google.charts.setOnLoadCallback(drawChart);

                        function drawChart() {
                            var dataGrid = google.visualization.arrayToDataTable(analyticsGrid);

                            var chartGrid = new google.charts.Bar(
                                document.getElementById('waterUserChart'));
                            chartGrid.draw(
                                dataGrid
                            );
                        }
                    }
                });
            });
        }
    });


    // Clear Filters for Export
    // Show only the export filters that apply to the chosen file type
    function toggleExportFilters() {
        var type = $('#fileType').val();
        $('.export-all-only').toggle(type === 'all')
            .find('select, input').prop('disabled', type !== 'all');
        $('.export-requested-only').toggle(type === 'requested')
            .find('select, input').prop('disabled', type !== 'requested');
        $('#exportFormWaterHolder .selectpicker').selectpicker('refresh');
    }
    $('#fileType').on('change', toggleExportFilters);
    $(toggleExportFilters);

    // Clear only the export form (not the page/table filters)
    $('#clearAllWaterFiltersButton').on('click', function(e) {

        e.preventDefault();
        var $form = $('#exportFormWaterHolder');
        $form.find('select').prop('selectedIndex', 0);
        $form.find('input[type="date"]').val('');
        $('#file_type_error').empty();
        toggleExportFilters();
    });

    $(function () {

        // keep track of initialized tables
        var tables = {};

        // ---- Remember page state (tab, filters, searches, paging) across edits ----
        var PAGE_STATE_KEY = 'waterAllHoldersPageState';
        var PAGE_FILTERS = ['#filterByRegion', '#filterByCommunity', '#filterBySharedType',
            '#filterByDelivery', '#filterByCompletion',
            '#waterRequestedDateFilter', '#filterByHolderStatus', '#FilterByInstallationYear'];

        // Save the current state (called on every tab/filter/table change and before editing)
        function saveWaterPageState() {
            var state = {
                tab: $('#inProgressTabs .nav-link.active').attr('href'),
                filters: {},
                tables: {}
            };
            PAGE_FILTERS.forEach(function (selector) {
                if ($(selector).length) state.filters[selector] = $(selector).val();
            });
            $.each(tables, function (key, table) {
                if (!table) return;
                var info = table.page.info();
                state.tables[key] = {
                    search: table.search(),
                    order: table.order(),
                    length: info.length,
                    start: info.start
                };
            });
            sessionStorage.setItem(PAGE_STATE_KEY, JSON.stringify(state));
        }

        // Restore the saved state only when coming back from a water edit/details page
        // (after "Save changes", the "Back" button or the browser back button).
        // Opening the page from the menu starts clean.
        var navEntry = (performance.getEntriesByType && performance.getEntriesByType('navigation')[0]) || {};
        var cameFromWaterPage = navEntry.type === 'back_forward' ||
            /\/(all-water|water-request)\/[^\/?#]+/.test(document.referrer || '');
        var restoredState = null;
        if (cameFromWaterPage) {
            try {
                restoredState = JSON.parse(sessionStorage.getItem(PAGE_STATE_KEY));
            } catch (e) {
                restoredState = null;
            }
        }

        // Restore filters before any table loads its data
        if (restoredState && restoredState.filters) {
            $.each(restoredState.filters, function (selector, value) {
                if (value !== null && value !== undefined && $(selector).length) {
                    $(selector).val(value);
                }
            });
            if ($('.selectpicker').length && typeof $('.selectpicker').selectpicker === 'function') {
                $('.selectpicker').selectpicker('refresh');
            }
        }

        // Merge a table's saved search/paging/ordering into its DataTable options
        function withRestoredState(key, options) {
            var saved = restoredState && restoredState.tables && restoredState.tables[key];
            if (!saved) return options;
            options.search = {search: saved.search || ''};
            if (saved.order && saved.order.length) options.order = saved.order;
            if (saved.length) options.pageLength = saved.length;
            if (saved.start) options.displayStart = saved.start;
            return options;
        }

        function initRequestedTable() {

            if (tables.requested) return;
            tables.requested = $('.data-table-water-request').DataTable(withRestoredState('requested', {
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('water-request.index') }}",
                    data: function (d) {
                        d.search = (d.search && d.search.value) ? d.search.value : '';
                        d.community_filter = $('#filterByCommunity').val();
                        d.region_filter = $('#filterByRegion').val();
                        d.date_filter = $('#waterRequestedDateFilter').val();
                        d.status_filter = $('#filterByHolderStatus').val();
                    }
                }, 
                columns: [
                    {data: 'holder', name: 'holder'},
                    {data: 'community_name', name: 'community_name'},
                    {data: 'date', name: 'date'},
                    {data: 'type', name: 'type'},
                    {data: 'is_main', name: 'is_main'},
                    {
                        data: 'water_history', 
                        name: 'water_history',
                        render: function(data, type, row) {
                            if (data === 'Has water before') {
                                return `<span class="text-warning">${data}</span>`;  // green
                            } else {
                                return `<span class="text-success">${data}</span>`;   // red
                            } 
                        }
                    },
                    {data: 'action'}
                ]
            }));
        }

        function initConfirmedTable() {

            if (tables.confirmed) return;
            tables.confirmed = $('.data-table-confirmed-users').DataTable(withRestoredState('confirmed', {
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('water-confirmed-user.index') }}",
                    data: function (d) {
                        d.search = (d.search && d.search.value) ? d.search.value : '';
                        d.community_filter = $('#filterByCommunity').val();
                        d.region_filter = $('#filterByRegion').val();
                    }
                },
                columns: [
                    {data: 'holder', name: 'holder'},
                    {data: 'community_name', name: 'community_name'},
                    {data: 'date', name: 'date'},
                    {data: 'type', name: 'type'},
                    {data: 'action'}
                ]
            }));
        }

        function initH2oTable() {

            if (tables.h2o) return;
            tables.h2o = $('.data-table-h2o-users').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('h2o-user.index') }}",
                    data: function (d) {
                        d.search = (d.search && d.search.value) ? d.search.value : '';
                        d.community_filter = $('#filterByCommunity').val();
                        d.region_filter = $('#filterByRegion').val();
                        d.year_filter = $('#FilterByInstallationYear').val();
                    }
                },
                columns: [
                    {data: 'holder'}, 
                    {data: 'community_name', name: 'community_name'},
                    {data: 'installation_year', name: 'installation_year'},
                    {data: 'number_of_h20', name: 'installation_year'},
                    {data: 'action'}
                ]
            });
        }

        function initGridTable() {
            
            if (tables.grid) return;

            tables.grid = $('.data-table-grid-users').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('grid-user.index') }}",
                    data: function (d) {
                        d.search = d.search?.value || '';
                        d.community_filter = $('#filterByCommunity').val();
                        d.region_filter = $('#filterByRegion').val();
                        d.year_filter = $('#FilterByInstallationYear').val();
                    }
                },
                columns: [
                    {data: 'holder'},
                    {data: 'community_name'},
                    {data: 'grid_integration_large'},
                    {data: 'large_date'},
                    {data: 'grid_integration_small'},
                    {data: 'small_date'},
                    {data: 'action'}
                ]
            });
        }

        function initNetworkTable() {

            if (tables.network) return;
            tables.network = $('.data-table-network-users').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('network-user.index') }}",
                    data: function (d) {
                        d.search = (d.search && d.search.value) ? d.search.value : '';
                        d.community_filter = $('#filterByCommunity').val();
                        d.region_filter = $('#filterByRegion').val();
                    }
                },
                columns: [
                    {data: 'holder'},
                    {data: 'delivered', name: 'delivered'},
                    {data: 'completed', name: 'completed'},
                    {data: 'community_name', name: 'community_name'},
                    {data: 'action'}
                ]
            });
        }

        function initCompletedTable() {

            if (tables.completed) return;
            tables.completed = $('.data-table-completed-users').DataTable(withRestoredState('completed', {
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('water-completed-users.index') }}",
                    data: function (d) {
                        d.community_filter = $('#filterByCommunity').val();
                        d.region_filter = $('#filterByRegion').val();
                        d.delivery_filter = $('#filterByDelivery').val();
                        d.completion_filter = $('#filterByCompletion').val();
                    }
                },
                columns: [
                    {data: 'holder', name: 'holder'},
                    {data: 'community_name', name: 'community_name'},
                    {data: 'holder_type', name: 'holder_type', orderable: false},
                    {data: 'systems', name: 'systems', orderable: false},
                    {data: 'delivered', name: 'delivered', searchable: false},
                    {data: 'completed', name: 'completed', searchable: false},
                    {data: 'action', name: 'action', orderable: false, searchable: false}
                ],
                order: [[1, 'asc'], [0, 'asc']]
            }));
        }

        function initSharedTable() {

            if (tables.shared) return;
            tables.shared = $('.data-table-shared-holders').DataTable(withRestoredState('shared', {
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('water-shared-holders.index') }}",
                    data: function (d) {
                        d.community_filter = $('#filterByCommunity').val();
                        d.region_filter = $('#filterByRegion').val();
                        d.shared_type_filter = $('#filterBySharedType').val();
                    }
                },
                columns: [
                    {data: 'shared_holder', name: 'shared_holder'},
                    {data: 'main_holder', name: 'main_holder'},
                    {data: 'community_name', name: 'community_name'},
                    {data: 'shared_type', name: 'shared_type'},
                    {data: 'action', name: 'action', orderable: false, searchable: false}
                ],
                order: [[2, 'asc'], [0, 'asc']]
            }));
        }

        $('#filterBySharedType').on('change', function () {
            if (tables.shared) tables.shared.ajax.reload();
        });

        $('#filterByDelivery, #filterByCompletion').on('change', function () {
            if (tables.completed) tables.completed.ajax.reload();
        });

        // Delete a shared holder using the matching existing delete route
        var sharedDeleteRoutes = {
            h2o: "{{ route('deleteSharedWaterUser') }}",
            public: "{{ route('deleteSharedPublic') }}",
            grid: "{{ route('deleteSharedGridUser') }}"
        };

        $('#sharedHoldersTable').on('click', '.deleteSharedWaterHolder', function () {
            var id = $(this).data('id');
            var url = sharedDeleteRoutes[$(this).data('type')];
            if (!url) return;

            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to delete this shared holder?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: url,
                    type: 'get',
                    data: {id: id},
                    success: function (response) {
                        Swal.fire({
                            icon: response.success == 1 ? 'success' : 'error',
                            title: response.msg,
                            confirmButtonText: 'Okay!'
                        });
                        if (response.success == 1 && tables.shared) {
                            tables.shared.ajax.reload(null, false);
                        }
                    }
                });
            });
        });

        // ---- Summary tab ----
        var summaryRegions = [];

        function fmt(n) {
            return Number(n || 0).toLocaleString('en-US');
        }

        function summaryCells(r) {
            return '<td>' + fmt(r.completed_holders) + '</td>' +
                '<td>' + fmt(r.people_served) + '</td>' +
                '<td>' + fmt(r.requested) + '</td>' +
                '<td>' + fmt(r.confirmed) + '</td>' +
                '<td>' + fmt(r.h2o_holders) + ' <small class="text-muted">(' + fmt(r.h2o_units) + ')</small></td>' +
                '<td>' + fmt(r.grid_holders) + ' <small class="text-muted">(' + fmt(r.grid_large) + ' / ' + fmt(r.grid_small) + ')</small></td>' +
                '<td>' + fmt(r.network_holders) + '</td>' +
                '<td>' + fmt(r.shared_holders) + '</td>' +
                '<td class="text-warning">' + fmt(r.not_delivered) + '</td>' +
                '<td class="text-danger">' + fmt(r.not_completed) + '</td>';
        }

        function escapeHtml(text) {
            return $('<div>').text(text == null ? '' : text).html();
        }

        function loadWaterSummary() {
            $.ajax({
                url: "{{ route('water-summary.index') }}",
                type: 'GET',
                data: {
                    region_filter: $('#filterByRegion').val(),
                    community_filter: $('#filterByCommunity').val()
                },
                success: function (response) {
                    var t = response.totals;
                    var rate = t.completed_holders
                        ? Math.round((t.completed_holders - t.not_completed) / t.completed_holders * 100) : 0;

                    $.each(t, function (key, value) { $('#summary-' + key).text(fmt(value)); });
                    $('#summary-completion_rate').text(rate + '%');
                    $('#summary-completion_rate-sub').text('of completed holders have all systems completed');
                    $('#summary-completed_holders-sub').text(fmt(t.households_served) + ' households · ' + fmt(t.publics_served) + ' public structures');
                    $('#summary-h2o_holders-sub').text(fmt(t.h2o_units) + ' H2O units · ' + fmt(t.bsf_units) + ' BSF');
                    $('#summary-grid_holders-sub').text('Large ' + fmt(t.grid_large) + ' · Small ' + fmt(t.grid_small));
                    $('#summary-people_served-sub').text('in completed households');

                    summaryRegions = response.regions;
                    var rows = '';
                    summaryRegions.forEach(function (r, index) {
                        rows += '<tr class="summary-region-row" data-index="' + index + '" role="button">' +
                            '<td><i class="fa-solid fa-plus text-primary"></i></td>' +
                            '<td>' + escapeHtml(r.region) + '</td>' +
                            '<td>' + fmt(r.communities_served) + '</td>' + summaryCells(r) + '</tr>';
                    });
                    $('#waterSummaryTable tbody').html(rows ||
                        '<tr><td colspan="13" class="text-center text-muted">No data</td></tr>');
                    $('#waterSummaryTable tfoot').html(summaryRegions.length
                        ? '<tr><td></td><td>Total</td><td>' + fmt(t.communities_served) + '</td>' + summaryCells(t) + '</tr>' : '');
                }
            });
        }

        // Expand a region to see its communities
        $('#waterSummaryTable').on('click', '.summary-region-row', function () {
            var $row = $(this);
            var $next = $row.next('.summary-community-row');
            $row.find('i').toggleClass('fa-plus fa-minus');

            if ($next.length) return $next.remove();

            var region = summaryRegions[$row.data('index')];
            var inner = '<table class="table table-sm mb-0"><thead><tr><th>Community</th>' +
                '<th>Completed</th><th>People</th><th>Requested</th><th>Confirmed</th><th>H2O (Units)</th>' +
                '<th>Grid (L / S)</th><th>Network</th><th>Shared</th><th>Not Delivered</th><th>Not Completed</th></tr></thead><tbody>';
            region.communities.forEach(function (c) {
                inner += '<tr><td>' + escapeHtml(c.community) + '</td>' + summaryCells(c) + '</tr>';
            });
            inner += '</tbody></table>';

            $row.after('<tr class="summary-community-row"><td></td><td colspan="12" class="bg-lighter">' + inner + '</td></tr>');
        });

        // Clicking a card opens the matching list (with a filter when needed)
        $('.water-summary-card').on('click', function () {
            var filter = $(this).data('filter');
            if (filter) {
                $('#filterByDelivery, #filterByCompletion').val('');
                $(filter).val($(this).data('filter-value'));
                if (tables.completed) tables.completed.ajax.reload();
            }
            var link = document.querySelector('#inProgressTabs a[href="' + $(this).data('goto') + '"]');
            if (link) link.click();
        });

        loadWaterSummary();
        updateCountValue();

        // On tab shown, lazy-init the target table
        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {

            var target = $(e.target).attr('href');
            if (target == '#confirmed-water-holders') initConfirmedTable();
            if (target == '#requested-water-holders') initRequestedTable();
            if (target == '#completed-water-holders') initCompletedTable();
            if (target == '#shared-water-holders') initSharedTable();

            // Show the requested filters only when Requested tab is active
            if (target == '#requested-water-holders') {

                $('#waterRequestedDate').show();
                $('#filterByHolderStatus').prop('disabled', false);
                $('#FilterByInstallationYear').prop('disabled', true);
            } else {

                $('#waterRequestedDate').hide();
                $('#filterByHolderStatus').prop('disabled', true);
                $('#FilterByInstallationYear').prop('disabled', false);
            }

            if ($('.selectpicker').length && typeof $('.selectpicker').selectpicker === 'function') {

                $('.selectpicker').selectpicker('refresh');
            }
        });

        // Keep the saved state up to date on every change
        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', saveWaterPageState);
        $(PAGE_FILTERS.join(', ')).on('change', saveWaterPageState);
        $(document).on('draw.dt', '#waterUserTabContent table', saveWaterPageState);

        // Coming back from an edit page: reopen the tab the user was on
        // (Requested / Confirmed / All Completed / Shared Water Holders)
        if (restoredState && restoredState.tab && restoredState.tab !== '#water-service-summary') {
            var savedTabLink = document.querySelector('#inProgressTabs a[href="' + restoredState.tab + '"]');
            if (savedTabLink) savedTabLink.click();
        }


        // Reload initialized tables when any filter changes
        function reloadInitializedTables() {

            if (tables.init) tables.init.ajax.reload();
            if (tables.ac) tables.ac.ajax.reload();
            if (tables.requested) tables.requested.ajax.reload();
            if (tables.confirmed) tables.confirmed.ajax.reload();
            if (tables.completed) tables.completed.ajax.reload();
            if (tables.accompleted) tables.accompleted.ajax.reload();
            if (tables.dc) tables.dc.ajax.reload();
            if (tables.served) tables.served.ajax.reload();
        }

        $('#filterByCommunity, #filterByRegion').on('change', function () {

            if (tables.requested) tables.requested.ajax.reload();
            if (tables.confirmed) tables.confirmed.ajax.reload();
            if (tables.completed) tables.completed.ajax.reload();
            if (tables.shared) tables.shared.ajax.reload();
            loadWaterSummary();
            updateCountValue();
        });

        // Clear filters
        $(document).on('click', '#clearFiltersButton', function () {
            $('#filterByCommunity').prop('selectedIndex', 0);
            $('#filterByRegion').prop('selectedIndex', 0);
            $('.selectpicker').selectpicker('refresh');
            if (tables.h2o) tables.h2o.ajax.reload();
            if (tables.requested) tables.requested.ajax.reload();
            if (tables.grid) tables.grid.ajax.reload();
            if (tables.network) tables.network.ajax.reload();
            $('#filterBySharedType, #filterByDelivery, #filterByCompletion').val('');
            if (tables.completed) tables.completed.ajax.reload();
            if (tables.shared) tables.shared.ajax.reload();
            if (tables.confirmed) tables.confirmed.ajax.reload();
            loadWaterSummary();
            updateCountValue();
        });


        // View record details for the requested water holder
        $('#requestedHoldersTable').on('click', '.viewWaterRequest',function() {

            var id = $(this).data('id');
            viewConfirmedRequestedHolder(id);
        }); 

        // Delete record for the requested water holder 
        $('#requestedHoldersTable').on('click', '.deleteWaterRequest',function() {
            var id = $(this).data('id');

            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to delete this water requested household?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {

                if(result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('deleteWaterRequest') }}",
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
                                    $('#requestedHoldersTable').DataTable().draw();
                                    updateCountValue();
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

        // Move requested water holder 
        $('#requestedHoldersTable').on('click', '.moveWaterRequest',function() {
            var id = $(this).data('id');

            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to work/confirm for this requested holder?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {

                if(result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('moveWaterRequest') }}",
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
                                    $('#requestedHoldersTable').DataTable().draw();
                                    if ($.fn.DataTable.isDataTable('#condirmedHoldersTable')) {
                                        $('#condirmedHoldersTable').DataTable().ajax.reload(null, false);
                                    }
                                    updateCountValue();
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

        // View update form
        $('#requestedHoldersTable').on('click', '.updateWaterRequest',function() {

            var id = $(this).data('id');
            var url = "{{ url('water-request') }}/" + id + "/edit";
            saveWaterPageState();
            window.location.href = url;
        });

        // Delete confirmed (back to requested list)
        $('#condirmedHoldersTable').on('click', '.deleteConfirmedWaterUser',function() {
            var id = $(this).data('id');

            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to back this confirmed to requested list?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {

                if(result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('deleteConfirmedWaterUser') }}",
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
                                    $('#condirmedHoldersTable').DataTable().draw();
                                    $('#requestedHoldersTable').DataTable().draw();
                                    updateCountValue();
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

        // Delete H2O water user record
        $('#h2oHoldersTable').on('click', '.deleteWaterUser',function() {

            var id = $(this).data('id');
            var tableName = '#h2oHoldersTable'; 
            deleteWaterHolder(id, tableName, "h2o");
        });

        // Delete Grid water user record
        $('#gridHoldersTable').on('click', '.deleteWaterUser',function() {

            var id = $(this).data('id');
            var tableName = '#gridHoldersTable'; 
            deleteWaterHolder(id, tableName, "grid");
        }); 

        // Delete Network water user record
        $('#networkHoldersTable').on('click', '.deleteWaterUser',function() {

            var id = $(this).data('id');
            var tableName = '#networkHoldersTable'; 
            deleteWaterHolder(id, tableName, "network");
        });

        // View water H2O details
        $('#h2oHoldersTable').on('click', '.viewWaterUser',function() {

            var id = $(this).data('id');
            viewWaterHolder(id);
        });

        // View water Grid details
        $('#gridHoldersTable').on('click', '.viewWaterUser',function() {

            var id = $(this).data('id');
            viewWaterHolder(id);
        });

        // View water Network details
        $('#networkHoldersTable').on('click', '.viewWaterUser',function() {

            var id = $(this).data('id');
            viewWaterHolder(id);
        });

        // Edit water H2O 
        $('#h2oHoldersTable').on('click', '.updateWaterUser',function() {

            var id = $(this).data('id');
            updateFormWaterHolder(id);
        });

        // Edit water Grid 
        $('#gridHoldersTable').on('click', '.updateWaterUser',function() {

            var id = $(this).data('id');
            updateFormWaterHolder(id);
        });

        // Edit water Network 
        $('#networkHoldersTable').on('click', '.updateWaterUser',function() {

            var id = $(this).data('id');
            updateFormWaterHolder(id);
        });

        // Edit water Confirmed 
        $('#condirmedHoldersTable').on('click', '.updateWaterUser',function() {

            var id = $(this).data('id');
            updateFormWaterHolder(id);
        });

        // View record details for the requested water holder
        $('#condirmedHoldersTable').on('click', '.viewWaterUser',function() {

            var id = $(this).data('id');
            viewConfirmedRequestedHolder(id);
        }); 

        // Some rows (e.g. Network subscribers) have no holder record yet:
        // create it from the holder key first, then open View / Edit.
        function withCompletedHolderId($button, callback, onError) {
            var id = $button.data('id');
            if (id) return callback(id);

            $.ajax({
                url: "{{ route('water-completed-users.ensure-holder') }}",
                type: 'POST',
                data: {_token: "{{ csrf_token() }}", holder_key: $button.data('key')},
                success: function (response) {
                    $button.data('id', response.id);
                    callback(response.id);
                },
                error: function (xhr) {
                    if (onError) onError();
                    Swal.fire('Cannot open', (xhr.responseJSON && xhr.responseJSON.msg) || 'Unable to open this water holder.', 'error');
                }
            });
        }

        $('#completedHoldersTable').on('click', '.viewCompletedWaterUser', function () {
            if ($(this).data('id')) return viewWaterHolder($(this).data('id'));

            // Open the tab during the click (browsers block pop-ups opened later)
            var viewWindow = window.open('', '_blank');
            withCompletedHolderId($(this), function (id) {
                var url = "{{ url('all-water') }}/" + id;
                if (viewWindow) viewWindow.location = url; else window.open(url);
            }, function () {
                if (viewWindow) viewWindow.close();
            });
        });

        $('#completedHoldersTable').on('click', '.updateCompletedWaterUser', function () {
            withCompletedHolderId($(this), updateFormWaterHolder);
        });

        $('#completedHoldersTable').on('click', '.deleteCompletedWaterUser', function () {
            var holderKey = $(this).data('key');

            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to delete this water holder?',
                text: 'All of this holder\'s water systems (H2O, Grid, Network) will be deleted.',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {
                if (!result.isConfirmed) {
                    if (result.isDenied) Swal.fire('Changes are not saved', '', 'info');
                    return;
                }

                $.ajax({
                    url: "{{ route('water-completed-users.delete') }}",
                    type: 'POST',
                    data: {_token: "{{ csrf_token() }}", holder_key: holderKey},
                    success: function (response) {
                        Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'});
                        if (tables.completed) tables.completed.ajax.reload(null, false);
                        if (tables.shared) tables.shared.ajax.reload(null, false);
                        loadWaterSummary();
                        updateCountValue();
                    },
                    error: function (xhr) {
                        Swal.fire('Cannot delete', (xhr.responseJSON && xhr.responseJSON.msg) || 'Unable to delete this water holder.', 'error');
                    }
                });
            });
        });


        function deleteWaterHolder(id, tableName, type) {

            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to delete this user?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {
                if(result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('deleteWaterUser') }}", 
                        type: 'get',
                        data: {
                            id: id,
                            type: type
                        },
                        success: function(response) {
                            if(response.success == 1) {

                                Swal.fire({
                                    icon: 'success',
                                    title: response.msg,
                                    showDenyButton: false,
                                    showCancelButton: false,
                                    confirmButtonText: 'Okay!'
                                }).then((result) => {
                                    $(tableName).DataTable().draw();
                                    updateCountValue();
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
        }

        function viewWaterHolder(id) {
            
            window.open("{{ url('all-water') }}/" + id);
        }

        function updateFormWaterHolder(id) {
            
            var url = "{{ url('all-water') }}/" + id + "/edit";
            // AJAX request
            $.ajax({
                url: 'all-water/' + id + '/editpage',
                type: 'get',
                dataType: 'json',
                success: function(response) {
                    saveWaterPageState();
                    window.open(url, "_self");
                }
            });
        }

        function viewConfirmedRequestedHolder(id) {

            // AJAX request
            $.ajax({
                url: 'water-request/' + id,
                type: 'get',
                dataType: 'json', 
                success: function(response) { 

                    $('#requestWaterModalTitle').html(" ");
                    $('#englishNameUser').html(" ");

                    if(response['household']) {

                        $('#requestWaterModalTitle').html(response['household'].english_name);
                        $('#englishNameUser').html(response['household'].english_name);
                    } else if(response['public']) {

                        $('#requestWaterModalTitle').html(response['public'].english_name);
                        $('#englishNameUser').html(response['public'].english_name);
                    }
                    
                    $('#communityUser').html(" ");
                    $('#communityUser').html(response['community'].english_name);
                    $('#meterNumberUser').html(" ");
                    $('#meterCaseUser').html(" ");
                    $('#systemTypeUser').html(" ");
                    $('#systemLimitUser').html(" ");
                    $('#installationDate').html(" ");

                    if(response['energy']) {

                        $('#meterNumberUser').html(response['energy'].meter_number);
                        if(response['meter']) $('#meterCaseUser').html(response['meter'].meter_case_name_english);
                        if(response['type'])$('#systemTypeUser').html(response['type'].name);
                        $('#systemLimitUser').html(response['energy'].daily_limit);
                        $('#installationDate').html(response['energy'].installation_date);
                    } 

                    $('#waterRequestedDate').html(" ");
                    if(response['waterRequestSystem'])$('#waterRequestedDate').html(response['waterRequestSystem'].date);
                    $('#waterRequestedType').html(" ");
                    if(response['waterRequestSystemType']) {

                        if(response['gridIntegrationType']) $('#waterRequestedType').html(response['gridIntegrationType'].name);
                        else $('#waterRequestedType').html(response['waterRequestSystemType'].type);
                    }
                    $('#waterRequestStatusCase').html(" ");
                    if(response['waterRequestStatus'])$('#waterRequestStatusCase').html(response['waterRequestStatus'].name);
                    $('#waterNewReplacement').html(" ");
                    if(response['newReplacnment'])$('#waterNewReplacement').html(response['newReplacnment'].status);
                    $('#waterRequestedCycleYear').html(" ");
                    if(response['cycleYear'])$('#waterRequestedCycleYear').html(response['cycleYear'].name);
                    $('#holderStatus').html(" ");
                    if(response['holderStatus'])$('#holderStatus').html(response['holderStatus'].status);
                    $('#referredBy').html(" ");
                    if(response['waterRequestSystem'])$('#referredBy').html(response['waterRequestSystem'].referred_by);
                    $('#systemNotesUser').html(" ");
                    if(response['waterRequestSystem'])$('#systemNotesUser').html(response['waterRequestSystem'].notes);
                }
            });
        }
    });
</script>

@endsection
