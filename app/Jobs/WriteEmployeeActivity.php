<?php

namespace App\Jobs;

use App\Models\EmployeeActivity;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

/**
 * Writes one employee activity in the background (used when employee_activities.queue is on).
 */
class WriteEmployeeActivity implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public $tries = 3;

    /** Database connection of the record that changed (not the queue connection). */
    public ?string $databaseConnection;

    /** Column values, already encoded as stored (JSON text, formatted date). */
    public array $attributes;

    public function __construct(?string $databaseConnection, array $attributes)
    {
        $this->databaseConnection = $databaseConnection;
        $this->attributes = $attributes;
    }

    public function handle(): void
    {
        DB::connection($this->databaseConnection)
            ->table((new EmployeeActivity())->getTable())
            ->insert($this->attributes);
    }
}
