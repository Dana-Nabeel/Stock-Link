<?php

/*
 * e2e_6_* only (testing database, never served over HTTP): changes a product while a cart already holds it.
 * Usage: php tests/Support/e2e-order-seed.php <supplier email> <product name> <price|stock_quantity|is_active> <value>
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $email, $name, $column, $value] = $argv;
if (! app()->environment('testing') || ! in_array($column, ['price', 'stock_quantity', 'is_active'], true)) {
    fwrite(STDERR, "e2e-order-seed runs only with APP_ENV=testing, on a price, stock or active state.\n");
    exit(1);
}

$supplier = DB::table('suppliers')->join('users', 'users.id', '=', 'suppliers.user_id')->where('users.email', $email)->value('suppliers.id');
$changed = DB::table('products')->where('supplier_id', $supplier)->where('name', $name)->update([$column => $value]);
if ($changed !== 1) {
    fwrite(STDERR, "The product was not found.\n");
    exit(1);
}
