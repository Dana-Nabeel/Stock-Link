<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Ports\DecisionMailer;
use App\Domain\Identity\Ports\RegistrationReviews;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/** AC 14.4, 14.7, 14.8, 14.11: an administrator approves a pending registration; the applicant gets one email. */
final readonly class ApproveRegistration
{
    public function __construct(
        private RegistrationReviews $reviews,
        private DecisionMailer $mailer,
        private Clock $clock,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, DecisionError> */
    public function __invoke(int $registrationId, int $administratorId): Result
    {
        return $this->unitOfWork->run(function () use ($registrationId, $administratorId): Result {
            $registration = $this->reviews->findInScope($registrationId);
            if ($registration === null) {
                return Result::fail(DecisionError::NotFound);
            }

            $decision = new Decision(ApprovalStatus::Approved, $administratorId, $this->clock->now(), null);
            if (! $this->reviews->decide($registration, $decision)) {
                return Result::fail(DecisionError::NotPending);
            }

            $this->mailer->approved($registration->email);

            return Result::ok();
        });
    }
}
