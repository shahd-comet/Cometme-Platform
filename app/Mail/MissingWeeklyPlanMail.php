<?php

namespace App\Mail;

use Carbon\Carbon;
use Illuminate\Mail\Mailable;

class MissingWeeklyPlanMail extends Mailable
{
    public $employeeName;
    public $weekStart;
    public $weekEnd;
    public $url;

    public function __construct(string $employeeName, Carbon $weekStart, Carbon $weekEnd, string $url)
    {
        $this->employeeName = $employeeName;
        $this->weekStart = $weekStart;
        $this->weekEnd = $weekEnd;
        $this->url = $url;
    }

    public function build()
    {
        return $this->subject('Reminder: add your tasks for this week')
            ->view('emails.tasks.missing_plan');
    }
}
