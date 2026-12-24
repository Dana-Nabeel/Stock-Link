<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Ports\AdminNotifier;
use App\Domain\Identity\Ports\EmailLinkRepository;
use App\Domain\Identity\Ports\UserRepository;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/** AC 13.3, 13.4, 13.10: a valid verification link verifies the email and puts the registration in the queue. */
final readonly class VerifyEmail
{
    public function __construct(
        private EmailLinkRepository $links,
        private UserRepository $users,
        private AdminNotifier $notifier,
        private Clock $clock,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, IdentityError> */
    public function __invoke(string $token): Result
    {
        return $this->unitOfWork->run(function () use ($token): Result {
            $now = $this->clock->now();
            $userId = $this->links->consume(hash('sha256', $token), EmailLinkPurpose::VerifyEmail, $now);
            if ($userId === null) {
                return Result::fail(IdentityError::LinkExpired);
            }

            $this->users->markEmailVerified($userId, $now);
            $this->notifier->registrationSubmitted($userId);

            return Result::ok();
        });
    }
}
