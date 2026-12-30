<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Ports\AccountRepository;
use App\Domain\Identity\Ports\AccountStatuses;
use App\Domain\Shared\Ports\AuditLog;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/** AC 11.4: a suspended account may log in again. Orders cancelled by its deactivation stay cancelled. */
final readonly class ReactivateAccount
{
    public function __construct(
        private AccountRepository $accounts,
        private AccountStatuses $statuses,
        private AuditLog $audit,
        private Clock $clock,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, AccountError> */
    public function __invoke(int $userId, int $administratorId): Result
    {
        return $this->unitOfWork->run(function () use ($userId, $administratorId): Result {
            $account = $this->accounts->findById($userId);
            $refusal = match (true) {
                $account === null => AccountError::NotFound,
                $account->role !== Role::Admin && $account->approvalStatus !== ApprovalStatus::Approved => AccountError::NotApproved,
                $account->status === AccountStatus::Active => AccountError::AlreadyActive,
                default => null,
            };
            if ($refusal !== null) {
                return Result::fail($refusal);
            }

            if (! $this->statuses->change($userId, AccountStatus::Suspended, AccountStatus::Active, $this->clock->now())) {
                return Result::fail(AccountError::AlreadyActive);
            }
            $this->audit->record($administratorId, 'account.reactivated', 'user', $userId,
                ['status' => AccountStatus::Suspended->value], ['status' => AccountStatus::Active->value]);

            return Result::ok();
        });
    }
}
