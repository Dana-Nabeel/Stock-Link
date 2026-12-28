<?php

/*
 * e2e_8_* only (testing database, never served over HTTP): an order of a store to a new supplier, two cartons of soap
 * at 10.00 and three of air freshener at 7.00. Prints {id, reference, business_name} as JSON.
 * Usage: php tests/Support/e2e-history-seed.php <store email> <status> <age in hours> [note] [rejection reason]
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\History;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "e2e-history-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

[, $email, $status, $age] = $argv;
$note = ($argv[4] ?? '') === '' ? null : $argv[4];
$mark = bin2hex(random_bytes(4));
$business = "شركة الأمل {$mark}";

$id = DB::transaction(function () use ($email, $status, $age, $note, $mark, $business, $argv): int {
    // One seed at a time: History numbers its orders by counting them, and browsers may be tested side by side.
    DB::select('select pg_advisory_xact_lock(8)');
    [, $supplier] = Browse::supplier($business);
    $category = Catalog::category("منظفات {$mark}", "Cleaning {$mark}");
    $lines = [
        Cart::product($supplier, $category, 'صابون سائل', '10.00') => 2,
        Cart::product($supplier, $category, 'معطر جو', '7.00') => 3,
    ];
    $store = Cart::storeRow((int) DB::table('users')->where('email', $email)->value('id'));

    return History::order($supplier, $store, $lines, $status, $note, now()->subHours((int) $age),
        isset($argv[5]) ? ['reason_text' => $argv[5]] : []);
});

echo json_encode(['id' => $id, 'reference' => DB::table('orders')->where('id', $id)->value('reference_number'), 'business_name' => $business]);
