<?php

use App\Domain\Identity\ReapplicationInput;
use App\Domain\Identity\Reapply;
use App\Domain\Identity\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Process\Process;
use Tests\Support\Identity;

/*
 * AC 13.10, with the forced interleaving of spec 4.0: transaction A uses the link and is held open, request B starts on
 * another connection (a child process) and blocks on the row, A commits, then B finishes. Truncation instead of a
 * wrapping transaction, so the child process can see the rows.
 */
uses(DatabaseTruncation::class);

beforeEach(fn () => Mail::fake());

// Truncation cleans only before a test; clean after too, so committed rows never reach the next test file.
afterEach(fn () => DB::statement('TRUNCATE users, suppliers, stores, email_links, notifications RESTART IDENTITY CASCADE'));

function startChild(string $kind, string $token): Process
{
    $process = new Process([PHP_BINARY, 'tests/Support/use-link-child.php', $kind, $token], base_path(), [
        'APP_ENV' => 'testing',
    ]);
    $process->setTimeout(60);
    $process->start();

    return $process;
}

function waitUntilBlockedOnLock(): void
{
    $deadline = microtime(true) + 20;
    while (microtime(true) < $deadline) {
        $waiting = DB::connection('pgsql_observer')->selectOne(
            "select count(*) as n from pg_stat_activity where datname = current_database() and wait_event_type = 'Lock'"
        )->n;
        if ($waiting > 0) {
            return;
        }
        usleep(50_000);
    }
    throw new RuntimeException('The second request never blocked on the link row.');
}

function interleave(string $kind, string $token, Closure $first): array
{
    config(['database.connections.pgsql_observer' => config('database.connections.pgsql')]);

    DB::beginTransaction();
    $a = $first();
    $b = startChild($kind, $token);
    waitUntilBlockedOnLock();
    DB::commit();
    $b->wait();

    return [$a, json_decode($b->getOutput(), true) ?? ['raw' => $b->getOutput().$b->getErrorOutput()]];
}

test('ac_13_10_verification_link', function () {
    Identity::admin();
    test()->postJson('/api/registrations', Identity::storeForm())->assertStatus(202);
    $token = Identity::lastVerificationToken('owner@alnoor.test');

    [$a, $b] = interleave('verify', $token, fn () => app(VerifyEmail::class)($token));

    expect($a->ok)->toBeTrue()
        ->and($b)->toBe(['ok' => false, 'error' => 'LinkExpired'])
        ->and(DB::table('notifications')->count())->toBe(1);
});

test('ac_13_10_reapplication_link', function () {
    Identity::admin();
    $userId = Identity::applicant('owner@alnoor.test', 'store', verified: true, approval: 'rejected');
    test()->postJson('/api/registrations', Identity::storeForm())->assertStatus(202);
    $token = Identity::lastReapplicationToken('owner@alnoor.test');

    [$a, $b] = interleave('reapply', $token, fn () => app(Reapply::class)(new ReapplicationInput(
        token: $token,
        name: 'First Request',
        password: Identity::storeForm()['password'],
        passwordConfirmation: Identity::storeForm()['password_confirmation'],
        businessName: 'First Request Co',
        licenseNumber: '000-111',
        phone: '0591111111',
        ip: '10.0.0.1',
    )));

    expect($a->ok)->toBeTrue()
        ->and($b)->toBe(['ok' => false, 'error' => 'LinkExpired'])
        ->and(Identity::profile($userId)->business_name)->toBe('First Request Co');
});
