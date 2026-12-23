<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent when the monthly employee activity report could not be written or uploaded.
 */
class MonthlyActivityReportFailed extends Mailable
{
    public string $month;
    public string $reason;
    /** @var string[] files already in Dropbox when it stopped */
    public array $uploaded;

    public function __construct(string $month, string $reason, array $uploaded = [])
    {
        $this->month = $month;
        $this->reason = $reason;
        $this->uploaded = $uploaded;
    }

    public function envelope()
    {
        return new Envelope(
            subject: "Employee activity report for {$this->month} failed",
        );
    }

    public function content()
    {
        return new Content(
            text: 'email.monthly-activity-report-failed',
        );
    }
}
