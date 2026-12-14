<?php

namespace App\Mail;

use App\Models\ClientQuote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClientQuoteIssued extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public ClientQuote $quote) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ITM written quotation is ready');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.client-quote-issued');
    }
}
