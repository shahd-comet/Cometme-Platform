<?php

namespace App\Http\Controllers;

use App\Mail\ActionItemMail;
use App\Models\ActionItem;
use App\Models\ActionPriority;
use App\Models\ActionStatus;
use App\Models\User;
use App\Services\TaskProgressService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class TeamTasksController extends Controller
{
    public function index(Request $request, TaskProgressService $svc)
    {
        $start   = $svc->weekStart($request->query('week'));
        $summary = $svc->teamSummary($start);

        $totalTasks = $summary->sum('total');
        $totals = [
            'employees' => $summary->count(),
            'tasks'     => $totalTasks,
            'done'      => $summary->sum('done'),
            'overdue'   => $summary->sum('overdue'),
            'missing'   => $summary->where('total', 0)->count(),
            'percent'   => $totalTasks ? (int) round($summary->sum('done') / $totalTasks * 100) : 0,
        ];

        return view('tasks.admin', [
            'weekStart'        => $start,
            'weekEnd'          => $svc->weekEnd($start),
            'prevWeek'         => $start->copy()->subWeek()->toDateString(),
            'nextWeek'         => $start->copy()->addWeek()->toDateString(),
            'isCurrentWeek'    => $start->equalTo($svc->weekStart()),
            'summary'          => $summary,
            'totals'           => $totals,
            'actionStatuses'   => ActionStatus::all(),
            'actionPriorities' => ActionPriority::all(),
        ]);
    }


    /** Every task of every employee, any date, with a per-employee breakdown. */
    public function all(Request $request, TaskProgressService $svc)
    {
        $filters = $request->validate([
            'user_id'     => 'nullable|integer',
            'status_id'   => 'nullable|integer',
            'priority_id' => 'nullable|integer',
            'from'        => 'nullable|date',
            'to'          => 'nullable|date|after_or_equal:from',
        ]);

        return view('tasks.all', [
            'isAdmin'          => true,
            'meId'             => Auth::guard('user')->id(),
            'tasks'            => $svc->allTasks($filters),
            'breakdown'        => $svc->breakdown($filters),
            'users'            => User::where('is_archived', 0)->orderBy('name')->get(['id', 'name']),
            'filters'          => $filters,
            'actionStatuses'   => ActionStatus::all(),
            'actionPriorities' => ActionPriority::all(),
            'formUrl'          => route('team-tasks.all'),
            'weeklyUrl'        => route('team-tasks.index'),
        ]);
    }

    /** HTML fragment with one employee's tasks (loaded when a row is expanded). */
    public function show(Request $request, TaskProgressService $svc, $userId)
    {
        $start = $svc->weekStart($request->query('week'));
        $tasks = $svc->userTasks((int) $userId, $start);

        return view('tasks.partials.employee_tasks', [
            'groups'         => $svc->groupTasks($tasks),
            'readonly'       => true,
            'actionStatuses' => ActionStatus::all(),
        ]);
    }

    /** Assign one task to one or many employees (one separate task per employee). */
    public function store(Request $request)
    {
        $request->merge(['date' => $request->date ?: Carbon::today()->toDateString()]);

        $data = $request->validate([
            'user_ids'           => 'required|array|min:1',
            'user_ids.*'         => 'exists:users,id',
            'task'               => 'required|string|max:255',
            'action_priority_id' => 'required|exists:action_priorities,id',
            'action_status_id'   => 'required|exists:action_statuses,id',
            'date'               => 'required|date',
            'due_date'           => 'nullable|date|after_or_equal:date',
            'notes'              => 'nullable|string|max:2000',
        ]);

        $admin = Auth::guard('user')->user();
        $count = 0;

        foreach (User::whereIn('id', $data['user_ids'])->get() as $employee) {
            $item = new ActionItem();
            $item->user_id            = $employee->id;
            $item->created_by         = $admin->id;
            $item->task               = $data['task'];
            $item->date               = $data['date'];
            $item->due_date           = $data['due_date'] ?? $data['date'];
            $item->action_priority_id = $data['action_priority_id'];
            $item->action_status_id   = $data['action_status_id'];
            $item->notes              = $data['notes'] ?? null;
            $item->save();
            $count++;

            try {
                Mail::to($employee->email)->send(new ActionItemMail([
                    'title'      => 'New Action Item',
                    'name'       => $employee->name,
                    'body'       => $admin->name . ' has assigned you a new action item called: ' . $data['task'] . ', please review it on your account.',
                    'start_date' => $item->date,
                    'end_date'   => $item->due_date,
                ]));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()
            ->route('team-tasks.index', ['week' => $request->input('week')])
            ->with('message', "Task assigned to {$count} employee(s).");
    }

    /** "Send reminders now" button: emails everyone with an empty plan for the week. */
    public function remind(Request $request, TaskProgressService $svc)
    {
        $start   = $svc->weekStart($request->input('week'));
        $missing = $svc->usersWithoutTasks($start);
        $sent    = $svc->sendReminders($missing, $start);

        return redirect()
            ->route('team-tasks.index', ['week' => $start->toDateString()])
            ->with('message', "Reminder sent to {$sent} employee(s).");
    }
}
