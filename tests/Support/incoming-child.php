<?php

/*
 * Child process for the Story 7 concurrency tests: changes one order's status on its own database connection and
 * prints the outcome as JSON. Runs from the repository root.
 * Usage: php incoming-child.php <supplier user id> <order id> <status> [reason]
 */

use App\Domain\Ordering\ChangeOrderStatus;
use App\Domain\Ordering\OrderStatus;
use Illuminate\Contracts\Console\Kernel;

require getcwd().'/vendor/autoload.php';

$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$result = $app->make(ChangeOrderStatus::class)((int) $argv[1], (int) $argv[2], OrderStatus::from($argv[3]), $argv[4] ?? null);

echo json_encode(['ok' => $result->ok, 'error' => $result->error?->value]);
