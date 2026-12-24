<?php

/*
 * Test-only seeding for the Story 1 Playwright tests (never served over HTTP). Creates an account in the given state
 * and prints {email, password, name} as JSON; the password is the test helper's, built at run time.
 * Usage: php tests/Support/e2e-login-seed.php <supplier|store|admin|locked>
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "e2e-login-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

$scenario = $argv[1] ?? '';
$email = $scenario.'-'.bin2hex(random_bytes(4)).'@e2e.test';

match ($scenario) {
    'supplier', 'locked' => Accounts::member($email, 'supplier'),
    'store' => Accounts::member($email, 'store'),
    'admin' => Accounts::admin($email),
    default => throw new InvalidArgumentException('Unknown scenario: '.$scenario),
};

if ($scenario === 'locked') {
    DB::table('login_attempts')->insert(['email' => $email, 'failed_count' => 5, 'locked_until' => now()->addMinutes(15)]);
}

echo json_encode([
    'email' => $email,
    'password' => Accounts::password(),
    'name' => DB::table('users')->where('email', $email)->value('name'),
]);
