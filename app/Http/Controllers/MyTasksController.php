<?php

namespace App\Http\Controllers;

use App\Models\ActionItem;
use App\Models\ActionPriority;
use App\Models\ActionStatus;
use App\Services\TaskProgressService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MyTasksController extends Controller
{
    public function index(Request $request, TaskProgressService $svc)
    {
        $user  = Auth::guard('user')->user();
        $start = $svc->weekStart($request->query('week'));
        $tasks = $svc->userTasks($user->id, $start);

        return view('tasks.my', [
            'weekStart'      => $start,
            'weekEnd'        => $svc->weekEnd($start),
            'prevWeek'       => $start->copy()->subWeek()->toDateString(),
            'nextWeek'       => $start->copy()->addWeek()->toDateString(),
            'isCurrentWeek'  => $start->equalTo($svc->weekStart()),
            'groups'         => $svc->groupTasks($tasks),
            'stats'          => $svc->summarize($tasks),
            'actionStatuses' => ActionStatus::all(),
            'actionPriorities' => ActionPriority::all(),
        ]);
    }


    /** Every task of this employee (and ones shared with them), any date. */
    public function all(Request $request, TaskProgressService $svc)
    {
        $user = Auth::guard('user')->user();

        $filters = $request->validate([
            'status_id'   => 'nullable|integer',
            'priority_id' => 'nullable|integer',
            'from'        => 'nullable|date',
            'to'          => 'nullable|date|after_or_equal:from',
        ]);

        return view('tasks.all', [
            'isAdmin'          => false,
            'meId'             => $user->id,
            'tasks'            => $svc->allTasks($filters, $user->id),
            'breakdown'        => collect(),
            'users'            => collect(),
            'filters'          => $filters,
            'actionStatuses'   => ActionStatus::all(),
            'actionPriorities' => ActionPriority::all(),
            'formUrl'          => route('my-tasks.all'),
            'weeklyUrl'        => route('my-tasks.index'),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::guard('user')->user();

        $request->merge(['date' => $request->date ?: Carbon::today()->toDateString()]);

        $data = $request->validate([
            'task'               => 'required|string|max:255',
            'action_priority_id' => 'required|exists:action_priorities,id',
            'date'               => 'required|date',
            'due_date'           => 'nullable|date|after_or_equal:date',
            'notes'              => 'nullable|string|max:2000',
        ]);

        $item = new ActionItem();
        $item->user_id            = $user->id;
        $item->created_by         = $user->id;
        $item->task               = $data['task'];
        $item->date               = $data['date'];
        $item->due_date           = $data['due_date'] ?? $data['date'];
        $item->action_priority_id = $data['action_priority_id'];
        $item->action_status_id   = config('tasks.default_status_id');
        $item->notes              = $data['notes'] ?? null;
        $item->save();

        return redirect()
            ->route('my-tasks.index', ['week' => $request->input('week')])
            ->with('message', 'Task added.');
    }

    public function updateStatus(Request $request, ActionItem $task, TaskProgressService $svc)
    {
        $user = Auth::guard('user')->user();
        abort_unless((int) $task->user_id === (int) $user->id, 403);

        $request->validate(['status_id' => 'required|exists:action_statuses,id']);

        $task->action_status_id = $request->status_id;
        $task->completed_at = (int) $request->status_id === (int) config('tasks.completed_status_id') ? now() : null;
        $task->save();

        $start = $svc->weekStart($request->input('week'));

        return response()->json([
            'ok'     => true,
            'status' => (int) $task->action_status_id,
            'stats'  => $svc->summarize($svc->userTasks($user->id, $start)),
        ]);
    }

    public function destroy(ActionItem $task, TaskProgressService $svc)
    {
        $user = Auth::guard('user')->user();

        // Employees may delete only tasks they created for themselves; admins may delete any.
        $ownCreation = (int) $task->user_id === (int) $user->id
            && ($task->created_by === null || (int) $task->created_by === (int) $user->id);

        abort_unless($ownCreation || $svc->isAdmin($user), 403);

        $task->is_archived = 1; // same soft-delete convention as the rest of the app
        $task->save();

        return response()->json(['ok' => true]);
    }
}
