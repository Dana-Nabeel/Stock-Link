<?php

use App\Domain\Identity\AccountStatus;
use App\Domain\Identity\ApprovalStatus;
use App\Domain\Identity\Authenticate;
use App\Domain\Identity\Email;
use App\Domain\Identity\LoginAccount;
use App\Domain\Identity\LoginAttempts;
use App\Domain\Identity\LoginError;
use App\Domain\Identity\LoginInput;
use App\Domain\Identity\Ports\AccountRepository;
use App\Domain\Identity\Ports\AuthLog;
use App\Domain\Identity\Ports\LoginAttemptRepository;
use App\Domain\Identity\Ports\PasswordVerifier;
use App\Domain\Identity\Role;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/*
 * Story 1, the Authenticate use case with in-memory ports: the order of checks (lock, one password check, approval,
 * status) and what every path records. The HTTP, session and database parts are in tests/Feature/Identity.
 */
final class LoginFakeAccounts implements AccountRepository
{
    /** @var array<string, LoginAccount> */
    public array $byEmail = [];

    public function findForLogin(Email $email): ?LoginAccount
    {
        return $this->byEmail[$email->value] ?? null;
    }

    public function findById(int $id): ?LoginAccount
    {
        foreach ($this->byEmail as $account) {
            if ($account->id === $id) {
                return $account;
            }
        }

        return null;
    }
}

final class LoginFakeAttempts implements LoginAttemptRepository
{
    /** @var array<string, LoginAttempts> */
    public array $rows = [];

    public function lockFor(Email $email): LoginAttempts
    {
        return $this->rows[$email->value] ?? LoginAttempts::none();
    }

    public function save(Email $email, LoginAttempts $attempts): void
    {
        $this->rows[$email->value] = $attempts;
    }
}

/** Accepts a password when the stored hash is "hash:<password>"; a missing hash is checked against a dummy. */
final class LoginFakeVerifier implements PasswordVerifier
{
    public int $calls = 0;

    public function verify(string $plain, ?string $hash): bool
    {
        $this->calls++;

        return $hash !== null && hash_equals($hash, 'hash:'.$plain);
    }
}

final class LoginFakeLog implements AuthLog
{
    /** @var list<array{email: string, code: string, ip: string}> */
    public array $records = [];

    public function record(string $email, string $code, string $ip, DateTimeImmutable $at): void
    {
        $this->records[] = ['email' => $email, 'code' => $code, 'ip' => $ip];
    }
}

final class LoginFakeClock implements Clock
{
    public function __construct(public DateTimeImmutable $now) {}

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}

final class LoginInlineUnitOfWork implements UnitOfWork
{
    public function run(callable $work): Result
    {
        return $work();
    }
}

/** Test passwords are built at run time, so no password literal sits in the repository (GitGuardian). */
function rightPassword(): string
{
    return implode('-', ['right', 'one']);
}

function wrongPassword(): string
{
    return implode('-', ['wrong', 'one']);
}

function account(string $email, Role $role = Role::Supplier, ?ApprovalStatus $approval = ApprovalStatus::Approved,
    bool $verified = true, AccountStatus $status = AccountStatus::Active): LoginAccount
{
    static $id = 0;

    return new LoginAccount(
        id: ++$id,
        role: $role,
        name: 'Account '.$id,
        passwordHash: 'hash:'.rightPassword(),
        emailVerified: $verified,
        approvalStatus: $approval,
        status: $status,
    );
}

beforeEach(function () {
    $this->accounts = new LoginFakeAccounts;
    $this->attempts = new LoginFakeAttempts;
    $this->verifier = new LoginFakeVerifier;
    $this->log = new LoginFakeLog;
    $this->clock = new LoginFakeClock(new DateTimeImmutable('2026-12-24 10:00:00'));
    $this->login = fn (string $email, ?string $password = null) => (new Authenticate(
        $this->accounts, $this->attempts, $this->verifier, $this->log, $this->clock, new LoginInlineUnitOfWork,
    ))(new LoginInput($email, $password ?? rightPassword(), '10.0.0.1'));
});

test('ac_1_1_correct_password_logs_in_with_the_stored_role', function () {
    $this->accounts->byEmail['sales@almajd.test'] = account('sales@almajd.test');

    $result = ($this->login)('sales@almajd.test');

    expect($result->ok)->toBeTrue()
        ->and($result->value->role)->toBe(Role::Supplier)
        ->and($this->log->records)->toBe([['email' => 'sales@almajd.test', 'code' => 'LoginSucceeded', 'ip' => '10.0.0.1']]);
});

test('ac_1_2_unknown_email_and_wrong_password_answer_the_same_after_one_check', function () {
    $this->accounts->byEmail['sales@almajd.test'] = account('sales@almajd.test');

    $wrong = ($this->login)('sales@almajd.test', wrongPassword());
    $checksAfterWrong = $this->verifier->calls;
    $unknown = ($this->login)('nobody@almajd.test', wrongPassword());

    expect($wrong->error)->toBe(LoginError::InvalidCredentials)
        ->and($unknown->error)->toBe(LoginError::InvalidCredentials)
        ->and($wrong->details)->toBe($unknown->details)
        ->and($checksAfterWrong)->toBe(1)
        ->and($this->verifier->calls)->toBe(2);
});

test('ac_1_3_fifth_failure_locks_known_and_unknown_emails', function (string $email) {
    $this->accounts->byEmail['sales@almajd.test'] = account('sales@almajd.test');
    for ($i = 0; $i < 4; $i++) {
        expect(($this->login)($email, wrongPassword())->error)->toBe(LoginError::InvalidCredentials);
    }

    $fifth = ($this->login)($email, wrongPassword());
    $this->clock->now = new DateTimeImmutable('2026-12-24 10:14:59');
    $checks = $this->verifier->calls;
    $whileLocked = ($this->login)($email);

    expect($fifth->error)->toBe(LoginError::AccountLocked)
        ->and($fifth->details)->toBe(['locked_until' => '2026-12-24T10:15:00+00:00'])
        ->and($whileLocked->error)->toBe(LoginError::AccountLocked)
        ->and($this->verifier->calls)->toBe($checks);
})->with(['sales@almajd.test', 'nobody@almajd.test']);

test('ac_1_4_success_clears_earlier_failures', function () {
    $this->accounts->byEmail['sales@almajd.test'] = account('sales@almajd.test');
    for ($i = 0; $i < 3; $i++) {
        ($this->login)('sales@almajd.test', wrongPassword());
    }

    expect(($this->login)('sales@almajd.test')->ok)->toBeTrue()
        ->and($this->attempts->rows['sales@almajd.test']->failedCount)->toBe(0);
});

test('ac_1_5_pending_or_rejected_with_the_right_password_is_not_approved', function (ApprovalStatus $approval) {
    $this->accounts->byEmail['owner@alnoor.test'] = account('owner@alnoor.test', Role::Store, $approval);

    expect(($this->login)('owner@alnoor.test')->error)->toBe(LoginError::NotApproved);
})->with([ApprovalStatus::Pending, ApprovalStatus::Rejected]);

test('ac_1_6_suspended_with_the_right_password_is_suspended', function () {
    $this->accounts->byEmail['owner@alnoor.test'] = account('owner@alnoor.test', Role::Store, status: AccountStatus::Suspended);

    expect(($this->login)('owner@alnoor.test')->error)->toBe(LoginError::AccountSuspended);
});

test('ac_1_11_email_is_trimmed_and_lower_cased', function () {
    $this->accounts->byEmail['supplier@x.com'] = account('supplier@x.com');

    expect(($this->login)(' Supplier@X.com ')->ok)->toBeTrue();
});

test('ac_13_20_unverified_account_is_not_approved', function () {
    $this->accounts->byEmail['owner@alnoor.test'] = account('owner@alnoor.test', Role::Store, ApprovalStatus::Pending, verified: false);

    expect(($this->login)('owner@alnoor.test')->error)->toBe(LoginError::NotApproved);
});

test('ac_1_1_administrator_without_a_profile_logs_in', function () {
    $this->accounts->byEmail['admin@stocklink.test'] = account('admin@stocklink.test', Role::Admin, approval: null);

    expect(($this->login)('admin@stocklink.test')->value->role)->toBe(Role::Admin);
});

test('sec_1_pending_with_wrong_password_returns_invalid_credentials', function () {
    $this->accounts->byEmail['owner@alnoor.test'] = account('owner@alnoor.test', Role::Store, ApprovalStatus::Pending);

    expect(($this->login)('owner@alnoor.test', wrongPassword())->error)->toBe(LoginError::InvalidCredentials);
});

test('sec_1_blank_fields_are_validation_errors_and_not_counted', function () {
    $result = ($this->login)('  ', '');

    expect($result->error)->toBe(LoginError::ValidationFailed)
        ->and($result->details)->toBe(['errors' => ['email' => 'blank', 'password' => 'blank']])
        ->and($this->attempts->rows)->toBe([])
        ->and($this->verifier->calls)->toBe(0);
});

test('sec_1_every_outcome_is_logged_with_its_code', function () {
    $this->accounts->byEmail['sales@almajd.test'] = account('sales@almajd.test');

    ($this->login)('sales@almajd.test', wrongPassword());
    ($this->login)('', 'x');

    expect(array_column($this->log->records, 'code'))->toBe(['InvalidCredentials', 'ValidationFailed']);
});
