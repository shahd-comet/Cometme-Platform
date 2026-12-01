@php
    $pricingModal = true;
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Systems Components')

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
</style> 

<p>
    <button class="btn btn-primary" type="button" data-toggle="collapse" 
        data-target="#collapseEnergySystemExport" aria-expanded="false" 
        aria-controls="collapseEnergySystemExport">
        <i class="menu-icon tf-icons bx bx-export"></i>
        Export Data
    </button>
</p> 
 

<div class="collapse multi-collapse mb-4" id="collapseEnergySystemExport">
    <div class="container mb-4">
        <div class="row">
            <div class="col-md-6">
                <div class="card"> 
                    <div class="card-header">
                        <h5>Export all components</h5>
                    </div>
                    <div class="card-body">
                        <a href="{{ route('system-component.export') }}"
                        class="btn btn-primary">
                            <i class="fa fa-file-excel"></i>
                            Export Components
                        </a>
                    </div>
                </div>
            </div>
        </div> 
    </div>
</div>




<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">All System </span> components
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
            <div class="row mb-4">
                <!-- Service -->
                <div class="col-xl-3 col-lg-3 col-md-3">
                    <label> Filter By Service</label>
                    <select id="filterByService" class="selectpicker form-control" data-live-search="true">
                        <option value="">All Services</option>
                        @foreach($serviceTypes as $serviceType)
                            <option value="{{ $serviceType->service_name }}">
                                {{ $serviceType->service_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Category -->
                <div class="col-xl-3 col-lg-3 col-md-3">
                    <label>Filter By Category</label>
                    <select id="filterByCategory" class="form-control">
                        <option value="">All Categories</option>
                    </select>
                </div>
                <!-- Search -->
                <div class="col-xl-3 col-lg-3 col-md-3">
                    <label>Search</label>
                    <input type="text" id="componentSearch" class="form-control" placeholder="Category, Model, Serial Number...">
                </div>
            </div>

            <div class="d-flex justify-content-between mb-3">
                <h6 id="resultCount">Showing {{ count($allComponentList) }} components</h6>
                <button class="btn btn-outline-secondary btn-sm" id="clearFilters">
                    <i class="fa fa-times"></i>Clear Filters
                </button>
            </div>

            <div class="row g-2 mb-0">
                @foreach($allComponentList as $type)
                <div class="col-lg-3 col-md-4 col-sm-6 mb-3 component-item" data-service="{{ $type['service'] }}"
                    data-category="{{ $type['name'] }}" data-search="{{ $type['search'] }}">
                    <div class="card component-card shadow-sm">
                        <div class="card-body text-center">
                            <div class="component-icon mx-auto bg-label-{{$type['color']}}">
                            <i class="{{$type['icon']}} fa-2x"></i>
                            </div>
                            <h5 class="mt-3">{{$type['name']}}</h5>
                            @php
                                $badge = ['Energy'=>'warning','Water'=>'info','Internet'=>'primary','Camera'=>'danger','Agriculture'=>'success'][$type['service']] ?? 'secondary';
                            @endphp
                            <span class="badge bg-label-{{ $badge }}">{{ $type['service'] }}</span>
                                
                            
                            <h4 class="mt-2">{{$type['count']}}</h4>
                            <button
                                class="btn btn-primary btn-manage"
                                data-type="{{ Str::snake($type['name']) }}"
                                data-name="{{ $type['name'] }}">
                                <i class="fa fa-cog"></i>
                                Manage
                            </button>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <div id="noResults" class="alert alert-warning text-center mt-3" style="display:none;">
                <i class="fa fa-search"></i>No components found.
            </div>
        </div>
    </div>
</div> 


<div class="modal fade" id="componentModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            Loading...
        </div>
    </div>
</div>

<script>
 
    const serviceMap = {
        "Electricity": "Energy",
        "Water": "Water",
        "Internet": "Internet",
        "Agriculture": "Agriculture"
    };

    const componentCategories = @json(
        collect($allComponentList)
            ->groupBy('service')
            ->map(function ($items) {
                return $items->pluck('name')->values();
            })
    );

    $(document).ready(function(){

        $('#filterByService').change(function() {

            let service = $(this).val();

            // Convert Electricity -> Energy
            service = serviceMap[service] ?? service;

            let categorySelect = $('#filterByCategory');
            categorySelect.empty();

            categorySelect.append('<option value="">All Categories</option>');

            if (service && componentCategories[service]) {

                componentCategories[service].forEach(function(category) {

                    categorySelect.append(
                        `<option value="${category}">${category}</option>`
                    );
                });

            }

            categorySelect.selectpicker('refresh');

            filterComponents();
        });

        $('#filterByCategory').change(function() {

            filterComponents();
        });

        $('#componentSearch').keyup(function() {

            filterComponents();
        });
    });


    function filterComponents() {

        let search = $('#componentSearch').val().toLowerCase();
        let service = $('#filterByService').val();
        service = serviceMap[service] ?? service;
        let category = $('#filterByCategory').val();

        $('.component-item').each(function() {

            let item = $(this);
            let itemService = item.data('service');
            let itemCategory = item.data('category');
            let itemSearch = item.data('search').toString().toLowerCase();

            let matchSearch = itemSearch.includes(search);
            let matchService = !service || itemService === service;
            let matchCategory = !category || itemCategory === category;

            if(matchSearch && matchService && matchCategory) {

                item.show();
            } else {

                item.hide();
            }
        });

        let visible = $('.component-item:visible').length;
        let total = $('.component-item').length;

        $('#resultCount').text(
            `Showing ${visible} of ${total} categories`
        );

        if (visible === 0) { $('#noResults').show(); } 
        else { $('#noResults').hide(); }
    }

    $('#clearFilters').click(function(){

        $('#componentSearch').val('');

        $('#filterByService').val('').selectpicker('refresh');
        $('#filterByCategory').val('').selectpicker('refresh');
        $('#filterByCategory').append('<option value="">All Categories</option>');

        filterComponents();
    });

    // Manage components
    $(document).on('click', '.btn-manage', function () {

        let type = $(this).data('type');
        $('#componentModal').modal('show');
        $('#componentModal .modal-body').html(`
            <div class="text-center p-5">
                <div class="spinner-border"></div>
            </div>
        `);

        $.ajax({
            url: '/system-component/type/' + type,
            type: 'GET',

            success: function (response) {

                $('#componentModal .modal-content').html(response);
            },

            error: function () {

                $('#componentModal .modal-body').html(`
                    <div class="alert alert-danger">
                        Unable to load data.
                    </div>
                `);
            }
        });
    });

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });

    // Shows ALL validation errors, and a clear message for any other error
    function showAjaxErrors(xhr, fallback) {
        const esc = s => $('<div>').text(s).html();
        let html;

        if (xhr.status === 422 && xhr.responseJSON?.errors) {
            const msgs = Object.values(xhr.responseJSON.errors).flat();
            html = '<ul style="text-align:left;margin:0;padding-left:18px">' +
                msgs.map(m => `<li>${esc(m)}</li>`).join('') + '</ul>';
        } else if (xhr.status === 419) {
            html = 'Your session expired. Please refresh the page and try again.';
        } else {
            html = esc(xhr.responseJSON?.message || fallback) + ` (error ${xhr.status})`;
        }

        Swal.fire({
            target: '#componentModal',
            icon: 'error',
            title: 'Please fix the following',
            html: html,
            confirmButtonText: 'Okay!'
        });
    }

</script>
@endsection