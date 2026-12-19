<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Plain text, signed by a person: it should read like a note, not a campaign.
 * Replies go to the same inbox it comes from.
 */
class CancellationFollowUp extends Mailable
{
    public function __construct(public string $subjectLine, public string $body) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
            replyTo: [new Address((string) config('mail.from.address'), (string) config('mail.from.name'))],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.cancellation-follow-up', with: ['body' => $this->body]);
    }
}
