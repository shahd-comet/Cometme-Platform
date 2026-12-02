@extends('layouts/layoutMaster')

@section('title', 'agriculture analysis')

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
        data-target="#collapseAgricultureAnalysisExport" aria-expanded="false" 
        aria-controls="collapseAgricultureExport">
        <i class="menu-icon tf-icons bx bx-export"></i>
        Export Data
    </button>
</p> 
 
<div class="collapse multi-collapse container mb-4" id="collapseAgricultureAnalysisExport">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="row">
                        <div class="col-xl-10 col-lg-10 col-md-10">
                            <h5>
                                Export Agriculture Analysis Report 
                                <i class='fa-solid fa-file-excel text-info'></i>
                            </h5>
                        </div>

                        <div class="col-xl-2 col-lg-2 col-md-2">
                            <fieldset class="form-group">
                                <button class="" id="clearAgricultureAnalysisFiltersButton">
                                <i class='fa-solid fa-eraser'></i>
                                    Clear Filters
                                </button>
                            </fieldset>
                        </div>
                    </div>
                </div>

                <form method="POST" enctype='multipart/form-data' 
                    action="{{ route('agriculture-analysis.export') }}">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="col-xl-3 col-lg-3 col-md-3">
                                <fieldset class="form-group">
                                    <label class="control-label">File Type</label>
                                    <select name="file_type" class="selectpicker form-control"   id="fileType"
                                        data-live-search="true">
                                        <option disabled selected>Select Type</option>
                                        <option value="monitoring_tracker">Agriculture Monitoring Tracker</option>
                                        <option value="water_sampling">Water Sampling</option>
                                        <option value="farmer_survey">Farmer Surveys "USS"</option>
                                        <option value="monitoring_survey">Monitoring Surveys "KOBO"</option>
                                    </select> 
                                </fieldset>
                            </div>
                            <div id="cohertDates" style="display:none;" class="row col-xl-6 col-lg-6 col-md-6">
                                <div class="col-xl-6 col-lg-6 col-md-6">
                                    <fieldset class="form-group">
                                        <label class="control-label">Cohort Date 1</label>
                                        <input type="date" class="form-control" name="date_from">
                                    </fieldset>
                                </div>
                                <div class="col-xl-6 col-lg-6 col-md-6">
                                    <fieldset class="form-group">
                                        <label class="control-label">Cohort Date 2</label>
                                        <input type="date" class="form-control" name="date_to">
                                    </fieldset>
                                </div>
                            </div>

                            <div class="col-xl-3 col-lg-3 col-md-3">
                                <fieldset class="form-group">
                                    <label class="control-label">Export Button</label>
                                    <button class="btn btn-info" type="submit">
                                        <i class="fa-solid fa-file-excel"></i>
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
All <span class="text-muted fw-light">Agriculture Analysis</span> 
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
               
            </div>
            <!-- Tabs Navigation -->
            <ul class="nav nav-tabs" role="tablist" style="padding-top:25px">
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#summary" role="tab">
                        <i class='fas fa-chart-pie me-2 text-primary'></i>
                        Summary
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#agriculture-water-sampling" role="tab">
                        <i class='fas fa-water me-2 text-info'></i>
                        Water Sampling
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#farmer-surveys" role="tab">
                        <i class='fas fa-tractor me-2 text-success'></i>
                        Farmer Surveys "USS"
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#monitoring-surveys" role="tab">
                        <i class='fas fa-poll me-2 text-danger'></i>
                        Monitoring Surveys "KOBO"
                    </a>
                </li> 
            </ul>

            <!-- Tab Content -->
            <div class="tab-content mt-3">
                <!-- Summary Tab -->
                @include('agriculture.user.analysis.summary-tab')

                <!-- Water Sampling Tab "Shahd"-->
                <div class="tab-pane fade" id="agriculture-water-sampling" role="tabpanel"
                    aria-labelledby="waterSampling-tab">
                    @include('agriculture.user.analysis.analysis', $samplingAnalysis)
                </div>

                <!-- Farmer Surveys Tab "Shahd" -->
                @include('agriculture.user.analysis.farmer-survey-tab')
                
                <!-- Monitoring Surveys Tab "Leqa" -->
                @include('agriculture.user.analysis.monitoring-tab')
            </div>
        </div>
    </div>
</div>

@include('agriculture.user.analysis.details-monitoring')
<!-- This script is for the chart -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('canvas[id^="submissionsChart"]').forEach(function (canvas) {
        const labels = JSON.parse(canvas.dataset.labels || '[]');
        const values = JSON.parse(canvas.dataset.values || '[]');

        new Chart(canvas, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    borderColor: '#317653',
                    backgroundColor: 'rgba(49, 118, 83, 0.08)',
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: '#317653',
                    tension: 0.15,
                    fill: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        },
                        grid: {
                            color: '#e5e7eb'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    });
});
</script>


<script type="text/javascript">

    $(document).ready(function () {

        $('#fileType').on('change', function () {

            if ($(this).val() === 'monitoring_tracker') {

                $('#cohertDates').show();
            } else {
                
                $('#cohertDates').hide();
            }
        });
    });
    
    
    $(function () {

        var tables = {};

        function initMonitoringSurveysTable() {

            if (tables.monitoringSurveys) return;
            tables.monitoringSurveys = $('.data-table-agriculture-monitoring').DataTable({
                processing: true,
                serverSide: true,
                ajax: { 
                    url: "{{ route('agriculture-monitoring.index') }}",
                    data: function (d) {

                        d.filter = $('#filterByCommunity').val();
                        d.second_filter = $('#filterByRegion').val();
                        d.third_filter = $('#filterBySubRegion').val();
                    }
                },
                columns: [
                    {
                        data: 'english_name',
                        name: 'households.english_name',

                        render: function (data, type, row) {

                            if (type !== 'display') {
                                return data;
                            }

                            let householdName = $('<div>').text(data ?? '').html();

                            if (row.is_duplicate == 1) {

                                householdName += `
                                    <span class="badge bg-label-warning ms-2"
                                        title="This household has multiple monitoring survey submissions">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                        Possible duplicate
                                    </span>
                                `;
                            }

                            return householdName;
                        }
                    },
                    {data: 'community', name: 'community'},
                    {data: 'region', name: 'region'},
                    {data: 'sub_region', name: 'sub_region'},
                    {data: 'submission_time', name: 'submission_time'},
                    {data: 'action', name: 'action'}
                ]
            });
        }

        // This function called after deletion
        function resetDataForAllTables() {

            $('#monitoringSurveyssTable').DataTable().draw();
        }

        // On tab shown, lazy-init the target table
        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {

            var target = $(e.target).attr('href');
            if (target == '#monitoring-surveys') initMonitoringSurveysTable();

            if ($('.selectpicker').length && typeof $('.selectpicker').selectpicker === 'function') {

                $('.selectpicker').selectpicker('refresh');
            }
        });

        // Reload initialized tables when any filter changes
        function reloadInitializedTables() {

            if (tables.monitoringSurveys) tables.monitoringSurveys.ajax.reload();
            if (tables.summary) tables.summary.ajax.reload();
        }

        $('#filterByCommunity, #filterByRegion, #filterBySubRegion').on('changed.bs.select change', function () {

            tables.monitoringSurveys.ajax.reload();
        });

        // Clear filters
        $(document).on('click', '#clearFiltersButton', function () {

            $('#filterBySubRegion').prop('selectedIndex', 0);
            $('#filterByCommunity').prop('selectedIndex', 0);
            $('#filterRegion').prop('selectedIndex', 0);
            $('.selectpicker').selectpicker('refresh');

            reloadInitializedTables();
        });

        // View record details for monitoring surveys
        $('#monitoringSurveysTable').on('click', '.viewMonitoringSurveyButton',function() {
            var id = $(this).data('id');
        
            // AJAX request
            $.ajax({
                url: '/agriculture-monitoring/' + id,
                type: 'get',
                dataType: 'json',
                success: function(response) { 

                    $('#monitoringSurveyModalTitle').html(" ");
                    $('#monitoringSurveyModalTitle').html(response['household'].english_name);

                    // Main holder
                    $('#englishNameUser').html('');
                    $('#englishNameUser').html(response['household'].english_name);
                    $('#englishNameUser').html(response['household'].english_name)
                        .css({
                            'cursor': 'pointer',
                            'color': '#0d6efd',
                            'text-decoration': 'underline',
                            'text-underline-offset': '3px',
                            'font-weight': '500'
                        })
                        .attr('title', 'Click to view agriculture user profile')
                        .on('click', function () {
                            window.open(
                                '/agriculture-user/' + response['agricultureMonitoring'].agriculture_holder_id,
                                '_blank'
                            );
                        });

                    $('#communityUser').html(" ");
                    $('#communityUser').html(response['community'].english_name);

                    $('#questionMonitoringSurvey').html(" ");
                    $('#questionMonitoringSurvey').html(response['agricultureMonitoring'].question);

                    $('#answerMonitoringSurvey').html(" ");
                    $('#answerMonitoringSurvey').html(response['agricultureMonitoring'].answer);

                    $('#submissionTimeMonitoringSurvey').html(" ");
                    $('#submissionTimeMonitoringSurvey').html(response['agricultureMonitoring'].submission_time);

                    $('#notesMonitoringSurvey').html(" ");
                    $('#notesMonitoringSurvey').html(response['agricultureMonitoring'].notes);

                     $('#reasonsMonitoringSurvey').html(" ");
                    if(response['agricultureMonitoringAnswers'] != []) {

                        for (var i = 0; i < response['agricultureMonitoringAnswers'].length; i++) {

                            $("#reasonsMonitoringSurvey").append(
                            '<ul><li>'+ response['agricultureMonitoringAnswers'][i].answer + '</li></ul>' );  
                        }
                    }

                    $('#submissionByMonitoringSurvey').html(" ");
                    $('#submissionByMonitoringSurvey').html(response['user'].name);
                }
            });
        }); 

    });
</script>

@endsection
