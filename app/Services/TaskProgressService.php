<?php

namespace App\Services;

use App\Mail\MissingPlansDigestMail;
use App\Mail\MissingWeeklyPlanMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class TaskProgressService
{
    /* ---------- weeks ---------- */

    public function weekStart($date = null): Carbon
    {
        try {
            $d = $date ? Carbon::parse($date) : Carbon::now();
        } catch (\Throwable $e) {
            $d = Carbon::now();
        }

        return $d->startOfWeek((int) config('tasks.week_starts_on'))->startOfDay();
    }

    public function weekEnd(Carbon $start): Carbon
    {
        return $start->copy()->addDays(6)->endOfDay();
    }

    public function isAdmin($user): bool
    {
        return $user && in_array((int) $user->user_type_id, array_map('intval', config('tasks.admin_types')), true);
    }

    /* ---------- queries ---------- */

    /**
     * A task belongs to a week when its start date is on/before the week end
     * and its due date (or start date if none) is on/after the week start.
     */
    public function userTasks(int $userId, Carbon $start): Collection
    {
        $end = $this->weekEnd($start);

        return DB::table('action_items')
            ->join('action_statuses', 'action_items.action_status_id', '=', 'action_statuses.id')
            ->join('action_priorities', 'action_items.action_priority_id', '=', 'action_priorities.id')
            ->leftJoin('users as creators', 'creators.id', '=', 'action_items.created_by')
            ->where('action_items.user_id', $userId)
            ->where('action_items.is_archived', 0)
            ->whereRaw('COALESCE(action_items.date, DATE(action_items.created_at)) <= ?', [$end->toDateString()])
            ->whereRaw('COALESCE(action_items.due_date, action_items.date, DATE(action_items.created_at)) >= ?', [$start->toDateString()])
            ->select(
                'action_items.*',
                'action_statuses.status as status_name',
                'action_priorities.name as priority_name',
                'creators.name as creator_name'
            )
            ->orderBy('action_items.due_date')
            ->orderByDesc('action_items.action_priority_id')
            ->get();
    }

    public function teamSummary(Carbon $start): Collection
    {
        $end    = $this->weekEnd($start);
        $done   = (int) config('tasks.completed_status_id');
        $prog   = (int) config('tasks.in_progress_status_id');
        $today  = Carbon::today()->toDateString();

        return DB::table('users')
            ->leftJoin('user_types', 'users.user_type_id', '=', 'user_types.id')
            ->leftJoin('action_items', function ($join) use ($start, $end) {
                $join->on('action_items.user_id', '=', 'users.id')
                    ->where('action_items.is_archived', 0)
                    ->whereRaw('COALESCE(action_items.date, DATE(action_items.created_at)) <= ?', [$end->toDateString()])
                    ->whereRaw('COALESCE(action_items.due_date, action_items.date, DATE(action_items.created_at)) >= ?', [$start->toDateString()]);
            })
            ->where('users.is_archived', 0)
            ->whereIn('users.user_type_id', config('tasks.tracked_types'))
            ->groupBy('users.id', 'users.name', 'users.email', 'user_types.name')
            ->orderBy('users.name')
            ->selectRaw(
                'users.id, users.name, users.email, user_types.name as role, ' .
                'COUNT(action_items.id) as total, ' .
                'SUM(CASE WHEN action_items.action_status_id = ? THEN 1 ELSE 0 END) as done, ' .
                'SUM(CASE WHEN action_items.action_status_id = ? THEN 1 ELSE 0 END) as in_progress, ' .
                'SUM(CASE WHEN action_items.action_status_id <> ? AND action_items.due_date < ? THEN 1 ELSE 0 END) as overdue, ' .
                'MAX(action_items.updated_at) as last_activity',
                [$done, $prog, $done, $today]
            )
            ->get()
            ->map(function ($r) {
                $r->total       = (int) $r->total;
                $r->done        = (int) $r->done;
                $r->in_progress = (int) $r->in_progress;
                $r->overdue     = (int) $r->overdue;
                $r->percent     = $r->total ? (int) round($r->done / $r->total * 100) : 0;
                $r->last_activity = $r->last_activity ? Carbon::parse($r->last_activity) : null;

                return $r;
            });
    }

    public function usersWithoutTasks(Carbon $start): Collection
    {
        return $this->teamSummary($start)->where('total', 0)->values();
    }


    /* ---------- all-time view (any date range) ---------- */

    /**
     * Base query over action_items with owner / status / priority / creator joined.
     * $f keys (all optional): user_id, status_id, priority_id, from, to
     * $sharedWithUserId: employee view - tasks they own OR that were shared with them
     * through the old action_item_others table.
     */
    public function filteredQuery(array $f = [], ?int $sharedWithUserId = null)
    {
        $q = DB::table('action_items')
            ->join('users', 'users.id', '=', 'action_items.user_id')
            ->join('action_statuses', 'action_statuses.id', '=', 'action_items.action_status_id')
            ->join('action_priorities', 'action_priorities.id', '=', 'action_items.action_priority_id')
            ->leftJoin('users as creators', 'creators.id', '=', 'action_items.created_by')
            ->where('action_items.is_archived', 0);

        if ($sharedWithUserId) {
            $q->where(function ($w) use ($sharedWithUserId) {
                $w->where('action_items.user_id', $sharedWithUserId)
                    ->orWhereExists(function ($s) use ($sharedWithUserId) {
                        $s->select(DB::raw(1))->from('action_item_others')
                            ->whereColumn('action_item_others.action_item_id', 'action_items.id')
                            ->where('action_item_others.user_id', $sharedWithUserId);
                    });
            });
        } elseif (!empty($f['user_id'])) {
            $q->where('action_items.user_id', (int) $f['user_id']);
        }

        if (!empty($f['status_id']))   $q->where('action_items.action_status_id', (int) $f['status_id']);
        if (!empty($f['priority_id'])) $q->where('action_items.action_priority_id', (int) $f['priority_id']);

        if (!empty($f['from'])) {
            $q->whereRaw('COALESCE(action_items.due_date, action_items.date, DATE(action_items.created_at)) >= ?', [$f['from']]);
        }
        if (!empty($f['to'])) {
            $q->whereRaw('COALESCE(action_items.date, DATE(action_items.created_at)) <= ?', [$f['to']]);
        }

        return $q;
    }

    public function allTasks(array $f = [], ?int $sharedWithUserId = null, int $limit = 5000): Collection
    {
        return $this->filteredQuery($f, $sharedWithUserId)
            ->select(
                'action_items.id',
                'action_items.task',
                'action_items.date',
                'action_items.due_date',
                'action_items.user_id',
                'users.name as owner',
                'action_items.action_status_id',
                'action_statuses.status as status_name',
                'action_items.action_priority_id',
                'action_priorities.name as priority_name',
                'action_items.created_by',
                'creators.name as creator_name',
                'action_items.completed_at',
                'action_items.category',
                'action_items.notes'
            )
            ->orderByRaw('COALESCE(action_items.date, DATE(action_items.created_at)) DESC')
            ->orderByDesc('action_items.id')
            ->limit($limit)
            ->get();
    }

    /** One row per employee for the filtered range (admin summary). */
    public function breakdown(array $f = []): Collection
    {
        $done  = (int) config('tasks.completed_status_id');
        $prog  = (int) config('tasks.in_progress_status_id');
        $stuck = (int) config('tasks.stuck_status_id');
        $today = Carbon::today()->toDateString();

        return $this->filteredQuery($f)
            ->groupBy('users.id', 'users.name')
            ->orderBy('users.name')
            ->selectRaw(
                'users.id, users.name, COUNT(*) as total, ' .
                'SUM(CASE WHEN action_items.action_status_id = ? THEN 1 ELSE 0 END) as done, ' .
                'SUM(CASE WHEN action_items.action_status_id = ? THEN 1 ELSE 0 END) as in_progress, ' .
                'SUM(CASE WHEN action_items.action_status_id = ? THEN 1 ELSE 0 END) as stuck, ' .
                'SUM(CASE WHEN action_items.action_status_id <> ? AND action_items.due_date < ? THEN 1 ELSE 0 END) as overdue',
                [$done, $prog, $stuck, $done, $today]
            )
            ->get()
            ->map(function ($r) {
                foreach (['total', 'done', 'in_progress', 'stuck', 'overdue'] as $k) $r->$k = (int) $r->$k;
                $r->new     = max(0, $r->total - $r->done - $r->in_progress - $r->stuck);
                $r->percent = $r->total ? (int) round($r->done / $r->total * 100) : 0;
                return $r;
            });
    }

    /* ---------- helpers for views ---------- */

    public function isOverdue($task): bool
    {
        return (int) $task->action_status_id !== (int) config('tasks.completed_status_id')
            && $task->due_date
            && Carbon::parse($task->due_date)->lt(Carbon::today());
    }

    public function groupTasks(Collection $tasks): array
    {
        $doneId = (int) config('tasks.completed_status_id');

        return [
            'overdue' => $tasks->filter(fn ($t) => $this->isOverdue($t))->values(),
            'open'    => $tasks->filter(fn ($t) => (int) $t->action_status_id !== $doneId && !$this->isOverdue($t))->values(),
            'done'    => $tasks->filter(fn ($t) => (int) $t->action_status_id === $doneId)->values(),
        ];
    }

    public function summarize(Collection $tasks): array
    {
        $total = $tasks->count();
        $done  = $tasks->where('action_status_id', config('tasks.completed_status_id'))->count();

        return [
            'total'       => $total,
            'done'        => $done,
            'in_progress' => $tasks->where('action_status_id', config('tasks.in_progress_status_id'))->count(),
            'overdue'     => $tasks->filter(fn ($t) => $this->isOverdue($t))->count(),
            'percent'     => $total ? (int) round($done / $total * 100) : 0,
        ];
    }

    /* ---------- emails ---------- */

    public function sendReminders(Collection $missing, Carbon $start): int
    {
        $end  = $this->weekEnd($start);
        $sent = 0;

        foreach ($missing as $u) {
            if (empty($u->email)) {
                continue;
            }
            try {
                Mail::to($u->email)->send(new MissingWeeklyPlanMail($u->name, $start, $end, route('my-tasks.index')));
                $sent++;
            } catch (\Throwable $e) {
                report($e); // one failed email must not stop the others
            }
        }

        return $sent;
    }

    public function sendAdminDigest(Collection $missing, Carbon $start): int
    {
        $end    = $this->weekEnd($start);
        $admins = User::where('is_archived', 0)
            ->whereIn('user_type_id', config('tasks.admin_types'))
            ->whereNotNull('email')
            ->get();

        foreach ($admins as $admin) {
            try {
                Mail::to($admin->email)->send(new MissingPlansDigestMail($missing, $start, $end, route('team-tasks.index')));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $admins->count();
    }
}
