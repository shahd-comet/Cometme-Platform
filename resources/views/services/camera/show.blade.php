@extends('layouts/layoutMaster')

@section('title', 'Installed Camera Information')

@include('layouts.all')

@section('content')

<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">
        {{ $locationName }}
    </span>
    Information
</h4>

<div class="col-xl-12">
    <div class="card">
        <div class="card-body">
            <ul class="timeline timeline-dashed mt-4">
                <li class="timeline-item timeline-item-primary mb-4">
                    <span class="timeline-indicator timeline-indicator-primary">
                        <i class="bx bx-map"></i>
                    </span>

                    <div class="timeline-event">
                        <div class="timeline-header border-bottom mb-3">
                            <h6 class="mb-0">
                                {{ $locationName }} -
                                <span class="text-primary">Location Details</span>
                            </h6>
                        </div>

                        <div class="row">
                            <div class="col-lg-6">
                                <ul class="list-unstyled">
                                    <li class="d-flex align-items-center text-primary mb-3">
                                        <i class="bx bx-map-pin bx-sm me-3"></i>
                                        <div class="ps-3 border-start">
                                            <small class="text-muted mb-1">Location Type</small>
                                            <h6 class="mb-0">{{ $locationType }}</h6>
                                        </div>
                                    </li>

                                    <li class="d-flex align-items-center text-success mb-3">
                                        <i class="bx bx-building-house bx-sm me-3"></i>
                                        <div class="ps-3 border-start">
                                            <small class="text-muted mb-1">Location Name</small>
                                            <h6 class="mb-0">{{ $locationName }}</h6>
                                        </div>
                                    </li>

                                    @if($locationRegion)
                                        <li class="d-flex align-items-center text-warning mb-3">
                                            <i class="bx bx-map-alt bx-sm me-3"></i>
                                            <div class="ps-3 border-start">
                                                <small class="text-muted mb-1">Region</small>
                                                <h6 class="mb-0">
                                                    {{ $locationRegion->english_name }}
                                                </h6>
                                            </div>
                                        </li>
                                    @endif

                                    @if($town && !empty($town->arabic_name))
                                        <li class="d-flex align-items-center text-info mb-3">
                                            <i class="bx bx-font bx-sm me-3"></i>
                                            <div class="ps-3 border-start">
                                                <small class="text-muted mb-1">Arabic Name</small>
                                                <h6 class="mb-0">{{ $town->arabic_name }}</h6>
                                            </div>
                                        </li>
                                    @endif
                                </ul>
                            </div>

                            <div class="col-lg-6">
                                <ul class="list-unstyled">
                                    @if($community)
                                        <li class="d-flex align-items-center text-success mb-3">
                                            <i class="bx bx-user bx-sm me-3"></i>
                                            <div class="ps-3 border-start">
                                                <small class="text-muted mb-1"># of People</small>
                                                <h6 class="mb-0">
                                                    {{ $community->number_of_people ?? 0 }}
                                                </h6>
                                            </div>
                                        </li>

                                        <li class="d-flex align-items-center text-warning mb-3">
                                            <i class="bx bx-group bx-sm me-3"></i>
                                            <div class="ps-3 border-start">
                                                <small class="text-muted mb-1"># of Households</small>
                                                <h6 class="mb-0">
                                                    {{ $community->number_of_household ?? 0 }}
                                                </h6>
                                            </div>
                                        </li>

                                        @if($compound)
                                            <li class="d-flex align-items-center text-primary mb-3">
                                                <i class="bx bx-buildings bx-sm me-3"></i>
                                                <div class="ps-3 border-start">
                                                    <small class="text-muted mb-1">Compound</small>
                                                    <h6 class="mb-0">
                                                        {{ $compound->english_name }}
                                                    </h6>
                                                </div>
                                            </li>
                                        @endif

                                        @if($responsibleHousehold)
                                            <li class="d-flex align-items-center text-info mb-3">
                                                <i class="bx bx-user-check bx-sm me-3"></i>
                                                <div class="ps-3 border-start">
                                                    <small class="text-muted mb-1">
                                                        Responsible Household
                                                    </small>
                                                    <h6 class="mb-0">
                                                        {{ $responsibleHousehold->english_name }}
                                                    </h6>
                                                </div>
                                            </li>
                                        @endif
                                    @endif

                                    <li class="d-flex align-items-center text-danger mb-3">
                                        <i class="bx bx-dollar bx-sm me-3"></i>
                                        <div class="ps-3 border-start">
                                            <small class="text-muted mb-1">Donors</small>
                                            <ul class="mb-0 ps-3">
                                                @forelse($cameraDonors as $cameraDonor)
                                                    <li>
                                                        {{ optional($cameraDonor->Donor)->donor_name }}
                                                    </li>
                                                @empty
                                                    <li>No donors</li>
                                                @endforelse
                                            </ul>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </li>
                <li class="timeline-item timeline-item-info mb-4">
                    <span class="timeline-indicator timeline-indicator-info">
                        <i class="bx bx-error"></i>
                    </span>
                    <div class="timeline-event">
                        <div>
                            <div class="timeline-header border-bottom mb-3">
                                <h6 class="mb-0">Technical - <span class="text-info">Details</span></h6>
                                <small class="text-muted">
                                    <span class="text-info">Date of Installation:</span>
                                    {{$cameraCommunity->date}}
                                </small>
                            </div>
                            <p>
                                {{$cameraCommunity->notes}}
                            </p>
                        </div>

                        {{-- Totals for this installation --}}
                        <div class="ps-3 border-start mb-3">
                            <i class="text-secondary bx bx-list-check"></i>
                            <small class="text-dark mb-1">Totals</small>
                            <div class="mt-2">
                                @php
                                    $totalCurrentDetails = $totalCurrentDetails ?? 0;
                                @endphp
                                <span class="badge bg-secondary">Total Current Installed Cameras: {{ $totalCurrentDetails }}</span>
                            </div>
                        </div>

                        <div class="ps-3 border-start">
                            <i class="text-info bx bx-camera"></i>
                            <small class="text-dark mb-1">Camera Types</small>
                            @if(count($cameraCommunityTypes)>0)
                                @foreach($cameraCommunityTypes as $cameraCommunityType)
                                <ul>
                                    <li>
                                        <span class="text-muted" style="font-size:12px">
                                            {{$cameraCommunityType->Camera->model}}
                                        </span> / 
                                        <span class="text-info" style="font-size:12px">
                                            {{$cameraCommunityType->number}}
                                        </span>
                                    </li>
                                </ul>
                                @endforeach
                            @endif
                        </div> <hr>
                        
                        <div class="ps-3 border-start">
                            <i class="text-info bx bx-barcode"></i>
                            <small class="text-dark mb-1">NVR Types</small>
                            @if(count($nvrCommunityTypes)>0)
                                @foreach($nvrCommunityTypes as $nvrCommunityType)
                                <ul>
                                    <li>
                                        <span class="text-muted" style="font-size:12px">
                                            {{$nvrCommunityType->NvrCamera->model}}
                                        </span> / 
                                        <span class="text-info" style="font-size:12px">
                                            {{$nvrCommunityType->number}}
                                        </span> (
                                        <span class="text-info" style="font-size:12px">
                                            {{$nvrCommunityType->ip_address}}
                                        </span> )
                                    </li>
                                </ul>
                                @endforeach
                            @endif
                        </div>

                    </div>
                </li>
          
                @if(isset($cameraAdditions) && count($cameraAdditions) > 0)
                <li class="timeline-item timeline-item-success mb-4">
                    <span class="timeline-indicator timeline-indicator-success">
                        <i class="bx bx-plus-circle"></i>
                    </span>
                    <div class="timeline-event">
                        <div class="timeline-header border-bottom mb-3">
                            <h6 class="mb-0">Additions - <span class="text-success">History</span></h6>
                            <small class="text-muted">Shows all camera additions for this installation (most recent first)</small>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <ul class="list-unstyled">
                                    @foreach($cameraAdditions as $addition)
                                    <li class="mb-3">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <strong>{{ optional($addition->camera)->model ?: 'Camera' }}</strong>
                                                &nbsp;—&nbsp; <span class="text-muted"># {{ $addition->number_of_cameras }}</span>
                                                @if($addition->sd_card_number)
                                                    &nbsp;|&nbsp; <span class="text-muted">SD: {{ $addition->sd_card_number }}</span>
                                                @endif
                                                @if($addition->number_of_nvr)
                                                    &nbsp;|&nbsp; <span class="text-muted">NVRs: {{ $addition->number_of_nvr }}</span>
                                                @endif
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted">{{ $addition->date_of_addition }}</small>
                                            </div>
                                        </div>
                                        @if($addition->donors && count($addition->donors) > 0)
                                        <div class="ps-3 mt-1">
                                            <small class="text-muted">Donors:</small>
                                            <ul>
                                                @foreach($addition->donors as $d)
                                                    <li>{{ optional($d->Donor)->donor_name ?? ($d->donor_name ?? '') }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                        @endif
                                        @if($addition->notes)
                                        <div class="ps-3 mt-1">
                                            <small class="text-muted">Notes:</small>
                                            <div>{{ $addition->notes }}</div>
                                        </div>
                                        @endif
                                    </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </li>
                @endif

                <li class="timeline-end-indicator timeline-indicator-success">
                    <i class="bx bx-image"></i>
                </li>
                @if(count($cameraPhotos) > 0)
                    <div class="container">
                        <h5>Community-Camera Photos</h5>
                        <div id="carouselExampleIndicators" class="carousel slide" 
                            data-bs-ride="carousel">
                            <div class="carousel-inner">
                            @foreach($cameraPhotos as $key => $slider)
                                <div class="carousel-item {{$key == 0 ? 'active' : ''}}">
                                <img src="{{url('/cameras/community/'.$slider->slug)}}" 
                                class="d-block w-100" style="max-height:100vh;">
                                </div>
                            @endforeach
                            </div>
                            <button class="carousel-control-prev" type="button" 
                                data-bs-target="#carouselExampleIndicators" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Previous</span>
                            </button>
                            <button class="carousel-control-next" type="button" 
                                data-bs-target="#carouselExampleIndicators" data-bs-slide="next">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Next</span>
                            </button>
                        </div>
                    </div>
                @endif

                <br>
                <div class="container">
                    <span class="timeline-indicator timeline-indicator-danger">
                        <button type="button" class="btn btn-info" id="editCameraCommunity"
                            data-id="{{$cameraCommunity->id}}">
                            Go to Edit!
                        </button>
                    </span>
                </div>
            </ul>
        </div>
    </div>
</div>

<script>
    // View record edit
    $('#editCameraCommunity').on('click', function() {
        var id = $(this).data('id');
        var url = window.location.href; 
        
        url = url +'/'+ 'edit';
        window.open(url, "_self"); 
    });
</script>
@endsection