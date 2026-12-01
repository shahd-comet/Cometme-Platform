@extends('layouts/layoutMaster')

@section('title', 'Create Agriculture Holder')

@section('vendor-style')
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />

<style>
/* Select2 + form controls */
.select2-container--bootstrap-5 .select2-selection--single,
.select2-container--bootstrap-5 .select2-selection--multiple {
    border: 1px solid #d9dee3 !important;
    border-radius: 0.375rem !important;
    font-size: 0.875rem;
    line-height: 1.5;
    transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    background-color: #fff !important;
}

.select2-container--bootstrap-5 .select2-selection--single {
    min-height: 38px !important;
    height: 38px !important;
    padding: 8px 12px !important;
}

.select2-container--bootstrap-5 .select2-selection--multiple {
    min-height: 38px !important;
    padding: 2px 6px !important;
}

.select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__rendered {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    padding: 0 !important;
    margin: 0;
}

.select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice {
    margin-top: 2px !important;
    border-radius: 0.25rem !important;
}

.form-select {
    padding-right: 30px !important;
    border: 1px solid #d9dee3 !important;
}

.select2-container--bootstrap-5 .select2-selection--single:focus,
.select2-container--bootstrap-5.select2-container--focus .select2-selection--single,
.select2-container--bootstrap-5.select2-container--focus .select2-selection--multiple {
    border-color: #86b7fe !important;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25) !important;
}

.select2-container--bootstrap-5 .select2-selection__rendered {
    padding: 0 !important;
    color: #212529;
    line-height: 22px !important;
}

.select2-container--bootstrap-5 .select2-selection__arrow {
    height: 36px !important;
    right: 8px !important;
}

.select2-dropdown {
    border: 1px solid #d9dee3 !important;
    border-radius: 0.375rem !important;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
}

.select2-container--bootstrap-5 .select2-results__option {
    padding: 8px 12px;
    font-size: 0.875rem;
}

.select2-container--bootstrap-5 .select2-results__option--highlighted {
    background-color: #0d6efd !important;
    color: #fff !important;
}

.select2-container--bootstrap-5 .select2-results__option--selected {
    background-color: #e7f3ff !important;
    color: #0d6efd !important;
}

/* Enhanced form styling */
.form-label {
    font-weight: 500;
    color: #495057;
    margin-bottom: 0.5rem;
}

.form-control:focus,
.form-select:focus {
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}

/* Card enhancements */
.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid rgba(0, 0, 0, 0.125);
}

/* Section headers */
.section-header {
    font-size: 1rem;
    font-weight: 600;
    color: #495057;
    border-bottom: 2px solid #e9ecef;
    padding-bottom: 0.5rem;
    margin-bottom: 1rem;
}

/* Loading state for dropdowns */
.select2-container--loading .select2-selection__rendered:after {
    content: " Loading...";
    color: #6c757d;
    font-style: italic;
}

.auto-load-indicator {
    font-size: 0.75rem;
    font-weight: normal;
    color: #6c757d;
}

.auto-selected .select2-selection--single {
    border-color: #28a745 !important;
    background-color: #f8fff9 !important;
}

/* Loading animation for select boxes */
.loading-households .select2-selection--single {
    border-color: #007bff !important;
    background-color: #f0f8ff !important;
    position: relative;
}

.loading-households .select2-selection__rendered {
    color: #007bff !important;
}

@keyframes pulse-loading {
    0% { opacity: 0.6; }
    50% { opacity: 1; }
    100% { opacity: 0.6; }
}

.loading-households .select2-selection--single {
    animation: pulse-loading 1.5s ease-in-out infinite;
}

/* Ensure systems display has no list markers if any lists are used */
#systems-breakdown,
#systems-breakdown ul {
    list-style-type: none;
    margin: 0;
    padding: 0;
}

#systems-breakdown li {
    list-style: none;
}
/* Hide inline Select2 search input in multi-select until dropdown is open */
.select2-container--bootstrap-5 .select2-selection--multiple .select2-search--inline {
    margin: 0;
    padding: 0;
}

.select2-container--bootstrap-5 .select2-selection--multiple .select2-search__field {
    width: 1px !important;
    min-width: 1px !important;
    padding: 0 !important;
    border: 0 !important;
    outline: 0 !important;
    box-shadow: none !important;
    background: transparent !important;
    color: transparent !important;
    caret-color: transparent !important;
}

.select2-container--bootstrap-5.select2-container--open .select2-search__field,
.select2-container--open .select2-search__field {
    color: #212529 !important;
    caret-color: auto !important;
    width: 150px !important;
    min-width: 150px !important;
}
</style>
@endsection

@section('vendor-script')
<script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
@endsection

@section('content')

<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">Agriculture Holders / </span> Create
</h4>

@if(session()->has('error'))
    <div class="alert alert-danger">
        {{ session()->get('error') }}
    </div>
@endif

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Create New Agriculture Holder</h5>
                <p class="card-text text-muted">
                    <i class="fa-solid fa-info-circle"></i> Fill in the agriculture holder information
                </p>
            </div>

            <div class="card-body">
                <div class="alert alert-info mb-4">
                    <h6 class="alert-heading">
                        <i class="bx bx-info-circle me-2"></i>Automatic System Configuration
                    </h6>
                    <p class="mb-2">When creating a new agriculture holder:</p>
                    <ul class="mb-0">
                        <li>Status will be automatically set to <strong>"Requested"</strong></li>
                        <li>Azolla units will be calculated as <strong>1 unit per 25 sheep</strong></li>
                        <li>Existing agriculture systems will be assigned based on herd size</li>
                        <li>Systems will be selected from available Azolla 20, 50, and 100 unit systems</li>
                    </ul>
                </div>

                <form action="{{ route('agriculture-user.store') }}" method="POST">
                    @csrf

                    <div class="mb-4">
                        <h6 class="section-header">Basic Information</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <label class="form-label" for="community_id">
                                    Community <span class="text-danger">*</span>
                                    <small class="text-muted ms-1">(Auto-loads households)</small>
                                </label>
                                <select class="form-select @error('community_id') is-invalid @enderror"
                                        id="community_id"
                                        name="community_id"
                                        data-placeholder="Select Community"
                                        required>
                                    <option value="">Select Community</option>
                                    @foreach($communities as $community)
                                        <option value="{{ $community->id }}"
                                            {{ old('community_id') == $community->id ? 'selected' : '' }}>
                                            {{ $community->english_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('community_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="household_id">
                                    Household <span class="text-danger">*</span>
                                    <small class="text-muted ms-1">(Auto-populated)</small>
                                </label>
                                <select class="form-select @error('household_id') is-invalid @enderror"
                                        id="household_id"
                                        name="household_id"
                                        required
                                        data-placeholder="Select Household">
                                    <option value="" disabled selected>Select Community First</option>
                                </select>
                                @error('household_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="requested_date">Requested Date</label>
                                <input type="date"
                                       class="form-control @error('requested_date') is-invalid @enderror"
                                       id="requested_date"
                                       name="requested_date"
                                       value="{{ old('requested_date', date('Y-m-d')) }}">
                                @error('requested_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">
                                    <small class="text-muted">Date when the agriculture system was requested</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="section-header">Installation Details</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label" for="agriculture_installation_types_id">Type of Installation</label>
                                <select class="form-select @error('agriculture_installation_types_id') is-invalid @enderror"
                                        id="agriculture_installation_types_id"
                                        data-placeholder="Select Installation Type"
                                        name="agriculture_installation_types_id">
                                    <option value="">Select Installation Type</option>
                                    @if(!empty($agricultureInstallationTypes) && count($agricultureInstallationTypes) > 0)
                                        @foreach($agricultureInstallationTypes as $inst)
                                            <option value="{{ $inst->id }}"
                                                {{ old('agriculture_installation_types_id') == $inst->id ? 'selected' : '' }}>
                                                {{ $inst->english_name ?? $inst->arabic_name ?? ('#' . $inst->id) }}
                                            </option>
                                        @endforeach
                                    @else
                                        <option value="" disabled>No installation types available</option>
                                    @endif
                                </select>
                                @error('agriculture_installation_types_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="agriculture_system_cycle_id">System Cycle</label>
                                <select class="form-select @error('agriculture_system_cycle_id') is-invalid @enderror"
                                        id="agriculture_system_cycle_id"
                                        data-placeholder="Select Cycle"
                                        name="agriculture_system_cycle_id">
                                    <option value="">Select System Cycle</option>
                                    @foreach($agricultureSystemCycles as $cycle)
                                        <option value="{{ $cycle->id }}"
                                            {{ old('agriculture_system_cycle_id') == $cycle->id ? 'selected' : '' }}>
                                            {{ $cycle->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('agriculture_system_cycle_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="section-header">Select Systems (Optional)</h6>
                        <p class="text-muted">Choose one or more existing systems to assign to this holder.</p>
                        <div class="row">
                            <div class="col-12">
                                <label class="form-label" for="selected_system_ids">Agriculture System</label>
                                <select class="form-select @error('selected_system_ids') is-invalid @enderror"
                                        id="selected_system_ids"
                                        name="selected_system_ids[]"
                                        multiple>

                                    <option></option>

                                    @foreach($agricultureSystems as $sys)
                                        <option value="{{ $sys->id }}"
                                            {{ collect(old('selected_system_ids', []))->contains($sys->id) ? 'selected' : '' }}>
                                            {{ $sys->name ?? optional($sys->azollaType)->name ?? 'System #' . $sys->id }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('selected_system_ids')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>

                        <div id="main-system-contributions" class="row mt-3"></div>
                    </div>

                    <div class="mb-4">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label" for="size_of_herds">
                                    Size of Herds (Total Sheep) <span class="text-danger">*</span>
                                </label>
                                <input type="number"
                                       class="form-control @error('size_of_herds') is-invalid @enderror"
                                       id="size_of_herds"
                                       name="size_of_herds"
                                       value="{{ old('size_of_herds') }}"
                                       min="0"
                                       placeholder="Enter total number of sheep"
                                       required>
                                @error('size_of_herds')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- <div class="col-md-6">
                                <label class="form-label" for="size_of_herds">
                                    Size of Herds (Total Sheep) <span class="text-danger">*</span>
                                </label>
                                <input type="number"
                                       class="form-control @error('size_of_herds') is-invalid @enderror"
                                       id="size_of_herds"
                                       name="size_of_herds"
                                       value="{{ old('size_of_herds') }}"
                                       min="1"
                                       placeholder="Enter total number of sheep"
                                       required>
                                @error('size_of_herds')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-4" id="calculated-systems" style="display: none;">
                        <div class="card border-0 bg-light">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-2 me-3">
                                        <i class="bx bx-calculator text-primary"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1 text-primary">System Assignment</h6>
                                        <small class="text-muted">These existing systems will be assigned to the user</small>
                                    </div>
                                </div>
                                <div id="systems-breakdown">
                                    <p class="text-muted mb-0">Enter herd size to see calculated systems</p>
                                </div>
                            </div>
                        </div> -->
                    </div>

                    <div class="m-4">
                        <h6 class="section-header">Sharing Information</h6>
                        <div class="form-check">
                            <input class="form-check-input"
                                   type="checkbox"
                                   id="shared_herd"
                                   name="shared_herd"
                                   {{ old('shared_herd') ? 'checked' : '' }}>
                            <label class="form-check-label" for="shared_herd">
                                Have you shared your Mixing Machine with others?
                            </label>
                        </div>

                        <div id="shared_herd_details" style="display: {{ old('shared_herd') ? 'block' : 'none' }};">
                            <div class="mt-3">
                                <label class="form-label" for="number_of_people">Number of Households</label>
                                <input type="number"
                                       class="form-control"
                                       id="number_of_people"
                                       name="number_of_people"
                                       min="0"
                                       value="{{ old('number_of_people') }}"
                                       placeholder="Enter number of households">
                            </div>

                            <div id="shared_people_details" class="mt-3"></div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="section-header">Additional Animals (Optional)</h6>
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label" for="size_of_goat">Number of Goats</label>
                                <input type="number"
                                       class="form-control @error('size_of_goat') is-invalid @enderror"
                                       id="size_of_goat"
                                       name="size_of_goat"
                                       value="{{ old('size_of_goat') }}"
                                       min="0"
                                       placeholder="Enter number of goats">
                                @error('size_of_goat')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label" for="size_of_cow">Number of Cows</label>
                                <input type="number"
                                       class="form-control @error('size_of_cow') is-invalid @enderror"
                                       id="size_of_cow"
                                       name="size_of_cow"
                                       value="{{ old('size_of_cow') }}"
                                       min="0"
                                       placeholder="Enter number of cows">
                                @error('size_of_cow')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label" for="size_of_camel">Number of Camels</label>
                                <input type="number"
                                       class="form-control @error('size_of_camel') is-invalid @enderror"
                                       id="size_of_camel"
                                       name="size_of_camel"
                                       value="{{ old('size_of_camel') }}"
                                       min="0"
                                       placeholder="Enter number of camels">
                                @error('size_of_camel')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label" for="size_of_chicken">Number of Chickens</label>
                                <input type="number"
                                       class="form-control @error('size_of_chicken') is-invalid @enderror"
                                       id="size_of_chicken"
                                       name="size_of_chicken"
                                       value="{{ old('size_of_chicken') }}"
                                       min="0"
                                       placeholder="Enter number of chickens">
                                @error('size_of_chicken')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="section-header">Area & Contribution Details</h6>
                        <div class="col-12 mb-3">
                            <label class="form-label" for="area_of_installation">Which area will you build the system in?</label>
                            <select id="area_of_installation"
                                    name="area_of_installation"
                                    data-placeholder="Select Area"
                                    class="form-select @error('area_of_installation') is-invalid @enderror">
                                <option value="">Select area</option>
                                <option value="A" {{ old('area_of_installation') == 'A' ? 'selected' : '' }}>A</option>
                                <option value="B" {{ old('area_of_installation') == 'B' ? 'selected' : '' }}>B</option>
                                <option value="C" {{ old('area_of_installation') == 'C' ? 'selected' : '' }}>C</option>
                            </select>
                            @error('area_of_installation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-12 mb-2">
                                <label class="form-label">Choose Area Type</label>
                                <div class="d-flex gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input"
                                               type="radio"
                                               name="area_type"
                                               id="area_type_area"
                                               value="area"
                                               {{ old('area_type', 'area') == 'area' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="area_type_area">Area</label>
                                    </div>

                                    <div class="form-check">
                                        <input class="form-check-input"
                                               type="radio"
                                               name="area_type"
                                               id="area_type_alternative"
                                               value="alternative"
                                               {{ old('area_type') == 'alternative' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="area_type_alternative">Alternative area</label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4 area-number-col" style="display: {{ old('area_type', 'area') == 'area' ? 'block' : 'none' }};">
                                <label class="form-label" for="area">Area</label>
                                <input type="number"
                                       step="0.01"
                                       class="form-control @error('area') is-invalid @enderror"
                                       id="area"
                                       name="area"
                                       value="{{ old('area') }}"
                                       placeholder="Enter area">
                                @error('area')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-8 alternative-area-col" style="display: {{ old('area_type') == 'alternative' ? 'block' : 'none' }};">
                                <label class="form-label" for="alternative_area">Alternative Area</label>
                                <textarea class="form-control @error('alternative_area') is-invalid @enderror"
                                          id="alternative_area"
                                          name="alternative_area"
                                          rows="2"
                                          placeholder="Enter alternative area">{{ old('alternative_area') }}</textarea>
                                @error('alternative_area')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="section-header">Additional Information</h6>
                        <div class="row">
                            <div class="col-12">
                                <label class="form-label" for="notes">Notes</label>
                                <textarea class="form-control @error('notes') is-invalid @enderror"
                                          id="notes"
                                          name="notes"
                                          rows="4"
                                          placeholder="Enter any additional notes...">{{ old('notes') }}</textarea>
                                @error('notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('agriculture-user.index') }}" class="btn btn-outline-secondary">
                            <i class="bx bx-x me-1"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bx bx-check me-1"></i>Create Agriculture Holder
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@section('page-script')
<script>
var agricultureSystemsById = {};
@foreach($agricultureSystems as $system)
    agricultureSystemsById[{{ $system->id }}] = {!! json_encode(
        $system->name
        ?? optional($system->azollaType)->name
        ?? ('System #' . $system->id)
    ) !!};
@endforeach

var oldSystemContributionAmounts =
    {!! json_encode(old('system_contribution_amounts', [])) !!};
var systemContributionValues = Object.assign(
    {},
    oldSystemContributionAmounts
);

var householdsByCommunity = {};
var householdsById = {};
@foreach($households as $household)
    householdsByCommunity[{{ $household->community_id }}] = householdsByCommunity[{{ $household->community_id }}] || [];
    householdsByCommunity[{{ $household->community_id }}].push({
        id: {{ $household->id }},
        name: {!! json_encode($household->english_name) !!},
        size_of_herd: {!! json_encode($household->size_of_herd) !!}
    });

    householdsById[{{ $household->id }}] = {
        id: {{ $household->id }},
        community_id: {{ $household->community_id }},
        name: {!! json_encode($household->english_name) !!},
        size_of_herd: {!! json_encode($household->size_of_herd) !!}
    };
@endforeach

$(document).ready(function() {
    function renderMainSystemContributions() {
        var selectedSystemIds = $('#selected_system_ids').val() || [];
        var $container = $('#main-system-contributions');

        $container.find('.main-system-contribution-input').each(function() {
            systemContributionValues[$(this).data('system-id')] =
                $(this).val();
        });

        $container.empty();

        selectedSystemIds.forEach(function(systemId) {
            var systemName =
                agricultureSystemsById[systemId]
                || ('System #' + systemId);

            var contributionAmount =
                systemContributionValues[systemId] ?? '';

            $container.append(`
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="system_contribution_${systemId}">
                        ${systemName} Contribution Amount
                    </label>

                    <input type="number"
                           class="form-control main-system-contribution-input"
                           id="system_contribution_${systemId}"
                           name="system_contribution_amounts[${systemId}]"
                           data-system-id="${systemId}"
                           min="0"
                           step="0.01"
                           value="${contributionAmount}"
                           placeholder="Enter contribution amount">
                </div>
            `);
        });
    }

    function initSelect2($el) {
        if (!$el || !$el.length) return;

        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }

        var placeholder = $el.data('placeholder') || '';
        var isMultiple = $el.prop('multiple');

        $el.select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: !isMultiple,
            placeholder: placeholder,
            minimumResultsForSearch: 5,
            escapeMarkup: function(markup) { return markup; }
        });
    }

    $('.form-select').each(function() {
        initSelect2($(this));
    });

    function setAreaVisibility() {
        var type = $('input[name="area_type"]:checked').val() || 'area';

        if (type === 'alternative') {
            $('.area-number-col').hide();
            $('.alternative-area-col').show();
        } else {
            $('.area-number-col').show();
            $('.alternative-area-col').hide();
        }
    }

    $('input[name="area_type"]').on('change', setAreaVisibility);
    setAreaVisibility();

    function setManualEntryState() {
        var manual = $('#manual_entry').is(':checked');
        $('#azolla_unit').prop('readonly', !manual);

        if (manual) {
            $('#calculated-systems').hide();
        } else {
            var herdSize = parseInt($('#size_of_herds').val()) || 0;
            if (herdSize >= 0) {
                calculateAzollaSystems(herdSize);
            }
        }
    }

    $(document).on('change', '#manual_entry', setManualEntryState);
    setManualEntryState();

    function buildHouseholdOptions(communityId, selectedValue) {
        if (!communityId) {
            return '<option value="" disabled selected>Select Community First</option>';
        }

        var list = householdsByCommunity[communityId] || [];

        if (!list.length) {
            return '<option value="" disabled selected>No households available</option>';
        }

        var html = '<option value="">Select Household</option>';

        $.each(list, function(_, household) {
            var selected = selectedValue && String(selectedValue) === String(household.id) ? 'selected' : '';
            html += '<option value="' + household.id + '" ' + selected + '>' + household.name + '</option>';
        });

        return html;
    }

    function updateSharedHouseholdOptions(communityId, optionsHtmlFromAjax) {
        const selects = $('.shared-household-select');
        if (!selects.length) return;

        selects.each(function() {
            const $s = $(this);
            const selectedValue = $s.data('selected') || $s.val();

            if (optionsHtmlFromAjax) {
                $s.html(optionsHtmlFromAjax);
                if (selectedValue) {
                    $s.val(selectedValue);
                }
            } else {
                $s.html(buildHouseholdOptions(communityId, selectedValue));
            }

            initSelect2($s);
        });
    }

function generateSharedRows(count) {
    var container = $('#shared_people_details');
    container.empty();

    count = parseInt(count) || 0;
    if (count <= 0) return;

    var communityId = $('#community_id').val();

    var oldSharedHouseholdIds = {!! json_encode(old('shared_household_ids', [])) !!};
    var oldSharedSheepCounts = {!! json_encode(old('shared_sheep_counts', [])) !!};
    var oldSharedSystemIds = {!! json_encode(old('shared_system_ids', [])) !!};
    var oldSharedContributionAmounts = {!! json_encode(old('shared_contribution_amounts', [])) !!};

    for (var i = 1; i <= count; i++) {
        var oldHouseholdId = oldSharedHouseholdIds[i - 1] || '';
        var oldSheep = oldSharedSheepCounts[i - 1] || '';
        var oldSystemId = oldSharedSystemIds[i - 1] || '';
        var oldContributionAmount = oldSharedContributionAmounts[i - 1] || '';

        var systemOptions = `
            <option value="">Select System</option>
            @foreach($agricultureSystems as $sys)
                <option value="{{ $sys->id }}">
                    {{ $sys->name ?? optional($sys->azollaType)->name ?? 'System #' . $sys->id }}
                </option>
            @endforeach
        `;

        var html = `
            <div class="card mb-3 shared-person-row">
                <div class="card-body">
                    <h6 class="mb-3">Shared Holder ${i}</h6>

                    <div class="row">
                        <div class="col-md-3">
                            <label class="form-label" for="shared_household_${i}">
                                Household
                            </label>

                            <select class="form-select shared-household-select"
                                    id="shared_household_${i}"
                                    name="shared_household_ids[]"
                                    data-placeholder="Select Household"
                                    data-selected="${oldHouseholdId}">
                                ${buildHouseholdOptions(communityId, oldHouseholdId)}
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label" for="shared_system_${i}">
                                Agriculture System
                            </label>

                            <select class="form-select shared-system-select"
                                    id="shared_system_${i}"
                                    name="shared_system_ids[]"
                                    data-placeholder="Select System"
                                    data-selected="${oldSystemId}">
                                ${systemOptions}
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label" for="shared_contribution_${i}">
                                Contribution Amount
                            </label>

                            <input type="number"
                                   class="form-control"
                                   id="shared_contribution_${i}"
                                   name="shared_contribution_amounts[]"
                                   min="0"
                                   step="0.01"
                                   value="${oldContributionAmount}"
                                   placeholder="Enter contribution amount">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label" for="household_${i}_sheep">
                                Number of Sheep
                            </label>

                            <input type="number"
                                   class="form-control"
                                   id="household_${i}_sheep"
                                   name="shared_sheep_counts[]"
                                   min="0"
                                   value="${oldSheep}"
                                   placeholder="Enter sheep count">
                        </div>
                    </div>
                </div>
            </div>
        `;

        container.append(html);

        var $row = container.find('.shared-person-row').last();

        if (oldSystemId) {
            $row.find('.shared-system-select').val(oldSystemId);
        }
    }

    $('.shared-household-select, .shared-system-select').each(function() {
        initSelect2($(this));
    });
}
    $(document).on('change', '.shared-household-select', function () {
    var householdId = $(this).val();
    var household = householdsById[householdId];

    var $row = $(this).closest('.shared-person-row');
    var $herdSizeInput = $row.find(
        'input[name="shared_sheep_counts[]"]'
    );

    if (
        household &&
        household.size_of_herd !== null &&
        household.size_of_herd !== ''
    ) {
        $herdSizeInput.val(household.size_of_herd);
    } else {
        $herdSizeInput.val('');
    }
});
    window.previewSharedHerdsCreate = function(value) {
        generateSharedRows(value);
    };

    $('#shared_herd').on('change', function() {
        if ($(this).is(':checked')) {
            $('#shared_herd_details').slideDown(150);
        } else {
            $('#shared_herd_details').slideUp(150);
            $('#number_of_people').val('');
            $('#shared_people_details').empty();
            $('#shared_herd_error').remove();
        }
    });

    $('#number_of_people').on('input change', function() {
        generateSharedRows($(this).val());
    });

    $('#community_id').on('change', function() {
        var communityId = $(this).val();
        var householdSelect = $('#household_id');

        householdSelect.empty().append('<option value="" disabled selected>Select Community</option>');

        if (communityId) {
            householdSelect.empty().append('<option value="" disabled selected>Loading households...</option>');

            $.ajax({
                url: '/household/get_by_community/' + communityId,
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    householdSelect.empty();

                    if (response.html) {
                        var htmlContent = response.html.replace(
                            'option selected disabled>Choose One...',
                            'option value="">Select Household'
                        );

                        householdSelect.html(htmlContent);
                        updateSharedHouseholdOptions(communityId, htmlContent);

                        var options = householdSelect.find('option:not([disabled])').filter(function() {
                            return $(this).val() !== '';
                        });

                        if (options.length === 1) {
                            var onlyVal = options.first().val();
                            householdSelect.val(onlyVal).trigger('change');
                            console.log('Auto-selected household: ' + options.first().text());
                        }
                    } else {
                        householdSelect.html('<option value="" disabled selected>No households available</option>');
                        console.log('No households available in this community');
                    }

                    initSelect2(householdSelect);
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    householdSelect.empty().html('<option value="" disabled selected>Error loading households</option>');
                    initSelect2(householdSelect);
                }
            });
        } else {
            householdSelect.empty().append('<option value="" disabled selected>Select Community First</option>');
            initSelect2(householdSelect);
            updateSharedHouseholdOptions(null, null);
        }
    });

    @if(old('community_id'))
        $('#community_id').trigger('change');

        setTimeout(function() {
            $('#household_id').val('{{ old('household_id') }}').trigger('change');
        }, 500);
    @endif

    $('#household_id').on('change', function() {
        var hid = $(this).val();
        if (!hid) return;

        var hh = householdsById[hid];
        if (hh && hh.size_of_herd !== undefined && hh.size_of_herd !== null) {
            $('#size_of_herds').val(hh.size_of_herd).trigger('change');
            console.log('Herd size auto-filled from selected household: ' + hh.size_of_herd);
        }
    });

    $(document).on('change', '.shared-household-select', function() {
        var hid = $(this).val();
        var $row = $(this).closest('.row');
        var $sheepInput = $row.find('input[id$="_sheep"]');

        if (hid && householdsById[hid] && $sheepInput.length) {
            if (!$sheepInput.val()) {
                $sheepInput.val(householdsById[hid].size_of_herd || '');
            }
        }
    });

    function calculateSystemsNeeded(herdSize) {
        const systems = [];
        let remainingSheep = herdSize;

        while (remainingSheep > 0) {
            if (remainingSheep >= 51) {
                const sheepCovered = Math.min(100, remainingSheep);
                systems.push({
                    type: 'Azolla 100 Unit System',
                    capacity: '51-100 sheep',
                    sheepCovered: sheepCovered
                });
                remainingSheep -= sheepCovered;
            } else if (remainingSheep >= 21) {
                const sheepCovered = Math.min(50, remainingSheep);
                systems.push({
                    type: 'Azolla 50 Unit System',
                    capacity: '21-50 sheep',
                    sheepCovered: sheepCovered
                });
                remainingSheep -= sheepCovered;
            } else {
                systems.push({
                    type: 'Azolla 20 Unit System',
                    capacity: '1-20 sheep',
                    sheepCovered: remainingSheep
                });
                remainingSheep = 0;
            }
        }

        return systems;
    }

    function displayCalculatedSystems(systems, azollaUnits, herdSize) {
        let html = `
            <div class="row g-2 mb-3">
                <div class="col-4">
                    <div class="text-center p-2 rounded border bg-white">
                        <div class="text-primary fw-bold fs-5">${herdSize}</div>
                        <small class="text-muted">Sheep</small>
                    </div>
                </div>
                <div class="col-4">
                    <div class="text-center p-2 rounded border bg-white">
                        <div class="text-success fw-bold fs-5">${azollaUnits}</div>
                        <small class="text-muted">Azolla Units</small>
                    </div>
                </div>
                <div class="col-4">
                    <div class="text-center p-2 rounded border bg-white">
                        <div class="text-info fw-bold fs-5">${systems.length}</div>
                        <small class="text-muted">Systems</small>
                    </div>
                </div>
            </div>
        `;

        if (systems.length > 0) {
            html += `<div class="mb-2"><small class="text-muted fw-semibold">Existing systems to be assigned:</small></div>`;

            systems.forEach((system, index) => {
                let badgeColor = system.type.includes('20')
                    ? 'success'
                    : (system.type.includes('50') ? 'warning' : 'info');

                html += `
                    <div class="d-flex align-items-center justify-content-between p-2 mb-1 rounded border bg-white">
                        <div class="d-flex align-items-center">
                            <span class="badge bg-${badgeColor} me-2">${index + 1}</span>
                            <div>
                                <div class="fw-medium">${system.type}</div>
                                <small class="text-muted">${system.capacity}</small>
                            </div>
                        </div>
                        <span class="badge bg-light text-dark border">
                            ${system.sheepCovered} sheep
                        </span>
                    </div>
                `;
            });
        }

        $('#systems-breakdown').html(html);
    }

    $('#selected_system_ids').select2({
    placeholder: 'Select system/s here',
    allowClear: true,
    width: '100%'
});

    $('#selected_system_ids').on('change', renderMainSystemContributions);
    renderMainSystemContributions();

    function calculateAzollaSystems(herdSize) {
        if ($('#manual_entry').is(':checked')) {
            $('#calculated-systems').hide();
            return;
        }

        if (!herdSize || herdSize <= 0) {
            $('#azolla_unit').val('');
            $('#calculated-systems').hide();
            return;
        }

        const azollaUnits = Math.ceil(herdSize / 25);
        $('#azolla_unit').val(azollaUnits);

        const systems = calculateSystemsNeeded(parseInt(herdSize));
        displayCalculatedSystems(systems, azollaUnits, herdSize);
        $('#calculated-systems').show();
    }

    $('#size_of_herds').on('input change', function() {
        const herdSize = parseInt($(this).val()) || 0;
        calculateAzollaSystems(herdSize);
    });

    @if(old('size_of_herds'))
        calculateAzollaSystems({{ old('size_of_herds') }});
    @endif

    @if(old('shared_herd'))
        $('#shared_herd').trigger('change');
    @endif

    @if(old('number_of_people'))
        $('#number_of_people').val('{{ old('number_of_people') }}');
        setTimeout(function() {
            $('#number_of_people').trigger('change');
        }, 200);
    @endif

    $('form').on('submit', function(event) {
        try {
            var chosen = $('input[name="area_type"]:checked').val() || 'area';
            if (chosen === 'alternative') {
                $('#area').val($('#alternative_area').val());
            }
        } catch (e) {
            console.error('area copy on submit error', e);
        }

        $('#shared_herd_error').remove();
    });
});
</script>
@endsection