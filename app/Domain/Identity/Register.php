<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Ports\EmailLinkRepository;
use App\Domain\Identity\Ports\EmailSendLimiter;
use App\Domain\Identity\Ports\PasswordHasher;
use App\Domain\Identity\Ports\RegistrationMailer;
use App\Domain\Identity\Ports\TokenGenerator;
use App\Domain\Identity\Ports\UserRepository;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;
use App\Domain\Shared\Text;

/**
 * Story 13 registration. Every valid request gets the same answer whether the email is new, unverified, verified,
 * rejected or over its email limit, and does the same work (one password hash) on every path (domain invariant 3).
 */
final readonly class Register
{
    public const int LINK_HOURS = 24;

    public function __construct(
        private UserRepository $users,
        private EmailLinkRepository $links,
        private RegistrationMailer $mailer,
        private EmailSendLimiter $limiter,
        private PasswordHasher $hasher,
        private TokenGenerator $tokens,
        private Clock $clock,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, IdentityError> */
    public function __invoke(RegistrationInput $input): Result
    {
        $role = Role::forApplicant($input->role);
        $email = Email::fromInput($input->email);

        $errors = [];
        if ($role === null) {
            $errors['role'] = 'invalid';
        }
        $errors += ApplicationRules::check(
            $input->name,
            $input->password,
            $input->passwordConfirmation,
            $input->businessName,
            $input->licenseNumber,
            $input->phone,
            licenseRequired: $role === Role::Supplier,
        );
        if ($email === null) {
            $errors['email'] = 'invalid';
        }

        if ($errors !== [] || $role === null || $email === null) {
            return Result::fail(IdentityError::ValidationFailed, ['errors' => self::ordered($errors)]);
        }

        $passwordHash = $this->hasher->hash($input->password);

        return $this->unitOfWork->run(function () use ($input, $role, $email, $passwordHash): Result {
            $now = $this->clock->now();
            $existing = $this->users->findByEmail($email);

            if ($existing === null) {
                $userId = $this->users->create(new NewApplicant(
                    role: $role,
                    name: Text::clean($input->name),
                    email: $email,
                    passwordHash: $passwordHash,
                    businessName: Text::clean($input->businessName),
                    licenseNumber: ApplicationRules::license($input->licenseNumber),
                    phone: Text::clean($input->phone),
                    ip: $input->ip,
                    at: $now,
                ));
                $this->sendLink($userId, $email, EmailLinkPurpose::VerifyEmail);
            } elseif (! $existing->emailVerified) {
                $this->sendLink($existing->id, $email, EmailLinkPurpose::VerifyEmail);
            } elseif ($existing->approvalStatus === ApprovalStatus::Rejected) {
                $this->sendLink($existing->id, $email, EmailLinkPurpose::Reapply);
            } elseif ($this->limiter->tryConsume($email)) {
                $this->mailer->sendRegistrationAttempt($email);
            }

            return Result::ok();
        });
    }

    private function sendLink(int $userId, Email $email, EmailLinkPurpose $purpose): void
    {
        if (! $this->limiter->tryConsume($email)) {
            return;
        }

        $token = $this->tokens->generate();
        $sentAt = $this->clock->now();
        $this->links->issue($userId, $purpose, hash('sha256', $token), $sentAt, $sentAt->modify('+'.self::LINK_HOURS.' hours'));

        match ($purpose) {
            EmailLinkPurpose::VerifyEmail => $this->mailer->sendVerification($email, $token),
            EmailLinkPurpose::Reapply => $this->mailer->sendReapplication($email, $token),
        };
    }

    /**
     * Errors in form order, so responses are stable.
     *
     * @param  array<string, string>  $errors
     * @return array<string, string>
     */
    private static function ordered(array $errors): array
    {
        $order = ['role', 'name', 'email', 'password', 'business_name', 'license_number', 'phone'];

        return array_filter(array_merge(array_fill_keys($order, null), $errors), fn ($reason) => $reason !== null);
    }
}
