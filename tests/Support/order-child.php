<?php

/*
 * Child process for the Story 6 concurrency tests: runs one real use case on its own database connection and prints
 * the outcome as JSON.
 * Usage: php tests/Support/order-child.php submit <store user id> <key> <note>
 *        php tests/Support/order-child.php price <supplier user id> <product id> <price>
 */

use App\Domain\Catalog\UpdateProduct;
use App\Domain\Ordering\SubmitCart;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$script, $action, $user, $subject, $value] = $argv;

$result = $action === 'submit'
    ? $app->make(SubmitCart::class)((int) $user, $subject, $value)
    : $app->make(UpdateProduct::class)((int) $user, (int) $subject, ['price' => $value]);

echo json_encode([
    'ok' => $result->ok,
    'error' => $result->error?->value,
    'references' => array_column($result->value->orders ?? [], 'reference'),
    'replayed' => $result->value->replayed ?? null,
]);
