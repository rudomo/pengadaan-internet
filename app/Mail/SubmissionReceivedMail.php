<?php

namespace App\Mail;

use App\Models\Submission;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SubmissionReceivedMail extends Mailable implements ShouldQueue
{
    public function __construct(public Submission $submission) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Dokumen market sounding Anda sudah diterima');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.submission-received');
    }
}
