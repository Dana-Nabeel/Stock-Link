<?php

/*
 * Test-only seeding for the Story 14 Playwright tests (never served over HTTP). Creates a pending, verified
 * registration and prints {id, email, name, business} as JSON.
 * Usage: php tests/Support/e2e-review-seed.php <supplier|store> [name] [business]
 */

use Illuminate\Contracts\Console\Kernel;
use Tests\Support\Reviews;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "e2e-review-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

$role = $argv[1] ?? 'store';
$suffix = bin2hex(random_bytes(4));
$email = "applicant-{$suffix}@e2e.test";
$name = $argv[2] ?? "Applicant {$suffix}";
$business = $argv[3] ?? "Business {$suffix}";

$id = Reviews::registration($email, $role, name: $name, business: $business, submittedAt: now()->subYear()->format('Y-m-d H:i:s'));

echo json_encode(['id' => $id, 'email' => $email, 'name' => $name, 'business' => $business]);
