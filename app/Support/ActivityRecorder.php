<?php

namespace App\Support;

use App\Jobs\WriteEmployeeActivity;
use App\Models\EmployeeActivity;

/**
 * The single place where an employee activity is written. Every logger calls save():
 * - during an import the activity is collected and written later as one summary line;
 * - with employee_activities.queue on, it is written by a queued job after the save commits;
 * - otherwise it is written straight away (the default).
 */
class ActivityRecorder
{
    public static function save(EmployeeActivity $activity): EmployeeActivity
    {
        if (ActivityBatch::active()) {
            ActivityBatch::collect($activity);

            return $activity;
        }

        return self::write($activity);
    }

    /**
     * Write now (or queue), skipping any open import batch.
     */
    public static function write(EmployeeActivity $activity): EmployeeActivity
    {
        if (!$activity->created_at) {
            // Keep the time of the action, not the time the queue gets to it.
            $activity->created_at = now();
        }

        if (config('employee_activities.queue')) {
            WriteEmployeeActivity::dispatch($activity->getConnectionName(), $activity->getAttributes())
                ->afterCommit();

            return $activity;
        }

        $activity->save();

        return $activity;
    }
}
