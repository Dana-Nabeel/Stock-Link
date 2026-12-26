<?php

namespace App\Infrastructure\Identity\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** AC 14.4: fixed text and a link to log in; never a password (domain invariant 27). Sent after the commit. */
final class ApprovalEmail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: trans('identity.mail.approval.subject', [], 'ar').' | '.trans('identity.mail.approval.subject', [], 'en'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.identity.approval', with: ['link' => url('/login')]);
    }
}
