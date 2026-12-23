<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Email;
use App\Domain\Identity\Ports\RegistrationMailer;
use App\Infrastructure\Identity\Mail\ReapplicationEmail;
use App\Infrastructure\Identity\Mail\RegistrationAttemptEmail;
use App\Infrastructure\Identity\Mail\VerificationEmail;
use Illuminate\Contracts\Mail\Mailer;

final readonly class QueuedRegistrationMailer implements RegistrationMailer
{
    public function __construct(private Mailer $mailer) {}

    public function sendVerification(Email $to, string $token): void
    {
        $this->mailer->to($to->value)->queue(new VerificationEmail($token));
    }

    public function sendRegistrationAttempt(Email $to): void
    {
        $this->mailer->to($to->value)->queue(new RegistrationAttemptEmail);
    }

    public function sendReapplication(Email $to, string $token): void
    {
        $this->mailer->to($to->value)->queue(new ReapplicationEmail($token));
    }
}
