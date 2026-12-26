<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Ports\DecisionMailer;
use App\Domain\Identity\Ports\RegistrationReviews;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;
use App\Domain\Shared\Text;

/**
 * AC 14.5–14.8, 14.11: an administrator rejects a pending registration with a reason of 1–500 characters after
 * trimming (domain invariant 9); the applicant gets one email with the reason. A decided registration answers
 * NotPending before its reason is looked at (Story 14, order of checks).
 */
final readonly class RejectRegistration
{
    public function __construct(
        private RegistrationReviews $reviews,
        private DecisionMailer $mailer,
        private Clock $clock,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, DecisionError> */
    public function __invoke(int $registrationId, int $administratorId, ?string $reason): Result
    {
        return $this->unitOfWork->run(function () use ($registrationId, $administratorId, $reason): Result {
            $registration = $this->reviews->findInScope($registrationId);
            if ($registration === null) {
                return Result::fail(DecisionError::NotFound);
            }
            if ($registration->approvalStatus !== ApprovalStatus::Pending) {
                return Result::fail(DecisionError::NotPending);
            }

            $text = Text::clean($reason ?? '');
            $problem = match (true) {
                Text::isBlank($text) => 'blank',
                Text::length($text) > Decision::REASON_MAX => 'too_long',
                default => null,
            };
            if ($problem !== null) {
                return Result::fail(DecisionError::ValidationFailed, ['errors' => ['reason' => $problem]]);
            }

            $decision = new Decision(ApprovalStatus::Rejected, $administratorId, $this->clock->now(), $text);
            if (! $this->reviews->decide($registration, $decision)) {
                return Result::fail(DecisionError::NotPending);
            }

            $this->mailer->rejected($registration->email, $text);

            return Result::ok();
        });
    }
}
