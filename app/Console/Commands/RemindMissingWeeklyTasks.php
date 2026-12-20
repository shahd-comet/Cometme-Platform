<?php

namespace App\Console\Commands;

use App\Services\TaskProgressService;
use Illuminate\Console\Command;

class RemindMissingWeeklyTasks extends Command
{
    protected $signature = 'tasks:remind-missing
                            {--week= : Any date inside the week to check (default: current week)}
                            {--digest : Also email the list of missing employees to admins}
                            {--dry-run : Only print who would be reminded}';

    protected $description = 'Email employees who have not added any tasks for the week';

    public function handle(TaskProgressService $svc)
    {
        $start   = $svc->weekStart($this->option('week'));
        $missing = $svc->usersWithoutTasks($start);

        if ($missing->isEmpty()) {
            $this->info('Everyone has tasks for the week of ' . $start->toDateString() . '.');
            return 0;
        }

        if ($this->option('dry-run')) {
            $this->table(['Name', 'Email'], $missing->map(fn ($u) => [$u->name, $u->email])->all());
            return 0;
        }

        $sent = $svc->sendReminders($missing, $start);
        $this->info("Reminders sent: {$sent} of {$missing->count()}");

        if ($this->option('digest')) {
            $svc->sendAdminDigest($missing, $start);
            $this->info('Admin digest sent.');
        }

        return 0;
    }
}
