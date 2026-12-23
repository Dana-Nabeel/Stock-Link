<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use App\Domain\Identity\Applicant;
use App\Domain\Identity\ApplicationUpdate;
use App\Domain\Identity\Email;
use App\Domain\Identity\NewApplicant;
use App\Domain\Identity\Role;
use DateTimeImmutable;

interface UserRepository
{
    public function findByEmail(Email $email): ?Applicant;

    /** Creates the user and its profile; returns the user id. */
    public function create(NewApplicant $applicant): int;

    public function markEmailVerified(int $userId, DateTimeImmutable $at): void;

    public function roleOf(int $userId): ?Role;

    /** Replaces a rejected application and sets it back to pending; false when it is no longer rejected. */
    public function replaceRejectedApplication(int $userId, ApplicationUpdate $update): bool;
}
