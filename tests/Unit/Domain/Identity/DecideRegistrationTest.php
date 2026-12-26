<?php

use App\Domain\Identity\ApprovalStatus;
use App\Domain\Identity\ApproveRegistration;
use App\Domain\Identity\Decision;
use App\Domain\Identity\DecisionError;
use App\Domain\Identity\Email;
use App\Domain\Identity\Ports\DecisionMailer;
use App\Domain\Identity\Ports\RegistrationReviews;
use App\Domain\Identity\Registration;
use App\Domain\Identity\RejectRegistration;
use App\Domain\Identity\Role;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/*
 * Story 14, the decision use cases with in-memory ports: the order of checks (in scope, pending, reason), the
 * conditional decision, and the one email per decision. HTTP, database and races are in tests/Feature/Identity.
 */
final class FakeReviews implements RegistrationReviews
{
    /** @var array<int, Registration> */
    public array $registrations = [];

    /** @var list<array{id: int, decision: Decision}> */
    public array $decisions = [];

    public bool $loseTheRace = false;

    public function findInScope(int $userId): ?Registration
    {
        return $this->registrations[$userId] ?? null;
    }

    public function decide(Registration $registration, Decision $decision): bool
    {
        if ($this->loseTheRace || $registration->approvalStatus !== ApprovalStatus::Pending) {
            return false;
        }
        $this->decisions[] = ['id' => $registration->userId, 'decision' => $decision];

        return true;
    }
}

final class FakeDecisionMailer implements DecisionMailer
{
    /** @var list<array{0: string, 1: string, 2: ?string}> */
    public array $sent = [];

    public function approved(Email $to): void
    {
        $this->sent[] = ['approved', $to->value, null];
    }

    public function rejected(Email $to, string $reason): void
    {
        $this->sent[] = ['rejected', $to->value, $reason];
    }
}

final class DecisionClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-24 12:00:00');
    }
}

final class DecisionUnitOfWork implements UnitOfWork
{
    public int $rolledBack = 0;

    public function run(callable $work): Result
    {
        $result = $work();
        if (! $result->ok) {
            $this->rolledBack++;
        }

        return $result;
    }
}

function registration(int $id, ApprovalStatus $status = ApprovalStatus::Pending, Role $role = Role::Store): Registration
{
    return new Registration($id, $role, Email::fromStored("applicant{$id}@alnoor.test"), $status);
}

beforeEach(function () {
    $this->reviews = new FakeReviews;
    $this->mailer = new FakeDecisionMailer;
    $this->approve = fn (int $id) => (new ApproveRegistration($this->reviews, $this->mailer, new DecisionClock, new DecisionUnitOfWork))($id, 99);
    $this->reject = fn (int $id, ?string $reason) => (new RejectRegistration($this->reviews, $this->mailer, new DecisionClock, new DecisionUnitOfWork))($id, 99, $reason);
});

test('ac_14_4_approval_records_the_administrator_and_mails_the_applicant', function (Role $role) {
    $this->reviews->registrations[7] = registration(7, role: $role);

    $result = ($this->approve)(7);

    expect($result->ok)->toBeTrue()
        ->and($this->reviews->decisions)->toHaveCount(1)
        ->and($this->reviews->decisions[0]['decision']->status)->toBe(ApprovalStatus::Approved)
        ->and($this->reviews->decisions[0]['decision']->decidedBy)->toBe(99)
        ->and($this->reviews->decisions[0]['decision']->decidedAt)->toEqual(new DateTimeImmutable('2026-12-24 12:00:00'))
        ->and($this->reviews->decisions[0]['decision']->reason)->toBeNull()
        ->and($this->mailer->sent)->toBe([['approved', 'applicant7@alnoor.test', null]]);
})->with([Role::Supplier, Role::Store]);

test('ac_14_5_reason_must_have_text_and_at_most_500_characters', function (?string $reason, string $key) {
    $this->reviews->registrations[7] = registration(7);

    $result = ($this->reject)(7, $reason);

    expect($result->error)->toBe(DecisionError::ValidationFailed)
        ->and($result->details)->toBe(['errors' => ['reason' => $key]])
        ->and($this->reviews->decisions)->toBe([])
        ->and($this->mailer->sent)->toBe([]);
})->with([
    'missing' => [null, 'blank'],
    'empty' => ['', 'blank'],
    'spaces, tatweel and zero-width' => ["  ـ\u{200B}  ", 'blank'],
    '501 Arabic characters' => [str_repeat('ر', 501), 'too_long'],
]);

test('ac_14_6_rejection_stores_the_trimmed_reason_and_mails_it', function (string $reason, string $stored) {
    $this->reviews->registrations[7] = registration(7);

    $result = ($this->reject)(7, $reason);

    expect($result->ok)->toBeTrue()
        ->and($this->reviews->decisions[0]['decision']->status)->toBe(ApprovalStatus::Rejected)
        ->and($this->reviews->decisions[0]['decision']->reason)->toBe($stored)
        ->and($this->mailer->sent)->toBe([['rejected', 'applicant7@alnoor.test', $stored]]);
})->with([
    'trimmed' => ['  The license number could not be checked.  ', 'The license number could not be checked.'],
    'exactly 500 after trimming' => [' '.str_repeat('ر', 500).' ', str_repeat('ر', 500)],
]);

test('ac_14_7_a_decided_registration_is_not_pending', function (ApprovalStatus $status, ?string $reason) {
    $this->reviews->registrations[7] = registration(7, $status);

    expect(($this->approve)(7)->error)->toBe(DecisionError::NotPending)
        ->and(($this->reject)(7, $reason)->error)->toBe(DecisionError::NotPending)
        ->and($this->reviews->decisions)->toBe([])
        ->and($this->mailer->sent)->toBe([]);
})->with([
    'approved, valid reason' => [ApprovalStatus::Approved, 'A reason.'],
    'rejected, blank reason' => [ApprovalStatus::Rejected, ' '],
]);

test('ac_14_8_an_id_out_of_scope_is_not_found', function () {
    expect(($this->approve)(404)->error)->toBe(DecisionError::NotFound)
        ->and(($this->reject)(404, '')->error)->toBe(DecisionError::NotFound)
        ->and($this->mailer->sent)->toBe([]);
});

test('ac_14_11_losing_the_race_is_not_pending_and_sends_nothing', function () {
    $this->reviews->registrations[7] = registration(7);
    $this->reviews->loseTheRace = true;

    expect(($this->approve)(7)->error)->toBe(DecisionError::NotPending)
        ->and(($this->reject)(7, 'A reason.')->error)->toBe(DecisionError::NotPending)
        ->and($this->mailer->sent)->toBe([]);
});
