<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A short mail with one button: e-mail verification, password reset, test mail. */
class LinkMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $mailSubject,
        public string $intro,
        public ?string $actionText = null,
        public ?string $actionUrl = null,
        public ?string $outro = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.link', text: 'mail.link-text');
    }
}
