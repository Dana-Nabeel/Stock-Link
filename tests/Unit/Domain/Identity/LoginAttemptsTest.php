<?php

use App\Domain\Identity\LoginAttempts;

/*
 * Domain invariant 4 (AC 1.3, 1.7–1.9): five consecutive failures lock an email for 15 minutes; failures during a lock
 * change nothing; a new count starts once the lock has ended.
 */
function at(string $time): DateTimeImmutable
{
    return new DateTimeImmutable('2026-12-24 '.$time);
}

function failures(int $count, string $time): LoginAttempts
{
    $attempts = LoginAttempts::none();
    for ($i = 0; $i < $count; $i++) {
        $attempts = $attempts->afterFailure(at($time));
    }

    return $attempts;
}

test('ac_1_3_four_failures_do_not_lock', function () {
    $attempts = failures(4, '10:00:00');

    expect($attempts->failedCount)->toBe(4)
        ->and($attempts->isLocked(at('10:00:00')))->toBeFalse();
});

test('ac_1_3_fifth_failure_locks_for_fifteen_minutes', function () {
    $attempts = failures(5, '10:00:00');

    expect($attempts->failedCount)->toBe(5)
        ->and($attempts->lockedUntil)->toEqual(at('10:15:00'))
        ->and($attempts->isLocked(at('10:00:00')))->toBeTrue()
        ->and($attempts->isLocked(at('10:14:59')))->toBeTrue();
});

test('ac_1_7_lock_ends_at_exactly_fifteen_minutes', function () {
    expect(failures(5, '10:00:00')->isLocked(at('10:15:00')))->toBeFalse();
});

test('ac_1_8_failures_during_a_lock_do_not_extend_it', function () {
    $locked = failures(5, '10:00:00');
    $after = $locked->afterFailure(at('10:05:00'))->afterFailure(at('10:10:00'));

    expect($after)->toEqual($locked)
        ->and($after->isLocked(at('10:15:00')))->toBeFalse();
});

test('ac_1_9_a_new_count_starts_after_a_lock', function () {
    $after = failures(5, '10:00:00')->afterFailure(at('10:15:00'));

    expect($after->failedCount)->toBe(1)
        ->and($after->lockedUntil)->toBeNull()
        ->and($after->isLocked(at('10:15:00')))->toBeFalse();
});

test('ac_1_4_success_clears_the_count', function () {
    $cleared = failures(3, '10:00:00')->cleared();

    expect($cleared->failedCount)->toBe(0)
        ->and($cleared->lockedUntil)->toBeNull();
});

test('ac_1_3_sixth_failure_counted_after_a_new_count_locks_again', function () {
    $attempts = failures(5, '10:00:00');
    for ($i = 0; $i < 5; $i++) {
        $attempts = $attempts->afterFailure(at('10:20:00'));
    }

    expect($attempts->failedCount)->toBe(5)
        ->and($attempts->lockedUntil)->toEqual(at('10:35:00'));
});
