<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Email;
use App\Domain\Identity\Ports\DecisionMailer;
use App\Infrastructure\Identity\Mail\ApprovalEmail;
use App\Infrastructure\Identity\Mail\RejectionEmail;
use Illuminate\Contracts\Mail\Mailer;

final readonly class QueuedDecisionMailer implements DecisionMailer
{
    public function __construct(private Mailer $mailer) {}

    public function approved(Email $to): void
    {
        $this->mailer->to($to->value)->queue(new ApprovalEmail);
    }

    public function rejected(Email $to, string $reason): void
    {
        $this->mailer->to($to->value)->queue(new RejectionEmail($reason));
    }
}
