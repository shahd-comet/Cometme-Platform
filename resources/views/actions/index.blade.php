@extends('layouts/layoutMaster')

@section('title', 'Action Items')

@include('layouts.all')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    .bar { display: flex; height: 16px; border-radius: 8px; overflow: hidden; background: #dbe3ea; }
    .s-new { background: #8aa0b4; } .s-in-progress { background: #f2a900; }
    .s-stuck { background: #c0392b; } .s-done { background: #1f7a5a; }
    .dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 4px; }
    summary { cursor: pointer; font-weight: 600; }
</style>
@php
    $admin = auth()->user()->isAdmin();
    $total = $counts->sum();
    $percent = $total ? round(($counts[$doneId] ?? 0) / $total * 100) : 0;
    $picked = old('others', $editing?->others->pluck('id')->all() ?? []);
    $periods = ['' => 'All time', 'today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'year' => 'This year', 'overdue' => 'Overdue'];
    $advanced = request()->anyFilled(['date_from', 'date_to', 'due_from', 'due_to']);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">{{ $admin ? 'Team action items' : 'My action items' }}</h4>
    <div class="btn-group flex-wrap">
        @foreach ($periods as $key => $text)
            <a class="btn btn-sm {{ request('period', '') === $key ? 'btn-primary' : 'btn-outline-primary' }}"
               href="{{ request()->fullUrlWithQuery(['period' => $key ?: null, 'page' => null, 'edit' => null]) }}">{{ $text }}</a>
        @endforeach
    </div>
</div>

@if (session('ok')) <div class="alert alert-success">{{ session('ok') }}</div> @endif
@if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

<form method="get" action="{{ route('actions.index') }}" class="card card-body mb-3">
    <input type="hidden" name="period" value="{{ request('period') }}">
    <div class="row g-2">
        <div class="col-md-12">
            <input type="search" name="q" class="form-control" value="{{ request('q') }}" placeholder="Search task, notes, person, status or priority">
        </div>
        @foreach (['status' => [$statuses, 'status', 'All statuses'], 'priority' => [$priorities, 'name', 'All priorities']]
                  + ($admin ? ['user' => [$users, 'name', 'All users']] : []) as $key => [$list, $label, $all])
            <div class="col-md-3"><select name="{{ $key }}" class="ts">
                <option value="">{{ $all }}</option>
                @foreach ($list as $o)
                    <option value="{{ $o->id }}" @selected(request($key) == $o->id)>{{ $o->$label }}</option>
                @endforeach
            </select></div>
        @endforeach
        <div class="col-md-3"><select name="period_on" class="ts">
            <option value="due_date">Period by due date</option>
            <option value="date" @selected(request('period_on') === 'date')>Period by task date</option>
        </select></div>
    </div>
    <details class="mt-2" @if($advanced) open @endif>
        <summary>Custom date range</summary>
        <div class="row g-2 mt-1">
            @foreach (['date_from' => 'Date from', 'date_to' => 'Date to', 'due_from' => 'Due from', 'due_to' => 'Due to'] as $key => $text)
                <label class="col-6 col-md-3">{{ $text }}
                    <input type="date" name="{{ $key }}" class="form-control" value="{{ request($key) }}"></label>
            @endforeach
        </div>
    </details>
    <div class="mt-3">
        <button class="btn btn-primary">Apply filters</button>
        <a href="{{ route('actions.index') }}" class="btn btn-link">Clear all</a>
    </div>
</form>

<div class="card card-body mb-3">
    <h5>{{ $percent }}% done, {{ $total }} tasks, <span class="text-danger">{{ $overdue }} overdue</span></h5>
    <div class="bar">
        @foreach ($statuses as $s)
            <div class="s-{{ Str::slug($s->status) }}" style="width: {{ $total ? ($counts[$s->id] ?? 0) / $total * 100 : 0 }}%"></div>
        @endforeach
    </div>
    <div class="mt-2">
        @foreach ($statuses as $s)
            <a class="me-3 text-body" href="{{ request()->fullUrlWithQuery(['status' => $s->id, 'page' => null]) }}">
                <span class="dot s-{{ Str::slug($s->status) }}"></span>{{ $s->status }}: {{ $counts[$s->id] ?? 0 }}</a>
        @endforeach
    </div>
</div>

<details class="card card-body mb-3" @if($editing || $errors->any()) open @endif>
    <summary>{{ $editing ? 'Edit task' : 'Add task' }}</summary>
    <form method="post" class="row g-3 mt-1" action="{{ $editing ? route('actions.update', $editing->id) : route('actions.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <label class="col-12">Task
            <input name="task" class="form-control" required value="{{ old('task', $editing?->task) }}"></label>
        <label class="col-md-3">Date
            <input type="date" name="date" class="form-control" required value="{{ old('date', $editing?->date?->format('Y-m-d') ?? today()->format('Y-m-d')) }}"></label>
        <label class="col-md-3">Due date
            <input type="date" name="due_date" class="form-control" required value="{{ old('due_date', $editing?->due_date?->format('Y-m-d')) }}"></label>
        <div class="col-md-3">Status
            <select name="action_status_id" class="ts">
                @foreach ($statuses as $s)
                    <option value="{{ $s->id }}" @selected(old('action_status_id', $editing?->action_status_id) == $s->id)>{{ $s->status }}</option>
                @endforeach
            </select></div>
        <div class="col-md-3">Priority
            <select name="action_priority_id" class="ts">
                @foreach ($priorities as $p)
                    <option value="{{ $p->id }}" @selected(old('action_priority_id', $editing?->action_priority_id) == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select></div>
        @if ($admin)
            <div class="col-md-6">Assigned to
                <select name="user_id" class="ts">
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected(old('user_id', $editing?->user_id ?? auth()->id()) == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select></div>
        @endif
        <div class="col-md-6">Others
            <select name="others[]" class="ts" multiple placeholder="Search people">
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected(in_array($u->id, $picked))>{{ $u->name }}</option>
                @endforeach
            </select></div>
        <label class="col-12">Notes
            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $editing?->notes) }}</textarea></label>
        <div class="col-12">
            <button class="btn btn-primary">Save task</button>
            @if ($editing) <a href="{{ route('actions.index') }}" class="btn btn-link">Cancel</a> @endif
        </div>
    </form>
</details>

<div class="card mb-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Task</th><th>Owner</th><th>Others</th><th>Priority</th><th>Status</th><th>Date</th><th>Due</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td>{{ $item->task }}<div class="small text-muted">{{ $item->notes }}</div></td>
                    <td>{{ $item->owner?->name }}</td>
                    <td>{{ $item->others->pluck('name')->join(', ') }}</td>
                    <td>{{ $item->priority?->name }}</td>
                    <td class="text-nowrap"><span class="dot s-{{ Str::slug($item->status?->status) }}"></span>{{ $item->status?->status }}</td>
                    <td class="text-nowrap">{{ $item->date?->format('d M Y') }}</td>
                    <td class="text-nowrap {{ $item->action_status_id != $doneId && $item->due_date?->lt(today()) ? 'text-danger fw-bold' : '' }}">{{ $item->due_date?->format('d M Y') ?? 'Not set' }}</td>
                    <td><a href="{{ request()->fullUrlWithQuery(['edit' => $item->id]) }}">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="8">No tasks match. Clear the filters or add a task.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $items->links('pagination::bootstrap-5') }}</div>
</div>

@if ($admin)
    <div class="card card-body table-responsive">
        <h5>Progress by user</h5>
        <table class="table">
            <thead><tr><th>User</th><th>Progress</th><th>Done</th><th>Overdue</th></tr></thead>
            <tbody>
            @foreach ($team as $row)
                <tr>
                    <td><a href="{{ request()->fullUrlWithQuery(['user' => $row->user_id, 'page' => null]) }}">{{ $row->owner?->name }}</a></td>
                    <td class="w-50"><div class="bar"><div class="s-done" style="width: {{ $row->done / $row->total * 100 }}%"></div></div></td>
                    <td>{{ $row->done }} / {{ $row->total }}</td>
                    <td>{{ $row->overdue }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif

<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
    document.querySelectorAll('select.ts').forEach(el => new TomSelect(el, {
        allowEmptyOption: true,
        maxOptions: null,
        plugins: el.multiple ? ['remove_button'] : []
    }));
</script>
@endsection