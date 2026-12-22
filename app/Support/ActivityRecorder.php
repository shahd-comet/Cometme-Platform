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
    /** Controller methods that only show a page; a write made while they run is never an employee edit. */
    private const PAGE_METHODS = ['index', 'show', 'create', 'edit'];

    public static function save(EmployeeActivity $activity): EmployeeActivity
    {
        // The mobile app / API (no employee): the whole request is written as one summary line.
        if (!ActivityBatch::active() && $activity->source === 'api' && !$activity->user_id
            && !app()->runningInConsole()) {
            ActivityBatch::beginApiRequest();
        }

        // An import or a "get data" button is a deliberate bulk action, even when called with GET.
        if (ActivityBatch::active()) {
            ActivityBatch::collect($activity);

            return $activity;
        }

        if (self::openingPage()) {
            return $activity;
        }

        return self::write($activity);
    }

    /**
     * True while a page is only being opened or listed: the platform recalculates values
     * (energy system families, costs, counts…) by itself there, and that is not employee work.
     * Real edits come from a form or button: a POST/PUT/DELETE request, or an AJAX call
     * (the old delete-… and edit_… GET routes are all called with AJAX).
     */
    private static function openingPage(): bool
    {
        if (app()->runningInConsole()) {
            return false;
        }

        $request = request();
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD')) {
            return false;
        }

        // A normal page visit (link, address bar, refresh).
        if (!$request->ajax()) {
            return true;
        }

        // AJAX that loads a list or a page part, e.g. a DataTables index.
        $route = $request->route();
        $method = $route ? $route->getActionMethod() : null;

        return in_array($method, self::PAGE_METHODS, true);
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
