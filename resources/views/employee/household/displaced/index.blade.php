@extends('layouts/layoutMaster')

@section('title', 'displaced households')

@include('layouts.all')

@section('content')
 
<style>
    label, input {
        display: block;
    }
    label, table {
        margin-top: 20px;
    }
</style> 

<p>
    <button class="btn btn-primary" type="button" data-toggle="collapse" 
        data-target="#collapseDisplacedHouseholdExport" aria-expanded="false" 
        aria-controls="collapseHouseholdExport">
        <i class="menu-icon tf-icons bx bx-export"></i>
        Export Data
    </button>
</p> 

<div class="collapse multi-collapse container mb-4" id="collapseDisplacedHouseholdExport">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="row">
                        <div class="col-xl-10 col-lg-10 col-md-10">
                            <h5>
                                Export Displaced Families Report 
                                <i class='fa-solid fa-file-excel text-info'></i>
                            </h5>
                        </div>

                        <div class="col-xl-2 col-lg-2 col-md-2">
                            <fieldset class="form-group">
                                <button class="" id="clearDisplacedHouseholdFiltersButton">
                                <i class='fa-solid fa-eraser'></i>
                                    Clear Filters
                                </button>
                            </fieldset>
                        </div>
                    </div>
                </div>

                <form method="POST" enctype='multipart/form-data' 
                    action="{{ route('displaced-household.export') }}">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="col-xl-3 col-lg-3 col-md-3">
                                <fieldset class="form-group">
                                    <select name="area" class="selectpicker form-control" 
                                        data-live-search="true">
                                        <option disabled selected>Search Area</option>
                                        <option value="A">Area A</option>
                                        <option value="B">Area B</option>
                                        <option value="C">Area C</option>
                                    </select> 
                                </fieldset>
                            </div>

                            <div class="col-xl-3 col-lg-3 col-md-3">
                                <fieldset class="form-group">
                                    <select class="selectpicker form-control" 
                                        data-live-search="true" 
                                        name="sub_region" required>
                                        <option disabled selected>Choose Sub Region...</option>
                                        @foreach($subRegions as $subRegion)
                                        <option value="{{$subRegion->id}}">
                                            {{$subRegion->english_name}}
                                        </option>
                                        @endforeach
                                    </select>
                                </fieldset>
                            </div> 

                            <div class="col-xl-3 col-lg-3 col-md-3">
                                <fieldset class="form-group">
                                    <select name="community" class="selectpicker form-control" 
                                        data-live-search="true">
                                        <option disabled selected>Search Old Community</option>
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
                                    <input type="date" name="date" id="displacedDate"
                                    class="form-control" title="Displacement Data from"> 
                                </fieldset>
                            </div>

                            <br><br><br>
                            <div class="col-xl-3 col-lg-3 col-md-3">
                                <fieldset class="form-group">
                                    <button class="btn btn-info" type="submit">
                                        <i class='fa-solid fa-file-excel'></i>
                                        Export Excel
                                    </button>
                                </fieldset>
                            </div>
                        </div>
                    </div>
                </form>
            </div>  
        </div>
    </div> 
</div> 


<br>
<h4 class="py-3 breadcrumb-wrapper mb-4">
All<span class="text-muted fw-light"> Displaced Families</span> 
</h4>


@if(session()->has('message'))
    <div class="row">
        <div class="alert alert-success">
            {{ session()->get('message') }}
        </div>
    </div>
@endif 


<div class="container">
    <div class="card my-2">
        <div class="card-body">
            <div class="row">
                <div class="col-xl-3 col-lg-3 col-md-3">
                    <fieldset class="form-group">
                        <label class='col-md-12 control-label'>Filter By Old Community</label>
                        <select class="selectpicker form-control" 
                            data-live-search="true" id="filterByOldCommunity">
                            <option disabled selected>Choose one...</option>
                            @foreach($communities as $community)
                                <option value="{{$community->id}}">{{$community->english_name}}</option>
                            @endforeach
                        </select> 
                    </fieldset>
                </div>
                <div class="col-xl-3 col-lg-3 col-md-3">
                    <fieldset class="form-group">
                        <label class='col-md-12 control-label'>Filter By New Region</label>
                        <select name="region_id" class="selectpicker form-control" 
                            data-live-search="true" id="filterBySubRegion">
                            <option disabled selected>Choose one...</option>
                            @foreach($subRegions as $subRegion)
                                <option value="{{$subRegion->id}}">{{$subRegion->english_name}}</option>
                            @endforeach
                        </select> 
                    </fieldset>
                </div>

                <div class="col-xl-3 col-lg-3 col-md-3">
                    <fieldset class="form-group">
                        <label class='col-md-12 control-label'>Filter By New Community</label>
                        <select  class="selectpicker form-control" 
                            data-live-search="true" id="filterByNewCommunity">
                            <option disabled selected>Choose one...</option>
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
            <ul class="nav nav-tabs" role="tablist" style="padding-top:25px">
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#displaced-summary" role="tab">
                        <i class='fas fa-list-alt me-2'></i>
                        Summary
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#displaced-households" role="tab">
                        <i class='fas fa-lightbulb me-2'></i>
                        Displaced Families
                        <span id="displacedCount" class="badge ms-2" style="background-color: #d6f7fa; color: #00cfdd;">
                        </span>
                    </a>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content mt-3">
                <!-- Summary Tab -->
                <div class="tab-pane fade show active" id="displaced-summary" role="tabpanel"
                    aria-labelledby="displaced-tab">
                    <h5 class="card-title">Summary of Displaced Families</h5>
                    <div class="row g-4"> <!-- g-4 adds spacing between cards -->
                        <!-- Total Displaced -->
                        <div class="col-sm-6 col-md-4 col-lg-3">
                            <div class="card text-center shadow-sm h-100 border-0">
                                <div class="card-body">
                                    <div class="mb-2">
                                        <i class="bi bi-people-fill fs-1 text-primary"></i> <!-- Bootstrap icon -->
                                    </div>
                                    <h5 class="card-title fw-bold">Total Displaced</h5>
                                    <p class="card-text display-4 text-primary">{{ $summary->total_displaced }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Connected to Grid -->
                        <div class="col-sm-6 col-md-4 col-lg-3">
                            <div class="card text-center shadow-sm h-100 border-0">
                                <div class="card-body">
                                    <div class="mb-2">
                                        <i class="bi bi-lightning-fill fs-1 text-success"></i>
                                    </div>
                                    <h5 class="card-title fw-bold">Connected to Grid (Moved to Town)</h5>
                                    <p class="card-text display-4 text-success">{{ $summary->connected_to_grid }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Reconnection Pending (Old) -->
                        <div class="col-sm-6 col-md-4 col-lg-3">
                            <div class="card text-center shadow-sm h-100 border-0">
                                <div class="card-body">
                                    <div class="mb-2">
                                        <i class="bi bi-clock-history fs-1 text-warning"></i>
                                    </div>
                                    <h5 class="card-title fw-bold">Reconnection Pending (Old System)</h5>
                                    <p class="card-text display-4 text-warning">{{ $summary->reconnection_pending_old }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Reconnection Pending (New) -->
                        <div class="col-sm-6 col-md-4 col-lg-3">
                            <div class="card text-center shadow-sm h-100 border-0">
                                <div class="card-body">
                                    <div class="mb-2">
                                        <i class="bi bi-clock-fill fs-1 text-info"></i>
                                    </div>
                                    <h5 class="card-title fw-bold">Reconnection Pending (Needs New System)</h5>
                                    <p class="card-text display-4 text-info">{{ $summary->reconnection_pending_new }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Reconnected -->
                        <div class="col-sm-6 col-md-4 col-lg-3">
                            <div class="card text-center shadow-sm h-100 border-0">
                                <div class="card-body">
                                    <div class="mb-2">
                                        <i class="bi bi-check-circle-fill fs-1 text-success"></i>
                                    </div>
                                    <h5 class="card-title fw-bold">Reconnected to Comet</h5>
                                    <p class="card-text display-4 text-success">{{ $summary->reconnected }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- System Retrieved -->
                        <div class="col-sm-6 col-md-4 col-lg-3">
                            <div class="card text-center shadow-sm h-100 border-0">
                                <div class="card-body">
                                    <div class="mb-2">
                                        <i class="bi bi-download fs-1 text-secondary"></i>
                                    </div>
                                    <h5 class="card-title fw-bold">System Retrieved</h5>
                                    <p class="card-text display-4 text-secondary">{{ $summary->system_retrieved }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- System Not Retrieved -->
                        <div class="col-sm-6 col-md-4 col-lg-3">
                            <div class="card text-center shadow-sm h-100 border-0">
                                <div class="card-body">
                                    <div class="mb-2">
                                        <i class="bi bi-x-circle-fill fs-1 text-danger"></i>
                                    </div>
                                    <h5 class="card-title fw-bold">System Not Retrieved</h5>
                                    <p class="card-text display-4 text-danger">{{ $summary->system_not_retrieved }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Destroyed -->
                        <div class="col-sm-6 col-md-4 col-lg-3">
                            <div class="card text-center shadow-sm h-100 border-0">
                                <div class="card-body">
                                    <div class="mb-2">
                                        <i class="bi bi-exclamation-triangle-fill fs-1 text-dark"></i>
                                    </div>
                                    <h5 class="card-title fw-bold">Destroyed</h5>
                                    <p class="card-text display-4 text-dark">{{ $summary->destroyed }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <br><hr>
                    <h5 class="card-title">Displaced Families By Region</h5> 
                    <table id="summaryTable" class="table table-bordered data-table-displaced-summary">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Region</th>
                                <th>Total Energy Holders</th>
                                <th>Total Displaced Families</th>
                                <th>Connected To Grid</th>
                                <th>Pending (Old Meter)</th>
                                <th>Pending (New Meter)</th>
                                <th>Reconnected To Comet</th>
                            </tr>
                        </thead>
                        <tbody>
                          
                        </tbody>
                    </table>
                </div>

                <!-- Installed Systems Tab -->
                <div class="tab-pane fade" id="displaced-households" role="tabpanel"
                    aria-labelledby="displacedHousehold-tab">
                    @if(Auth::guard('user')->user()->user_type_id != 7 ||
                        Auth::guard('user')->user()->user_type_id != 11)
                        <div>
                            <button type="button" class="btn btn-success" 
                                data-bs-toggle="modal" data-bs-target="#createDisplacedHousehold">
                                Create New Displaced Families	
                            </button>
                        </div>
                        @include('employee.household.displaced.create')
                    @endif
                    <table id="displacedHouseholdsTable" 
                        class="table table-striped data-table-displaced-household my-2">
                        <thead>
                            <tr>
                                <th class="text-center">Household Name</th>
                                <th class="text-center">Old Community</th>
                                <th class="text-center">New Region</th>
                                <th class="text-center">New Community</th>
                                <th class="text-center">Options</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">

    // Update the countable values
    function updateCountValue() {

        $.ajax({
            url: "{{ route('displaced-summary.counts') }}",
            type: "GET",
            success: function(response) {

                $("#displacedCount").text(response.displacedCount);
            }
        });
    }

    $(function () {

        // keep track of initialized tables
        var tables = {};

        function initSummaryTable() {

            if (tables.summary) return;
            tables.summary = $('.data-table-displaced-summary').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('displaced-summary.index') }}", 
                    type: "GET",
                    data: function(d) {

                        d.filter = $('#filterByOldCommunity').val();
                        d.second_filter = $('#filterByNewCommunity').val();
                        d.third_filter = $('#filterBySubRegion').val();
                    }
                },
                columns: [
                    {
                        className: 'details-control',
                        orderable: false,
                        data: null,
                        defaultContent: '<button class="btn btn-sm btn-outline-primary">+</button>'
                    },
                    {data: 'region', name: 'region'},
                    {data: 'total_energy_holders', name: 'total_energy_holders'},
                    {data: 'total_displaced', name: 'total_displaced'},
                    {data: 'connected_to_grid', name: 'connected_to_grid'},
                    {data: 'reconnection_pending_old', name: 'reconnection_pending_old'},
                    {data: 'reconnection_pending_new', name: 'reconnection_pending_new'},
                    {data: 'reconnected', name: 'reconnected'},
                ]
            });
        }

        function initDisplacedFamiliesTable() {

            if (tables.displacedHousehold) return;
            tables.displacedHousehold = $('.data-table-displaced-household').DataTable({
                processing: true,
                serverSide: true,
                ajax: { 
                    url: "{{ route('displaced-household.index') }}",
                    data: function (d) {

                        d.filter = $('#filterByOldCommunity').val();
                        d.second_filter = $('#filterByNewCommunity').val();
                        d.third_filter = $('#filterBySubRegion').val();
                    }
                },
                columns: [
                    {data: 'english_name', name: 'english_name'},
                    {data: 'old_community', name: 'old_community'},
                    {data: 'region', name: 'region'},
                    {data: 'new_community', name: 'new_community'},
                    {data: 'action'}
                ]
            });
        }

        initSummaryTable();
        updateCountValue();

        // This function called after deletion
        function resetDataForAllTables() {

            $('#displacedHouseholdsTable').DataTable().draw();
            updateCountValue();
        }

        // On tab shown, lazy-init the target table
        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {

            var target = $(e.target).attr('href');
            if (target == '#displaced-households') initDisplacedFamiliesTable();
            if (target == '#displaced-summary') initSummaryTable();

            if ($('.selectpicker').length && typeof $('.selectpicker').selectpicker === 'function') {

                $('.selectpicker').selectpicker('refresh');
            }
        });

        // Reload initialized tables when any filter changes
        function reloadInitializedTables() {

            if (tables.displacedHousehold) tables.displacedHousehold.ajax.reload();
            if (tables.summary) tables.summary.ajax.reload();
            updateCountValue();
        }

        $('#filterByOldCommunity, #filterBySubRegion, #filterByNewCommunity').on('change', function () {

            reloadInitializedTables();
            updateCountValue();
        });

        // Clear filters
        $(document).on('click', '#clearFiltersButton', function () {

            $('#filterBySubRegion').prop('selectedIndex', 0);
            $('#filterByNewCommunity').prop('selectedIndex', 0);
            $('#filterByOldCommunity').prop('selectedIndex', 0);
            $('.selectpicker').selectpicker('refresh');

            reloadInitializedTables();
            updateCountValue();
        });


        // This function is for displaced summary
        function formatCommunityTable(data) {

            var html = '<table class="table table-sm table-danger">';
            html += '<tr><th>Community</th><th>Total Energy Holders</th><th>Total Displaced Families</th><th>Connected To Grid</th><th>Pending Old</th><th>Pending New</th><th>Reconnected To Comet</th></tr>';
            data.forEach(function(c) {
                html += `<tr>
                    <td>${c.community}</td>
                    <td>${c.total_energy_holders}</td>
                    <td>${c.total_displaced}</td>
                    <td>${c.connected_to_grid}</td>
                    <td>${c.reconnection_pending_old}</td>
                    <td>${c.reconnection_pending_new}</td>
                    <td>${c.reconnected}</td>
                </tr>`;
            });
            html += '</table>';
            return html;
        }

        // When i clcik on the each region, it view the details
        $('#summaryTable tbody').on('click', '.details-control', function () {

            var tr = $(this).closest('tr');
            var row = tables.summary.row(tr); 

            if (row.child.isShown()) {
               
                row.child.hide();
                tr.removeClass('shown');
            } else {

                $.ajax({
                    url: '/displaced-summary/communities/' + row.data().region , 
                    type: 'GET', 
                    success: function(data) {
                        
                        row.child(formatCommunityTable(data)).show();
                        tr.addClass('shown');
                    }
                });
            }
        });

        // Edit details
        $('#displacedHouseholdsTable').on('click', '.updateDisplacedHousehold',function() {

            var id = $(this).data('id');
            var url = '/displaced-household/' + id+ '/edit';
    
            window.open(url, "_blank"); 
        });

        // View record details
        $('#displacedHouseholdsTable').on('click', '.viewDisplacedHouseholdButton', function() {

            var id = $(this).data('id');
            var url = '/displaced-household/' + id;
    
            window.open(url, "_blank"); 
        });

        // Delete record
        $('#displacedHouseholdsTable').on('click', '.deleteDisplacedHousehold', function() {

            var id = $(this).data('id');

            Swal.fire({
                icon: 'warning',
                title: 'Are you sure you want to delete this displaced household?',
                showDenyButton: true,
                confirmButtonText: 'Confirm'
            }).then((result) => {

                if(result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('deleteDisplacedHousehold') }}",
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
    });
</script>

@endsection