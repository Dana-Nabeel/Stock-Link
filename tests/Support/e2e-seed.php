<?php

/*
 * Test-only seeding for the Playwright tests (never served over HTTP). Creates an applicant in a given state with an
 * email link whose token is known, and prints {email, token} as JSON.
 * Usage: php tests/Support/e2e-seed.php <unverified|rejected>
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\Identity;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "e2e-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

$scenario = $argv[1] ?? '';
$email = $scenario.'-'.bin2hex(random_bytes(4)).'@e2e.test';
$token = bin2hex(random_bytes(32));

[$verified, $approval, $purpose] = match ($scenario) {
    'unverified' => [false, 'pending', 'verify_email'],
    'rejected' => [true, 'rejected', 'reapply'],
    default => throw new InvalidArgumentException('Unknown scenario: '.$scenario),
};

$userId = Identity::applicant($email, 'supplier', verified: $verified, approval: $approval);
DB::table('email_links')->insert([
    'user_id' => $userId,
    'purpose' => $purpose,
    'token_hash' => hash('sha256', $token),
    'sent_at' => now(),
    'expires_at' => now()->addDay(),
]);

echo json_encode(['email' => $email, 'token' => $token]);
