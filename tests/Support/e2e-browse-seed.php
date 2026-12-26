<?php

/*
 * Test-only seeding for the Story 4 Playwright tests (never served over HTTP). Creates a supplier with the business
 * name in the given state and prints {id, email}: its supplier row id (the directory id) and its login email.
 * Usage: php tests/Support/e2e-browse-seed.php <business name> [approved|pending|suspended]
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\Browse;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "e2e-browse-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

$state = $argv[2] ?? 'approved';
[$userId, $supplierId] = Browse::supplier(
    $argv[1],
    $state === 'pending' ? 'pending' : 'approved',
    $state === 'suspended' ? 'suspended' : 'active',
);

echo json_encode(['id' => $supplierId, 'email' => DB::table('users')->where('id', $userId)->value('email')]);
