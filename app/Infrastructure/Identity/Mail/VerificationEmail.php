<?php

namespace App\Infrastructure\Identity\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Queued after the transaction commits; the queued payload is encrypted (spec 4.1). */
final class VerificationEmail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $token)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: trans('identity.mail.verification.subject', [], 'ar').' | '.trans('identity.mail.verification.subject', [], 'en'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.identity.verification', with: [
            'link' => url('/verify-email/'.$this->token),
        ]);
    }
}
