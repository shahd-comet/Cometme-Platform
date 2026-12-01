<?php

namespace App\Http\Controllers;

use App\Http\Middleware\Check2FA;
use App\Models\EmployeeActivity;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class EmployeeActivityController extends Controller
{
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
        $displayTimezone = 'Asia/Hebron';
        // Must match the timezone in which existing created_at values are stored.
        // Override employee_activities.storage_timezone if activity storage differs from app.timezone.
        $storageTimezone = config('employee_activities.storage_timezone', config('app.timezone', 'UTC'));
        $today = Carbon::now($displayTimezone);
        $actionLabels = [
            'login' => 'Login', 'logout' => 'Logout', 'create' => 'Created',
            'update' => 'Updated', 'archive' => 'Archived',
            'restore' => 'Unarchived', 'delete' => 'Permanently deleted',
        ];
        $sectionLabels = ['authentication' => 'Sign in / out', 'households' => 'Households'];
        $sourceLabels = ['web' => 'Platform', 'import' => 'Import', 'api' => 'API', 'console' => 'System / command'];
        $filters = Validator::make([
            'from' => $request->query('from') ?: $today->copy()->subDays(6)->toDateString(),
            'to' => $request->query('to') ?: $today->toDateString(),
            'employee' => $request->query('employee'),
            'section' => $request->query('section'),
            'action' => $request->query('action'),
            'source' => $request->query('source'),
            'per_page' => $request->query('per_page', 25),
            'page' => $request->query('page', 1),
            'employee_page' => $request->query('employee_page', 1),
        ], [
            'from' => ['required', 'date_format:Y-m-d', 'before_or_equal:to'],
            'to' => ['required', 'date_format:Y-m-d'],
            'employee' => ['nullable', 'regex:/^(system|[1-9][0-9]*)$/'],
            'section' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:50'],
            'per_page' => ['required', 'integer', Rule::in([10, 25, 50, 100])],
            'page' => ['required', 'integer', 'min:1'],
            'employee_page' => ['required', 'integer', 'min:1'],
        ])->validate();

        // Convert Palestine calendar-day boundaries to the stored timezone.
        // Add the day before converting, so DST days are handled correctly.
        $start = Carbon::createFromFormat('!Y-m-d', $filters['from'], $displayTimezone)
            ->setTimezone($storageTimezone)->format('Y-m-d H:i:s');
        $endExclusive = Carbon::createFromFormat('!Y-m-d', $filters['to'], $displayTimezone)
            ->addDay()->setTimezone($storageTimezone)->format('Y-m-d H:i:s');
        $query = EmployeeActivity::query()->where('created_at', '>=', $start)
            ->where('created_at', '<', $endExclusive);
        $selectedEmployee = ($filters['employee'] ?? '') !== '' && $filters['employee'] !== null;
        if (($filters['employee'] ?? '') === 'system') {
            $query->whereNull('user_id');
        } elseif ($selectedEmployee) {
            $query->where('user_id', $filters['employee']);
        }
        foreach (['section', 'action', 'source'] as $column) {
            if (($filters[$column] ?? '') !== '' && $filters[$column] !== null) {
                $query->where($column, $filters[$column]);
            }
        }
        $actionCounts = (clone $query)->select('action')->selectRaw('COUNT(*) AS total')
            ->groupBy('action')->pluck('total', 'action');
        $totalActivities = (int) $actionCounts->sum();
        $activeEmployees = (clone $query)->whereNotNull('user_id')->distinct()->count('user_id');
        $employees = EmployeeActivity::query()->whereNotNull('user_id')
            ->whereIn('id', function ($subquery) {
                $subquery->from('employee_activities')->selectRaw('MAX(id)')
                    ->whereNotNull('user_id')->groupBy('user_id');
            })->orderBy('employee_name')->get(['user_id', 'employee_name']);
        $employeeNames = $employees->pluck('employee_name', 'user_id');
        $sections = EmployeeActivity::query()->whereNotNull('section')->distinct()->orderBy('section')->pluck('section');
        $actions = EmployeeActivity::query()->whereNotNull('action')->distinct()->orderBy('action')->pluck('action');
        $sources = EmployeeActivity::query()->whereNotNull('source')->distinct()->orderBy('source')->pluck('source');
        $employeeSummaryQuery = (clone $query)->select('user_id')
            ->selectRaw('COUNT(*) AS total, MAX(created_at) AS latest_activity_at');
        foreach (array_keys($actionLabels) as $action) {
            $employeeSummaryQuery->selectRaw(
                "SUM(CASE WHEN action = ? THEN 1 ELSE 0 END) AS {$action}_count", [$action]
            );
        }
        $employeeSummary = $employeeSummaryQuery->groupBy('user_id')
            ->orderByDesc('latest_activity_at')->orderBy('user_id')
            ->paginate(10, ['*'], 'employee_page')->withQueryString();
        // Never paginate a mixed history and then group its current page by employee.
        $activities = $selectedEmployee
            ? (clone $query)->orderByDesc('created_at')->orderByDesc('id')
                ->paginate((int) $filters['per_page'])->withQueryString()
            : null;
        $selectedEmployeeName = !$selectedEmployee ? null : (
            $filters['employee'] === 'system' ? 'System / unattributed'
                : ($employeeNames[$filters['employee']] ?? 'Unnamed employee')
        );
        return view('employee-activities.index', compact(
            'filters', 'actionLabels', 'sectionLabels', 'sourceLabels',
            'actionCounts', 'totalActivities', 'activeEmployees', 'employees',
            'employeeNames', 'sections', 'actions', 'sources', 'employeeSummary', 'activities',
            'displayTimezone', 'storageTimezone', 'selectedEmployee', 'selectedEmployeeName'
        ));
    }
}
