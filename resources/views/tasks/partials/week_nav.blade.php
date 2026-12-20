<div class="d-flex flex-wrap gap-2 align-items-center">
    <div class="btn-group" role="group" aria-label="Week navigation">
        <a class="btn btn-outline-secondary btn-sm" href="{{ url()->current() }}?week={{ $prevWeek }}">
            <i class="bx bx-chevron-left"></i> Previous
        </a>
        <span class="btn btn-outline-secondary btn-sm disabled">
            {{ $weekStart->format('d M') }} – {{ $weekEnd->format('d M Y') }}
        </span>
        <a class="btn btn-outline-secondary btn-sm" href="{{ url()->current() }}?week={{ $nextWeek }}">
            Next <i class="bx bx-chevron-right"></i>
        </a>
        @unless($isCurrentWeek)
            <a class="btn btn-outline-primary btn-sm" href="{{ url()->current() }}">This week</a>
        @endunless
    </div>
    <a class="btn btn-dark btn-sm" href="{{ request()->routeIs('team-tasks.*') ? route('team-tasks.all') : route('my-tasks.all') }}">
        <i class="bx bx-list-ul"></i> All tasks
    </a>
</div>
