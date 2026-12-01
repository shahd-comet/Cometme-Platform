@extends('layouts/layoutMaster')


@section('title', 'all internet systems')


@include('layouts.all')

@section('content')


<style>
    .img-fluid:hover {
        transform: scale(1.5);
    }
    .icon-btn{ background: none; border: none; padding: 0 4px; cursor: pointer; }
    .icon-btn .fa-solid{ font-size: .9rem; }
    /* Ensure original selects are hidden when bootstrap-select wraps them (prevents duplicate visible controls) */
    .bootstrap-select > select { display: none !important; }
</style>
<p>
    <!-- <a class="btn btn-primary" data-toggle="collapse" href="#collapseEnergyUserVisualData" 
        role="button" aria-expanded="false" aria-controls="collapseEnergyUserVisualData">
        <i class="menu-icon tf-icons bx bx-show-alt"></i>
        Visualize Data
    </a> -->
    <button class="btn btn-primary" type="button" data-toggle="collapse" 
        data-target="#collapseEnergyUserExport" aria-expanded="false" 
        aria-controls="collapseEnergyUserExport">
        <i class="menu-icon tf-icons bx bx-export"></i>
        Export Data
    </button>


</p> 
<div class="collapse multi-collapse mb-4" id="collapseEnergyUserExport">

    <div class="container mb-4">

        <div class="row">

            <div class="col-md-12">

                <div class="card">

                    <div class="card-header">

                        <div class="row">

                            <div class="col-xl-10 col-lg-10 col-md-10">

                                <h5>

                                Export Internet System Report

                                    <i class='fa-solid fa-file-excel text-info'></i>

                                </h5>

                            </div>

                            <div class="col-xl-2 col-lg-2 col-md-2">

                                <fieldset class="form-group">

                                    <button class="" id="clearEnergySystemFiltersButton">

                                    <i class='fa-solid fa-eraser'></i>

                                        Clear Filters

                                    </button>

                                </fieldset>

                            </div>

                        </div>

                    </div>

                    <form method="POST" enctype='multipart/form-data' 

                        action="{{ route('internet-system.full.export') }}">

                        @csrf

                        <div class="card-body"> 

                            <div class="row">

                                <div class="col-xl-3 col-lg-3 col-md-3">

                                    <fieldset class="form-group">

                                        <label class='col-md-12 control-label'>Community</label>

                                        <select name="community_id"

                                            class="selectpicker form-control" data-live-search="true">

                                            <option disabled selected>Search Community</option>

                                            @foreach($communities as $community)

                                                <option value="{{$community->id}}">

                                                    {{$community->english_name}}

                                                </option>

                                            @endforeach

                                        </select> 

                                    </fieldset> 

                                </div>

                                <div class="col-xl-3 col-lg-3 col-md-3">

                                    <fieldset class="form-group">

                                        <label class='col-md-12 control-label'>System Type</label>

                                        <select name="energy_type_id"

                                            class="selectpicker form-control" data-live-search="true">

                                            <option disabled selected>Search System Type</option>
                                            @foreach($internetTypes as $type)

                                                <option value="{{$type->id}}">

                                                    {{$type->name}}

                                                </option>
                                            @endforeach


                                        </select> 

                                    </fieldset>

                                </div>

                                <div class="col-xl-3 col-lg-3 col-md-3">

                                    <fieldset class="form-group">

                                        <label class='col-md-12 control-label'>Installation Year</label>

                                        <select name="year_from" class="selectpicker form-control" 

                                            data-live-search="true">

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

                                    <label class='col-md-12 control-label'>Download Excel</label>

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
    <span class="text-muted fw-light">This page shows </span>Internet Systems

</h4>
<div class="card" >
<div class="container">

        <div class="card-header">

            <div class="row">

                <div class="col-xl-3 col-lg-3 col-md-3">

                    <fieldset class="form-group">

                        <label class='col-md-12 control-label'>Filter By Community</label>

                        <select name="community_id" class="form-control selectpicker" 

                            data-live-search="true" id="filterByCommunity">

                            <option value="" selected>All Communities</option>
                                @foreach($communities as $community)
                                    <option value="{{ $community->id }}">
                                        {{ $community->english_name }}
                                    </option>
                                @endforeach

                        </select> 

                    </fieldset>

                </div>

                

                <div class="col-xl-3 col-lg-3 col-md-3">

                    <fieldset class="form-group">

                        <label class='col-md-12 control-label'>Filter By System Type</label>

                        <select name="energy_type_id" id="filterByType"

                            class="selectpicker form-control" data-live-search="true">
                            <option value="" selected>All Types</option>
                                @foreach($internetTypes as $type)
                                    <option value="{{ $type->id }}">
                                        {{ $type->name }}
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

                            <option value="" selected>Filter by Year</option>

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

        </div>

        
            
    
    <ul class="nav nav-tabs mb-3" id="internetTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <a class="nav-link active" id="summary-tab" data-toggle="tab" href="#summary" role="tab" aria-controls="summary" aria-selected="true"><i class="fa-solid fa-chart-pie me-1"></i>Summary</a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link" id="all-systems-tab" data-toggle="tab" href="#all-systems" role="tab" aria-controls="all-systems" aria-selected="false"><i class="fa-solid fa-server me-1"></i>All Systems</a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link" id="returned-tab" data-toggle="tab" href="#returned-systems" role="tab" aria-controls="returned-systems" aria-selected="false"><i class="fa-solid fa-recycle me-1"></i>Removed Internet Systems</a>
    </li>
</ul>
    <div class="tab-content" id="internetTabsContent">
    <div class="tab-pane fade show active" id="summary" role="tabpanel" aria-labelledby="summary-tab">
        <div class="row mb-3">
            <div class="col-md-4">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h6 class="card-title">Total Installed Systems</h6>
                        <h3 class="card-text">{{ $totalInstalled ?? 0 }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h6 class="card-title">Total Internet Holders</h6>
                        <h3 class="card-text">{{ $totalHolders ?? 0 }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <h6 class="card-title">Returned Internet Systems</h6>
                        <h3 class="card-text">{{ $totalReturned ?? 0 }}</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="all-systems" role="tabpanel" aria-labelledby="all-systems-tab">

        <!-- <p>
            <a class="btn btn-primary" data-toggle="collapse" href="#collapseInternetSystemVisualData" 
                role="button" aria-expanded="false" aria-controls="collapseInternetSystemVisualData">
                <i class="menu-icon tf-icons bx bx-show-alt"></i>
                Visualize Data
            </a>
        </p> -->
<!-- 
        <div class="collapse multi-collapse mb-4" id="collapseInternetSystemVisualData">
            <div class="py-3 container">
                <h4 class="py-3 breadcrumb-wrapper">
                    <span class="text-muted fw-light">Network </span> Diagram
                </h4>
                <img src="/assets/images/diagram.png" class="img-fluid" alt="Responsive image">
            </div>
            <br>
        </div> -->

        <h4 class="py-3 breadcrumb-wrapper mb-4">
          <span class="text-muted fw-light">All </span> Internet Systems
        </h4>

        @if(session()->has('message'))
            <div class="row">
                <div class="alert alert-success">
                    {{ session()->get('message') }}
                </div>
            </div>
        @endif

        @include('system.internet.details')

        
            <div class="my-2">
                <div class="card-body">
                    @if(Auth::guard('user')->user()->user_type_id == 1 || 
                        Auth::guard('user')->user()->user_type_id == 2 ||
                        Auth::guard('user')->user()->user_type_id == 6 ||
                        Auth::guard('user')->user()->user_type_id == 10 ||
                        Auth::guard('user')->user()->user_type_id == 13)
                        <div>
                            <a type="button" class="btn btn-success" 
                                href="{{url('internet-system', 'create')}}">
                                Create New Internet System	
                            </a>
                            <a type="button" class="btn btn-success" 
                                href="{{url('internet-component', 'create')}}">
                                Create New Internet Components	
                            </a>
                            <form method="POST" action="{{ route('internet-system.full.export') }}" style="display:inline; margin-left:8px;">
                                @csrf
                                <button class="btn btn-info" type="submit">Export All Systems (Full)</button>
                            </form>
                        </div>
                    @endif
                    <table id="internetAllSystemsTable" class="table table-striped data-table-internet-system my-2">
                        <thead>
                            <tr>
                                <th class="text-center">System Name</th>
                                <th class="text-center">Community</th>
                                <th class="text-center">System Type</th>
                                <th class="text-center">Start Year</th>
                                <th class="text-center">Options</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        

    </div>

    <div class="tab-pane fade" id="returned-systems" role="tabpanel" aria-labelledby="returned-tab">
        <h4 class="py-3 breadcrumb-wrapper mb-4">
          <span class="text-muted fw-light">All </span>Removed Internet Systems
        </h4>  
    <div class="">
            <div class="card-body">

                    
                    <div>
                        @if(Auth::guard('user')->user()->user_type_id == 1 || 
                            Auth::guard('user')->user()->user_type_id == 2 ||
                            Auth::guard('user')->user()->user_type_id == 6 ||
                            Auth::guard('user')->user()->user_type_id == 10 ||
                            Auth::guard('user')->user()->user_type_id == 13)
                            <a class="btn btn-success" href="{{ route('internet.returns.create') }}">Create Removed Record</a>
                        @endif
                    </div>
                </div>
                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif
                <div class="table-responsive">
                    <table id="returnedInternetSystemsTable" class="table table-striped my-2">
                        <thead>
                            <tr>
                                <th>System</th>
                                <th>Community</th>
                                <th>Component</th>
                                <th>Date Returned</th>
                                <th>Options</th>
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
<script type="text/javascript">
    $(function () {
        $('.selectpicker').selectpicker();
        var table = $('.data-table-internet-system').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('internet-system.index') }}",
                data: function (d) {
                    d.community_id = $('#filterByCommunity').val() || '';
                    d.energy_type_id = $('#filterByType').val() || '';
                    d.year_from = $('#filterByYear').val() || '';
                }
            },
            columns: [
                {data: 'system_name', name: 'system_name'},
                {data: 'community_name', name: 'community_name'},
                {data: 'name', name: 'name'},
                {data: 'start_year', name: 'start_year'},
                {data: 'action'}
            ]
        });

        // redraw table when filters change
        $('#filterByCommunity, #filterByType, #filterByYear').on('changed.bs.select change', function () {
            table.draw();
        });

        // clear filters
        $('#clearFiltersButton').on('click', function (e) {
            e.preventDefault();
            $('#filterByCommunity').val('');
            $('#filterByType').val('');
            $('#filterByYear').val('');
            if (typeof $('.selectpicker').selectpicker === 'function') $('.selectpicker').selectpicker('refresh');

            // redraw main server-side table
            table.draw();

            $('#filterByCommunity, #filterByType, #filterByYear').trigger('changed.bs.select').trigger('change');

            // refresh returned systems table
            if (window.returnedInternetSystemsTable) {
                try {
                    var $rtSearch = $('#returnedInternetSystemsTable_filter input');
                    if ($rtSearch && $rtSearch.length) {
                        $rtSearch.val('');
                        $rtSearch.trigger('input');
                    }
                } catch (e) {}

                try {
                    window.returnedInternetSystemsTable.ajax.reload();
                } catch (err) {
                    window.returnedInternetSystemsTable.draw();
                }
            }
        });
    });


    // View record edit page

    $('#internetAllSystemsTable').on('click', '.updateInternetSystem',function() {
        var id = $(this).data('id');
        var url = window.location.href; 
        url = url +'/'+ id +'/edit';
        // AJAX request
        $.ajax({
            url: 'internet-system/' + id + '/editpage',
            type: 'get',
            dataType: 'json',
            success: function(response) {
                window.open(url, "_self"); 
            }
        });
    });


    // View cabinet record edit page
    
    $('#internetAllSystemsTable').on('click', '.cabinetInternetSystem', function () {
        
        var id = $(this).data('id');
        var url = window.location.origin + '/internet-system/' + id + '/cabinet';
        window.location.href = url;
    });



    // View record details

    $('#internetAllSystemsTable').on('click', '.viewInternetSystem',function() {
        var id = $(this).data('id');
        var url = window.location.href; 
        url = url +'/'+ id;


        // AJAX request
        $.ajax({
            url: 'internet-system/' + id + '/showPage',
            type: 'get',
            dataType: 'json',
            success: function(response) {

                window.open(url, "_self"); 
            }
        });
    });


    // Delete record
    
    $('#internetAllSystemsTable').on('click', '.deleteInternetSystem',function() {
        var id = $(this).data('id');


        Swal.fire({
            icon: 'warning',
            title: 'Are you sure you want to delete this system?',
            showDenyButton: true,
            confirmButtonText: 'Confirm'
        }).then((result) => {
            if(result.isConfirmed) {
                $.ajax({
                    url: "{{ route('deleteInternetSystem') }}",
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
                                $('#internetAllSystemsTable').DataTable().draw();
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

</script>

<script>
        // Initialize DataTable for returned internet systems 
    (function(){
        // Returned systems table with client-side filtering using page filters
        // expose instance on window for reliable external access
        if ($.fn.DataTable.isDataTable('#returnedInternetSystemsTable')) {
            $('#returnedInternetSystemsTable').DataTable().destroy();
        }
        window.returnedInternetSystemsTable = $('#returnedInternetSystemsTable').DataTable({
            processing: true,
            serverSide: false,
            ajax: {
                url: '{{ url('/api/internet-returns') }}',
                data: function(d) {
                    d.community_id = $('#filterByCommunity').val() || '';
                    d.energy_type_id = $('#filterByType').val() || '';
                    d.year_from = $('#filterByYear').val() || '';
                },
                dataSrc: ''
            },
            columns: [
                { data: 'system', defaultContent: '' },
                { data: 'community', defaultContent: '' },
                {
                    data: 'components_list',
                    defaultContent: '',
                    render: function(data, type, row) {
                        if (Array.isArray(data) && data.length) {
                            return data.map(function(c) {
                                return '<div class="mb-1">' + (c.type || '') + '</div>';
                            }).join('');
                        }

                        return row.components || '';
                    }
                },
                { data: 'date', defaultContent: '' },
                {
                    data: 'id',
                    defaultContent: '',
                    orderable: false,
                    searchable: false,
                    render: function(data) {
                        return '<button class="icon-btn preview-return" data-id="'+data+'" title="Preview"><i class="fa-solid fa-eye text-info"></i></button>' +
                            '<button class="icon-btn edit-return" data-id="'+data+'" title="Edit"><i class="fa-solid fa-pen text-success"></i></button>' +
                            '<button class="icon-btn delete-return" data-id="'+data+'" title="Delete"><i class="fa-solid fa-trash text-danger"></i></button>';
                    }
                }
            ],
            order: [[3, 'desc']],
            pageLength: 10,
            lengthMenu: [[10,25,50],[10,25,50]]
        });

        // refresh returned table when filters change
        $('#filterByCommunity, #filterByType, #filterByYear').on('changed.bs.select change', function () {
            if (window.returnedInternetSystemsTable) {
                try {
                    window.returnedInternetSystemsTable.ajax.reload();
                } catch (err) {
                    window.returnedInternetSystemsTable.draw();
                }
            }
        });
    })();
</script>

<script>
    const CSRF_TOKEN = '{{ csrf_token() }}';

    document.addEventListener('click', function(e) {
        const editBtn = e.target.closest('.edit-return');
        if (editBtn) {
            const id = editBtn.getAttribute('data-id');
            if (!id) return;
            window.location.href = '/internet/returns/' + id + '/edit';
            return;
        }

        const delBtn = e.target.closest('.delete-return');
        if (delBtn) {
            const id = delBtn.getAttribute('data-id');
            if (!id) return;

            Swal.fire({
                icon: 'warning',
                title: 'Delete removed record?',
                showCancelButton: true,
                confirmButtonText: 'Delete'
            }).then(function(result) {
                if (result.isConfirmed) {
                    fetch('/internet/returns/' + id, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Accept': 'application/json'
                        }
                    })
                    .then(r => r.json())
                    .then(function(res) {
                    console.log('delete response:', res);

                    if (res === 1 || res === '1' || res.success === true || res.success == 1 || res.message) {
                        Swal.fire('Deleted', 'Record removed', 'success');
                        window.returnedInternetSystemsTable.ajax.reload(null, false);
                    } else {
                        Swal.fire('Error', 'Failed to delete', 'error');
                    }
                })
            ;
                }
            })}});
</script>

<style>
    #returnPreviewModal .modal-content {
        border: 0;
        border-radius: 6px;
    }

    #returnPreviewModal .modal-header {
        border-bottom: 0;
        padding: 22px 28px 10px;
    }

    #returnPreviewModal .modal-title {
        font-weight: 700;
        color: #4b5d73;
    }

    #returnPreviewModal .timeline-event {
        padding: 18px 20px;
        border-radius: 4px;
    }

    #returnPreviewModal small {
        display: block;
        color: #a4aebb !important;
        font-size: 12px;
    }

    #returnPreviewModal h6.mb-0 {
        color: #4b5d73;
        font-size: 14px;
        font-weight: 700;
    }

    #rp_items_table thead th {
        background: #ff5757;
        color: #fff;
        border: 0;
        font-size: 12px;
        white-space: nowrap;
    }

    #rp_items_table td,
    #rp_items_table th {
        font-size: 12px;
        vertical-align: middle;
    }

    .returned-components-box {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-top: 18px;
    }

    .returned-components-line {
        border-left: 1px solid #d9dee3;
        min-height: 120px;
    }
</style>

<div class="modal fade" id="returnPreviewModal" tabindex="-1" role="dialog" aria-labelledby="returnPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="returnPreviewModalLabel">
                    <span id="rp_system_title"></span> Details
                </h5>

                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span>&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <ul class="timeline timeline-dashed mt-4">

                    <li class="timeline-item timeline-item-primary mb-4">
                        <span class="timeline-indicator timeline-indicator-primary">
                            <i class="bx bx-wifi"></i>
                        </span>

                        <div class="timeline-event">
                            <div class="timeline-header border-bottom mb-3">
                                <h6 class="mb-0">
                                    Internet System <span class="text-danger">Details</span>
                                </h6>
                            </div>

                            <div class="row">
                                <div class="col-lg-6">
                                    <ul class="list-unstyled">
                                        <li class="d-flex align-items-center text-primary mb-3">
                                            <i class="bx bx-wifi bx-sm me-3"></i>
                                            <div class="ps-3 border-start">
                                                <small>System Name</small>
                                                <h6 class="mb-0" id="rp_system"></h6>
                                            </div>
                                        </li>
                                    </ul>
                                </div>

                                <div class="col-lg-6">
                                    <ul class="list-unstyled">
                                        <li class="d-flex align-items-center text-success mb-3">
                                            <i class="bx bx-home bx-sm me-3"></i>
                                            <div class="ps-3 border-start">
                                                <small>Community</small>
                                                <h6 class="mb-0" id="rp_community"></h6>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </li>

                    <li class="timeline-item timeline-item-warning mb-4">
                        <span class="timeline-indicator timeline-indicator-warning">
                            <i class="bx bx-recycle"></i>
                        </span>

                        <div class="timeline-event">
                            <div class="timeline-header border-bottom mb-3">
                                <h6 class="mb-0">
                                    Removed System <span class="text-warning">Details</span>
                                </h6>
                            </div>

                            <div class="row">
                                <div class="col-lg-6">
                                    <ul class="list-unstyled">
                                        <li class="d-flex align-items-center text-warning mb-3">
                                            <i class="bx bx-circle bx-sm me-3"></i>
                                            <div class="ps-3 border-start">
                                                <small>Reason</small>
                                                <h6 class="mb-0" id="rp_reason"></h6>
                                            </div>
                                        </li>

                                        <li class="d-flex align-items-center text-success mb-3">
                                            <i class="bx bx-calendar-check bx-sm me-3"></i>
                                            <div class="ps-3 border-start">
                                                <small>Date Returned</small>
                                                <h6 class="mb-0" id="rp_date"></h6>
                                            </div>
                                        </li>
                                    </ul>
                                </div>

                                <div class="col-lg-6">
                                    <ul class="list-unstyled">
                                        <li class="d-flex align-items-center text-primary mb-3">
                                            <i class="bx bx-barcode bx-sm me-3"></i>
                                            <div class="ps-3 border-start">
                                                <small>Repository</small>
                                                <h6 class="mb-0" id="rp_repository"></h6>
                                            </div>
                                        </li>

                                        <li class="d-flex align-items-center text-dark mb-3">
                                            <i class="bx bx-note bx-sm me-3"></i>
                                            <div class="ps-3 border-start">
                                                <small>Notes</small>
                                                <h6 class="mb-0" id="rp_notes"></h6>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div class="returned-components-box">
                                <i class="bx bx-undo bx-sm text-primary"></i>

                                <div class="returned-components-line"></div>

                                <div class="flex-grow-1">
                                    <small class="text-muted mb-2">Returned Components</small>

                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered" id="rp_items_table">
                                            <thead>
                                                <tr>
                                                    <th>Type (Model)</th>
                                                    <th class="text-center">Quantity</th>
                                                    <th class="text-center">Units</th>
                                                    <th class="text-right">Unit Cost</th>
                                                    <th class="text-right">Total Cost</th>
                                                    <th class="text-center">Retrieved by Us</th>
                                                    <th class="text-center">Taken by Residents</th>
                                                    <th class="text-center">Damaged</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                            <tfoot></tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </li>

                </ul>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    Close
                </button>
            </div>

        </div>
    </div>
</div>
<script>
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.preview-return');
        if (!btn) return;

        var id = btn.getAttribute('data-id');
        if (!id) return;

        fetch('{{ url('/api/internet-returns') }}' + '/' + id)
            .then(function(r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function(data) {
                if (!data || data.error) {
                    alert('Failed to load details');
                    return;
                }

                var systemName = data.system || data.system_name || '';

                setText('rp_system_title', systemName);
                setText('rp_system', systemName);
                setText('rp_community', data.community || '');
                setText('rp_date', data.date || data.returned_date || '');
                setText('rp_notes', data.notes || data.comment || '');
                setText('rp_reason', data.reason || data.return_reason || '');
                setText('rp_repository', data.repository || data.repo || '');

                var items = data.items || data.components || data.components_list || [];

                if (!Array.isArray(items) && items) {
                    items = [items];
                }

                renderReturnedItems(items);

                $('#returnPreviewModal').modal('show');
            })
            .catch(function(error) {
                console.error(error);
                alert('Failed to load preview');
            });
    });

    function renderReturnedItems(items) {
        var tbody = document.querySelector('#rp_items_table tbody');
        var tfoot = document.querySelector('#rp_items_table tfoot');

        tbody.innerHTML = '';
        tfoot.innerHTML = '';

        if (!items || !items.length) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center text-muted">
                        No components found
                    </td>
                </tr>
            `;
            return;
        }

        var totalQuantity = 0;
        var totalCostOverall = 0;
        var totalRetrieved = 0;
        var totalTaken = 0;
        var totalDamaged = 0;

        items.forEach(function(item) {
            var component =
                item.type ||
                item.component_name ||
                item.component_type_label ||
                item.model ||
                item.name ||
                '';

            var quantity = parseFloat(item.quantity || 0) || 0;
            var units = parseFloat(item.units || 0) || 0;
            var unitCost = parseFloat(item.unit_cost || 0) || 0;

            var totalCost = unitCost * quantity;

            var retrieved = parseFloat(item.number_of_retrieved_by_us || 0) || 0;
            var taken = parseFloat(item.number_of_taken_by_residents || 0) || 0;
            var damaged = parseFloat(item.number_of_damaged || 0) || 0;

            totalQuantity += quantity;
            totalCostOverall += totalCost;
            totalRetrieved += retrieved;
            totalTaken += taken;
            totalDamaged += damaged;

            tbody.insertAdjacentHTML('beforeend', `
                <tr>
                    <td>${escapeHtml(component)}</td>
                    <td class="text-center">${quantity}</td>
                    <td class="text-center">${units}</td>
                    <td class="text-right">${unitCost ? formatCurrency(unitCost) : ''}</td>
                    <td class="text-right">${totalCost ? formatCurrency(totalCost) : ''}</td>
                    <td class="text-center">${retrieved}</td>
                    <td class="text-center">${taken}</td>
                    <td class="text-center">${damaged}</td>
                </tr>
            `);
        });

        tfoot.innerHTML = `
            <tr>
                <th>Total</th>
                <th class="text-center">${totalQuantity}</th>
                <th></th>
                <th></th>
                <th class="text-right">${formatCurrency(totalCostOverall)}</th>
                <th class="text-center">${totalRetrieved}</th>
                <th class="text-center">${totalTaken}</th>
                <th class="text-center">${totalDamaged}</th>
            </tr>
        `;
    }

    function setText(id, value) {
        var el = document.getElementById(id);
        if (el) el.textContent = value || '';
    }

    function formatCurrency(number) {
        return Number(number || 0).toLocaleString(undefined, {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        });
    }

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value).replace(/[&<>"']/g, function(char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[char];
        });
    }
    
</script>

@endsection
