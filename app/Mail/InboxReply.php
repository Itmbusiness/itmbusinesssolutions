<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InboxReply extends Mailable
{
    public function __construct(public string $bodyText) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Re: Your ITM Business Solutions enquiry');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.inbox-reply');
    }
}
