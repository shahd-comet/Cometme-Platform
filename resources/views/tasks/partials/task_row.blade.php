{{-- Expects: $task, $actionStatuses, $readonly (bool) --}}
@php
    $isDone    = (int) $task->action_status_id === (int) config('tasks.completed_status_id');
    $isOverdue = !$isDone && $task->due_date && \Carbon\Carbon::parse($task->due_date)->lt(\Carbon\Carbon::today());
    $prioClass = [1 => 'bg-primary', 2 => 'bg-warning text-dark', 3 => 'bg-danger'][$task->action_priority_id] ?? 'bg-secondary';
    $assignedByOther = $task->created_by && (int) $task->created_by !== (int) $task->user_id;
@endphp

<li class="list-group-item d-flex align-items-start gap-3 task-row {{ $isDone ? 'task-done' : '' }}" data-id="{{ $task->id }}">
    <input type="checkbox" class="form-check-input mt-1 task-check" {{ $isDone ? 'checked' : '' }} {{ $readonly ? 'disabled' : '' }}
           aria-label="Mark as completed">

    <div class="flex-grow-1">
        <div class="task-title fw-semibold">{{ $task->task }}</div>
        <small class="text-muted">
            Due {{ $task->due_date ? \Carbon\Carbon::parse($task->due_date)->format('D d M') : '—' }}
            @if($isOverdue) <span class="text-danger fw-semibold">(overdue)</span> @endif
            @if($assignedByOther) · Assigned by {{ $task->creator_name }} @endif
        </small>
        @if($task->notes)
            <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($task->notes, 140) }}</div>
        @endif
    </div>

    <span class="badge {{ $prioClass }}">{{ $task->priority_name }}</span>

    @if($readonly)
        <span class="badge bg-label-secondary">{{ $task->status_name }}</span>
    @else
        <select class="form-select form-select-sm task-status" style="width:auto">
            @foreach($actionStatuses as $s)
                <option value="{{ $s->id }}" {{ (int) $s->id === (int) $task->action_status_id ? 'selected' : '' }}>
                    {{ $s->status }}
                </option>
            @endforeach
        </select>
    @endif

    @php
        $canDelete = $readonly
            ? Auth::guard('user')->check() && app(\App\Services\TaskProgressService::class)->isAdmin(Auth::guard('user')->user())
            : (!$assignedByOther);
    @endphp
    @if($canDelete)
        <a type="button" class="task-delete text-danger" title="Delete task" aria-label="Delete task">
            <i class="fa-solid fa-trash"></i>
        </a>
    @endif
</li>
