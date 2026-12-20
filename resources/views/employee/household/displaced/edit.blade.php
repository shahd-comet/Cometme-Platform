@extends('layouts/layoutMaster')

@section('title', 'edit displaced household')

@include('layouts.all')

@section('content')

@php
    $dh = $displacedHousehold;

    // Set by edit(): is this household sharing a main user's meter, and who shares this user's meter.
    $isShared         = $isShared ?? false;
    $sharedHouseholds = $sharedHouseholds ?? collect();

    // '0000-00-00' and empty values become ''
    $clean = fn ($d) => ($d && !str_starts_with((string) $d, '0000'))
        ? \Carbon\Carbon::parse($d)->format('Y-m-d') : '';

    $displacementDate = old('displacement_date', $clean($dh->displacement_date));
    $currentStatus    = (int) old('displaced_household_status_id', $dh->displaced_household_status_id);
    $reconnectionDate = old('reconnection_date', $clean($dh->reconnection_date));
    $newCommunityId   = old('new_community_id', $dh->new_community_id);
    $newSystemId      = old('new_energy_system_id', $dh->new_energy_system_id);
    $area             = old('area', $dh->area);
    $subRegionId      = old('sub_region_id', $dh->sub_region_id);
    $retrieved        = old('system_retrieved', $dh->system_retrieved);
    $notes            = old('notes', trim((string) $dh->notes));

    $statusColors = [1 => '#03c3ec', 2 => '#ffab00', 3 => '#fd7e14', 4 => '#71dd37', 5 => '#ff3e1d'];
    $headerColor  = $statusColors[(int) $dh->displaced_household_status_id] ?? '#a1acb8';

    $household = $household ?? $dh->Household;

    $numberOfMale     = old('number_of_male', $household->number_of_male);
    $numberOfFemale   = old('number_of_female', $household->number_of_female);
    $numberOfAdults   = old('number_of_adults', $household->number_of_adults);
    $numberOfChildren = old('number_of_children', $household->number_of_children);
    $phoneNumber      = old('phone_number', $household->phone_number);
    $householdStatusId = (int) old('household_status_id', $household->household_status_id);

    $meterId             = old('meter_id', $meter?->id);
    $meterCaseId         = old('meter_case_id', $meter?->meter_case_id);
    $meterActive         = old('meter_active', $meter?->meter_active);
    $meterEnergySystemId = old('meter_energy_system_id', $meter?->energy_system_id);
@endphp

<style>
    .dhx-form label { display: block; margin-top: 0; margin-bottom: .35rem; font-weight: 500; }
    .dhx-form .form-text { font-size: .78rem; }
    .dhx-old { border-top: 4px solid #ffab00; }
    .dhx-new { border-top: 4px solid #71dd37; }
    .dhx-section-title { display: flex; align-items: center; gap: .5rem; margin-bottom: 1rem; }
    .dhx-actions { position: sticky; bottom: 0; z-index: 5; }
    .dhx-readonly { background: rgba(133,146,163,.12); }
</style>

{{-- Header --}}
<div class="d-flex flex-wrap justify-content-between align-items-center py-3 mb-2">
    <div>
        <small class="text-muted">Displaced families / Edit</small>
        <h4 class="mb-1 mt-1">
            {{ $dh->Household->english_name }}
            @if($dh->DisplacedHouseholdStatus)
                <span class="badge ms-2 align-middle fs-6"
                    style="background: {{ $headerColor }}26; color: {{ $headerColor }}">
                    {{ $dh->DisplacedHouseholdStatus->name }}
                </span>
            @endif
        </h4>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ url('displaced-household/' . $dh->id) }}" class="btn btn-outline-secondary">
            <i class="bx bx-show me-1"></i> View record
        </a>
        <a href="{{ url('displaced-summary') }}" class="btn btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i> Back to list
        </a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <strong>Please fix the following:</strong>
        <ul class="mb-0 mt-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Shared household: only shows who it shares with --}}
@if($isShared)
    <div class="alert alert-info">
        <i class="bx bx-link me-1"></i>
        This household is <strong>shared with {{ $mainName }}</strong>. The meter, energy system and reconnection date
        belong to the main user and are copied here automatically.
        <a href="{{ route('all-meter.edit', $mainMeter->id) }}" target="_blank" class="alert-link ms-1">Open the main user</a>
    </div>
@endif

{{-- Main user: who shares this meter (can be several) --}}
@if(!$isShared && $sharedHouseholds->isNotEmpty())
    <div class="card mb-4" style="border-left:4px solid #03c3ec">
        <div class="card-body">
            <div class="dhx-section-title">
                <span class="badge bg-label-info p-2"><i class="bx bx-group fs-5"></i></span>
                <div>
                    <h5 class="mb-0">Households sharing this meter ({{ $sharedHouseholds->count() }})</h5>
                    <small class="text-muted">Their energy system and reconnection date follow this user.</small>
                </div>
            </div>
            <ul class="list-group list-group-flush">
                @foreach($sharedHouseholds as $sh)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>{{ $sh->english_name }}</span>
                        @if($sh->displaced_id)
                            <a href="{{ url('displaced-household/' . $sh->displaced_id . '/edit') }}" target="_blank"
                               class="badge bg-label-danger">{{ $sh->displaced_status ?: 'Displaced' }}</a>
                        @else
                            <span class="badge bg-label-secondary">Not displaced</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<form method="POST" action="{{ route('displaced-household.update', $dh->id) }}"
    enctype="multipart/form-data" class="dhx-form" id="dhEditForm">
    @csrf
    @method('PATCH')

    {{-- Old vs new location --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card dhx-old h-100">
                <div class="card-body">
                    <div class="dhx-section-title">
                        <span class="badge bg-label-warning p-2"><i class="bx bx-home-alt fs-5"></i></span>
                        <div>
                            <h5 class="mb-0">Where they were</h5>
                            <small class="text-muted">Read only</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label>Old community</label>
                        <input type="text" class="form-control dhx-readonly" disabled
                            value="{{ $dh->OldCommunity?->english_name }}">
                    </div>
                    <div class="mb-3">
                        <label>Old meter number</label>
                        <input type="text" class="form-control dhx-readonly" disabled
                            value="{{ $dh->old_meter_number }}">
                    </div>
                    <div class="mb-0">
                        <label>Old energy system</label>
                        <input type="text" class="form-control dhx-readonly" disabled
                            value="{{ $dh->OldEnergySystem?->name }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card dhx-new h-100">
                <div class="card-body">
                    <div class="dhx-section-title">
                        <span class="badge bg-label-success p-2"><i class="bx bx-map-pin fs-5"></i></span>
                        <div>
                            <h5 class="mb-0">Where they are now</h5>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label>New community</label>
                        {{-- Not required here: "None" clears it (they have not moved). It is required only for Reconnected (see script). --}}
                        <select class="selectpicker form-control @error('new_community_id') is-invalid @enderror"
                            data-live-search="true" name="new_community_id" id="newCommunity">
                            <option value="">None (has not moved)</option>
                            @foreach($communities as $community)
                                <option value="{{ $community->id }}"
                                    data-sub-region="{{ $community->sub_region_id }}"
                                    {{ (int) $newCommunityId === (int) $community->id ? 'selected' : '' }}>
                                    {{ $community->english_name }}
                                </option>
                            @endforeach
                            </select>
                        <div class="form-text">Required for Reconnected and Reconnection Pending (Needs New System). Choosing "None" for other statuses puts the household and its meters back in the old community.</div>
                    </div>

                    <div class="mb-3">
                        <label>New energy system</label>
                        <input type="text" class="form-control dhx-readonly" id="displayNewEnergySystem"
                            value="{{ $dh->NewEnergySystem->name ?? ($isShared ? $mainSystemName : null) }}" readonly>
                    </div>

                    @unless($isShared)
                        <div class="mb-0">
                            <label>New meter number</label>
                            <input type="text" class="form-control dhx-readonly" id="displayNewMeterNumber"
                                value="{{ $dh->new_meter_number }}" readonly>
                        </div>
                    @else
                        <div class="mb-0">
                            <label>Shared with</label>
                            <input type="text" class="form-control dhx-readonly" value="{{ $mainName }}" readonly>
                        </div>
                    @endunless
                </div>
            </div>
        </div>
    </div>

    {{-- Displacement details --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="dhx-section-title">
                <span class="badge bg-label-danger p-2"><i class="bx bx-error fs-5"></i></span>
                <h5 class="mb-0">Displacement details</h5>
            </div>

            <div class="row g-3">
                <div class="col-md-6 col-xl-3">
                    <label>Date of displacement</label>
                    <input type="date" name="displacement_date" id="displacementDate"
                        class="form-control @error('displacement_date') is-invalid @enderror"
                        value="{{ $displacementDate }}">
                </div>

                <div class="col-md-6 col-xl-3">
                    <label>Area</label>
                    <select name="area" class="form-select @error('area') is-invalid @enderror">
                        <option value="" disabled {{ $area ? '' : 'selected' }}>Choose one...</option>
                        @foreach(['A', 'B', 'C'] as $a)
                            <option value="{{ $a }}" {{ $area === $a ? 'selected' : '' }}>Area {{ $a }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6 col-xl-3">
                    <label>Region</label>
                    <select class="selectpicker form-control @error('sub_region_id') is-invalid @enderror"
                        data-live-search="true" name="sub_region_id">
                        <option value="" disabled {{ $subRegionId ? '' : 'selected' }}>Choose one...</option>
                        @foreach($subRegions as $subRegion)
                            <option value="{{ $subRegion->id }}"
                                {{ (int) $subRegionId === (int) $subRegion->id ? 'selected' : '' }}>
                                {{ $subRegion->english_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6 col-xl-3">
                    <label>System retrieved</label>
                    <select class="form-select" name="system_retrieved">
                        <option value="" {{ $retrieved ? '' : 'selected' }}>Not set</option>
                        @foreach(['Yes', 'No', 'Destroyed'] as $opt)
                            <option value="{{ $opt }}" {{ $retrieved === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Energy Details (Reconnected only). Not shown for shared households: they follow the main user. --}}
    @unless($isShared)
    <div class="card mb-4" id="energyDetailsWrap" style="{{ $currentStatus === 4 ? '' : 'display:none' }}">
        <div class="card-body">

            <div class="dhx-section-title">
                <span class="badge bg-label-success p-2"><i class="bx bx-plug fs-5"></i></span>
                <div>
                    <h5 class="mb-0">Energy Details</h5>
                    <small class="text-muted">Changes are saved directly to all_energy_meters.</small>
                </div>
            </div>

            <div class="row g-3">

                {{-- With more than one meter the user picks which one is being reconnected --}}
                @if($meters->count() > 1)
                    <div class="col-12">
                        <label>Meter being reconnected</label>
                        <select name="meter_id" id="meterId" class="form-select @error('meter_id') is-invalid @enderror">
                            @foreach($meters as $m)
                                <option value="{{ $m->id }}"
                                    data-number="{{ $m->meter_number }}" data-system="{{ $m->energy_system_id }}"
                                    data-case="{{ $m->meter_case_id }}" data-active="{{ $m->meter_active }}"
                                    data-date="{{ $m->suggested_date }}"
                                    {{ (int) $meterId === (int) $m->id ? 'selected' : '' }}>
                                    {{ $m->meter_number }} - {{ $m->system_name ?: 'no system' }} ({{ $m->case_name ?: 'no case' }})
                                </option>
                            @endforeach
                        </select>
                        @error('meter_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                @else
                    <input type="hidden" name="meter_id" value="{{ $meter?->id }}">
                    @if(!$meter)
                        <div class="col-12">
                            <div class="alert alert-warning mb-0">
                                This household has no meter in all_energy_meters. Add or link the meter first, then set the status to Reconnected.
                            </div>
                        </div>
                    @endif
                @endif

                <div class="col-md-6">
                    <label>Meter Number</label>
                    <input type="text" class="form-control @error('meter_number') is-invalid @enderror"
                        name="meter_number" id="meterNumber" maxlength="11"
                        value="{{ old('meter_number', $meter?->meter_number) }}">
                    @error('meter_number')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label>Meter energy system</label>
                    <select name="meter_energy_system_id" id="meterEnergySystemId"
                        class="selectpicker form-control" data-live-search="true">
                        <option value="">Not set</option>
                        @foreach($energySystems as $system)
                            <option value="{{ $system->id }}"
                                {{ (string) $meterEnergySystemId === (string) $system->id ? 'selected' : '' }}>
                                {{ $system->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label>Meter case</label>
                    <select name="meter_case_id" id="meterCaseId" class="selectpicker form-control" data-live-search="true">
                        <option value="">Not set</option>
                        @foreach($meterCases as $case)
                            <option value="{{ $case->id }}"
                                {{ (string) $meterCaseId === (string) $case->id ? 'selected' : '' }}>
                                {{ $case->meter_case_name_english }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label>Meter active</label>
                    <select name="meter_active" id="meterActive" class="form-select">
                        <option value="">Not set</option>
                        <option value="Yes" {{ $meterActive === 'Yes' ? 'selected' : '' }}>Yes</option>
                        <option value="No" {{ $meterActive === 'No' ? 'selected' : '' }}>No</option>
                    </select>
                </div>

            </div>
        </div>
    </div>
    @endunless

    {{-- Status and reconnection --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="dhx-section-title">
                <span class="badge bg-label-primary p-2"><i class="bx bx-transfer fs-5"></i></span>
                <h5 class="mb-0">Status and reconnection</h5>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label>Displaced Household status</label>
                    <select class="selectpicker form-control @error('displaced_household_status_id') is-invalid @enderror"
                        data-live-search="true" name="displaced_household_status_id" id="dhStatus" required>
                        <option value="" disabled {{ $currentStatus ? '' : 'selected' }}>Choose one...</option>
                        @foreach($displacedStatuses as $displacedStatus)
                            <option value="{{ $displacedStatus->id }}"
                                {{ $currentStatus === (int) $displacedStatus->id ? 'selected' : '' }}>
                                {{ $displacedStatus->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Only relevant when the status is Reconnected (id 4). Shared households follow the main user. --}}
                <div class="col-md-6" id="reconnectionDateWrap" style="{{ $currentStatus === 4 ? '' : 'display:none' }}">
                    <label>Reconnection date</label>
                    <input type="date" name="reconnection_date" id="reconnectionDate"
                        class="form-control @error('reconnection_date') is-invalid @enderror"
                        value="{{ $reconnectionDate }}"
                        min="{{ $displacementDate }}" max="{{ date('Y-m-d') }}"
                        {{ $isShared ? 'readonly' : '' }}
                        {{ $currentStatus === 4 ? ($isShared ? '' : 'required') : 'disabled' }}>
                    <div class="form-text">{{ $isShared ? 'Follows the main user.' : 'Required when the status is Reconnected.' }}</div>
                    @error('reconnection_date')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" style="resize: vertical" rows="4"
                        placeholder="Anything the team should know about this household">{{ $notes }}</textarea>
                </div>
            </div>
        </div>
    </div>

    {{-- Household Information --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="dhx-section-title">
                <span class="badge bg-label-info p-2"><i class="bx bx-group fs-5"></i></span>
                <h5 class="mb-0">Household Information</h5>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label>Household status</label>
                    <select class="selectpicker form-control @error('household_status_id') is-invalid @enderror"
                        data-live-search="true" name="household_status_id" id="householdStatusId">
                        <option value="" {{ $householdStatusId ? '' : 'selected' }}>Not set</option>
                        @foreach($householdStatuses as $hs)
                            <option value="{{ $hs->id }}" {{ $householdStatusId === (int) $hs->id ? 'selected' : '' }}>
                                {{ $hs->status }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Saved on the household record (households.household_status_id). This is not the displaced status above.</div>
                    @error('household_status_id')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6"></div>

                <div class="col-md-4">
                    <label>Number of males</label>
                    <input type="number" name="number_of_male"
                        class="form-control @error('number_of_male') is-invalid @enderror"
                        min="0" max="99" value="{{ $numberOfMale }}">
                </div>

                <div class="col-md-4">
                    <label>Number of females</label>
                    <input type="number" name="number_of_female"
                        class="form-control @error('number_of_female') is-invalid @enderror"
                        min="0" max="99" value="{{ $numberOfFemale }}">
                </div>

                <div class="col-md-4">
                    <label>Number of adults</label>
                    <input type="number" name="number_of_adults"
                        class="form-control @error('number_of_adults') is-invalid @enderror"
                        min="0" max="99" value="{{ $numberOfAdults }}">
                </div>

                <div class="col-md-4">
                    <label>Number of children</label>
                    <input type="number" name="number_of_children"
                        class="form-control @error('number_of_children') is-invalid @enderror"
                        min="0" max="99" value="{{ $numberOfChildren }}">
                </div>

                <div class="col-md-8">
                    <label>Phone number</label>
                    <input type="text" name="phone_number"
                        class="form-control @error('phone_number') is-invalid @enderror"
                        maxlength="30" value="{{ $phoneNumber }}">
                </div>
            </div>
        </div>
    </div>

    {{-- Actions --}}
    <div class="card dhx-actions">
        <div class="card-body py-3 d-flex justify-content-end gap-2">
            <a href="{{ url('displaced-summary') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary" id="dhSave">
                <i class="bx bx-save me-1"></i> Save changes
            </button>
        </div>
    </div>
</form>

<script>
    $(function () {

        var isShared = @json($isShared);

        function toggleReconnection() {
            var reconnected = $('#dhStatus').val() == '4';

            $('#reconnectionDateWrap').toggle(reconnected);
            $('#energyDetailsWrap').toggle(reconnected);

            $('#reconnectionDate')
                .prop('required', reconnected && !isShared)
                .prop('disabled', !reconnected);

            // Required for Reconnected (4) and Reconnection Pending - Needs New System (3); otherwise it can be cleared.
            var needsCommunity = ['3', '4'].indexOf(String($('#dhStatus').val())) !== -1;
            $('#newCommunity').prop('required', needsCommunity);

            // These fields do not exist for shared households, so this does nothing for them.
            $('#meterId, #meterNumber, #meterEnergySystemId, #meterCaseId, #meterActive')
                .prop('disabled', !reconnected);

            $('.selectpicker').selectpicker('refresh');
        }

        $('#dhStatus').on('change', toggleReconnection);

        toggleReconnection();

        // Picking another meter loads its values into the form.
        $('#meterId').on('change', function () {
            var opt = $(this).find('option:selected');

            $('#meterNumber').val(opt.data('number')).trigger('input');
            $('#meterEnergySystemId').selectpicker('val', String(opt.data('system') || '')).trigger('change');
            $('#meterCaseId').selectpicker('val', String(opt.data('case') || ''));
            $('#meterActive').val(opt.data('active') || '');

            if (opt.data('date')) {
                $('#reconnectionDate').val(opt.data('date'));
            }
        });

        // Synchronize meter number display.
        $('#meterNumber').on('input', function () {
            $('#displayNewMeterNumber').val($(this).val());
        });

        // Synchronize energy system display.
        $('#meterEnergySystemId').on('changed.bs.select change', function () {
            var systemName = $(this).find('option:selected').text().trim();

            $('#displayNewEnergySystem').val($(this).val() ? systemName : '');
        });

        // Used meter: automatically assign today's reconnection date.
        $('#meterCaseId').on('changed.bs.select change', function () {
            var selectedCase = $(this).find('option:selected').text().trim();

            if (selectedCase.toLowerCase() === 'used') {
                var today = new Date();

                var currentDate = today.getFullYear() + '-' +
                    String(today.getMonth() + 1).padStart(2, '0') + '-' +
                    String(today.getDate()).padStart(2, '0');

                $('#reconnectionDate').val(currentDate);
            }
        });

        // Displacement date restriction.
        $('#displacementDate').on('change', function () {
            $('#reconnectionDate').attr('min', $(this).val());
        });

        // Prevent double submission.
        $('#dhEditForm').on('submit', function () {
            $('#dhSave').prop('disabled', true).text('Saving...');
        });

        // Automatically update Region when New Community changes.
        $('#newCommunity').on('changed.bs.select change', function () {

            var subRegionId = $(this).find('option:selected').data('sub-region') || '';

            $('select[name="sub_region_id"]')
                .selectpicker('val', String(subRegionId));
        });

    });
</script>

@endsection