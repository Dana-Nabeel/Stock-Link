<?php

namespace App\Infrastructure\Identity\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Queued after the transaction commits; the queued payload is encrypted (spec 4.1). */
final class RegistrationAttemptEmail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: trans('identity.mail.attempt.subject', [], 'ar').' | '.trans('identity.mail.attempt.subject', [], 'en'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.identity.attempt', with: [
            'link' => url('/login'),
        ]);
    }
}
