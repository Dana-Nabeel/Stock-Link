<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Ports\AdminNotifier;
use App\Domain\Identity\Ports\EmailLinkRepository;
use App\Domain\Identity\Ports\PasswordHasher;
use App\Domain\Identity\Ports\UserRepository;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;
use App\Domain\Shared\Text;

/** AC 13.8–13.10: a valid re-application link replaces a rejected application and sends it back to pending. */
final readonly class Reapply
{
    public function __construct(
        private EmailLinkRepository $links,
        private UserRepository $users,
        private AdminNotifier $notifier,
        private PasswordHasher $hasher,
        private Clock $clock,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, IdentityError> */
    public function __invoke(ReapplicationInput $input): Result
    {
        $errors = ApplicationRules::check(
            $input->name,
            $input->password,
            $input->passwordConfirmation,
            $input->businessName,
            $input->licenseNumber,
            $input->phone,
            licenseRequired: false,
        );
        if ($errors !== []) {
            return Result::fail(IdentityError::ValidationFailed, ['errors' => $errors]);
        }

        $passwordHash = $this->hasher->hash($input->password);

        return $this->unitOfWork->run(function () use ($input, $passwordHash): Result {
            $now = $this->clock->now();
            $userId = $this->links->consume(hash('sha256', $input->token), EmailLinkPurpose::Reapply, $now);
            if ($userId === null) {
                return Result::fail(IdentityError::LinkExpired);
            }

            // A supplier must still give a licence (AC 13.8); the role is known only once the link is resolved.
            $license = ApplicationRules::license($input->licenseNumber);
            if ($license === null && $this->users->roleOf($userId) === Role::Supplier) {
                return Result::fail(IdentityError::ValidationFailed, ['errors' => ['license_number' => 'required']]);
            }

            $replaced = $this->users->replaceRejectedApplication($userId, new ApplicationUpdate(
                name: Text::clean($input->name),
                passwordHash: $passwordHash,
                businessName: Text::clean($input->businessName),
                licenseNumber: $license,
                phone: Text::clean($input->phone),
                ip: $input->ip,
                at: $now,
            ));
            if (! $replaced) {
                return Result::fail(IdentityError::LinkExpired);
            }

            $this->notifier->registrationSubmitted($userId);

            return Result::ok();
        });
    }
}
