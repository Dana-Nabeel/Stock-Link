<?php

use App\Domain\Identity\Authenticate;
use App\Domain\Identity\LoginInput;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\Accounts;

/*
 * Threat model 1, Spoofing: two wrong guesses for an email with 4 failures arrive together. Request A records the
 * fifth failure and is held open; request B (a child process on its own connection) blocks on the attempts row; A
 * commits; B must then see the lock instead of counting a sixth guess (spec 4.0 "Concurrency").
 */
uses(DatabaseTruncation::class);

afterEach(fn () => DB::statement('TRUNCATE users, suppliers, stores, login_attempts RESTART IDENTITY CASCADE'));

test('sec_1_concurrent_sixth_attempt_is_locked', function () {
    config(['database.connections.pgsql_observer' => config('database.connections.pgsql')]);
    Accounts::member('sales@almajd.test');
    DB::table('login_attempts')->insert(['email' => 'sales@almajd.test', 'failed_count' => 4, 'locked_until' => null]);

    DB::beginTransaction();
    $a = app(Authenticate::class)(new LoginInput('sales@almajd.test', Accounts::wrong(), '10.0.0.1'));
    $b = new Process([PHP_BINARY, 'tests/Support/login-child.php', 'sales@almajd.test'], base_path(), ['APP_ENV' => 'testing']);
    $b->setTimeout(60);
    $b->start();

    $deadline = microtime(true) + 20;
    while (microtime(true) < $deadline) {
        $waiting = DB::connection('pgsql_observer')->selectOne(
            "select count(*) as n from pg_stat_activity where datname = current_database() and wait_event_type = 'Lock'"
        )->n;
        if ($waiting > 0) {
            break;
        }
        usleep(50_000);
    }
    expect($waiting)->toBeGreaterThan(0);
    $lockedUntil = DB::table('login_attempts')->where('email', 'sales@almajd.test')->value('locked_until');
    DB::commit();
    $b->wait();

    expect($a->error?->value)->toBe('AccountLocked')
        ->and(json_decode($b->getOutput(), true))->toBe(['ok' => false, 'error' => 'AccountLocked'])
        ->and(Accounts::failedCount('sales@almajd.test'))->toBe(5)
        ->and(DB::table('login_attempts')->where('email', 'sales@almajd.test')->value('locked_until'))->toBe($lockedUntil);
});
