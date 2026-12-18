<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InboxReply extends Mailable
{
    /** @param list<array{disk: string, path: string, filename: string, mime_type: string}> $files */
    public function __construct(
        public string $bodyText,
        public ?string $subjectLine = null,
        public array $files = [],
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

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return array_map(
            fn (array $file): Attachment => Attachment::fromStorageDisk($file['disk'], $file['path'])
                ->as($file['filename'])->withMime($file['mime_type']),
            $this->files,
        );
    }
}
