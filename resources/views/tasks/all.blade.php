@extends('layouts/layoutMaster')

@section('title', $isAdmin ? 'All Team Tasks' : 'All My Tasks')

@include('layouts.all')

@section('content')
@php
    $statusBadge   = [1 => 'bg-label-info', 2 => 'bg-label-warning', 3 => 'bg-label-danger', 4 => 'bg-label-success'];
    $priorityBadge = [1 => 'bg-primary', 2 => 'bg-warning text-dark', 3 => 'bg-danger'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="breadcrumb-wrapper mb-0">
        <span class="text-muted fw-light">Platform /</span> {{ $isAdmin ? 'All Team Tasks' : 'All My Tasks' }}
    </h4>
    <a class="btn btn-outline-secondary btn-sm" href="{{ $weeklyUrl }}"><i class="bx bx-calendar-week"></i> Weekly view</a>
</div>

@if($errors->any())
    <div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

{{-- Filters --}}
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ $formUrl }}" class="row g-2 align-items-end">
            @if($isAdmin)
                <div class="col-md-3">
                    <label class="form-label mb-1">Employee</label>
                    <select name="user_id" class="form-select">
                        <option value="">All employees</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ ($filters['user_id'] ?? '') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-2">
                <label class="form-label mb-1">Status</label>
                <select name="status_id" class="form-select">
                    <option value="">All</option>
                    @foreach($actionStatuses as $s)
                        <option value="{{ $s->id }}" {{ ($filters['status_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1">Priority</label>
                <select name="priority_id" class="form-select">
                    <option value="">All</option>
                    @foreach($actionPriorities as $p)
                        <option value="{{ $p->id }}" {{ ($filters['priority_id'] ?? '') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1">From</label>
                <input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1">To</label>
                <input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="col-md-1 d-grid">
                <button class="btn btn-primary" type="submit">Apply</button>
            </div>
            <div class="col-12">
                <a href="{{ $formUrl }}" class="small">Clear filters</a>
            </div>
        </form>
    </div>
</div>

{{-- Counts by status --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <span class="badge bg-dark fs-6">{{ $tasks->count() }} tasks</span>
    @foreach($actionStatuses as $s)
        <span class="badge {{ $statusBadge[$s->id] ?? 'bg-label-secondary' }} fs-6">
            {{ $s->status }}: {{ $tasks->where('action_status_id', $s->id)->count() }}
        </span>
    @endforeach
    @if($tasks->count() >= 5000)
        <span class="badge bg-label-warning fs-6">Showing the latest 5000 – narrow the dates to see the rest</span>
    @endif
</div>

{{-- Per-employee breakdown (admin) --}}
@if($isAdmin && $breakdown->count())
    <div class="card mb-3">
        <h6 class="card-header">Progress by employee</h6>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Employee</th><th style="min-width:180px">Done</th>
                        <th class="text-center">Total</th><th class="text-center">New</th>
                        <th class="text-center">In progress</th><th class="text-center">Stuck</th>
                        <th class="text-center">Done</th><th class="text-center">Overdue</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($breakdown as $b)
                        <tr>
                            <td><a href="{{ $formUrl }}?{{ http_build_query(array_merge($filters, ['user_id' => $b->id])) }}">{{ $b->name }}</a></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:8px">
                                        <div class="progress-bar bg-success" style="width: {{ $b->percent }}%"></div>
                                    </div>
                                    <small>{{ $b->percent }}%</small>
                                </div>
                            </td>
                            <td class="text-center">{{ $b->total }}</td>
                            <td class="text-center">{{ $b->new }}</td>
                            <td class="text-center">{{ $b->in_progress }}</td>
                            <td class="text-center {{ $b->stuck ? 'text-danger fw-semibold' : '' }}">{{ $b->stuck }}</td>
                            <td class="text-center">{{ $b->done }}</td>
                            <td class="text-center {{ $b->overdue ? 'text-danger fw-semibold' : '' }}">{{ $b->overdue }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- Full table: every field of action_items --}}
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="allTasksTable" class="table table-striped align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Owner (user_id)</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th>Date</th>
                        <th>Due date</th>
                        <th>Created by</th>
                        <th>Completed at</th>
                        <th>Category</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tasks as $t)
                        <tr>
                            <td style="min-width:220px; white-space:normal">{{ $t->task }}</td>
                            <td>
                                {{ (int) $t->user_id === (int) $meId && !$isAdmin ? 'You' : $t->owner }}
                                <small class="text-muted">#{{ $t->user_id }}</small>
                                @if(!$isAdmin && (int) $t->user_id !== (int) $meId)
                                    <span class="badge bg-label-secondary">Shared with you</span>
                                @endif
                            </td>
                            <td data-order="{{ $t->action_status_id }}">
                                <span class="badge rounded-pill {{ $statusBadge[$t->action_status_id] ?? 'bg-label-secondary' }}">{{ $t->status_name }}</span>
                            </td>
                            <td data-order="{{ $t->action_priority_id }}">
                                <span class="badge {{ $priorityBadge[$t->action_priority_id] ?? 'bg-secondary' }}">{{ $t->priority_name }}</span>
                            </td>
                            <td data-order="{{ $t->date }}">{{ $t->date ?: '—' }}</td>
                            <td data-order="{{ $t->due_date }}">{{ $t->due_date ?: '—' }}</td>
                            <td>
                                @if($t->created_by)
                                    {{ $t->creator_name }} <small class="text-muted">#{{ $t->created_by }}</small>
                                @else — @endif
                            </td>
                            <td data-order="{{ $t->completed_at }}">{{ $t->completed_at ? \Carbon\Carbon::parse($t->completed_at)->format('Y-m-d H:i') : '—' }}</td>
                            <td>{{ $t->category ?: '—' }}</td>
                            <td style="min-width:200px; white-space:normal" title="{{ $t->notes }}">{{ \Illuminate\Support\Str::limit($t->notes, 90) ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    $(function () {
        var opts = { pageLength: 25, order: [[4, 'desc']] };
        if ($.fn.dataTable && $.fn.dataTable.Buttons) {
            opts.dom = 'Blfrtip';
            opts.buttons = ['excel', 'csv'];
        }
        $('#allTasksTable').DataTable(opts);
    });
</script>

@endsection
