<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InboxReply extends Mailable
{
    public function __construct(
        public string $bodyText,
        public ?string $subjectLine = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = is_string($this->subjectLine) && trim($this->subjectLine) !== ''
            ? trim($this->subjectLine)
            : 'Re: Your ITM Business Solutions enquiry';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(text: 'emails.inbox-reply');
    }
}
