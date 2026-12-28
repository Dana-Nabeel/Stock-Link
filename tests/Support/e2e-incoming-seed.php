<?php

/*
 * e2e_7_* and e2e_15_* only (testing database, never served over HTTP): a new store's order to a supplier, with one
 * line per product at its current price. Prints {id, reference, business_name} as JSON.
 * Usage: php tests/Support/e2e-incoming-seed.php <supplier email> <{"product id": quantity}> <status> <age in hours> [note]
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Cart;
use Tests\Support\Incoming;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "e2e-incoming-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

[, $email, $lines, $status, $age] = $argv;
$mark = bin2hex(random_bytes(4));
$supplier = DB::table('suppliers')->join('users', 'users.id', '=', 'suppliers.user_id')->where('users.email', $email)->value('suppliers.id');
$store = Cart::storeRow(Accounts::member("store-{$mark}@e2e.test", 'store'));
DB::table('stores')->where('id', $store)->update(['business_name' => "متجر الأمل {$mark}"]);

// An old date and a random number, so the reference never meets one that a submission test gets today.
$reference = 'SL-20200101-'.random_int(100000, 999999);
$id = DB::transaction(function () use ($supplier, $store, $lines, $status, $age, $argv, $reference): int {
    $id = Incoming::order((int) $supplier, $store, json_decode($lines, true), $status, $argv[5] ?? null, now()->subHours((int) $age));
    DB::table('orders')->where('id', $id)->update(['reference_number' => $reference]);

    return $id;
});

echo json_encode(['id' => $id, 'reference' => $reference, 'business_name' => "متجر الأمل {$mark}"]);
