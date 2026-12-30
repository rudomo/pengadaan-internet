<?php

namespace App\Mail;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Encrypted, so the raw token is never readable in the jobs table.
class MagicLinkMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    public function __construct(public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tautan masuk market sounding Kominfo Ponorogo');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.magic-link');
    }
}
