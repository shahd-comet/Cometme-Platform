@extends('layouts/layoutMaster')

@section('title', 'Team Tasks')

@include('layouts.all')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="breadcrumb-wrapper mb-0">
        <span class="text-muted fw-light">Platform /</span> Team Tasks
    </h4>
    @include('tasks.partials.week_nav')
</div>

@if(session()->has('message'))
    <div class="alert alert-success">{{ session('message') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger mb-3">
        @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
@endif

{{-- Team summary --}}
<div class="card mb-3">
    <div class="card-body">
        <div class="row text-center g-3">
            <div class="col-6 col-md-3"><h3 class="mb-0">{{ $totals['percent'] }}%</h3><small class="text-muted">Team completion ({{ $totals['done'] }} of {{ $totals['tasks'] }} tasks)</small></div>
            <div class="col-6 col-md-3"><h3 class="mb-0 {{ $totals['missing'] ? 'text-danger' : 'text-success' }}">{{ $totals['missing'] }}</h3><small class="text-muted">No tasks planned</small></div>
            <div class="col-6 col-md-3"><h3 class="mb-0 {{ $totals['overdue'] ? 'text-warning' : '' }}">{{ $totals['overdue'] }}</h3><small class="text-muted">Overdue tasks</small></div>
            <div class="col-6 col-md-3"><h3 class="mb-0">{{ $totals['employees'] }}</h3><small class="text-muted">Employees tracked</small></div>
        </div>
    </div>
</div>

{{-- Toolbar --}}
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignTaskModal">
        <i class="bx bx-plus"></i> Assign task
    </button>

    <form method="POST" action="{{ route('team-tasks.remind') }}" id="remindForm" class="m-0">
        @csrf
        <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
        <button type="submit" class="btn btn-outline-warning" {{ $totals['missing'] ? '' : 'disabled' }}>
            <i class="bx bx-envelope"></i> Email reminder to {{ $totals['missing'] }} without tasks
        </button>
    </form>

    <div class="ms-auto d-flex gap-3 align-items-center">
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" id="onlyMissing">
            <label class="form-check-label" for="onlyMissing">Only without tasks</label>
        </div>
        <input type="search" id="empSearch" class="form-control" style="width:220px" placeholder="Search employee">
    </div>
</div>

{{-- Employee table --}}
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th style="min-width:200px">Progress</th>
                    <th class="text-center">Tasks</th>
                    <th class="text-center">In progress</th>
                    <th class="text-center">Overdue</th>
                    <th>Last activity</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($summary as $u)
                    <tr class="emp-row" data-id="{{ $u->id }}" data-name="{{ strtolower($u->name) }}" data-total="{{ $u->total }}">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar avatar-sm">
                                    <span class="avatar-initial rounded-circle bg-label-primary">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                                </div>
                                <div>
                                    <div class="fw-semibold">{{ $u->name }}</div>
                                    <small class="text-muted">{{ $u->role }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:8px">
                                    <div class="progress-bar {{ $u->percent >= 100 ? 'bg-success' : 'bg-primary' }}" style="width: {{ $u->percent }}%"></div>
                                </div>
                                <small>{{ $u->done }}/{{ $u->total }}</small>
                            </div>
                        </td>
                        <td class="text-center">{{ $u->total }}</td>
                        <td class="text-center">{{ $u->in_progress }}</td>
                        <td class="text-center {{ $u->overdue ? 'text-danger fw-semibold' : '' }}">{{ $u->overdue }}</td>
                        <td><small class="text-muted">{{ $u->last_activity ? $u->last_activity->diffForHumans() : '—' }}</small></td>
                        <td>
                            @if($u->total === 0)
                                <span class="badge bg-label-danger">No tasks planned</span>
                            @elseif($u->overdue > 0)
                                <span class="badge bg-label-warning">{{ $u->overdue }} overdue</span>
                            @elseif($u->percent >= 100)
                                <span class="badge bg-label-success">All done</span>
                            @else
                                <span class="badge bg-label-info">On track</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-icon btn-outline-primary assign-to" data-id="{{ $u->id }}" title="Assign task to {{ $u->name }}">
                                <i class="bx bx-plus"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-icon btn-outline-secondary toggle-detail" data-id="{{ $u->id }}" title="Show tasks">
                                <i class="bx bx-chevron-down"></i>
                            </button>
                        </td>
                    </tr>
                    <tr class="detail-row d-none" id="detail-{{ $u->id }}">
                        <td colspan="8" class="bg-lighter"></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@include('tasks.partials.create_modal')
@include('tasks.partials.scripts')

<script>
    $(function () {
        // Pre-select an employee in the assign modal
        $('.assign-to').on('click', function () {
            $('#assignUsers').selectpicker('val', [String($(this).data('id'))]);
            $('#assignTaskModal').modal('show');
        });

        // Expand a row and load that employee's tasks
        $('.toggle-detail').on('click', function () {
            var id = $(this).data('id');
            var $row = $('#detail-' + id);
            var $cell = $row.find('td');

            if (!$row.hasClass('d-none')) { $row.addClass('d-none'); return; }
            $row.removeClass('d-none');

            if (!$cell.data('loaded')) {
                $cell.html('<span class="text-muted">Loading…</span>');
                $.get('{{ url("team-tasks") }}/' + id, { week: '{{ $weekStart->toDateString() }}' })
                    .done(function (html) { $cell.html(html).data('loaded', true); })
                    .fail(function () { $cell.html('<span class="text-danger">Could not load tasks. Reload the page.</span>'); });
            }
        });

        // Search + "only without tasks"
        function applyFilter() {
            var q = $('#empSearch').val().toLowerCase();
            var onlyMissing = $('#onlyMissing').is(':checked');
            $('.emp-row').each(function () {
                var $r = $(this);
                var show = $r.data('name').indexOf(q) > -1 && (!onlyMissing || Number($r.data('total')) === 0);
                $r.toggle(show);
                if (!show) $('#detail-' + $r.data('id')).addClass('d-none');
            });
        }
        $('#empSearch').on('input', applyFilter);
        $('#onlyMissing').on('change', applyFilter);

        // Confirm before emailing
        $('#remindForm').on('submit', function (e) {
            e.preventDefault();
            var form = this;
            Swal.fire({
                icon: 'question',
                title: 'Send reminder emails?',
                text: 'Everyone without tasks this week will receive an email now.',
                showCancelButton: true,
                confirmButtonText: 'Send'
            }).then(function (r) { if (r.isConfirmed) form.submit(); });
        });
    });
</script>

@endsection
