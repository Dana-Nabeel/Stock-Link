<?php

namespace App\Infrastructure\Identity\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * AC 14.6: the administrator's reason as escaped plain text (an HTML view, not Markdown, so no link or markup can be
 * built from it), and how to re-apply. Sent after the commit; the queued payload is encrypted.
 */
final class RejectionEmail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $reason)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: trans('identity.mail.rejection.subject', [], 'ar').' | '.trans('identity.mail.rejection.subject', [], 'en'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.identity.rejection', with: ['reason' => $this->reason, 'link' => url('/register')]);
    }
}
