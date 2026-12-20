{{-- Fragment loaded into the admin table when a row is expanded --}}
@php $total = $groups['overdue']->count() + $groups['open']->count() + $groups['done']->count(); @endphp

@if($total === 0)
    <p class="text-muted mb-0 py-2">No tasks planned for this week.</p>
@else
    @foreach(['overdue' => ['Overdue', 'danger'], 'open' => ['To do', 'primary'], 'done' => ['Completed', 'success']] as $key => [$label, $color])
        @if($groups[$key]->count())
            <div class="small fw-semibold text-{{ $color }} mt-2 mb-1">{{ $label }} ({{ $groups[$key]->count() }})</div>
            <ul class="list-group mb-2">
                @foreach($groups[$key] as $task)
                    @include('tasks.partials.task_row', ['task' => $task, 'readonly' => true])
                @endforeach
            </ul>
        @endif
    @endforeach
@endif
