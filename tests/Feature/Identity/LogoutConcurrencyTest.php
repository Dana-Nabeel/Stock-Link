<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Process\Process;
use Tests\Support\Accounts;
use Tests\Support\Deactivation;
use Tests\Support\Reviews;

/*
 * AC 16.14: a request that started before the log out and ends after it. The slow request is a test-only route behind
 * the real guard; while it runs, a child process logs the same browser out on its own connection.
 */
uses(DatabaseTruncation::class);

afterEach(fn () => DB::statement('TRUNCATE users, suppliers, stores, login_attempts, sessions RESTART IDENTITY CASCADE'));

test('ac_16_14', function () {
    config(['session.driver' => 'database']);
    $browser = Deactivation::browser(Accounts::member('owner@alnoor.test', 'store'));
    Route::middleware(['api', 'auth:sanctum', 'account.active'])->get('/api/test-only/slow', function () use ($browser) {
        $logout = new Process([PHP_BINARY, 'tests/Support/logout-child.php', $browser], base_path(), ['APP_ENV' => 'testing']);
        $logout->setTimeout(60)->run();

        return response()->json(['log_out' => (int) $logout->getOutput()]);
    });

    Reviews::get($browser, '/api/test-only/slow')->assertOk()->assertJsonPath('log_out', 204);

    expect(DB::table('sessions')->where('id', $browser)->exists())->toBeFalse();
    Reviews::get($browser, '/api/me')->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
});
