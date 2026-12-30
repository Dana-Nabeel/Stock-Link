<?php

/*
 * Child process for the Story 11 concurrency tests: runs one real use case on its own database connection and prints
 * the outcome as JSON. Runs from the repository root.
 * Usage: php account-child.php <deactivate|reactivate> <user id> <administrator id>
 */

use App\Domain\Identity\DeactivateAccount;
use App\Domain\Identity\ReactivateAccount;
use Illuminate\Contracts\Console\Kernel;

require getcwd().'/vendor/autoload.php';

$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$script, $action, $user, $administrator] = $argv;

$result = $app->make($action === 'deactivate' ? DeactivateAccount::class : ReactivateAccount::class)((int) $user, (int) $administrator);

echo json_encode(['ok' => $result->ok, 'error' => $result->error?->value]);
