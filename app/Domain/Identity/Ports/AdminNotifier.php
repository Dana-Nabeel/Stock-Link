<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

interface AdminNotifier
{
    /** One `registration.submitted` notification to every administrator. */
    public function registrationSubmitted(int $applicantUserId): void;
}
