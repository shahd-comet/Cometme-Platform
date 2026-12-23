<?php

namespace App\Http\Controllers;

use App\Exports\EmployeeActivities\EmployeeActivityReport;
use App\Http\Middleware\Check2FA;
use App\Models\EmployeeActivity;
use App\Support\ActivityArchive;
use App\Support\ActivityPresenter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class EmployeeActivityController extends Controller
{
    // Stored sources that are not an employee's own action; shown together as "System".
    public const SYSTEM_SOURCES = ['system', 'automatic', 'console'];

    // Action filter value that matches both archive and delete (used by the "Archived or deleted" card).
    public const REMOVALS = 'archive_delete';

    private const DISPLAY_TIMEZONE = 'Asia/Hebron';

    // Longest period one report can cover, in days.
    private const EXPORT_MAX_DAYS = 366;

    public function __construct()
    {
        $this->middleware('auth:user');
        $this->middleware(Check2FA::class);
        $this->middleware(function ($request, $next) {
            $user = Auth::guard('user')->user();
            abort_unless($user && in_array((int) $user->user_type_id, [1, 2], true), 403);
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        // Must match the timezone in which existing created_at values are stored.
        // Override employee_activities.storage_timezone if activity storage differs from app.timezone.
        $storageTimezone = config('employee_activities.storage_timezone', config('app.timezone', 'UTC'));
        $today = Carbon::now(self::DISPLAY_TIMEZONE);
        $todayDate = $today->toDateString();

        $filters = Validator::make([
            'tab' => $request->query('tab', 'changes'),
            'from' => $request->query('from') ?: $today->copy()->subDays(6)->toDateString(),
            'to' => $request->query('to') ?: $todayDate,
            'q' => $request->query('q'),
            'employee' => $request->query('employee'),
            'section' => $request->query('section'),
            'action' => $request->query('action'),
            'source' => $request->query('source'),
            'show_system' => $request->query('show_system', '0'),
            'archive' => $request->query('archive', '0'),
            'page' => $request->query('page', 1),
        ], [
            'tab' => ['required', Rule::in(['changes', 'logins'])],
            'from' => ['required', 'date_format:Y-m-d', 'before_or_equal:to'],
            'to' => ['required', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
            'employee' => ['nullable', 'regex:/^(system|[1-9][0-9]*)$/'],
            'section' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:50'],
            'show_system' => ['required', Rule::in(['0', '1'])],
            'archive' => ['required', Rule::in(['0', '1'])],
            'page' => ['required', 'integer', 'min:1'],
        ], [
            'from.before_or_equal' => 'The "From" date must be before the "To" date.',
            'q.max' => 'The search can be at most 100 characters.',
        ])->validate();

        [$start, $end] = $this->range($filters['from'], $filters['to'], $storageTimezone);
        $archiveExists = ActivityArchive::exists();
        $inArchive = $filters['archive'] === '1' && $archiveExists;
        $query = $this->newQuery($inArchive)
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end);
        $this->applyFilters($query, $filters);

        $activities = $query->orderByDesc('created_at')->orderByDesc('id')
            ->simplePaginate((int) config('employee_activities.per_page', 25))
            ->withQueryString();
        $items = (new ActivityPresenter(self::DISPLAY_TIMEZONE, $storageTimezone))->present($activities->items());

        // "Load more" asks for the next page only.
        if ($request->ajax()) {
            return response()->json([
                'html' => view('employee-activities._items', ['items' => $items])->render(),
                'next' => $activities->nextPageUrl(),
            ]);
        }

        return view('employee-activities.index', [
            'filters' => $filters,
            'items' => $items,
            'nextPageUrl' => $activities->nextPageUrl(),
            'cards' => Cache::remember(
                'employee-activities:cards:' . $todayDate,
                (int) config('employee_activities.cards_cache_seconds', 60),
                function () use ($todayDate, $storageTimezone) {
                    return $this->todayCards($todayDate, $storageTimezone);
                }
            ),
            'inArchive' => $inArchive,
            'archiveNotice' => !$inArchive && $archiveExists && $this->reachesArchive($filters['from'], $storageTimezone),
            'archiveMonths' => (int) config('employee_activities.archive_after_months', 6),
            'todayDate' => $todayDate,
            'employees' => $this->employees(),
            'sections' => config('employee_activities.sections'),
            'actions' => $filters['tab'] === 'logins'
                ? array_intersect_key($this->actionLabels(), array_flip(['login', 'logout']))
                : array_diff_key($this->actionLabels(), array_flip(['login', 'logout'])),
            'sources' => ['web' => 'Platform'] + ActivityPresenter::SOURCES,
            'exportPeriods' => $this->exportPeriods($today),
            'moreFiltersOpen' => ($filters['action'] ?? '') !== ''
                || ($filters['source'] ?? '') !== ''
                || $filters['show_system'] === '1',
        ]);
    }

    /**
     * The "Show details" table of one activity, loaded when it is opened.
     */
    public function details(Request $request, $activity)
    {
        $inArchive = $request->query('archive') === '1' && ActivityArchive::exists();
        $record = $this->newQuery($inArchive)->findOrFail($activity);
        $storageTimezone = config('employee_activities.storage_timezone', config('app.timezone', 'UTC'));
        $item = (new ActivityPresenter(self::DISPLAY_TIMEZONE, $storageTimezone))->present([$record])[0];

        return view('employee-activities._details', ['item' => $item]);
    }

    /**
     * Excel report of everything one employee did in a period: changes in every section and sign-ins,
     * from recent and archived activities. It has its own form on the page: the page's filters are not applied.
     * Errors go to the "export" error bag so the page shows them in the export window, not with the filters.
     */
    public function export(Request $request)
    {
        $storageTimezone = config('employee_activities.storage_timezone', config('app.timezone', 'UTC'));
        $today = Carbon::now(self::DISPLAY_TIMEZONE);

        $filters = Validator::make([
            'employee' => $request->query('employee'),
            'from' => $request->query('from') ?: $today->copy()->subDays(29)->toDateString(),
            'to' => $request->query('to') ?: $today->toDateString(),
        ], [
            'employee' => ['required', 'regex:/^[1-9][0-9]*$/'],
            'from' => ['required', 'date_format:Y-m-d', 'before_or_equal:to'],
            'to' => ['required', 'date_format:Y-m-d'],
        ], [
            'employee.required' => 'Choose an employee to export their report.',
            'employee.regex' => 'Choose an employee to export their report.',
            'from.before_or_equal' => 'The "From" date must be before the "To" date.',
        ])->validateWithBag('export');

        $days = Carbon::parse($filters['from'])->diffInDays(Carbon::parse($filters['to'])) + 1;
        if ($days > self::EXPORT_MAX_DAYS) {
            throw ValidationException::withMessages([
                'from' => 'A report can cover at most one year. Choose a shorter period.',
            ])->errorBag('export');
        }

        [$start, $end] = $this->range($filters['from'], $filters['to'], $storageTimezone);
        $userId = (int) $filters['employee'];

        // Recent activities, plus archived ones when the period reaches back that far.
        $activities = collect();
        $tables = ActivityArchive::exists() && $this->reachesArchive($filters['from'], $storageTimezone) ? [false, true] : [false];
        foreach ($tables as $inArchive) {
            $activities = $activities->concat($this->newQuery($inArchive)
                ->where('user_id', $userId)
                ->where('created_at', '>=', $start)
                ->where('created_at', '<', $end)
                ->get());
        }
        $activities = $activities->sort(function ($a, $b) {
            return [$a->getRawOriginal('created_at'), $a->id] <=> [$b->getRawOriginal('created_at'), $b->id];
        })->values();

        $name = ActivityPresenter::employeeNames([$userId])[$userId]
            ?? optional($activities->last())->employee_name
            ?? EmployeeActivity::query()->where('user_id', $userId)->latest('id')->value('employee_name')
            ?? 'Employee ' . $userId;

        $presenter = new ActivityPresenter(self::DISPLAY_TIMEZONE, $storageTimezone);
        [$logins, $changes] = $activities->partition(function ($activity) {
            return $activity->section === 'authentication';
        });

        $report = new EmployeeActivityReport(
            $name,
            $filters['from'],
            $filters['to'],
            $today->format('Y-m-d H:i'),
            $presenter->present($changes->values()),
            $presenter->present($logins->values())
        );
        $safeName = trim(preg_replace('#[\\\\/:*?"<>|]+#u', '', $name)) ?: 'Employee ' . $userId;

        return Excel::download($report, "Activities - {$safeName} - {$filters['from']} to {$filters['to']}.xlsx");
    }

    /**
     * Activities, or archived activities (older than the archive limit).
     */
    private function newQuery(bool $inArchive): Builder
    {
        $model = new EmployeeActivity();
        if ($inArchive) {
            $model->setTable(ActivityArchive::table());
        }

        return $model->newQuery();
    }

    /**
     * Does the chosen "From" date go back far enough that some activities may be archived?
     */
    private function reachesArchive(string $from, string $storageTimezone): bool
    {
        $months = (int) config('employee_activities.archive_after_months', 6);
        if ($months <= 0) {
            return false;
        }
        [$start] = $this->range($from, $from, $storageTimezone);

        return $start < ActivityArchive::cutoff($months)->format('Y-m-d H:i:s');
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        $this->applySearch($query, trim((string) ($filters['q'] ?? '')));

        // Sign-ins live on their own tab.
        if ($filters['tab'] === 'logins') {
            $query->where('section', 'authentication');
        } else {
            $query->where('section', '!=', 'authentication');
            if (($filters['section'] ?? '') !== '') {
                $query->where('section', $filters['section']);
            }
        }

        if (($filters['employee'] ?? '') === 'system') {
            $query->whereNull('user_id');
        } elseif (($filters['employee'] ?? '') !== '') {
            $query->where('user_id', $filters['employee']);
        }

        if (($filters['action'] ?? '') === self::REMOVALS) {
            $query->whereIn('action', ['archive', 'delete']);
        } elseif (($filters['action'] ?? '') !== '') {
            $query->where('action', $filters['action']);
        }

        $source = $filters['source'] ?? '';
        if ($source === 'system') {
            $query->whereIn('source', self::SYSTEM_SOURCES);
        } elseif ($source !== '') {
            $query->where('source', $source);
        } elseif ($filters['show_system'] !== '1' && ($filters['employee'] ?? '') !== 'system') {
            // System activities (automatic syncs, commands) are hidden unless asked for.
            $this->withoutSystem($query);
        }
    }

    /**
     * Search box: matches the employee (current or stored name), the record name, the description,
     * or the record's number.
     */
    private function applySearch(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }
        $like = '%' . addcslashes($search, '\\%_') . '%';

        $query->where(function ($q) use ($search, $like) {
            $q->where('subject_name', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('employee_name', 'like', $like)
                ->orWhereIn('user_id', DB::table('users')->select('id')->where('name', 'like', $like));
            if (ctype_digit($search)) {
                $q->orWhere('subject_id', $search);
            }
        });
    }

    /**
     * Ready-made periods for the export window, in Palestine days.
     */
    private function exportPeriods(Carbon $today): array
    {
        $lastMonth = $today->copy()->startOfMonth()->subMonth();

        return [
            'This month' => [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()],
            'Last month' => [$lastMonth->toDateString(), $lastMonth->copy()->endOfMonth()->toDateString()],
            'Last 30 days' => [$today->copy()->subDays(29)->toDateString(), $today->toDateString()],
            'Last 3 months' => [$today->copy()->subMonthsNoOverflow(3)->addDay()->toDateString(), $today->toDateString()],
            'This year' => [$today->copy()->startOfYear()->toDateString(), $today->toDateString()],
        ];
    }

    private function withoutSystem(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('source')->orWhereNotIn('source', self::SYSTEM_SOURCES);
        });
    }

    /**
     * The three "today" cards. System activities are not counted.
     */
    private function todayCards(string $todayDate, string $storageTimezone): array
    {
        [$start, $end] = $this->range($todayDate, $todayDate, $storageTimezone);
        $today = $this->withoutSystem(EmployeeActivity::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end));

        $activeRows = (clone $today)->whereNotNull('user_id')
            ->select('user_id', 'employee_name')->distinct()->get()
            ->unique('user_id');
        $names = ActivityPresenter::employeeNames($activeRows->pluck('user_id')->all());
        $activeNames = $activeRows->map(function ($row) use ($names) {
            return $names[$row->user_id] ?? ($row->employee_name ?: 'Unnamed employee');
        })->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();

        return [
            'active' => $activeNames->count(),
            'active_names' => $activeNames->take(4)->all(),
            'active_more' => max(0, $activeNames->count() - 4),
            'changes' => (clone $today)->where('section', '!=', 'authentication')->count(),
            'removals' => (clone $today)->whereIn('action', ['archive', 'delete'])->count(),
        ];
    }

    private function employees()
    {
        // Everyone with recorded activity, by their current name (latest stored name as fallback).
        $employees = EmployeeActivity::query()->whereNotNull('user_id')
            ->whereIn('id', function ($subquery) {
                $subquery->from('employee_activities')->selectRaw('MAX(id)')
                    ->whereNotNull('user_id')->groupBy('user_id');
            })->get(['user_id', 'employee_name']);
        $names = ActivityPresenter::employeeNames($employees->pluck('user_id')->all());

        return $employees->each(function ($employee) use ($names) {
            $employee->employee_name = $names[$employee->user_id] ?? $employee->employee_name;
        })->sortBy('employee_name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    private function actionLabels(): array
    {
        $labels = array_map(function ($action) {
            return $action['label'];
        }, ActivityPresenter::ACTIONS);
        $labels[self::REMOVALS] = 'Archived or deleted';

        return $labels;
    }

    /**
     * Convert Palestine calendar days to [start, end) in the stored timezone.
     * The day is added before converting, so DST days are handled correctly.
     */
    private function range(string $from, string $to, string $storageTimezone): array
    {
        return [
            Carbon::createFromFormat('!Y-m-d', $from, self::DISPLAY_TIMEZONE)
                ->setTimezone($storageTimezone)->format('Y-m-d H:i:s'),
            Carbon::createFromFormat('!Y-m-d', $to, self::DISPLAY_TIMEZONE)
                ->addDay()->setTimezone($storageTimezone)->format('Y-m-d H:i:s'),
        ];
    }
}
