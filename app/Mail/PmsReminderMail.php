<?php

namespace App\Mail;

use App\Models\MaintenanceHistory;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Emailed to the owner when a motorcycle's next PMS is near (7 days or 300 km before). */
class PmsReminderMail extends Mailable
{
    public function __construct(public MaintenanceHistory $history, public string $summary) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "PMS reminder: {$this->history->service->service_name} for {$this->history->motorcycle->plate_number}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.pms-reminder');
    }
}
