<?php

/*
 * Child process for the Story 5 concurrency tests: adds a product to a store's cart through the real use case on its
 * own database connection and prints the outcome as JSON.
 * Usage: php tests/Support/cart-child.php <store user id> <product id> <quantity>
 */

use App\Domain\Ordering\AddToCart;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$script, $store, $product, $quantity] = $argv;

$result = $app->make(AddToCart::class)((int) $store, (int) $product, (int) $quantity);

echo json_encode(['ok' => $result->ok, 'error' => $result->error?->value, 'details' => $result->details]);
