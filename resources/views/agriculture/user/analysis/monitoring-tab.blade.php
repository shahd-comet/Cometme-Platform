<div class="tab-pane fade" id="monitoring-surveys" role="tabpanel"
    aria-labelledby="monitoringSurveys-tab">
    
    <!-- Dashboard -->
    <h5 class="card-title mb-4">Agriculture Monitoring Survey</h5>

    <!-- Import Monitoring Surveys -->
    @if(in_array(
        Auth::guard('user')->user()->user_type_id,
        [1, 2, 14]
    ))
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="mb-1">
                <i class="fa-solid fa-file-import text-warning mr-2"></i>
                Import Monitoring Surveys
            </h5>
            <small class="text-muted">
                Upload an Excel file to import agriculture monitoring surveys.
            </small>
        </div>

        <div class="card-body">
            <form action="{{ route('agriculture-monitoring.import') }}"
                method="POST"
                enctype="multipart/form-data">
                @csrf
                <div class="row align-items-center">

                    <div class="col-lg-8 mb-3">
                        <label for="excel_file" class="font-weight-bold">
                            Select Excel File
                        </label>

                        <input type="file"
                            name="excel_file"
                            id="excel_file"
                            class="form-control"
                            accept=".xlsx,.xls"
                            required>

                        @error('excel_file')
                            <small class="text-danger d-block mt-2">
                                {{ $message }}
                            </small>
                        @enderror

                        <small class="text-muted d-block mt-2">
                            <i class="fa-solid fa-circle-warning mr-1"></i>
                            Supported formats: XLSX and XLS.
                        </small>
                    </div>

                    <div class="col-lg-4 mb-3">
                        <button type="submit"
                            id="workshopsImportButton"
                            class="btn btn-warning btn-block py-2">
                            <i class="fa-solid fa-cloud-arrow-up mr-2"></i>
                            Import Monitoring Surveys
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    @endif

    @foreach($agricultureMonitoringSurveys as $survey)
        @php
            // Keep these varaibles separate from the geographical filter variables.
            $communityResponses = $responsesByCommunity->get(
                $survey->question,
                collect()
            );

            $reasonResponses = $reasonsByQuestion->get(
                $survey->question,
                collect()
            );

            $timeData = $submissionsOverTime->get(
                $survey->question,
                collect()
            );

            $maxCommunityTotal = max($communityResponses->max('total') ?? 0, 1);

            $chartLabels = $timeData->pluck('submission_date')->values();
            $chartValues = $timeData->pluck('cumulative_total')->values();

            $chartId = 'submissionsChart' . $loop->index;
        @endphp

        <div class="card mb-4 shadow-sm border">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="mb-1">
                    <i class="fa-solid fa-chart-pie text-success mr-2"></i>
                    Household responses on whether the cost of animal feed has fallen, and why. 
                </h5>

                <small class="text-muted">
                    Data loaded from the KoBoToolbox export.
                </small>
            </div>
            <div class="card-body p-4">
                <div class="col-lg-8 mb-4 px-0">
                    <div class="card bg-label-success shadow-none mb-0">
                        <div class="card-body py-3">
                            <small class="text-uppercase text-muted">
                                Question
                            </small>
                            <h6 class="mb-0 mt-1">
                                {{ $survey->question }}
                            </h6>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-xl-3 col-md-6">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="mb-2 text-muted">
                                    Submissions
                                </h6>
                                <h3 class="mb-1">
                                    {{ $survey->total }}
                                </h3>
                                <small class="text-muted">
                                    from {{ $survey->enumerators_count }}
                                    {{ $survey->enumerators_count == 1 ? 'enumerator' : 'enumerators' }}
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="mb-2 text-muted">
                                    Answered Yes
                                </h6>
                                <h3 class="mb-1">
                                    {{ $survey->answered_yes_percentage }}%
                                </h3>
                                <small class="text-muted">
                                    {{ $survey->answered_yes }} of {{ $survey->total }}
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="mb-2 text-muted">
                                    Communities
                                </h6>
                                <h3 class="mb-1">
                                    {{ $survey->communities }}
                                </h3>
                                <small class="text-muted">
                                    {{ $survey->sub_regions_count }}
                                    {{ $survey->sub_regions_count == 1 ? 'sub region' : 'sub regions' }}
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="mb-2 text-muted">
                                    Unique Households
                                </h6>
                                <h3 class="mb-1">
                                    {{ $survey->unique_households }}
                                </h3>
                                <small class="text-muted">
                                    {{ $survey->duplicate_households }}
                                    {{ $survey->duplicate_households == 1
                                        ? 'flagged as duplicate'
                                        : 'flagged as duplicates' }}
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4 mt-1">
                    {{-- Responses by community --}}
                    <div class="col-xl-4 col-md-12">
                        <div class="card shadow-sm h-100">
                            <div class="card-body p-4">
                                <h5 class="mb-1">
                                    Responses by community
                                </h5>
                                <p class="text-muted mb-4">
                                    Grouped by sub region
                                </p>
                                @forelse($communityResponses as $community)
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <div class="text-truncate me-2">
                                                {{ $community->community_name }}
                                                <small class="text-muted">
                                                    · {{ $community->sub_region_name }}
                                                </small>
                                            </div>
                                            <strong>
                                                {{ $community->total }}
                                            </strong>
                                        </div>
                                        <div class="progress"
                                            style="height: 12px; background-color: #f1f3f2;">
                                            <div class="progress-bar bg-success"
                                                role="progressbar"
                                                style="width: {{ ($community->total / $maxCommunityTotal) * 100 }}%;"
                                                aria-valuenow="{{ $community->total }}"
                                                aria-valuemin="0"
                                                aria-valuemax="{{ $maxCommunityTotal }}">
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-muted">
                                        No community responses available.
                                    </p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Reasons for decrease --}}
                    <div class="col-xl-4 col-md-12">
                        <div class="card shadow-sm h-100">
                            <div class="card-body p-4">
                                <h5 class="mb-1">
                                    Reasons given
                                </h5>
                                <p class="text-muted mb-4">
                                    Multiple choice, share of "Yes" submissions
                                </p>
                                @forelse($reasonResponses as $reason)
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="me-2">
                                                {{ $reason->answer }}
                                            </span>
                                            <strong class="text-nowrap">
                                                {{ $reason->total }}
                                                &nbsp;·&nbsp;
                                                {{ $reason->percentage }}%
                                            </strong>
                                        </div>

                                        <div class="progress"
                                            style="height: 12px; background-color: #f1f3f2;">
                                            <div
                                                class="progress-bar bg-success"
                                                role="progressbar"
                                                style="width: {{ min($reason->percentage, 100) }}%;">
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-muted">
                                        No reasons recorded.
                                    </p>
                                @endforelse
                            </div>
                        </div>
                    </div>


                    {{-- Submissions over time --}}
                    <div class="col-xl-4 col-md-12">
                        <div class="card shadow-sm h-100">
                            <div class="card-body p-4">
                                <h5 class="mb-1">
                                    Submissions over time
                                </h5>
                                <p class="text-muted mb-3">
                                    Cumulative submissions
                                </p>
                                <div style="position: relative; height: 230px; width: 100%;">
                                    <canvas
                                        id="{{ $chartId }}"
                                        data-labels="{{ json_encode($chartLabels) }}"
                                        data-values="{{ json_encode($chartValues) }}">
                                    </canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach


    <!-- Geographical Filters -->
    <div class="card border-0 shadow-sm mb-4" style="margin-top:20px">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="mb-1">
                <i class="fa-solid fa-map-location-dot text-primary mr-2"></i>
                Geographical Filters
            </h5>
            <small class="text-muted">
                Filter agriculture monitoring records by location.
            </small>
        </div>

        <div class="card-body">
            <div class="row align-items-end">

                <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
                    <label for="filterByCommunity" class="font-weight-bold">
                        <i class="fa-solid fa-house text-muted mr-1"></i>
                        Community
                    </label>

                    <select class="selectpicker form-control"
                        data-live-search="true"
                        id="filterByCommunity"
                        title="Choose community...">

                        @foreach($communities as $community)
                            <option value="{{ $community->id }}">
                                {{ $community->english_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
                    <label for="filterByRegion" class="font-weight-bold">
                        <i class="fa-solid fa-map text-muted mr-1"></i>
                        Region
                    </label>

                    <select name="region_id"
                        class="selectpicker form-control"
                        data-live-search="true"
                        id="filterByRegion"
                        title="Choose region...">

                        @foreach($regions as $region)
                            <option value="{{ $region->id }}">
                                {{ $region->english_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
                    <label for="filterBySubRegion" class="font-weight-bold">
                        <i class="fa-solid fa-location-dot text-muted mr-1"></i>
                        Sub Region
                    </label>

                    <select name="sub_region_id"
                        class="selectpicker form-control"
                        data-live-search="true"
                        id="filterBySubRegion"
                        title="Choose sub region...">

                        @foreach($subRegions as $subRegion)
                            <option value="{{ $subRegion->id }}">
                                {{ $subRegion->english_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
                    <button type="button"
                        class="btn btn-outline-secondary btn-block"
                        id="clearFiltersButton">
                        <i class="fa-solid fa-rotate-left mr-1"></i>
                        Clear All Filters
                    </button>
                </div>

            </div>
        </div>
    </div>


    <table id="monitoringSurveysTable" 
        class="table table-striped data-table-agriculture-monitoring my-2">
        <thead>
            <tr>
                <th class="text-center">Agriculture Holder</th>
                <th class="text-center">Community</th>
                <th class="text-center">Region</th>
                <th class="text-center">Sub Region</th>
                <th class="text-center">Submission Time</th>
                <th class="text-center">Option</th>
            </tr>
        </thead>
        <tbody>
        </tbody>
    </table>
</div>