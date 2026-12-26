<?php

use App\Domain\Catalog\CreateCategory;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\Accounts;

/*
 * Two administrators create the same normalised name at once (forced interleaving of spec 4.0): request A runs and
 * is held open; request B (a child process on another connection) must wait; A commits; B answers
 * CategoryNameTaken, and exactly one category exists.
 */
uses(DatabaseTruncation::class);

afterEach(fn () => DB::statement('TRUNCATE users, categories, audit_log RESTART IDENTITY CASCADE'));

test('sec_12_concurrent_create_returns_name_taken', function () {
    config(['database.connections.pgsql_observer' => config('database.connections.pgsql')]);
    $first = Accounts::admin('first-admin@stocklink.test');
    $second = Accounts::admin('second-admin@stocklink.test');

    DB::beginTransaction();
    $a = app(CreateCategory::class)($first, 'مواد غذائية', 'Groceries');
    $b = new Process([PHP_BINARY, 'tests/Support/category-child.php', (string) $second, 'مواد غذائيه', ' groceries '], base_path(), ['APP_ENV' => 'testing']);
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
        ->and(json_decode($b->getOutput(), true))->toBe(['ok' => false, 'error' => 'CategoryNameTaken'])
        ->and(DB::table('categories')->count())->toBe(1)
        ->and(DB::table('audit_log')->count())->toBe(1);
});
