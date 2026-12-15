<?php

namespace App\Mail;

use App\Enums\ConsultationStatus;
use App\Models\ConsultationBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ConsultationUpdate extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public ConsultationBooking $booking, public ConsultationStatus $eventStatus, public bool $staff = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->staff
            ? "New ITM consultation {$this->booking->reference}"
            : "ITM consultation {$this->booking->reference} — {$this->eventStatus->label()}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.consultation-update');
    }
}
