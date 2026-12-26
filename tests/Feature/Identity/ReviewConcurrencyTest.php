<?php

use App\Domain\Identity\ApproveRegistration;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Process\Process;
use Tests\Support\Accounts;
use Tests\Support\Reviews;

/*
 * AC 14.11 with the forced interleaving of spec 4.0: request A (an approval) runs and is held open; request B (a
 * child process on another connection, an approval by another administrator or a rejection) blocks on the profile
 * row; A commits; B must then see the decision and answer NotPending without sending mail.
 */
uses(DatabaseTruncation::class);

afterEach(fn () => DB::statement('TRUNCATE users, suppliers, stores RESTART IDENTITY CASCADE'));

test('ac_14_11', function (string $second) {
    Mail::fake();
    config(['database.connections.pgsql_observer' => config('database.connections.pgsql')]);
    $first = Accounts::admin('first-admin@stocklink.test');
    $other = Accounts::admin('second-admin@stocklink.test');
    $id = Reviews::registration('owner@alnoor.test', 'store');

    DB::beginTransaction();
    $a = app(ApproveRegistration::class)($id, $first);
    $b = new Process([PHP_BINARY, 'tests/Support/review-child.php', $second, (string) $id, (string) $other], base_path(), ['APP_ENV' => 'testing']);
    $b->setTimeout(60);
    $b->start();

    $deadline = microtime(true) + 20;
    $waiting = 0;
    while ($waiting === 0 && microtime(true) < $deadline) {
        $waiting = (int) DB::connection('pgsql_observer')->selectOne(
            "select count(*) as n from pg_stat_activity where datname = current_database() and wait_event_type = 'Lock'"
        )->n;
        usleep(50_000);
    }
    DB::commit();
    $b->wait();

    expect($waiting)->toBeGreaterThan(0)
        ->and($a->ok)->toBeTrue()
        ->and(json_decode($b->getOutput(), true))->toBe(['ok' => false, 'error' => 'NotPending', 'mails' => 0])
        ->and(Reviews::profile($id)->approval_status)->toBe('approved')
        ->and((int) Reviews::profile($id)->decided_by)->toBe($first);
    Mail::assertQueuedCount(1);
})->with(['approve', 'reject']);
