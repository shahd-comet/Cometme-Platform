@php
    $pricingModal = true;

    $isFbs = isset($energyUser->energy_system_type_id) && $energyUser->energy_system_type_id == 2;

    // Set by edit(): the current displaced record of this household, how many displacement records it has,
    // and the main holder's meter when this row is shared.
    $displaced      = $displacedHousehold ?? null;
    $displacedCount = $displacedCount ?? 0;
    $mainMeter      = $mainMeter ?? null;
    $isShared       = (bool) $mainMeter;

    $clean = fn ($d) => ($d && !str_starts_with((string) $d, '0000')) ? \Carbon\Carbon::parse($d)->format('Y-m-d') : '';
    $reconnectionDate = old('reconnection_date', $displaced ? $clean($displaced->reconnection_date) : '');

    $holderName = $energyUser->Household->english_name ?? $energyUser->PublicStructure->english_name ?? '';
    $mainName   = $isShared ? ($mainMeter->Household->english_name ?? $mainMeter->PublicStructure->english_name ?? 'the main user') : null;

    $meterCaseName = $energyUser->MeterCase->meter_case_name_english ?? null;
@endphp

@extends('layouts/layoutMaster')

@section('title', 'edit energy user')

@include('layouts.all')

@section('content')

<style>
    .emx-form label { display: block; margin-top: 0; margin-bottom: .35rem; font-weight: 500; }
    .emx-form .form-text { font-size: .78rem; }
    .emx-title { display: flex; align-items: center; gap: .6rem; margin-bottom: 1rem; }
    .emx-readonly { background: rgba(133,146,163,.12); }
    .emx-actions { position: sticky; bottom: 0; z-index: 5; }
    .emx-disp { border-left: 4px solid #ff3e1d; }
    .emx-shared { border-left: 4px solid #03c3ec; }
</style>

{{-- Header --}}
<div class="d-flex flex-wrap justify-content-between align-items-center py-3 mb-2">
    <div>
        <small class="text-muted">Energy holders / Edit</small>
        <h4 class="mb-1 mt-1">
            {{ $holderName }}
            @if($meterCaseName)
                <span class="badge bg-label-primary ms-2 align-middle fs-6">{{ $meterCaseName }}</span>
            @endif
            @if($isShared)
                <span class="badge bg-label-info ms-1 align-middle fs-6">Shared with {{ $mainName }}</span>
            @else
                <span class="badge bg-label-success ms-1 align-middle fs-6">Main holder</span>
            @endif
            @if($energyUser->Household)
                @if($displaced)
                    <span class="badge bg-label-danger ms-1 align-middle fs-6">Displaced</span>
                @else
                    <span class="badge bg-label-secondary ms-1 align-middle fs-6">Not displaced</span>
                @endif
            @endif
        </h4>
    </div>
    <div class="d-flex gap-2">
        @if($energyUser->Household)
            <button type="button" class="btn btn-outline-secondary" id="editHousehold" data-id="{{ $energyUser->Household->id }}">
                <i class="bx bx-user me-1"></i> Household details
            </button>
        @elseif($energyUser->PublicStructure)
            <button type="button" class="btn btn-outline-secondary" id="editPublic" data-id="{{ $energyUser->PublicStructure->id }}">
                <i class="bx bx-building me-1"></i> Public structure details
            </button>
        @endif
        <a href="{{ url('all-meter') }}" class="btn btn-outline-secondary"><i class="bx bx-arrow-back me-1"></i> Back to list</a>
    </div>
</div>

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">
        <strong>Please fix the following:</strong>
        <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

@if($isShared)
    <div class="alert alert-info">
        <i class="bx bx-link me-1"></i>
        This household <strong>shares the system with {{ $mainName }}</strong>. Meter number and energy system are the main user's
        and are changed there; they are copied here automatically.
        <a href="{{ route('all-meter.edit', $mainMeter->id) }}" target="_blank" class="alert-link ms-1">Open the main user</a>
    </div>
@endif

{{-- Displaced or not (households only) --}}
@if($energyUser->Household)
    @if($displaced)
        <div class="alert alert-warning">
            <i class="bx bx-error-circle me-1"></i>
            This household is <strong>displaced</strong>
            @if($displaced->DisplacedHouseholdStatus) ({{ $displaced->DisplacedHouseholdStatus->name }}) @endif.
            <ul class="mb-1 mt-1">
                <li>From <strong>{{ $displaced->OldCommunity->english_name ?? '-' }}</strong>
                    to <strong>{{ $displaced->NewCommunity->english_name ?? 'not moved yet' }}</strong></li>
                <li>Displacement date: <strong>{{ $clean($displaced->displacement_date) ?: '-' }}</strong>
                    | Reconnection date: <strong>{{ $clean($displaced->reconnection_date) ?: '-' }}</strong></li>
                @if($displacedCount > 1)
                    <li>Displaced <strong>{{ $displacedCount }} times</strong>. This is the current (latest) record.</li>
                @endif
            </ul>
            @if($isShared)
                The energy system and the reconnection date follow the main user.
            @else
                The meter number, energy system, community and reconnection date you save here are also saved on the displaced record,
                and the energy system and reconnection date are copied to the households sharing this meter.
            @endif
            <a href="{{ url('displaced-household/' . $displaced->id . '/edit') }}" target="_blank" class="alert-link ms-1">Open the displaced record</a>
        </div>
    @else
        <div class="alert alert-secondary py-2">
            <i class="bx bx-check-circle me-1"></i> This household is <strong>not displaced</strong>.
            @if($displacedCount > 0)
                It has {{ $displacedCount }} displacement record(s) that don't match its current community.
            @endif
        </div>
    @endif
@endif

<form method="POST" action="{{ route('all-meter.update', $energyUser->id) }}" enctype="multipart/form-data" class="emx-form">
    @csrf
    @method('PATCH')

    <div class="row g-4 mb-4">

        {{-- Meter --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="emx-title">
                        <span class="badge bg-label-primary p-2"><i class="bx bx-plug fs-5"></i></span>
                        <h5 class="mb-0">Meter</h5>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Meter number</label>
                            <input type="text" class="form-control {{ $isShared ? 'emx-readonly' : '' }}" name="meter_number"
                                value="{{ $energyUser->meter_number }}" id="updatedMeterNumber" maxlength="11"
                                oninput="validateMeterNumber()" {{ $isShared ? 'readonly' : '' }}>
                            <small id="meterError" class="text-danger" style="display: none;"></small>
                            @if($isShared)
                                <div class="form-text">Shared users have no meter number of their own (code {{ $energyUser->fake_meter_number }}).</div>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label>Daily limit</label>
                            <input type="text" class="form-control" name="daily_limit" value="{{ $energyUser->daily_limit }}">
                        </div>

                        <div class="col-md-6">
                            <label>Meter case</label>
                            <select name="meter_case_id" id="meterCaseSelect" data-live-search="true" class="selectpicker form-control">
                                @foreach($meterCases as $meterCase)
                                    <option value="{{ $meterCase->id }}" {{ (int) $energyUser->meter_case_id === (int) $meterCase->id ? 'selected' : '' }}>
                                        {{ $meterCase->meter_case_name_english }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text" id="usedHint" style="display:none">
                                @if($displaced)
                                    Case <strong>Used</strong> reconnects the displaced household to Comet-ME.
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label>Meter active</label>
                            <select name="meter_active" class="form-select">
                                <option value="" {{ $energyUser->meter_active ? '' : 'selected' }}>Not set</option>
                                <option value="Yes" {{ $energyUser->meter_active === 'Yes' ? 'selected' : '' }}>Yes</option>
                                <option value="No" {{ $energyUser->meter_active === 'No' ? 'selected' : '' }}>No</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="text-info">Updated date (for the meter case)</label>
                            <input type="date" class="form-control" name="last_update_date">
                            <div class="form-text">Only fill it when you change the meter case.</div>
                        </div>
                        <div class="col-md-6">
                            <label>Ground connected</label>
                            <select name="ground_connected" class="form-select">
                                <option value="" {{ $energyUser->ground_connected ? '' : 'selected' }}>Not set</option>
                                <option value="Yes" {{ $energyUser->ground_connected === 'Yes' ? 'selected' : '' }}>Yes</option>
                                <option value="No" {{ $energyUser->ground_connected === 'No' ? 'selected' : '' }}>No</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Energy system --}}
        <div class="col-lg-6">
            <div class="card h-100 {{ $isShared ? 'emx-shared' : '' }}">
                <div class="card-body">
                    <div class="emx-title">
                        <span class="badge bg-label-warning p-2"><i class="bx bx-bulb fs-5"></i></span>
                        <h5 class="mb-0">Energy system</h5>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Energy system type</label>
                            <select name="energy_system_type_id" data-live-search="true" class="selectpicker form-control" {{ $isShared ? 'disabled' : '' }}>
                                @foreach($energySystemTypes as $type)
                                    <option value="{{ $type->id }}" {{ (int) $energyUser->energy_system_type_id === (int) $type->id ? 'selected' : '' }}>
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>Energy system</label>
                            <select name="energy_system_id" data-live-search="true" class="selectpicker form-control" {{ $isShared ? 'disabled' : '' }}>
                                @foreach($energySystems as $system)
                                    <option value="{{ $system->id }}" {{ (int) $energyUser->energy_system_id === (int) $system->id ? 'selected' : '' }}>
                                        {{ $system->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if($isShared)
                                <div class="form-text">Same as {{ $mainName }}.</div>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label>Installation type</label>
                            <select name="installation_type_id" data-live-search="true" class="selectpicker form-control">
                                @foreach($installationTypes as $installationType)
                                    <option value="{{ $installationType->id }}" {{ (int) $energyUser->installation_type_id === (int) $installationType->id ? 'selected' : '' }}>
                                        {{ $installationType->type }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>System (Old/New)</label>
                            <select name="energy_system_status_id" class="selectpicker form-control" data-live-search="true">
                                <option value="" {{ old('energy_system_status_id', $energyUser->energy_system_status_id) ? '' : 'selected' }}>Not set</option>
                                @foreach($energyStatuses as $energyStatus)
                                    <option value="{{ $energyStatus->id }}"
                                        {{ (string) old('energy_system_status_id', $energyUser->energy_system_status_id) === (string) $energyStatus->id ? 'selected' : '' }}>
                                        {{ $energyStatus->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label>Cycle year</label>
                            <select name="energy_system_cycle_id" data-live-search="true" class="selectpicker form-control">
                                <option value="" {{ $energyUser->energy_system_cycle_id ? '' : 'selected' }}>Not set</option>
                                @foreach($energyCycles as $energyCycle)
                                    <option value="{{ $energyCycle->id }}" {{ (int) $energyUser->energy_system_cycle_id === (int) $energyCycle->id ? 'selected' : '' }}>
                                        {{ $energyCycle->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Location and dates --}}
    <div class="card mb-4 {{ $displaced ? 'emx-disp' : '' }}">
        <div class="card-body">
            <div class="emx-title">
                <span class="badge bg-label-success p-2"><i class="bx bx-map-pin fs-5"></i></span>
                <h5 class="mb-0">Location and dates</h5>
            </div>

            <div class="row g-3">
                <div class="col-md-4">
                    <label>Community</label>
                    <select id="selectedCommunityFbs" class="selectpicker form-control" name="community_id" data-live-search="true">
                        @foreach($communities as $community)
                            <option value="{{ $community->id }}" {{ (int) $energyUser->community_id === (int) $community->id ? 'selected' : '' }}>
                                {{ $community->english_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Installation date</label>
                    <input type="date" class="form-control" name="installation_date" value="{{ $energyUser->installation_date }}">
                </div>

                {{-- Only for displaced households. Saved on displaced_households. Shared households follow the main user. --}}
                @if($displaced)
                    <div class="col-md-4">
                        <label>Reconnection date</label>
                        <input type="date" class="form-control {{ $isShared ? 'emx-readonly' : '' }}" name="reconnection_date" id="reconnectionDate" value="{{ $reconnectionDate }}"
                            max="{{ date('Y-m-d') }}" {{ $isShared ? 'readonly' : '' }}>
                        <div class="form-text">
                            @if($isShared)
                                Follows the main user.
                            @else
                                Saved on the displaced record and copied to the households sharing this meter.
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Shared households (FBS main holders only) --}}
    @if($isFbs && !$isShared)
        <div class="card mb-4 emx-shared">
            <div class="card-body">
                <div class="emx-title">
                    <span class="badge bg-label-info p-2"><i class="bx bx-group fs-5"></i></span>
                    <h5 class="mb-0">Shared households</h5>
                </div>

                <input type="hidden" id="selectedEnergyUserFbs" value="{{ $energyUser->id }}">

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" value="1" id="isMeterSharedFbs" name="is_meter_shared"
                        {{ old('is_meter_shared', $energyUser->is_meter_shared ?? 0) ? 'checked' : '' }}>
                    <label class="form-check-label" for="isMeterSharedFbs">This meter is shared with other households</label>
                </div>

                <div class="row align-items-end shared-meter-row-fbs" style="display:none;">
                    <div class="col-md-4 mb-2 mb-md-0">
                        <label>Number of shared households</label>
                        <input type="number" id="sharedUsersCountFbs" min="1" class="form-control" placeholder="Count">
                    </div>
                    <div class="col-md-8">
                        <label>Shared households</label>
                        <div id="sharedUsersListFbs" class="mb-2"></div>

                        <label>Add a shared household</label>
                        <select id="addSharedUserSelectFbs" class="selectpicker form-control" data-live-search="true">
                            <option value="" selected disabled>Choose household to add...</option>
                        </select>
                        <div class="form-text">They get this meter's energy system. Saved in household_meters.</div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- CI & PH --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="emx-title">
                <span class="badge bg-label-secondary p-2"><i class="bx bx-chip fs-5"></i></span>
                <h5 class="mb-0">CI &amp; PH</h5>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label>CI</label>
                    <select name="electricity_collection_box_id" data-live-search="true" class="selectpicker form-control">
                        <option value="">Not set</option>
                        @foreach($electricityCollectionBoxes as $box)
                            <option value="{{ $box->id }}"
                                {{ $allEnergyMeterPhase && (int) $allEnergyMeterPhase->electricity_collection_box_id === (int) $box->id ? 'selected' : '' }}>
                                {{ $box->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label>PH (L)</label>
                    <select name="electricity_phase_id" data-live-search="true" class="selectpicker form-control">
                        <option value="">Not set</option>
                        @foreach($electricityPhases as $phase)
                            <option value="{{ $phase->id }}"
                                {{ $allEnergyMeterPhase && (int) $allEnergyMeterPhase->electricity_phase_id === (int) $phase->id ? 'selected' : '' }}>
                                {{ $phase->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Donors --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="emx-title">
                        <span class="badge bg-label-primary p-2"><i class="bx bx-donate-heart fs-5"></i></span>
                        <h5 class="mb-0">Old donors</h5>
                    </div>

                    @if(count($energyDonors) > 0)
                        <table id="energyDonorsTable" class="table table-sm table-striped">
                            <tbody>
                                @foreach($energyDonors as $energyDonor)
                                    <tr>
                                        <td>{{ $energyDonor->Donor->donor_name }}</td>
                                        <td class="text-end">
                                            <a class="btn btn-sm deleteEnergyDonor" data-id="{{ $energyDonor->id }}"><i class="fa fa-trash text-danger"></i></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <label>{{ count($energyDonors) > 0 ? 'Add more donors' : 'Add donors' }}</label>
                    <select class="selectpicker form-control" multiple data-live-search="true"
                        name="{{ count($energyDonors) > 0 ? 'donors[]' : 'new_donors[]' }}">
                        @foreach((count($energyDonors) > 0 ? $moreDonors : $donors) as $donor)
                            <option value="{{ $donor->id }}">{{ $donor->donor_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="emx-title">
                        <span class="badge bg-label-success p-2"><i class="bx bx-donate-heart fs-5"></i></span>
                        <h5 class="mb-0">New donors</h5>
                    </div>

                    @if(count($energyNewDonors) > 0)
                        <table id="energyNewDonorsTable" class="table table-sm table-striped">
                            <tbody>
                                @foreach($energyNewDonors as $energyNewDonor)
                                    <tr>
                                        <td>{{ $energyNewDonor->Donor->donor_name }}</td>
                                        <td class="text-end">
                                            <a class="btn btn-sm deleteEnergyNewDonor" data-id="{{ $energyNewDonor->id }}"><i class="fa fa-trash text-danger"></i></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <label>{{ count($energyNewDonors) > 0 ? 'Add more donors' : 'Add donors' }}</label>
                    <select class="selectpicker form-control" multiple data-live-search="true"
                        name="{{ count($energyNewDonors) > 0 ? 'ndonors[]' : 'new_ndonors[]' }}">
                        @foreach((count($energyNewDonors) > 0 ? $moreNewDonors : $donors) as $donor)
                            <option value="{{ $donor->id }}">{{ $donor->donor_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Notes --}}
    <div class="card mb-4">
        <div class="card-body">
            <label>Notes</label>
            <textarea class="form-control" name="notes" rows="3" style="resize: vertical">{{ trim((string) $energyUser->notes) }}</textarea>
        </div>
    </div>

    {{-- Actions --}}
    <div class="card emx-actions">
        <div class="card-body py-3 d-flex justify-content-end gap-2">
            <a href="{{ url('all-meter') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary" id="emxSave"><i class="bx bx-save me-1"></i> Save changes</button>
        </div>
    </div>
</form>

<script type="text/javascript">

    var hasDisplaced = @json((bool) $displaced);

    // Open the household / public structure edit page
    $('#editHousehold, #editPublic').on('click', function () {
        var id = $(this).data('id');
        var url = $(this).attr('id') === 'editHousehold' ? '/household/' + id + '/edit' : '/public-structure/' + id + '/edit';
        window.open(url, "_blank");
    });

    // Meter number: 11 digits (only checked when something is typed)
    function validateMeterNumber() {
        var meterNumber = document.getElementById("updatedMeterNumber").value;
        var errorElement = document.getElementById("meterError");

        if (meterNumber.length === 0) { errorElement.style.display = 'none'; return; }

        if (meterNumber.length !== 11) {
            errorElement.style.display = 'block';
            errorElement.innerText = 'Meter number must be 11 digits.';
        } else {
            errorElement.style.display = 'none';
        }
    }

    $(function () {

        // Case "Used" reconnects a displaced household: suggest today as the reconnection date
        function usedCase() {
            var isUsed = $('#meterCaseSelect option:selected').text().trim().toLowerCase() === 'used';
            $('#usedHint').toggle(isUsed && hasDisplaced);

            if (isUsed && hasDisplaced && !$('#reconnectionDate').val() && !$('#reconnectionDate').prop('readonly')) {
                var t = new Date();
                $('#reconnectionDate').val(t.getFullYear() + '-' + String(t.getMonth() + 1).padStart(2, '0') + '-' + String(t.getDate()).padStart(2, '0'));
            }
        }
        $('#meterCaseSelect').on('changed.bs.select change', usedCase);

        // Delete donors
        function deleteDonor(selector, routeUrl) {
            $(selector).on('click', '.' + (selector === '#energyDonorsTable' ? 'deleteEnergyDonor' : 'deleteEnergyNewDonor'), function () {
                var id = $(this).data('id');
                var $ele = $(this).closest('tr');

                Swal.fire({
                    icon: 'warning', title: 'Are you sure you want to delete this donor?',
                    showDenyButton: true, confirmButtonText: 'Confirm'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: routeUrl, type: 'get', data: {id: id},
                            success: function (response) {
                                if (response.success == 1) {
                                    Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'})
                                        .then(() => { $ele.fadeOut(600, function () { $ele.remove(); }); });
                                }
                            }
                        });
                    }
                });
            });
        }
        deleteDonor('#energyDonorsTable', "{{ route('deleteEnergyDonor') }}");
        deleteDonor('#energyNewDonorsTable', "{{ route('deleteEnergyNewDonor') }}");

        // Avoid double submits
        $('.emx-form').on('submit', function () { $('#emxSave').prop('disabled', true).text('Saving...'); });
    });
</script>

<script src="/js/energy-request.js"></script>

<script>

    // Shared-users list UI (FBS main holders)
    (function () {

        var initialShared = @json($sharedHouseholdIds ?? []);
        var initialSharedMap = @json($sharedHouseholdMap ?? []);

        function updateSharedCount() {
            $('#sharedUsersCountFbs').val($('#sharedUsersListFbs').find('.shared-user-item').length);
        }

        function addSharedListItem(id, name, original) {
            if (!id) return;
            if ($('#sharedUsersListFbs').find('.shared-user-item[data-id="' + id + '"]').length) return;

            var $item = $('<div class="shared-user-item d-flex align-items-start mb-2" data-id="' + id + '"></div>');
            var $left = $('<div class="flex-grow-1"></div>');
            var $info = $('<div class="shared-user-info small text-muted mt-1"></div>');
            $left.append($('<div class="fw-semibold"></div>').text(name || id)).append($info);

            var $controls = $('<div class="ms-2 text-nowrap"></div>')
                .append('<button type="button" class="btn btn-sm btn-outline-danger remove-shared-item" title="Remove"><i class="fa fa-times"></i></button>');

            if (original) $item.attr('data-original', '1');

            $item.append($left).append($controls)
                .append('<input type="hidden" name="shared_users_fbs[]" value="' + id + '">');

            $('#sharedUsersListFbs').append($item);
            if (typeof $('.selectpicker').selectpicker === 'function') $('.selectpicker').selectpicker('refresh');
            updateSharedCount();

            // Show what is known about a household that was just added
            if (!original) {
                $.ajax({
                    url: '/energy_user/get_by_household/' + id,
                    method: 'GET',
                    success: function (data) {
                        var text;
                        if (!data) {
                            text = 'No details available';
                        } else if (data.meter_number && data.meter_number !== '' && data.meter_number !== 'No') {
                            text = '<span class="text-danger">Household has a meter: <strong>' + data.meter_number + '</strong></span>';
                        } else if (data.main_holder) {
                            text = '<span class="text-warning">Previously shared with <strong>' + data.main_holder + '</strong></span>';
                        } else if (data.is_requested) {
                            text = '<span class="text-info">Requested (referred by <strong>' + (data.referred_by || 'Unknown') + '</strong>)</span>';
                        } else {
                            text = '<span class="text-primary">Shared household meter: <strong>' + ((data.meter_number && data.meter_number !== '') ? data.meter_number : 'None') + '</strong></span>';
                        }
                        $info.html(text);
                    },
                    error: function () { $info.html('<span class="text-danger">Could not fetch household info.</span>'); }
                });
            }
        }

        function removeSharedListItem(id, $element) {
            if ($element && $element.length) {
                if ($element.attr('data-original') === '1') {
                    $('#sharedUsersListFbs').append('<input type="hidden" name="remove_shared_fbs[]" value="' + id + '">');
                }
                $element.remove();
                updateSharedCount();
            }
        }

        if (initialShared && initialShared.length > 0) {
            $('#isMeterSharedFbs').prop('checked', true);
            $('.shared-meter-row-fbs').show();
            for (var i = 0; i < initialShared.length; i++) {
                addSharedListItem(initialShared[i], initialSharedMap[initialShared[i]] || initialShared[i], true);
            }
        }

        $(document).on('click', '.remove-shared-item', function () {
            var $parent = $(this).closest('.shared-user-item');
            removeSharedListItem($parent.data('id'), $parent);
        });

        function refreshAddSelect() {
            var communityId = $('#selectedCommunityFbs').val();
            var mainId = $('#selectedEnergyUserFbs').val();

            if (typeof fetchHouseholdsIfNeededFbs !== 'function') return;

            fetchHouseholdsIfNeededFbs(communityId, function (optionsHtml) {
                if (!optionsHtml) return;
                var $tmp = $('<select></select>').html(optionsHtml);
                var $add = $('#addSharedUserSelectFbs');
                $add.empty().append('<option value="" selected disabled>Choose household to add...</option>');

                $tmp.find('option').each(function () {
                    var v = $(this).attr('value');
                    if (!v || String(v) === String(mainId)) return;
                    if ($('#sharedUsersListFbs').find('.shared-user-item[data-id="' + v + '"]').length) return;
                    $add.append('<option value="' + v + '">' + $(this).text() + '</option>');
                });
                if (typeof $add.selectpicker === 'function') $add.selectpicker('refresh');
            });
        }

        $('#selectedCommunityFbs').on('change', refreshAddSelect);

        $(document).on('change', '#addSharedUserSelectFbs', function () {
            var v = $(this).val();
            if (!v) return;
            addSharedListItem(v, $('#addSharedUserSelectFbs option:selected').text(), false);
            $(this).find('option[value="' + v + '"]').remove();
            if (typeof $(this).selectpicker === 'function') $(this).selectpicker('refresh');
        });

        // Lowering the count removes households from the end of the list
        $(document).on('input', '#sharedUsersCountFbs', function () {
            var desired = parseInt($(this).val() || 0);
            if (!desired || desired < 0) return;
            var $items = $('#sharedUsersListFbs').find('.shared-user-item');
            for (var i = 0; i < $items.length - desired; i++) {
                var $el = $($items[$items.length - 1 - i]);
                removeSharedListItem($el.data('id'), $el);
            }
            updateSharedCount();
        });

        $(function () {
            refreshAddSelect();
            $('#isMeterSharedFbs').on('change', function () {
                $('.shared-meter-row-fbs').toggle($(this).is(':checked'));
            });
        });
    })();

</script>

@endsection