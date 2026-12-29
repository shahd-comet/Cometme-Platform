@php
    $editUrl = url('camera/' . $cameraCommunity->id . '/edit');
    $show = fn ($value) => ($value === null || $value === '') ? '-' : $value;
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Installed Camera Information')

@include('layouts.all')

@section('content')

@include('services.camera.partials.styles')

{{-- Header --}}
<div class="d-flex flex-wrap justify-content-between align-items-center py-3 mb-2">
    <div>
        <small class="text-muted">Installed cameras / Details</small>
        <h4 class="mb-1 mt-1">
            {{ $locationName }}
            <span class="badge bg-label-primary ms-2 align-middle fs-6">{{ $locationType }}</span>
            <span class="badge bg-label-success ms-1 align-middle fs-6">{{ $totalCurrentDetails }} current cameras</span>
            @if($cameraCommunity->comet_internal)
                <span class="badge bg-label-secondary ms-1 align-middle fs-6">Comet-ME internal</span>
            @endif
        </h4>
    </div>
    <div class="d-flex gap-2">
        @if($canEdit)
            <a href="{{ $editUrl }}" class="btn btn-primary"><i class="bx bx-edit me-1"></i> Edit</a>
        @endif
        <a href="{{ route('camera.all') }}#installed" class="btn btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i> Back to list
        </a>
    </div>
</div>

{{-- Totals --}}
<div class="row g-3 mb-4">
    @foreach([
        ['Current', $totalCurrentDetails, 'primary'],
        ['Installed', $installedCount, 'success'],
        ['Added', $addedCount, 'info'],
        ['Replaced', $replacedCount, 'warning'],
        ['Damaged', $damagedCount, 'danger'],
        ['Removed', $removedCount, 'secondary'],
    ] as [$label, $value, $color])
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card h-100">
                <div class="card-body py-3 emx-stat">
                    <div class="emx-stat-value text-{{ $color }}">{{ (int) $value }}</div>
                    <small>{{ $label }}</small>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4 mb-4">

    {{-- Location --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="emx-head">
                    <div class="emx-title">
                        <span class="badge bg-label-success p-2"><i class="bx bx-map-pin fs-5"></i></span>
                        <h5 class="mb-0">Location</h5>
                    </div>
                    @if($canEdit)
                        <a href="{{ $editUrl }}#location" class="btn btn-sm btn-outline-secondary"><i class="bx bx-edit-alt"></i> Edit</a>
                    @endif
                </div>

                <div class="row g-3">
                    <div class="col-md-6 emx-field"><small>Location type</small><div>{{ $locationType }}</div></div>
                    <div class="col-md-6 emx-field"><small>Location name</small><div>{{ $locationName }}</div></div>
                    <div class="col-md-6 emx-field"><small>Region</small><div>{{ $show(optional($locationRegion)->english_name) }}</div></div>
                    @if($town && !empty($town->arabic_name))
                        <div class="col-md-6 emx-field"><small>Arabic name</small><div>{{ $town->arabic_name }}</div></div>
                    @endif
                    @if($community)
                        <div class="col-md-6 emx-field"><small>Compound</small><div>{{ $show(optional($compound)->english_name) }}</div></div>
                        <div class="col-md-6 emx-field"><small>Responsible household</small><div>{{ $show(optional($responsibleHousehold)->english_name) }}</div></div>
                        <div class="col-md-6 emx-field"><small># of people</small><div>{{ $community->number_of_people ?? 0 }}</div></div>
                        <div class="col-md-6 emx-field"><small># of households</small><div>{{ $community->number_of_household ?? 0 }}</div></div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Installation --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="emx-head">
                    <div class="emx-title">
                        <span class="badge bg-label-warning p-2"><i class="bx bx-cctv fs-5"></i></span>
                        <h5 class="mb-0">Installation</h5>
                    </div>
                    @if($canEdit)
                        <a href="{{ $editUrl }}#installation" class="btn btn-sm btn-outline-secondary"><i class="bx bx-edit-alt"></i> Edit</a>
                    @endif
                </div>

                <div class="row g-3">
                    <div class="col-md-6 emx-field"><small>Date of installation</small><div>{{ $show($cameraCommunity->date) }}</div></div>
                    <div class="col-md-6 emx-field"><small>Comet-ME internally</small><div>{{ $cameraCommunity->comet_internal ? 'Yes' : 'No' }}</div></div>
                    <div class="col-md-6 emx-field"><small>Ci4</small><div>{{ $show($cameraCommunity->ci4) }}</div></div>
                    <div class="col-md-6 emx-field"><small>Electricity cable length (m)</small><div>{{ $show($cameraCommunity->electricity_cable_number) }}</div></div>
                    <div class="col-md-12 emx-field"><small>Camera accessories number</small><div>{{ $show($cameraCommunity->camera_accessories_number) }}</div></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Installed cameras and NVRs --}}
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-body">
                <div class="emx-head">
                    <div class="emx-title">
                        <span class="badge bg-label-primary p-2"><i class="bx bx-camera fs-5"></i></span>
                        <h5 class="mb-0">Installed cameras</h5>
                    </div>
                    @if($canEdit)
                        <a href="{{ $editUrl }}#installed-cameras" class="btn btn-sm btn-outline-secondary"><i class="bx bx-plus"></i> Add camera models</a>
                    @endif
                </div>

                @if(count($cameraCommunityTypes) > 0)
                    <div class="table-responsive">
                        <table id="communityCameraTable" class="table table-sm table-striped emx-table mb-0">
                            <thead>
                                <tr>
                                    <th>Camera model</th>
                                    <th># of cameras</th>
                                    <th>SD card</th>
                                    <th>Base number</th>
                                    <th>Cable (m)</th>
                                    @if($canEdit)<th></th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cameraCommunityTypes as $cameraCommunityType)
                                    <tr class="communityCameraTypesRow"
                                        data-id="{{ $cameraCommunityType->id }}"
                                        data-number="{{ $cameraCommunityType->number ?? '' }}"
                                        data-sd-card="{{ $cameraCommunityType->sd_card_number ?? '' }}"
                                        data-camera-base="{{ $cameraCommunityType->camera_base_number ?? '' }}"
                                        data-internet-cable-number="{{ $cameraCommunityType->internet_cable_number ?? '' }}">
                                        <td>{{ optional($cameraCommunityType->Camera)->model }}</td>
                                        <td class="js-number">{{ $cameraCommunityType->number }}</td>
                                        <td class="js-sd">{{ $cameraCommunityType->sd_card_number ?: '-' }}</td>
                                        <td class="js-base">{{ $cameraCommunityType->camera_base_number ?: '-' }}</td>
                                        <td class="js-cable">{{ $cameraCommunityType->internet_cable_number ?: '-' }}</td>
                                        @if($canEdit)
                                            <td class="text-end text-nowrap">
                                                <a class="btn btn-sm updateCommunityCamera" title="Edit"><i class="fa fa-pen text-info"></i></a>
                                                <a class="btn btn-sm deleteCommunityCamera" data-id="{{ $cameraCommunityType->id }}" title="Delete">
                                                    <i class="fa fa-trash text-danger"></i>
                                                </a>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted mb-0">No camera models recorded.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="emx-head">
                    <div class="emx-title">
                        <span class="badge bg-label-info p-2"><i class="bx bx-hdd fs-5"></i></span>
                        <h5 class="mb-0">NVRs</h5>
                    </div>
                    @if($canEdit)
                        <a href="{{ $editUrl }}#nvrs" class="btn btn-sm btn-outline-secondary"><i class="bx bx-edit-alt"></i> Edit</a>
                    @endif
                </div>

                @if(count($nvrCommunityTypes) > 0)
                    <table class="table table-sm table-striped emx-table mb-0">
                        <thead>
                            <tr><th>Model</th><th>#</th><th>IP address</th></tr>
                        </thead>
                        <tbody>
                            @foreach($nvrCommunityTypes as $nvrCommunityType)
                                <tr>
                                    <td>{{ optional($nvrCommunityType->NvrCamera)->model }}</td>
                                    <td>{{ $nvrCommunityType->number }}</td>
                                    <td>{{ $nvrCommunityType->ip_address ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="text-muted mb-0">No NVRs recorded.</p>
                @endif
            </div>
        </div>
    </div>
</div>

@include('services.camera.partials.additions-card')

<div class="row g-4 mb-4">

    {{-- Donors: the installation's and those of every addition --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="emx-head">
                    <div class="emx-title">
                        <span class="badge bg-label-primary p-2"><i class="bx bx-donate-heart fs-5"></i></span>
                        <h5 class="mb-0">Donors</h5>
                    </div>
                    @if($canEdit)
                        <a href="{{ $editUrl }}#donors" class="btn btn-sm btn-outline-secondary"><i class="bx bx-edit-alt"></i> Edit</a>
                    @endif
                </div>

                @forelse($donorSummary as $donorEntry)
                    <span class="badge {{ $donorEntry['installed'] ? 'bg-label-primary' : 'bg-label-success' }} me-1 mb-1 fs-6">
                        {{ $donorEntry['name'] }}
                    </span>
                @empty
                    <p class="text-muted mb-0">No donors.</p>
                @endforelse

                @if(collect($donorSummary)->contains(fn ($d) => !$d['installed']))
                    <div class="form-text mt-2">
                        <span class="badge bg-label-success">Green</span> donors are only on added cameras; they are edited in the Added cameras section.
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Photos --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="emx-head">
                    <div class="emx-title">
                        <span class="badge bg-label-secondary p-2"><i class="bx bx-image fs-5"></i></span>
                        <h5 class="mb-0">Photos</h5>
                    </div>
                    @if($canEdit)
                        <a href="{{ $editUrl }}#photos" class="btn btn-sm btn-outline-secondary"><i class="bx bx-upload"></i> Upload</a>
                    @endif
                </div>

                @if(count($cameraPhotos) > 0)
                    <div class="row g-2">
                        @foreach($cameraPhotos as $cameraPhoto)
                            <div class="col-4 emx-photo">
                                <a href="{{ url('/cameras/community/' . $cameraPhoto->slug) }}" target="_blank">
                                    <img src="{{ url('/cameras/community/' . $cameraPhoto->slug) }}" alt="">
                                </a>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted mb-0">No photos.</p>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Notes --}}
<div class="card mb-4">
    <div class="card-body">
        <div class="emx-head">
            <div class="emx-title">
                <span class="badge bg-label-secondary p-2"><i class="bx bx-note fs-5"></i></span>
                <h5 class="mb-0">Notes</h5>
            </div>
            @if($canEdit)
                <a href="{{ $editUrl }}#notes" class="btn btn-sm btn-outline-secondary"><i class="bx bx-edit-alt"></i> Edit</a>
            @endif
        </div>
        @if(trim((string) $cameraCommunity->notes) !== '')
            <p class="mb-0" style="white-space: pre-line">{{ trim($cameraCommunity->notes) }}</p>
        @else
            <p class="text-muted mb-0">No notes.</p>
        @endif
    </div>
</div>

@include('services.camera.partials.edit-windows')

@endsection
