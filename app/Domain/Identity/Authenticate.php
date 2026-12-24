<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Ports\AccountRepository;
use App\Domain\Identity\Ports\AuthLog;
use App\Domain\Identity\Ports\LoginAttemptRepository;
use App\Domain\Identity\Ports\PasswordVerifier;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;
use App\Domain\Shared\Text;

/**
 * Story 1 login. Checks run in this order: the lock, one password check (against a dummy hash when the email has no
 * account), then approval and status. The password comes before approval, so no answer shows whether an email exists
 * or is pending (domain invariant 3).
 */
final readonly class Authenticate
{
    public const int PASSWORD_MAX = 255;

    public function __construct(
        private AccountRepository $accounts,
        private LoginAttemptRepository $attempts,
        private PasswordVerifier $verifier,
        private AuthLog $log,
        private Clock $clock,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<LoginAccount, LoginError> */
    public function __invoke(LoginInput $input): Result
    {
        $email = Email::fromInput($input->email);
        $errors = self::validate($input, $email);

        $result = $errors !== [] || $email === null
            ? Result::fail(LoginError::ValidationFailed, ['errors' => $errors])
            : $this->check($email, $input->password);

        $this->log->record(
            $email->value ?? mb_strtolower(Text::clean($input->email), 'UTF-8'),
            $result->error->value ?? 'LoginSucceeded',
            $input->ip,
            $this->clock->now(),
        );

        return $result;
    }

    /** @return Result<LoginAccount, LoginError> */
    private function check(Email $email, string $password): Result
    {
        $outcome = Result::fail(LoginError::InvalidCredentials);

        // The attempts are saved whatever the answer, so the unit of work always commits.
        $this->unitOfWork->run(function () use ($email, $password, &$outcome): Result {
            $now = $this->clock->now();
            $attempts = $this->attempts->lockFor($email);
            if ($attempts->isLocked($now)) {
                $outcome = self::locked($attempts);

                return Result::ok();
            }

            $account = $this->accounts->findForLogin($email);
            if (! $this->verifier->verify($password, $account?->passwordHash) || $account === null) {
                $attempts = $attempts->afterFailure($now);
                $this->attempts->save($email, $attempts);
                $outcome = $attempts->isLocked($now) ? self::locked($attempts) : Result::fail(LoginError::InvalidCredentials);

                return Result::ok();
            }

            $this->attempts->save($email, $attempts->cleared());
            $refusal = $account->refusal();
            $outcome = $refusal === null ? Result::ok($account) : Result::fail($refusal);

            return Result::ok();
        });

        return $outcome;
    }

    /** @return Result<never, LoginError> */
    private static function locked(LoginAttempts $attempts): Result
    {
        return Result::fail(LoginError::AccountLocked, [
            'locked_until' => $attempts->lockedUntil?->format(DATE_ATOM),
        ]);
    }

    /** @return array<string, string> */
    private static function validate(LoginInput $input, ?Email $email): array
    {
        $errors = [];
        if (Text::isBlank($input->email)) {
            $errors['email'] = 'blank';
        } elseif ($email === null) {
            $errors['email'] = 'invalid';
        }

        if ($input->password === '') {
            $errors['password'] = 'blank';
        } elseif (Text::length($input->password) > self::PASSWORD_MAX) {
            $errors['password'] = 'too_long';
        }

        return $errors;
    }
}
