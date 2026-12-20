<?php

namespace App\Mail;

use Carbon\Carbon;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;

class MissingPlansDigestMail extends Mailable
{
    public $missing;
    public $weekStart;
    public $weekEnd;
    public $url;

    public function __construct(Collection $missing, Carbon $weekStart, Carbon $weekEnd, string $url)
    {
        $this->missing = $missing;
        $this->weekStart = $weekStart;
        $this->weekEnd = $weekEnd;
        $this->url = $url;
    }

    public function build()
    {
        return $this->subject('Team tasks: ' . $this->missing->count() . ' employee(s) have no tasks this week')
            ->view('emails.tasks.digest');
    }
}
