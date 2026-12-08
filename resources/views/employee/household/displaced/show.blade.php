@extends('layouts/layoutMaster')

@section('title', 'displaced Household')

@include('layouts.all')

@section('content')

@php
    $dh = $displacedHousehold;

    $parse = fn ($d) => ($d && !str_starts_with((string) $d, '0000')) ? \Carbon\Carbon::parse($d)->startOfDay() : null;

    $displacedOn   = $parse($dh->displacement_date);
    $reconnectedOn = $parse($dh->reconnection_date);
    $statusId      = (int) $dh->displaced_household_status_id;
    $isOpen        = in_array($statusId, [2, 3, 5], true);

    $daysToReconnect = ($displacedOn && $reconnectedOn) ? (int) $displacedOn->diffInDays($reconnectedOn, false) : null;
    $daysOpen        = ($displacedOn && !$reconnectedOn) ? max(0, (int) $displacedOn->diffInDays(now()->startOfDay(), false)) : null;

    $statusColors = [1 => '#03c3ec', 2 => '#ffab00', 3 => '#fd7e14', 4 => '#71dd37', 5 => '#ff3e1d'];
    $statusColor  = $statusColors[$statusId] ?? '#a1acb8';

    $retrievedTone = ['Yes' => 'success', 'No' => 'danger', 'Destroyed' => 'dark'][$dh->system_retrieved] ?? 'secondary';
@endphp

<style>
    .dhx-old { border-top: 4px solid #ffab00; }
    .dhx-new { border-top: 4px solid #71dd37; }
    .dhx-field { padding: .6rem 0; border-bottom: 1px solid rgba(133,146,163,.18); }
    .dhx-field:last-child { border-bottom: 0; }
    .dhx-field small { display: block; color: var(--bs-secondary-color, #8592a3); }
    .dhx-field .dhx-val { font-weight: 500; }
    .dhx-stat .dhx-num { font-size: 1.5rem; font-weight: 600; line-height: 1.2; }
    .dhx-arrow { display: flex; align-items: center; justify-content: center; font-size: 2rem; color: #8592a3; }
</style>

{{-- Header --}}
<div class="d-flex flex-wrap justify-content-between align-items-center py-3 mb-2">
    <div>
        <small class="text-muted">Displaced families / Record</small>
        <h4 class="mb-1 mt-1">
            {{ $dh->Household->english_name }}
            @if($dh->DisplacedHouseholdStatus)
                <span class="badge ms-2 align-middle fs-6" style="background: {{ $statusColor }}26; color: {{ $statusColor }}">
                    {{ $dh->DisplacedHouseholdStatus->name }}
                </span>
            @endif
        </h4>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ url('displaced-summary') }}" class="btn btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i> Back to list
        </a>
        <a href="{{ url('displaced-household/' . $dh->id . '/edit') }}" class="btn btn-primary" id="editDisplacedHousehold">
            <i class="bx bx-edit me-1"></i> Edit
        </a>
    </div>
</div>

{{-- Key dates --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card dhx-stat h-100">
            <div class="card-body">
                <small class="text-muted">Displaced on</small>
                <div class="dhx-num">{{ $displacedOn?->format('d M Y') ?? '-' }}</div>
                <small class="text-muted">{{ $displacedOn ? $displacedOn->diffForHumans() : 'No date recorded' }}</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card dhx-stat h-100">
            <div class="card-body">
                <small class="text-muted">Reconnected on</small>
                <div class="dhx-num">{{ $reconnectedOn?->format('d M Y') ?? '-' }}</div>
                <small class="text-muted">
                    {{ $reconnectedOn ? $reconnectedOn->diffForHumans() : ($statusId === 4 ? 'Date missing' : 'Not reconnected yet') }}
                </small>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card dhx-stat h-100">
            <div class="card-body">
                @if($daysToReconnect !== null && $daysToReconnect >= 0)
                    <small class="text-muted">Time to reconnect</small>
                    <div class="dhx-num text-success">{{ number_format($daysToReconnect) }} days</div>
                    <small class="text-muted">From displacement to reconnection</small>
                @elseif($daysToReconnect !== null)
                    <small class="text-muted">Time to reconnect</small>
                    <div class="dhx-num text-danger">Check dates</div>
                    <small class="text-muted">Reconnection is before displacement</small>
                @elseif($daysOpen !== null)
                    <small class="text-muted">Open for</small>
                    <div class="dhx-num {{ $isOpen ? 'text-warning' : '' }}">{{ number_format($daysOpen) }} days</div>
                    <small class="text-muted">Since displacement</small>
                @else
                    <small class="text-muted">Time to reconnect</small>
                    <div class="dhx-num">-</div>
                    <small class="text-muted">Needs a displacement date</small>
                @endif
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card dhx-stat h-100">
            <div class="card-body">
                <small class="text-muted">System retrieved</small>
                <div class="dhx-num">
                    <span class="badge bg-label-{{ $retrievedTone }} fs-6">{{ $dh->system_retrieved ?: 'Not set' }}</span>
                </div>
                <small class="text-muted">Area {{ $dh->area ?: '-' }}</small>
            </div>
        </div>
    </div>
</div>

{{-- Old -> new --}}
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card dhx-old h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-label-warning p-2"><i class="bx bx-home-alt fs-5"></i></span>
                    <h5 class="mb-0">Where they were</h5>
                </div>
                <div class="dhx-field">
                    <small>Old community</small>
                    <div class="dhx-val">{{ $dh->OldCommunity?->english_name ?: '-' }}</div>
                </div>
                <div class="dhx-field">
                    <small>Old meter number</small>
                    <div class="dhx-val">{{ $dh->old_meter_number ?: '-' }}</div>
                </div>
                <div class="dhx-field">
                    <small>Old energy system</small>
                    <div class="dhx-val">{{ $dh->OldEnergySystem?->name ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-2 d-none d-lg-flex dhx-arrow"><i class="bx bx-right-arrow-alt"></i></div>

    <div class="col-lg-5">
        <div class="card dhx-new h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-label-success p-2"><i class="bx bx-map-pin fs-5"></i></span>
                    <h5 class="mb-0">Where they are now</h5>
                </div>
                <div class="dhx-field">
                    <small>New community</small>
                    <div class="dhx-val">{{ $dh->NewCommunity?->english_name ?: '-' }}</div>
                </div>
                <div class="dhx-field">
                    <small>New meter number</small>
                    <div class="dhx-val">{{ $dh->new_meter_number ?: '-' }}</div>
                </div>
                <div class="dhx-field">
                    <small>New energy system</small>
                    <div class="dhx-val">{{ $dh->NewEnergySystem?->name ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Details + shared households --}}
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-label-danger p-2"><i class="bx bx-error fs-5"></i></span>
                    <h5 class="mb-0">Displacement details</h5>
                </div>

                <div class="row">
                    <div class="col-md-4 dhx-field">
                        <small>Region</small>
                        <div class="dhx-val">{{ $dh->SubRegion?->english_name ?: '-' }}</div>
                    </div>
                    <div class="col-md-4 dhx-field">
                        <small>Area</small>
                        <div class="dhx-val">{{ $dh->area ?: '-' }}</div>
                    </div>
                    <div class="col-md-4 dhx-field">
                        <small>Status</small>
                        <div class="dhx-val">{{ $dh->DisplacedHouseholdStatus?->name ?: '-' }}</div>
                    </div>
                </div>

                <div class="dhx-field">
                    <small>Notes</small>
                    @if(trim((string) $dh->notes) !== '')
                        <div class="dhx-val" style="white-space: pre-line">{{ trim($dh->notes) }}</div>
                    @else
                        <div class="text-muted">No notes.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-label-info p-2"><i class="bx bx-group fs-5"></i></span>
                        <h5 class="mb-0">Shared households</h5>
                    </div>
                    <span class="badge bg-label-secondary">{{ count($sharedHouseholds) }}</span>
                </div>

                @forelse($sharedHouseholds as $sharedHousehold)
                    <div class="dhx-field">
                        <div class="dhx-val">{{ $sharedHousehold->english_name }}</div>
                    </div>
                @empty
                    <p class="text-muted mb-0 mt-2">No households share this meter.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection