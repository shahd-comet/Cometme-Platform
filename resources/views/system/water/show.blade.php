@extends('layouts/layoutMaster')

@section('title', 'Water Systems')

@include('layouts.all')

@section('content')

@php
    // Component labels + icons (boxicons, as used by Sneat/Vuexy)
    $componentLabels = [
        'waterSystemTanks'      => 'Tanks',
        'waterSystemPumps'      => 'Pumps',
        'waterSystemTaps'       => 'Taps',
        'waterSystemFilters'    => 'Filters',
        'waterSystemPipes'      => 'Pipes',
        'waterSystemConnectors' => 'UISP',
        'waterSystemValves'     => 'Valves',
        'waterSystemElectricals'     => 'Electricals',
    ];

    $componentIcons = [
        'waterSystemTanks'      => 'bx-water',
        'waterSystemPumps'      => 'bx-cog',
        'waterSystemTaps'       => 'bx-droplet',
        'waterSystemFilters'    => 'bx-filter-alt',
        'waterSystemPipes'      => 'bx-git-merge',
        'waterSystemConnectors' => 'bx-wifi',
        'waterSystemValves'     => 'bx-slider-alt',
        'waterSystemElectricals'     => 'bx-bulb',
    ];

    $lineTotal  = fn ($i) => ($i->cost ?? 0) * ($i->units ?? 0);
    $cableTotal = $cables->sum(fn ($c) => ($c->cost ?? 0) * ($c->unit ?? 0));

    $installTotal  = collect($data)->flatten()->sum($lineTotal) + $cableTotal;
    $upgradesTotal = $waterSystemUpgrades->sum('total_cost');
    $upgradeYears  = $waterSystemUpgrades->pluck('year')->unique()->sortDesc()->values();

    $emptyKeys = collect($data)->filter(fn ($i) => $i->isEmpty())->keys()
        ->map(fn ($k) => $componentLabels[$k])->implode(', ');

    $hasInstallItems = collect($data)->contains(fn ($i) => $i->isNotEmpty()) || $cables->isNotEmpty();
@endphp


<style>
    .ws-head-icon   { width: 40px; height: 40px; border-radius: 10px; display: inline-flex;
                      align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0; }
    .ws-info-label  { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #8592a3; }
    .ws-info-value  { font-weight: 600; margin: 0; }

    .ws-stat        { border: 0; box-shadow: 0 2px 8px rgba(40, 44, 80, .08); height: 100%; }
    .ws-stat .amount{ font-size: 1.6rem; font-weight: 700; line-height: 1.2; }
    .ws-stat.total  { border: 1.5px solid #71dd37; background: linear-gradient(180deg, #fff 0%, #f4fcef 100%); }

    .ws-tabs .nav-link        { font-weight: 600; padding: .9rem 1.25rem; }
    .ws-tabs .nav-link.active { border-bottom: 3px solid var(--bs-primary, #696cff); }

    .ws-acc .accordion-item   { border: 0; border-bottom: 1px solid #eceef1; }
    .ws-acc .accordion-button { padding: 1rem 1.25rem; box-shadow: none; gap: .75rem; }
    .ws-acc .accordion-button:not(.collapsed) { background: #f8f9fc; }
    .ws-acc .accordion-body   { padding: 0; }

    .ws-table                 { margin: 0; font-size: .9rem; }
    .ws-table thead th        { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em;
                                color: #8592a3; background: #fafbfd; border-bottom: 0; padding: .6rem 1.25rem; }
    .ws-table td              { padding: .7rem 1.25rem; vertical-align: middle; }
    .ws-table tfoot td        { background: #fafbfd; font-weight: 700; }

    /* ---- Upgrades: master / detail ---- */
    .ws-up-heading            { font-size: .75rem; font-weight: 700; text-transform: uppercase;
                                letter-spacing: .05em; color: #8592a3; margin-bottom: .75rem; }
    .ws-up-list .ws-up-item   { text-align: left; background: #fff; color: #566a7f; border: 1px solid #e6e8f0;
                                border-radius: .75rem; padding: .9rem 1rem; margin-bottom: .75rem; width: 100%;
                                transition: border-color .15s, box-shadow .15s; }
    .ws-up-list .ws-up-item:hover  { border-color: var(--bs-primary, #696cff); }
    .ws-up-list .ws-up-item.active { background: #f1f2ff; color: #566a7f; border-color: var(--bs-primary, #696cff);
                                     box-shadow: 0 2px 8px rgba(105, 108, 255, .15); }
    .ws-up-year               { font-size: 1.1rem; font-weight: 700; color: #2b2c40; }
    .ws-up-date               { font-size: .8rem; color: #8592a3; margin-top: .15rem; }
    .ws-up-desc               { font-size: .85rem; margin-top: .4rem; display: -webkit-box; -webkit-line-clamp: 2;
                                -webkit-box-orient: vertical; overflow: hidden; }

    .ws-detail                { border: 1px solid #e6e8f0; border-radius: .75rem; overflow: hidden; }
    .ws-detail-head           { padding: 1.25rem 1.5rem; background: #fafbfd; border-bottom: 1px solid #e6e8f0; }
    .ws-detail-total          { font-size: 1.5rem; font-weight: 700; color: #1e8e5a; }
    .ws-detail-body           { padding: 1.25rem 1.5rem; }
    .ws-chip                  { display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .75rem;
                                border-radius: 2rem; background: #f1f2ff; font-size: .8rem; font-weight: 600; }
    .ws-comp.is-hidden        { display: none !important; }
    .ws-toggle .lbl-closed    { display: none; }
    .ws-toggle[aria-expanded="false"] .lbl-open   { display: none; }
    .ws-toggle[aria-expanded="false"] .lbl-closed { display: inline; }
    .ws-chevron               { transition: transform .2s; }
    .ws-toggle[aria-expanded="true"] .ws-chevron  { transform: rotate(180deg); }
    .ws-section-title         { font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
                                color: #8592a3; padding: 1rem 0 .4rem; margin: 0; }
    .ws-detail .ws-table      { border: 1px solid #eceef1; border-radius: .5rem; overflow: hidden; }
</style>

<h4 class="py-3 breadcrumb-wrapper mb-4">
    <span class="text-muted fw-light">{{ $waterSystem->name }}</span>
    Details
</h4>

<div class="container">
    {{-- System information --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-4">

                <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                    <span class="ws-head-icon bg-label-primary"><i class="bx bx-water"></i></span>
                    <div>
                        <div class="ws-info-label">System name</div>
                        <p class="ws-info-value">{{ $waterSystem->name }}</p>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                    <span class="ws-head-icon bg-label-info"><i class="bx bx-map"></i></span>
                    <div>
                        <div class="ws-info-label">Community</div>
                        <p class="ws-info-value">
                            @if($waterSystem->community_id)
                                {{ $waterSystem->Community->english_name }}
                            @else
                                -
                            @endif
                        </p>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                    <span class="ws-head-icon bg-label-warning"><i class="bx bx-category"></i></span>
                    <div>
                        <div class="ws-info-label">System type</div>
                        <p class="ws-info-value">{{ $waterSystem->WaterSystemType->type ?? '-' }}</p>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3 d-flex align-items-center gap-3">
                    <span class="ws-head-icon bg-label-success"><i class="bx bx-calendar"></i></span>
                    <div>
                        <div class="ws-info-label">Installation year</div>
                        <p class="ws-info-value">{{ $waterSystem->year }}</p>
                    </div>
                </div>

            </div>

            @if(!empty($waterSystem->description))
                <hr class="my-4">
                <div class="ws-info-label mb-1">Description</div>
                <p class="mb-0">{{ $waterSystem->description }}</p>
            @endif
        </div>
    </div>


    {{-- Summary cards--}}
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card ws-stat">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="ws-head-icon bg-label-primary"><i class="bx bx-wrench"></i></span>
                    <div>
                        <div class="ws-info-label">Installation cost</div>
                        <div class="amount">{{ number_format($installTotal, 2) }} ₪</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card ws-stat">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="ws-head-icon bg-label-warning"><i class="bx bx-trending-up"></i></span>
                    <div>
                        <div class="ws-info-label">Upgrades cost</div>
                        <div class="amount">{{ number_format($upgradesTotal, 2) }} ₪</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card ws-stat total">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="ws-head-icon bg-label-success"><i class="bx bx-wallet"></i></span>
                    <div>
                        <div class="ws-info-label">Lifetime total</div>
                        <div class="amount text-success">{{ number_format($installTotal + $upgradesTotal, 2) }} ₪</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="card mb-4">

        <ul class="nav nav-tabs ws-tabs px-3 pt-2" role="tablist">
            <li class="nav-item">
                <button type="button" class="nav-link active" data-bs-toggle="tab"
                        data-bs-target="#tab-install" role="tab">
                    <i class="bx bx-wrench me-1"></i>
                    Installation ({{ $waterSystem->year }})
                </button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link" data-bs-toggle="tab"
                        data-bs-target="#tab-upgrades" role="tab">
                    <i class="bx bx-trending-up me-1"></i>
                    Upgrades
                    <span class="badge rounded-pill bg-label-primary ms-1">{{ $waterSystemUpgrades->count() }}</span>
                </button>
            </li>
        </ul>

        <div class="tab-content p-0 shadow-none">
            {{-- TAB 1: INSTALLATION --}}
            <div class="tab-pane fade show active" id="tab-install" role="tabpanel">

                @if(!$hasInstallItems)
                    <div class="text-center text-muted py-5">
                        <i class="bx bx-package fs-1 d-block mb-2"></i>
                        No installation components recorded for this system.
                    </div>
                @else
                    <div class="accordion ws-acc" id="installAccordion">
                        @foreach($data as $key => $items)
                            @continue($items->isEmpty())
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                            data-ws-acc="#install-{{ $key }}" aria-expanded="false">
                                        <span class="ws-head-icon bg-label-primary" style="width:34px;height:34px;font-size:1.1rem">
                                            <i class="bx {{ $componentIcons[$key] }}"></i>
                                        </span>
                                        <span class="me-auto fw-semibold">
                                            {{ $componentLabels[$key] }}
                                            <small class="text-muted fw-normal ms-1">
                                                · {{ $items->count() }} {{ \Illuminate\Support\Str::plural('item', $items->count()) }}
                                            </small>
                                        </span>
                                        <span class="fw-semibold me-3">{{ number_format($items->sum($lineTotal), 2) }} ₪</span>
                                    </button>
                                </h2>
                                <div id="install-{{ $key }}" class="accordion-collapse ws-comp is-hidden">
                                    <div class="accordion-body">
                                        @include('system.water.partials.component-table', ['items' => $items])
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        {{-- Cables --}}
                        @if($cables->isNotEmpty())
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                            data-ws-acc="#install-cables" aria-expanded="false">
                                        <span class="ws-head-icon bg-label-primary" style="width:34px;height:34px;font-size:1.1rem">
                                            <i class="bx bx-plug"></i>
                                        </span>
                                        <span class="me-auto fw-semibold">
                                            Cables
                                            <small class="text-muted fw-normal ms-1">
                                                · {{ $cables->count() }} {{ \Illuminate\Support\Str::plural('item', $cables->count()) }}
                                            </small>
                                        </span>
                                        <span class="fw-semibold me-3">{{ number_format($cableTotal, 2) }} ₪</span>
                                    </button>
                                </h2>
                                <div id="install-cables" class="accordion-collapse ws-comp is-hidden">
                                    <div class="accordion-body">
                                        <table class="table ws-table">
                                            <thead>
                                                <tr>
                                                    <th class="text-end">Units</th>
                                                    <th class="text-end">Cost / unit</th>
                                                    <th class="text-end">Line total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($cables as $cable)
                                                    <tr>
                                                        <td class="text-end">{{ $cable->unit }}</td>
                                                        <td class="text-end">{{ number_format($cable->cost ?? 0, 2) }} ₪</td>
                                                        <td class="text-end">
                                                            {{ number_format(($cable->cost ?? 0) * ($cable->unit ?? 0), 2) }} ₪
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td class="text-end">{{ $cables->sum('unit') }}</td>
                                                    <td></td>
                                                    <td class="text-end">{{ number_format($cableTotal, 2) }} ₪</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                    @if($emptyKeys)
                        <div class="text-muted small px-4 py-3">
                            <i class="bx bx-info-circle me-1"></i>
                            None recorded: {{ $emptyKeys }}
                        </div>
                    @endif
                @endif
            </div>

            {{-- TAB 2: UPGRADES --}}
            <div class="tab-pane fade" id="tab-upgrades" role="tabpanel">
                <div class="p-4">
                    @if($waterSystemUpgrades->isEmpty())
                        <div class="text-center text-muted py-5">
                            <i class="bx bx-trending-up fs-1 d-block mb-2"></i>
                            No upgrades recorded for this system yet.
                        </div>
                    @else
                        <div class="row g-4">
                            <div class="col-lg-4">
                                <div class="ws-up-heading">Upgrade history</div>
                                <div class="nav flex-column nav-pills ws-up-list" role="tablist">
                                    @foreach($waterSystemUpgrades as $upgrade)
                                        <button type="button"
                                                class="nav-link ws-up-item {{ $loop->first ? 'active' : '' }}"
                                                data-bs-toggle="pill"
                                                data-bs-target="#upgrade-{{ $upgrade->id }}"
                                                role="tab">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="ws-up-year">{{ $upgrade->year }}</span>
                                                <span class="badge bg-label-success">{{ number_format($upgrade->total_cost, 2) }} ₪</span>
                                            </div>
                                            @if(!empty($upgrade->date))
                                                <div class="ws-up-date">
                                                    <i class="bx bx-calendar"></i>
                                                    {{ \Carbon\Carbon::parse($upgrade->date)->format('d M Y') }}
                                                </div>
                                            @endif
                                            @if(!empty($upgrade->description))
                                                <div class="ws-up-desc">{{ $upgrade->description }}</div>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="col-lg-8">
                                <div class="tab-content p-0 shadow-none">
                                    @foreach($waterSystemUpgrades as $upgrade)
                                        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}"
                                             id="upgrade-{{ $upgrade->id }}" role="tabpanel">

                                            <div class="ws-detail">
                                                <div class="ws-detail-head d-flex justify-content-between align-items-start gap-3">
                                                    <div>
                                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                                            <h4 class="mb-0">{{ $upgrade->year }}</h4>
                                                            @if(!empty($upgrade->date))
                                                                <span class="badge bg-label-secondary">
                                                                    <i class="bx bx-calendar me-1"></i>{{ \Carbon\Carbon::parse($upgrade->date)->format('d M Y') }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="text-end">
                                                        <div class="ws-info-label">Upgrade cost</div>
                                                        <div class="ws-detail-total">{{ number_format($upgrade->total_cost, 2) }} ₪</div>
                                                    </div>
                                                </div>

                                                <div class="ws-detail-body">
                                                    @if(!empty($upgrade->description))
                                                        <div class="ws-info-label mb-1">Description</div>
                                                        <p class="mb-3">{!! nl2br(e($upgrade->description)) !!}</p>
                                                    @endif
                                                    @if(!empty($upgrade->notes))
                                                        <div class="d-flex gap-2 p-3 rounded bg-label-warning mb-3">
                                                            <i class="bx bx-note fs-5"></i>
                                                            <div>
                                                                <div class="fw-semibold small text-uppercase">Notes</div>
                                                                {!! nl2br(e($upgrade->notes)) !!}
                                                            </div>
                                                        </div>
                                                    @endif
                                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                                                        <div class="d-flex flex-wrap gap-2">
                                                            @foreach($upgrade->grouped_items as $key => $items)
                                                                <span class="ws-chip">
                                                                    <i class="bx {{ $componentIcons[$key] }}"></i>
                                                                    {{ $componentLabels[$key] }} · {{ $items->sum('units') }}
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                        @if(count($upgrade->grouped_items))
                                                            <button type="button" class="btn btn-sm btn-outline-primary ws-toggle"
                                                                    data-ws-toggle="#upgrade-components-{{ $upgrade->id }}"
                                                                    aria-expanded="true">
                                                                <span class="lbl-open">Hide components</span>
                                                                <span class="lbl-closed">Show components</span>
                                                                <i class="bx bx-chevron-down ws-chevron ms-1"></i>
                                                            </button>
                                                        @endif
                                                    </div>
                                                    <div id="upgrade-components-{{ $upgrade->id }}" class="ws-comp">
                                                        @forelse($upgrade->grouped_items as $key => $items)
                                                            <h6 class="ws-section-title">
                                                                <i class="bx {{ $componentIcons[$key] }} me-1"></i>
                                                                {{ $componentLabels[$key] }}
                                                            </h6>
                                                            @include('system.water.partials.component-table', ['items' => $items])
                                                        @empty
                                                            <div class="text-muted py-3">No items recorded for this upgrade.</div>
                                                        @endforelse
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Show / hide components (plain JS, independent of Bootstrap's collapse)
document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-ws-toggle]');
    if (!btn) return;

    var target = document.querySelector(btn.getAttribute('data-ws-toggle'));
    if (!target) return;

    var hide = !target.classList.contains('is-hidden');
    target.classList.toggle('is-hidden', hide);
    btn.setAttribute('aria-expanded', hide ? 'false' : 'true');
});

// Installation accordion (plain JS, one item open at a time)
document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-ws-acc]');
    if (!btn) return;

    var target = document.querySelector(btn.getAttribute('data-ws-acc'));
    if (!target) return;

    var open = target.classList.contains('is-hidden');   // will it be opened?
    var acc  = btn.closest('.accordion');

    if (acc) {
        acc.querySelectorAll('[data-ws-acc]').forEach(function (b) {
            var t = document.querySelector(b.getAttribute('data-ws-acc'));
            if (t) t.classList.add('is-hidden');
            b.classList.add('collapsed');
            b.setAttribute('aria-expanded', 'false');
        });
    }

    if (open) {
        target.classList.remove('is-hidden');
        btn.classList.remove('collapsed');
        btn.setAttribute('aria-expanded', 'true');
    }
});

document.addEventListener('DOMContentLoaded', function () {
    if (!window.bootstrap) return;

    // Remember the active main tab using the URL hash
    if (location.hash) {
        var btn = document.querySelector('[data-bs-target="' + location.hash + '"][data-bs-toggle="tab"]');
        if (btn) new bootstrap.Tab(btn).show();
    }

    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(function (b) {
        b.addEventListener('shown.bs.tab', function (e) {
            history.replaceState(null, '', e.target.dataset.bsTarget);
        });
    });
});
</script>

@endsection