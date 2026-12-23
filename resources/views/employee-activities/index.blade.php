@extends('layouts/layoutMaster')

@section('title', 'Employee Activities')

@include('layouts.all')

@section('content')
@php
    $route = 'employee-activities.index';
    // Current filters without empty values, used to build links.
    $current = array_filter(\Illuminate\Support\Arr::except($filters, ['page']), function ($v) { return $v !== null && $v !== ''; });
    $link = function (array $changes, array $drop = []) use ($route, $current) {
        return route($route, array_filter(array_merge(\Illuminate\Support\Arr::except($current, $drop), $changes), function ($v) { return $v !== null && $v !== ''; }));
    };
    $isToday = $filters['from'] === $todayDate && $filters['to'] === $todayDate;
    $sevenDaysAgo = \Carbon\Carbon::parse($todayDate)->subDays(6)->toDateString();
    $thirtyDaysAgo = \Carbon\Carbon::parse($todayDate)->subDays(29)->toDateString();
    $onLogins = $filters['tab'] === 'logins';
@endphp

<style>
    .act-page { --act-create: #28a745; --act-update: #e6a100; --act-archive: #fd7e14; --act-delete: #dc3545; --act-login: #03a9d4; --act-logout: #8592a3; --act-import: #696cff; }
    .act-page .act-card { display: block; color: inherit; border: 2px solid transparent; transition: border-color .15s, transform .15s; }
    .act-page .act-card:hover { transform: translateY(-2px); border-color: #d9dee3; }
    .act-page .act-card.is-selected { border-color: #696cff; }
    .act-page .act-card .act-card-icon { width: 2.75rem; height: 2.75rem; border-radius: .5rem; display: inline-flex; align-items: center; justify-content: center; font-size: 1.5rem; }
    .act-page .act-card .act-card-number { font-size: 2rem; font-weight: 700; line-height: 1.1; }
    .act-page .act-card .act-card-names { font-size: .85rem; color: #8592a3; min-height: 1.3em; }
    .act-page .act-quick .btn { padding: .25rem .75rem; }
    .act-page .act-more-toggle { cursor: pointer; font-weight: 600; text-decoration: none; }
    .act-page .act-more-toggle .bx { transition: transform .15s; }
    .act-page .act-more-toggle[aria-expanded="true"] .bx { transform: rotate(180deg); }

    .act-list { list-style: none; margin: 0; padding: 0; }
    .act-day { font-weight: 700; color: #566a7f; padding: 1rem 1.5rem .5rem; border-top: 1px solid #eceef1; background: #f8f9fa; }
    .act-list > .act-day:first-child { border-top: 0; }
    .act-item { display: flex; gap: 1rem; align-items: flex-start; padding: .9rem 1.5rem; border-top: 1px solid #f0f1f3; }
    .act-icon { flex: 0 0 2.25rem; height: 2.25rem; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 1.15rem; color: #fff; }
    .act-create .act-icon { background: var(--act-create); }
    .act-update .act-icon { background: var(--act-update); }
    .act-archive .act-icon { background: var(--act-archive); }
    .act-delete .act-icon { background: var(--act-delete); }
    .act-login .act-icon { background: var(--act-login); }
    .act-logout .act-icon { background: var(--act-logout); }
    .act-import .act-icon { background: var(--act-import); }
    .act-import .act-verb { color: var(--act-import); font-weight: 600; }
    .act-create .act-verb { color: var(--act-create); font-weight: 600; }
    .act-update .act-verb { color: #b07b00; font-weight: 600; }
    .act-archive .act-verb { color: var(--act-archive); font-weight: 600; }
    .act-delete .act-verb { color: var(--act-delete); font-weight: 600; }
    .act-body { flex: 1 1 auto; min-width: 0; }
    .act-sentence { font-size: 1rem; color: #384551; overflow-wrap: anywhere; }
    .act-record { font-weight: 600; }
    .act-source { background: #eceef1; color: #566a7f; font-weight: 600; font-size: .7rem; vertical-align: middle; }
    .act-changes { margin-top: .25rem; font-size: .875rem; color: #697a8d; }
    .act-change { display: inline-block; margin-right: 1rem; }
    .act-change .bx { vertical-align: middle; }
    .act-old { color: #8592a3; text-decoration: line-through; overflow-wrap: anywhere; }
    .act-new { color: #384551; font-weight: 600; overflow-wrap: anywhere; }
    .act-details { margin-top: .35rem; font-size: .875rem; }
    .act-details summary { cursor: pointer; color: #696cff; }
    .act-details table { max-width: 40rem; }
    .act-details th { font-weight: 600; color: #566a7f; width: 35%; text-transform: none; font-size: .85rem; }
    .act-details td.act-old { text-decoration: none; }
    .act-meta { flex: 0 0 auto; text-align: right; white-space: nowrap; }
    .act-time { font-weight: 600; color: #566a7f; }
    .act-section { font-size: .8rem; color: #a1acb8; }
    .act-empty { padding: 3rem 1.5rem; text-align: center; color: #8592a3; }
    .act-legend span { display: inline-flex; align-items: center; gap: .35rem; margin-right: 1rem; font-size: .85rem; color: #697a8d; }
    .act-legend i { width: .7rem; height: .7rem; border-radius: 50%; display: inline-block; }
    @media (max-width: 576px) {
        .act-item { flex-wrap: wrap; }
        .act-meta { order: -1; flex-basis: 100%; text-align: left; display: flex; gap: .75rem; }
    }
</style>

<div class="act-page">
    <div class="mb-4 d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h4 class="mb-1">Employee Activities</h4>
            <p class="text-muted mb-0">What employees added, changed, archived or deleted on the platform. Times are Palestine time.</p>
        </div>
        {{-- The report has its own window and choices; it does not use the filters below. --}}
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#act-export">
            <i class="bx bx-download me-1"></i> Export employee report
        </button>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    {{-- Today at a glance. Clicking a card shows those activities. --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <a href="{{ route($route, ['tab' => 'logins', 'from' => $todayDate, 'to' => $todayDate]) }}"
               class="card act-card h-100 {{ $isToday && $onLogins ? 'is-selected' : '' }}">
                <div class="card-body d-flex gap-3">
                    <span class="act-card-icon bg-label-primary"><i class="bx bx-user-check"></i></span>
                    <div>
                        <div class="act-card-number">{{ number_format($cards['active']) }}</div>
                        <div class="fw-semibold">Employees active today</div>
                        <div class="act-card-names">
                            {{ implode(', ', $cards['active_names']) }}@if($cards['active_more']) +{{ $cards['active_more'] }}@endif
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route($route, ['from' => $todayDate, 'to' => $todayDate]) }}"
               class="card act-card h-100 {{ $isToday && !$onLogins && empty($current['action']) ? 'is-selected' : '' }}">
                <div class="card-body d-flex gap-3">
                    <span class="act-card-icon bg-label-warning"><i class="bx bx-edit-alt"></i></span>
                    <div>
                        <div class="act-card-number">{{ number_format($cards['changes']) }}</div>
                        <div class="fw-semibold">Changes today</div>
                        <div class="act-card-names">Added, updated, archived or deleted</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route($route, ['from' => $todayDate, 'to' => $todayDate, 'action' => \App\Http\Controllers\EmployeeActivityController::REMOVALS]) }}"
               class="card act-card h-100 {{ $isToday && ($current['action'] ?? '') === \App\Http\Controllers\EmployeeActivityController::REMOVALS ? 'is-selected' : '' }}">
                <div class="card-body d-flex gap-3">
                    <span class="act-card-icon bg-label-danger"><i class="bx bx-trash"></i></span>
                    <div>
                        <div class="act-card-number">{{ number_format($cards['removals']) }}</div>
                        <div class="fw-semibold">Archived or deleted today</div>
                        <div class="act-card-names">Check these are correct</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    @if($inArchive)
        <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2" role="alert">
            <span><i class="bx bx-archive me-1"></i> You are looking at <strong>archived</strong> activities (older than {{ $archiveMonths }} months).</span>
            <a href="{{ $link([], ['archive']) }}" class="btn btn-sm btn-outline-warning">Back to recent activities</a>
        </div>
    @elseif($archiveNotice)
        <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2" role="alert">
            <span><i class="bx bx-info-circle me-1"></i> Activities older than {{ $archiveMonths }} months are kept in the archive.</span>
            <a href="{{ $link(['archive' => '1']) }}" class="btn btn-sm btn-outline-info">Show archived activities</a>
        </div>
    @endif

    {{-- Tabs --}}
    <ul class="nav nav-tabs mb-0" role="tablist">
        <li class="nav-item">
            <a class="nav-link {{ $onLogins ? '' : 'active' }}" href="{{ $link(['tab' => 'changes'], ['tab', 'action', 'section']) }}">
                <i class="bx bx-edit-alt me-1"></i> Data changes
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $onLogins ? 'active' : '' }}" href="{{ $link(['tab' => 'logins'], ['tab', 'action', 'section']) }}">
                <i class="bx bx-log-in me-1"></i> Sign in / out
            </a>
        </li>
    </ul>

    <div class="card mb-4" style="border-top-left-radius: 0;">
        {{-- Filters --}}
        <div class="card-body border-bottom">
            <form id="act-filters" method="GET" action="{{ route($route) }}">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                @if($inArchive)<input type="hidden" name="archive" value="1">@endif
                <div class="input-group input-group-merge act-search mb-3">
                    <span class="input-group-text"><i class="bx bx-search"></i></span>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-control"
                           placeholder="Search by employee, record name (family, community, system…) or record number"
                           aria-label="Search activities">
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>
                @if(($filters['q'] ?? '') !== '')
                    <div class="mb-3 small">
                        Showing results for <strong>“{{ $filters['q'] }}”</strong>
                        <a href="{{ $link([], ['q']) }}" class="ms-2"><i class="bx bx-x"></i> Clear search</a>
                    </div>
                @endif
                <div class="row g-3 align-items-end">
                    <div class="col-lg-4">
                        <label class="form-label d-block">Date</label>
                        <div class="act-quick btn-group mb-2" role="group">
                            <a href="{{ $link(['from' => $todayDate, 'to' => $todayDate]) }}" class="btn btn-sm {{ $isToday ? 'btn-primary' : 'btn-outline-primary' }}">Today</a>
                            <a href="{{ $link(['from' => $sevenDaysAgo, 'to' => $todayDate]) }}" class="btn btn-sm {{ $filters['from'] === $sevenDaysAgo && $filters['to'] === $todayDate ? 'btn-primary' : 'btn-outline-primary' }}">Last 7 days</a>
                            <a href="{{ $link(['from' => $thirtyDaysAgo, 'to' => $todayDate]) }}" class="btn btn-sm {{ $filters['from'] === $thirtyDaysAgo && $filters['to'] === $todayDate ? 'btn-primary' : 'btn-outline-primary' }}">Last 30 days</a>
                        </div>
                        <div class="d-flex gap-2 align-items-center">
                            <input name="from" type="date" class="form-control" value="{{ $filters['from'] }}" aria-label="From" required>
                            <span class="text-muted">to</span>
                            <input name="to" type="date" class="form-control" value="{{ $filters['to'] }}" aria-label="To" required>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label for="act-employee" class="form-label">Employee</label>
                        <select id="act-employee" name="employee" class="form-select">
                            <option value="">Everyone</option>
                            @foreach($employees as $employee)
                                <option value="{{ $employee->user_id }}" @selected((string) ($filters['employee'] ?? '') === (string) $employee->user_id)>
                                    {{ $employee->employee_name ?: 'Unnamed employee' }}
                                </option>
                            @endforeach
                            <option value="system" @selected(($filters['employee'] ?? '') === 'system')>System / unknown</option>
                        </select>
                    </div>
                    @unless($onLogins)
                        <div class="col-sm-6 col-lg-3">
                            <label for="act-section" class="form-label">Section</label>
                            <select id="act-section" name="section" class="form-select">
                                <option value="">All sections</option>
                                @foreach($sections as $value => $label)
                                    @continue($value === 'authentication')
                                    <option value="{{ $value }}" @selected(($filters['section'] ?? '') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endunless
                    <div class="col-lg-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill">Show</button>
                        <a href="{{ route($route, ['tab' => $filters['tab']]) }}" class="btn btn-outline-secondary" title="Clear filters">Clear</a>
                    </div>
                </div>

                <a class="act-more-toggle d-inline-block mt-3" data-bs-toggle="collapse" href="#act-more" role="button"
                   aria-expanded="{{ $moreFiltersOpen ? 'true' : 'false' }}" aria-controls="act-more">
                    More filters <i class="bx bx-chevron-down"></i>
                </a>
                <div class="collapse {{ $moreFiltersOpen ? 'show' : '' }}" id="act-more">
                    <div class="row g-3 mt-0">
                        <div class="col-sm-6 col-lg-3">
                            <label for="act-action" class="form-label">Action</label>
                            <select id="act-action" name="action" class="form-select">
                                <option value="">All actions</option>
                                @foreach($actions as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['action'] ?? '') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <label for="act-source" class="form-label">Made from</label>
                            <select id="act-source" name="source" class="form-select">
                                <option value="">Anywhere</option>
                                @foreach($sources as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['source'] ?? '') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-4 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input id="act-show-system" name="show_system" type="checkbox" value="1" class="form-check-input" @checked($filters['show_system'] === '1')>
                                <label for="act-show-system" class="form-check-label">Show system activities (automatic updates)</label>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        @unless($onLogins)
            <div class="px-4 pt-3 act-legend">
                <span><i style="background: var(--act-create)"></i>Added</span>
                <span><i style="background: var(--act-update)"></i>Updated</span>
                <span><i style="background: var(--act-archive)"></i>Archived / restored</span>
                <span><i style="background: var(--act-delete)"></i>Deleted</span>
                <span><i style="background: var(--act-import)"></i>Imported from a file</span>
            </div>
        @endunless

        {{-- Timeline --}}
        @if(count($items))
            <ul class="act-list mt-2" id="act-list">
                @include('employee-activities._items', ['items' => $items])
            </ul>
            <div class="card-body text-center border-top">
                <button type="button" id="act-load-more" class="btn btn-outline-primary {{ $nextPageUrl ? '' : 'd-none' }}" data-next="{{ $nextPageUrl }}">
                    Load more
                </button>
                <div id="act-end" class="text-muted {{ $nextPageUrl ? 'd-none' : '' }}">That's everything for these filters.</div>
            </div>
        @else
            <div class="act-empty">
                <i class="bx bx-search-alt" style="font-size: 2.5rem;"></i>
                <p class="mt-2 mb-3">
                    @if(($filters['q'] ?? '') !== '')
                        Nothing matches “{{ $filters['q'] }}” with these filters.
                    @else
                        No activities found for these filters.
                    @endif
                </p>
                <a href="{{ route($route, ['tab' => $filters['tab']]) }}" class="btn btn-sm btn-outline-primary">Clear filters</a>
            </div>
        @endif
    </div>
</div>

{{-- Export window: its own employee and dates, separate from the page filters. --}}
@php
    $exportErrors = $errors->getBag('export');
    $pageEmployee = preg_match('/^[1-9][0-9]*$/', (string) ($filters['employee'] ?? '')) ? (string) $filters['employee'] : '';
    $exportEmployee = (string) old('employee', $pageEmployee);
    $exportFrom = old('from', $filters['from']);
    $exportTo = old('to', $filters['to']);
@endphp
<div class="modal fade" id="act-export" tabindex="-1" aria-labelledby="act-export-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="act-export-form" method="GET" action="{{ route('employee-activities.export') }}">
            <div class="modal-header">
                <h5 class="modal-title" id="act-export-title"><i class="bx bx-download me-1"></i> Export employee report</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if($exportErrors->any())
                    <div class="alert alert-danger" role="alert">
                        @foreach($exportErrors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif

                <div class="mb-3">
                    <label for="act-export-employee" class="form-label">Employee</label>
                    <select id="act-export-employee" name="employee" class="form-select {{ $exportErrors->has('employee') ? 'is-invalid' : '' }}" required>
                        <option value="">Choose an employee…</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->user_id }}" @selected($exportEmployee === (string) $employee->user_id)>
                                {{ $employee->employee_name ?: 'Unnamed employee' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <label class="form-label d-block">Period</label>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    @foreach($exportPeriods as $label => [$periodFrom, $periodTo])
                        <button type="button" class="btn btn-sm btn-outline-primary act-export-period"
                                data-from="{{ $periodFrom }}" data-to="{{ $periodTo }}">{{ $label }}</button>
                    @endforeach
                </div>
                <div class="d-flex gap-2 align-items-center mb-1">
                    <input id="act-export-from" name="from" type="date" class="form-control {{ $exportErrors->has('from') ? 'is-invalid' : '' }}"
                           value="{{ $exportFrom }}" max="{{ $todayDate }}" aria-label="From" required>
                    <span class="text-muted">to</span>
                    <input id="act-export-to" name="to" type="date" class="form-control {{ $exportErrors->has('to') ? 'is-invalid' : '' }}"
                           value="{{ $exportTo }}" max="{{ $todayDate }}" aria-label="To" required>
                </div>
                <div class="form-text mb-3">Up to one year.</div>

                <div class="bg-lighter rounded p-3 small text-muted">
                    <div class="fw-semibold text-body mb-1">The Excel file includes:</div>
                    <ul class="mb-0 ps-3">
                        <li>Every change the employee made, in all sections</li>
                        <li>Their sign-ins and sign-outs</li>
                        <li>Archived activities too, when the period goes back that far</li>
                    </ul>
                    <div class="mt-2">The search and filters on this page are not applied.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="bx bx-download me-1"></i> Download Excel</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('act-export');
    var form = document.getElementById('act-export-form');
    if (!modal || !form) return;
    var from = document.getElementById('act-export-from');
    var to = document.getElementById('act-export-to');

    function markPeriod() {
        modal.querySelectorAll('.act-export-period').forEach(function (button) {
            var on = button.getAttribute('data-from') === from.value && button.getAttribute('data-to') === to.value;
            button.classList.toggle('btn-primary', on);
            button.classList.toggle('btn-outline-primary', !on);
        });
    }
    modal.querySelectorAll('.act-export-period').forEach(function (button) {
        button.addEventListener('click', function () {
            from.value = button.getAttribute('data-from');
            to.value = button.getAttribute('data-to');
            markPeriod();
        });
    });
    from.addEventListener('change', markPeriod);
    to.addEventListener('change', markPeriod);
    markPeriod();

    // The file downloads while the page stays: close the window once it is sent.
    form.addEventListener('submit', function () {
        if (window.bootstrap && bootstrap.Modal.getInstance(modal)) {
            setTimeout(function () { bootstrap.Modal.getInstance(modal).hide(); }, 300);
        }
    });

    // The report was refused (no employee, period too long…): open the window again with the reason.
    @if($exportErrors->any())
    window.addEventListener('load', function () {
        if (window.bootstrap) bootstrap.Modal.getOrCreateInstance(modal).show();
    });
    @endif
})();


// "Show details" tables are loaded the first time they are opened.
document.addEventListener('toggle', function (event) {
    var details = event.target;
    if (!details.classList || !details.classList.contains('act-details') || !details.open) return;
    var url = details.getAttribute('data-url');
    if (!url || details.getAttribute('data-loaded')) return;
    details.setAttribute('data-loaded', '1');
    var body = details.querySelector('.act-details-body');

    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (response) {
            if (!response.ok) throw new Error(response.status);
            return response.text();
        })
        .then(function (html) { body.innerHTML = html; })
        .catch(function () {
            details.removeAttribute('data-loaded');
            body.innerHTML = '<div class="text-danger small mt-2">Could not load the details. Close and open again to retry.</div>';
        });
}, true);

(function () {
    var button = document.getElementById('act-load-more');
    var list = document.getElementById('act-list');
    if (!button || !list) return;

    button.addEventListener('click', function () {
        var url = button.getAttribute('data-next');
        if (!url) return;
        button.disabled = true;
        button.textContent = 'Loading…';

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) throw new Error(response.status);
                return response.json();
            })
            .then(function (data) {
                var days = list.querySelectorAll('.act-day');
                var lastDay = days.length ? days[days.length - 1].getAttribute('data-day') : null;
                var holder = document.createElement('ul');
                holder.innerHTML = data.html;
                // The next page may continue the same day: don't repeat its heading.
                var firstDay = holder.querySelector('.act-day');
                if (firstDay && firstDay === holder.firstElementChild && firstDay.getAttribute('data-day') === lastDay) {
                    firstDay.remove();
                }
                while (holder.firstChild) list.appendChild(holder.firstChild);

                if (data.next) {
                    button.setAttribute('data-next', data.next);
                } else {
                    button.classList.add('d-none');
                    document.getElementById('act-end').classList.remove('d-none');
                }
            })
            .catch(function () {
                alert('Could not load more activities. Please refresh the page and try again.');
            })
            .finally(function () {
                button.disabled = false;
                button.textContent = 'Load more';
            });
    });
})();
</script>
@endsection
