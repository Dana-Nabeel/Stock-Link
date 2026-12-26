<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use App\Domain\Identity\Decision;
use App\Domain\Identity\Registration;

interface RegistrationReviews
{
    /** The supplier or store registration of this user, if its email is verified; null for anything else. */
    public function findInScope(int $userId): ?Registration;

    /**
     * Stores the decision only if the registration is still pending (`UPDATE ... WHERE approval_status = 'pending'`),
     * so of two decisions racing for one registration exactly one is stored. False when none was stored.
     */
    public function decide(Registration $registration, Decision $decision): bool;
}
