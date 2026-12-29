@php
    $locationLabels = [
        'community' => 'Community',
        'repository' => 'Repository',
        'town' => 'Town',
        'greenhouse' => 'Green House',
        'energy_system' => 'Energy Room',
    ];

    if ($cameraCommunity->community_id) {
        $locationName = optional($cameraCommunity->Community)->english_name;
    } elseif ($cameraCommunity->repository_id) {
        $locationName = optional($cameraCommunity->Repository)->name;
    } elseif ($cameraCommunity->town_id) {
        $locationName = optional($towns->firstWhere('id', $cameraCommunity->town_id))->english_name;
    } elseif ($cameraCommunity->greenhouse_id) {
        $locationName = optional($greenHouses->firstWhere('id', $cameraCommunity->greenhouse_id))->english_name;
    } elseif ($cameraCommunity->energy_system_id) {
        $locationName = optional($energySystems->firstWhere('id', $cameraCommunity->energy_system_id))->name;
    } else {
        $locationName = null;
    }
    $locationName = $locationName ?: 'Unknown location';

    $compoundsForCommunity = collect($compounds)->where('community_id', $cameraCommunity->community_id);
    $installedTotal = $communityCameraTypes->sum('number');
    $addedTotal = collect($cameraAdditionRows)->sum('number_of_cameras');

    // Model lists for the "add a row" tables
    $cameraModelList = $cameras->map(fn ($c) => ['id' => $c->id, 'model' => $c->model])->values();
    $nvrModelList = $nvrCameras->map(fn ($n) => ['id' => $n->id, 'model' => $n->model])->values();
@endphp

@extends('layouts/layoutMaster')

@section('title', 'edit installed camera')

@include('layouts.all')

@section('content')

@include('services.camera.partials.styles')

{{-- Header --}}
<div class="d-flex flex-wrap justify-content-between align-items-center py-3 mb-2">
    <div>
        <small class="text-muted">Installed cameras / Edit</small>
        <h4 class="mb-1 mt-1">
            {{ $locationName }}
            @if($locationType)
                <span class="badge bg-label-primary ms-2 align-middle fs-6">{{ $locationLabels[$locationType] }}</span>
            @endif
            <span class="badge bg-label-success ms-1 align-middle fs-6">{{ $installedTotal }} installed</span>
            @if($addedTotal > 0)
                <span class="badge bg-label-info ms-1 align-middle fs-6">{{ $addedTotal }} added</span>
            @endif
            @if($cameraCommunity->comet_internal)
                <span class="badge bg-label-secondary ms-1 align-middle fs-6">Comet-ME internal</span>
            @endif
        </h4>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ url('camera/' . $cameraCommunity->id) }}" class="btn btn-outline-secondary">
            <i class="bx bx-show me-1"></i> View details
        </a>
        <a href="{{ route('camera.all') }}#installed" class="btn btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i> Back to list
        </a>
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

<form method="POST" action="{{ route('camera.update', $cameraCommunity->id) }}" enctype="multipart/form-data" class="emx-form" id="cameraEditForm">
    @csrf
    @method('PATCH')

    <div class="row g-4 mb-4">

        {{-- Location --}}
        <div class="col-lg-6">
            <div class="card h-100" id="location">
                <div class="card-body">
                    <div class="emx-title">
                        <span class="badge bg-label-success p-2"><i class="bx bx-map-pin fs-5"></i></span>
                        <h5 class="mb-0">Location</h5>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Location type</label>
                            <select name="location_type" id="editLocationType" class="selectpicker form-control" required>
                                @foreach($locationLabels as $value => $label)
                                    <option value="{{ $value }}" @selected($locationType === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 edit-location-field" id="editCommunityField">
                            <label>Community</label>
                            <select name="community_id" id="editCommunity" class="selectpicker form-control" data-live-search="true">
                                <option value="">Choose one...</option>
                                @foreach($communities as $community)
                                    <option value="{{ $community->id }}" @selected($cameraCommunity->community_id == $community->id)>
                                        {{ $community->english_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 edit-location-field" id="editRepositoryField">
                            <label>Repository</label>
                            <select name="repository_id" id="editRepository" class="selectpicker form-control" data-live-search="true">
                                <option value="">Choose one...</option>
                                @foreach($repositories as $repository)
                                    <option value="{{ $repository->id }}" @selected($cameraCommunity->repository_id == $repository->id)>
                                        {{ $repository->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 edit-location-field" id="editTownField">
                            <label>Town</label>
                            <select name="town_id" id="editTown" class="selectpicker form-control" data-live-search="true">
                                <option value="">Choose one...</option>
                                @foreach($towns as $town)
                                    <option value="{{ $town->id }}" @selected($cameraCommunity->town_id == $town->id)>
                                        {{ $town->english_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 edit-location-field" id="editGreenhouseField">
                            <label>Green house</label>
                            <select name="greenhouse_id" id="editGreenhouse" class="selectpicker form-control" data-live-search="true">
                                <option value="">Choose one...</option>
                                @foreach($greenHouses as $greenHouse)
                                    <option value="{{ $greenHouse->id }}" @selected($cameraCommunity->greenhouse_id == $greenHouse->id)>
                                        {{ $greenHouse->english_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 edit-location-field" id="editEnergySystemField">
                            <label>Energy room</label>
                            <select name="energy_system_id" id="editEnergySystem" class="selectpicker form-control" data-live-search="true">
                                <option value="">Choose one...</option>
                                @foreach($energySystems as $energySystem)
                                    <option value="{{ $energySystem->id }}" @selected($cameraCommunity->energy_system_id == $energySystem->id)>
                                        {{ $energySystem->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6" id="editCompoundField">
                            <label>Compound</label>
                            <select id="compound_id_select" name="compound_id" class="selectpicker form-control"
                                data-live-search="true" @disabled($compoundsForCommunity->count() == 0)>
                                @if($compoundsForCommunity->count() == 0)
                                    <option value="" selected>No compounds available</option>
                                @else
                                    <option value="" @selected(!$cameraCommunity->compound_id)>Not set</option>
                                    @foreach($compoundsForCommunity as $compound)
                                        <option value="{{ $compound->id }}" @selected($cameraCommunity->compound_id == $compound->id)>
                                            {{ $compound->english_name }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-6" id="editResponsibleField">
                            <label>Responsible household</label>
                            <select name="household_id" class="selectpicker form-control" data-live-search="true">
                                <option value="">Not set</option>
                                @foreach($households as $household)
                                    <option value="{{ $household->id }}" @selected($cameraCommunity->household_id == $household->id)>
                                        {{ $household->english_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Installation --}}
        <div class="col-lg-6">
            <div class="card h-100" id="installation">
                <div class="card-body">
                    <div class="emx-title">
                        <span class="badge bg-label-warning p-2"><i class="bx bx-cctv fs-5"></i></span>
                        <h5 class="mb-0">Installation</h5>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Date of installation</label>
                            <input type="date" name="date" class="form-control" value="{{ $cameraCommunity->date }}">
                        </div>
                        <div class="col-md-6">
                            <label>Comet-ME internally</label>
                            <select name="comet_internal" class="form-select">
                                <option value="0" @selected(!$cameraCommunity->comet_internal)>No</option>
                                <option value="1" @selected($cameraCommunity->comet_internal)>Yes</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>Ci4</label>
                            <input type="number" name="ci4" class="form-control" value="{{ $cameraCommunity->ci4 }}" min="0">
                        </div>
                        <div class="col-md-6">
                            <label>Electricity cable length (m)</label>
                            <input type="number" name="electricity_cable_number" class="form-control"
                                value="{{ $cameraCommunity->electricity_cable_number }}" min="0" step="0.1">
                        </div>
                        <div class="col-md-12">
                            <label>Camera accessories number</label>
                            <input type="text" name="camera_accessories_number" class="form-control"
                                value="{{ $cameraCommunity->camera_accessories_number }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Installed cameras --}}
    <div class="card mb-4" id="installed-cameras">
        <div class="card-body">
            <div class="emx-title">
                <span class="badge bg-label-primary p-2"><i class="bx bx-camera fs-5"></i></span>
                <h5 class="mb-0">Installed cameras</h5>
            </div>

            @if(count($communityCameraTypes) > 0)
                <div class="table-responsive">
                    <table id="communityCameraTable" class="table table-sm table-striped emx-table mb-4">
                        <thead>
                            <tr>
                                <th>Camera model</th>
                                <th># of cameras</th>
                                <th>SD card number</th>
                                <th>Camera base number</th>
                                <th>Internet cable (m)</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($communityCameraTypes as $communityCameraType)
                                <tr class="communityCameraTypesRow"
                                    data-id="{{ $communityCameraType->id }}"
                                    data-number="{{ $communityCameraType->number ?? '' }}"
                                    data-sd-card="{{ $communityCameraType->sd_card_number ?? '' }}"
                                    data-camera-base="{{ $communityCameraType->camera_base_number ?? '' }}"
                                    data-internet-cable-number="{{ $communityCameraType->internet_cable_number ?? '' }}">
                                    <td>{{ optional($communityCameraType->Camera)->model }}</td>
                                    <td class="js-number">{{ $communityCameraType->number }}</td>
                                    <td class="js-sd">{{ $communityCameraType->sd_card_number ?: '-' }}</td>
                                    <td class="js-base">{{ $communityCameraType->camera_base_number ?: '-' }}</td>
                                    <td class="js-cable">{{ $communityCameraType->internet_cable_number ?: '-' }}</td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn btn-sm updateCommunityCamera" title="Edit"><i class="fa fa-pen text-info"></i></a>
                                        <a class="btn btn-sm deleteCommunityCamera" data-id="{{ $communityCameraType->id }}" title="Delete">
                                            <i class="fa fa-trash text-danger"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <label>{{ count($communityCameraTypes) > 0 ? 'Add more camera models' : 'Add camera models' }}</label>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle emx-table mb-2" id="dynamicAddRemoveCamera">
                    <thead>
                        <tr>
                            <th>Camera model</th>
                            <th># of cameras</th>
                            <th>SD card number</th>
                            <th>Camera base number</th>
                            <th>Internet cable (m)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addCameraForCommunityButton">
                <i class="bx bx-plus me-1"></i> Add a row
            </button>
            <div class="form-text">Empty rows are ignored.</div>
        </div>
    </div>

    {{-- NVRs --}}
    <div class="card mb-4" id="nvrs">
        <div class="card-body">
            <div class="emx-title">
                <span class="badge bg-label-info p-2"><i class="bx bx-hdd fs-5"></i></span>
                <h5 class="mb-0">NVRs</h5>
            </div>

            @if(count($communityNvrTypes) > 0)
                <div class="table-responsive">
                    <table id="communityNvrCameraTable" class="table table-sm table-striped emx-table mb-4">
                        <thead>
                            <tr>
                                <th>NVR model</th>
                                <th># of NVRs</th>
                                <th>IP address</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($communityNvrTypes as $communityNvrType)
                                <tr>
                                    <td>{{ optional($communityNvrType->NvrCamera)->model }}</td>
                                    <td>{{ $communityNvrType->number }}</td>
                                    <td style="min-width:180px">
                                        <input type="text" class="ipAddressNvr form-control form-control-sm" data-id="{{ $communityNvrType->id }}"
                                            value="{{ $communityNvrType->ip_address }}" placeholder="Enter IP address">
                                    </td>
                                    <td class="text-end">
                                        <a class="btn btn-sm deleteCommunityNvrCamera" data-id="{{ $communityNvrType->id }}" title="Delete">
                                            <i class="fa fa-trash text-danger"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="form-text mb-3" style="margin-top:-1rem">An IP address is saved as soon as you leave the field.</div>
            @endif

            <label>{{ count($communityNvrTypes) > 0 ? 'Add more NVRs' : 'Add NVRs' }}</label>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle emx-table mb-2" id="dynamicAddRemoveNvr">
                    <thead>
                        <tr>
                            <th>NVR model</th>
                            <th># of NVRs</th>
                            <th>IP address</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addNvrForCommunityButton">
                <i class="bx bx-plus me-1"></i> Add a row
            </button>
            <div class="form-text">Empty rows are ignored.</div>
        </div>
    </div>

    @include('services.camera.partials.additions-card')

    <div class="row g-4 mb-4">

        {{-- Donors --}}
        <div class="col-lg-6">
            <div class="card h-100" id="donors">
                <div class="card-body">
                    <div class="emx-title">
                        <span class="badge bg-label-primary p-2"><i class="bx bx-donate-heart fs-5"></i></span>
                        <h5 class="mb-0">Installation donors</h5>
                    </div>

                    @if(count($cameraDonors) > 0)
                        <table id="cameraDonorsTable" class="table table-sm table-striped">
                            <tbody>
                                @foreach($cameraDonors as $cameraDonor)
                                    <tr>
                                        <td>{{ optional($cameraDonor->Donor)->donor_name }}</td>
                                        <td class="text-end">
                                            <a class="btn btn-sm deleteCameraDonor" data-id="{{ $cameraDonor->id }}"><i class="fa fa-trash text-danger"></i></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <label>{{ count($cameraDonors) > 0 ? 'Add more donors' : 'Add donors' }}</label>
                    <select class="selectpicker form-control" multiple data-live-search="true" title="Choose donors..."
                        name="{{ count($cameraDonors) > 0 ? 'donors[]' : 'new_donors[]' }}">
                        @foreach((count($cameraDonors) > 0 ? $moreDonors : $donors) as $donor)
                            <option value="{{ $donor->id }}">{{ $donor->donor_name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Donors of added cameras are set on each addition in the Added cameras section.</div>
                </div>
            </div>
        </div>

        {{-- Photos --}}
        <div class="col-lg-6">
            <div class="card h-100" id="photos">
                <div class="card-body">
                    <div class="emx-title">
                        <span class="badge bg-label-secondary p-2"><i class="bx bx-image fs-5"></i></span>
                        <h5 class="mb-0">Photos</h5>
                    </div>

                    @if(count($cameraCommunityPhotos) > 0)
                        <div class="row g-2 mb-3" id="cameraCommunityPhotoTable">
                            @foreach($cameraCommunityPhotos as $cameraCommunityPhoto)
                                <div class="col-4 emx-photo">
                                    <a href="{{ url('/cameras/community/' . $cameraCommunityPhoto->slug) }}" target="_blank">
                                        <img src="{{ url('/cameras/community/' . $cameraCommunityPhoto->slug) }}" alt="">
                                    </a>
                                    <a class="btn btn-sm btn-light deleteCommunityCameraPhoto" data-id="{{ $cameraCommunityPhoto->id }}" title="Delete">
                                        <i class="fa fa-trash text-danger"></i>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <label>{{ count($cameraCommunityPhotos) > 0 ? 'Upload more photos' : 'Upload photos' }}</label>
                    <input type="file" class="form-control" multiple
                        name="{{ count($cameraCommunityPhotos) > 0 ? 'more_photos[]' : 'new_photos[]' }}"
                        accept="image/png, image/jpeg, image/jpg, image/gif">
                    <div class="form-text">Allowed JPG, JPEG, GIF or PNG.</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Notes --}}
    <div class="card mb-4" id="notes">
        <div class="card-body">
            <label>Notes</label>
            <textarea class="form-control" name="notes" rows="3" style="resize: vertical">{{ trim((string) $cameraCommunity->notes) }}</textarea>
        </div>
    </div>

    {{-- Actions --}}
    <div class="card emx-actions">
        <div class="card-body py-3 d-flex justify-content-end gap-2">
            <a href="{{ route('camera.all') }}#installed" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary" id="emxSave"><i class="bx bx-save me-1"></i> Save changes</button>
        </div>
    </div>
</form>

<script>
$(function () {

    var csrfToken = '{{ csrf_token() }}';

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    // Confirm, call a delete route, then run onDone
    function confirmDelete(title, url, method, id, onDone) {
        Swal.fire({
            icon: 'warning', title: title,
            showDenyButton: true, confirmButtonText: 'Confirm'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: url, type: method,
                data: {id: id, _token: csrfToken},
                success: function (response) {
                    if (response.success == 1) {
                        Swal.fire({icon: 'success', title: response.msg, confirmButtonText: 'Okay!'});
                        onDone();
                    } else {
                        Swal.fire({icon: 'error', title: response.msg || 'Delete failed'});
                    }
                }
            });
        });
    }

    function fadeRemove($el) {
        $el.fadeOut(600, function () { $el.remove(); });
    }

    // ---- Location ----
    function showEditLocationFields(type, clearValues) {
        $('.edit-location-field, #editCompoundField, #editResponsibleField').hide();

        if (clearValues) {
            $('#editCommunity, #editRepository, #editTown, #editGreenhouse, #editEnergySystem').val('');
            $('#compound_id_select').html('<option value="">Not set</option>').prop('disabled', true);
            $('select[name="household_id"]').html('<option value="">Not set</option>');
        }

        if (type === 'community') {
            $('#editCommunityField, #editCompoundField, #editResponsibleField').show();
        } else if (type === 'repository') {
            $('#editRepositoryField').show();
        } else if (type === 'town') {
            $('#editTownField').show();
        } else if (type === 'greenhouse') {
            $('#editGreenhouseField').show();
        } else if (type === 'energy_system') {
            $('#editEnergySystemField').show();
        }

        $('.selectpicker').selectpicker('refresh');
    }

    showEditLocationFields($('#editLocationType').val(), false);

    $('#editLocationType').on('change', function () {
        showEditLocationFields($(this).val(), true);
    });

    $('#editCommunity').on('change', function () {
        var communityId = $(this).val();
        var $household = $('select[name="household_id"]');
        var $compound = $('#compound_id_select');

        $household.html('<option value="">Not set</option>');
        $compound.html('<option value="">Not set</option>').prop('disabled', true);
        $('.selectpicker').selectpicker('refresh');

        if (!communityId) return;

        $.get("{{ url('progress-household/household/get_by_community') }}/" + communityId, function (data) {
            $household.html(data.html).selectpicker('refresh');
        });

        $.get("{{ url('compounds/by-community') }}/" + communityId, function (compounds) {
            var hasCompounds = Array.isArray(compounds) && compounds.length > 0;
            var options = '<option value="">' + (hasCompounds ? 'Not set' : 'No compounds available') + '</option>';
            (compounds || []).forEach(function (c) {
                options += '<option value="' + c.id + '">' + escapeHtml(c.english_name) + '</option>';
            });
            $compound.html(options).prop('disabled', !hasCompounds).selectpicker('refresh');
        });
    });

    // New camera rows. Indexes are explicit so every field of a row stays together.
    var cameraOptions = '<option value="">Choose one...</option>' + @json($cameraModelList)
        .map(function (c) { return '<option value="' + c.id + '">' + escapeHtml(c.model) + '</option>'; }).join('');
    var cameraRowIndex = 0;

    function addCameraRow() {
        var i = cameraRowIndex++;
        $('#dynamicAddRemoveCamera tbody').append(
            '<tr>' +
                '<td style="min-width:200px"><select class="form-select form-select-sm" name="camera_id[' + i + ']">' + cameraOptions + '</select></td>' +
                '<td><input type="number" min="1" class="form-control form-control-sm" name="addMoreInputFieldsCameraNumber[' + i + '][subject]" placeholder="# of cameras"></td>' +
                '<td><input type="number" class="form-control form-control-sm" name="addMoreInputFieldsSdCard[' + i + '][subject]" placeholder="SD card number"></td>' +
                '<td><input type="text" class="form-control form-control-sm" name="addMoreInputFieldsCameraBaseNumber[' + i + '][subject]" placeholder="Camera base number"></td>' +
                '<td><input type="number" min="0" step="0.1" class="form-control form-control-sm" name="addMoreInputFieldsInternetCableNumber[' + i + '][subject]" placeholder="Meters"></td>' +
                '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger emx-remove-row" title="Remove"><i class="fa fa-times"></i></button></td>' +
            '</tr>'
        );
    }

    $('#addCameraForCommunityButton').on('click', addCameraRow);
    addCameraRow();

    // ---- NVRs ----
    $('#communityNvrCameraTable').on('click', '.deleteCommunityNvrCamera', function () {
        var $row = $(this).closest('tr');
        confirmDelete('Are you sure you want to delete this installed NVR?',
            "{{ route('deleteCommunityNvrCamera') }}", 'get', $(this).data('id'), function () { fadeRemove($row); });
    });

    $('.ipAddressNvr').on('change', function () {
        $.ajax({
            type: 'POST',
            url: "{{ url('camera/update_ip') }}",
            data: {id: $(this).data('id'), ip_address: $(this).val(), _token: csrfToken},
            success: function () {
                Swal.fire({icon: 'success', title: 'IP address updated successfully!', confirmButtonText: 'Okay!'});
            },
            error: function () {
                Swal.fire({icon: 'error', title: 'Could not save the IP address'});
            }
        });
    });

    var nvrOptions = '<option value="">Choose one...</option>' + @json($nvrModelList)
        .map(function (n) { return '<option value="' + n.id + '">' + escapeHtml(n.model) + '</option>'; }).join('');
    var nvrRowIndex = 0;

    function addNvrRow() {
        var i = nvrRowIndex++;
        $('#dynamicAddRemoveNvr tbody').append(
            '<tr>' +
                '<td style="min-width:200px"><select class="form-select form-select-sm" name="nvr_id[' + i + ']">' + nvrOptions + '</select></td>' +
                '<td><input type="number" min="1" class="form-control form-control-sm" name="addMoreInputFieldsNvrNumber[' + i + '][subject]" placeholder="# of NVRs"></td>' +
                '<td><input type="text" class="form-control form-control-sm" name="addMoreInputFieldsNvrIpAddress[' + i + '][subject]" placeholder="IP address"></td>' +
                '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger emx-remove-row" title="Remove"><i class="fa fa-times"></i></button></td>' +
            '</tr>'
        );
    }

    $('#addNvrForCommunityButton').on('click', addNvrRow);
    addNvrRow();

    $(document).on('click', '.emx-remove-row', function () {
        $(this).closest('tr').remove();
    });

    // ---- Donors and photos ----
    $('#cameraDonorsTable').on('click', '.deleteCameraDonor', function () {
        var $row = $(this).closest('tr');
        confirmDelete('Are you sure you want to delete this donor?',
            "{{ route('deleteCameraDonor') }}", 'get', $(this).data('id'), function () { fadeRemove($row); });
    });

    $('#cameraCommunityPhotoTable').on('click', '.deleteCommunityCameraPhoto', function () {
        var $photo = $(this).closest('.emx-photo');
        confirmDelete('Are you sure you want to delete this photo?',
            "{{ route('deleteCommunityCameraPhoto') }}", 'get', $(this).data('id'), function () { fadeRemove($photo); });
    });

    // ---- Save: a camera row needs both a model and a number ----
    $('#cameraEditForm').on('submit', function (e) {
        var message = null;

        $('#dynamicAddRemoveCamera tbody tr').each(function () {
            var model = $(this).find('select').val();
            var number = ($(this).find('input[name*="CameraNumber"]').val() || '').trim();
            if (model && !number) message = 'Please enter the # of cameras for each new camera model.';
            if (!model && number) message = 'Please choose a camera model for each new camera row.';
        });

        $('#dynamicAddRemoveNvr tbody tr').each(function () {
            var model = $(this).find('select').val();
            var number = ($(this).find('input[name*="NvrNumber"]').val() || '').trim();
            if (model && !number) message = 'Please enter the # of NVRs for each new NVR model.';
            if (!model && number) message = 'Please choose an NVR model for each new NVR row.';
        });

        if (message) {
            e.preventDefault();
            Swal.fire({icon: 'error', title: 'Validation error', text: message});
            return false;
        }

        $('#emxSave').prop('disabled', true).text('Saving...');
    });
});
</script>


@include('services.camera.partials.edit-windows')
@endsection
