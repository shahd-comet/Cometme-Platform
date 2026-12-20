@extends('layouts/layoutMaster')

@section('title', 'My Tasks')

@include('layouts.all')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="breadcrumb-wrapper mb-0">
        <span class="text-muted fw-light">Platform /</span> My Tasks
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

@if($stats['total'] === 0)
    <div class="alert alert-warning">
        <strong>Nothing planned for this week yet.</strong>
        Add what you are working on below. You will get a reminder email if your plan stays empty.
    </div>
@endif

{{-- Summary --}}
<div class="card mb-3">
    <div class="card-body">
        <div class="row text-center g-3">
            <div class="col-6 col-md-3"><h3 class="mb-0" data-stat="total">{{ $stats['total'] }}</h3><small class="text-muted">Tasks this week</small></div>
            <div class="col-6 col-md-3"><h3 class="mb-0 text-success" data-stat="done">{{ $stats['done'] }}</h3><small class="text-muted">Completed</small></div>
            <div class="col-6 col-md-3"><h3 class="mb-0 text-info" data-stat="in_progress">{{ $stats['in_progress'] }}</h3><small class="text-muted">In progress</small></div>
            <div class="col-6 col-md-3"><h3 class="mb-0 text-danger" data-stat="overdue">{{ $stats['overdue'] }}</h3><small class="text-muted">Overdue</small></div>
        </div>
        <div class="d-flex align-items-center gap-3 mt-3">
            <div class="progress flex-grow-1" style="height:10px">
                <div id="weekProgress" class="progress-bar bg-success" role="progressbar"
                     style="width: {{ $stats['percent'] }}%" aria-valuenow="{{ $stats['percent'] }}" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <strong data-stat="percent">{{ $stats['percent'] }}%</strong>
        </div>
    </div>
</div>

{{-- Quick add --}}
<div class="card mb-3">
    <div class="card-body">
        <form method="POST" action="{{ route('my-tasks.store') }}">
            @csrf
            <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label mb-1" for="qaTask">New task</label>
                    <input type="text" id="qaTask" name="task" class="form-control" maxlength="255" required
                           placeholder="What are you working on?" value="{{ old('task') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1" for="qaPriority">Priority</label>
                    <select id="qaPriority" name="action_priority_id" class="form-select" required>
                        @foreach($actionPriorities as $p)
                            <option value="{{ $p->id }}" {{ $p->id == 2 ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1" for="qaDate">Start</label>
                    <input type="date" id="qaDate" name="date" class="form-control"
                           value="{{ ($isCurrentWeek ? now() : $weekStart)->toDateString() }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1" for="qaDue">Due</label>
                    <input type="date" id="qaDue" name="due_date" class="form-control">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="bx bx-plus"></i> Add task</button>
                </div>
            </div>
            <a class="small d-inline-block mt-2" data-bs-toggle="collapse" href="#qaNotesBox" role="button">Add notes</a>
            <div class="collapse" id="qaNotesBox">
                <textarea name="notes" class="form-control mt-1" rows="2" maxlength="2000" placeholder="Optional notes"></textarea>
            </div>
        </form>
    </div>
</div>

{{-- Task groups --}}
@foreach(['overdue' => ['Overdue', 'danger'], 'open' => ['To do this week', 'primary'], 'done' => ['Completed', 'success']] as $key => [$label, $color])
    @if($groups[$key]->count())
        <div class="card mb-3">
            <h6 class="card-header d-flex align-items-center gap-2">
                {{ $label }} <span class="badge bg-label-{{ $color }}">{{ $groups[$key]->count() }}</span>
            </h6>
            <ul class="list-group list-group-flush">
                @foreach($groups[$key] as $task)
                    @include('tasks.partials.task_row', ['task' => $task, 'readonly' => false])
                @endforeach
            </ul>
        </div>
    @endif
@endforeach

@include('tasks.partials.scripts')

@endsection
