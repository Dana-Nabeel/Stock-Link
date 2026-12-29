<?php

/*
 * Story 9 preview data, run after tests/Support/preview-seed.php and preview-history-seed.php (testing database only,
 * never served over HTTP): notifications of the preview store about its orders, one new order for the preview supplier
 * and one registration for the administrator. Run again, it adds nothing.
 * Usage: php tests/Support/preview-notification-seed.php   (with APP_ENV=testing)
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\Notices;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "preview-notification-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

$user = fn (string $email) => DB::table('users')->where('email', $email)->value('id');
$store = $user('store@preview.test');
$orders = DB::table('orders')->join('stores', 'stores.id', '=', 'orders.store_id')->where('stores.user_id', $store)
    ->where('reference_number', 'like', 'SL-20200102-%')->pluck('orders.id', 'orders.reference_number');
if ($store === null || $orders->isEmpty()) {
    fwrite(STDERR, "Run tests/Support/preview-seed.php and preview-history-seed.php first.\n");
    exit(1);
}
if (DB::table('notifications')->where('notifiable_id', $store)->exists()) {
    echo "Preview notifications already there.\n";
    exit(0);
}

// Each order's changes as the store heard of them; the older ones are already read.
foreach ($orders as $reference => $order) {
    $changes = DB::table('order_status_changes')->where('order_id', $order)->where('to_status', '<>', 'pending')->get();
    foreach ($changes as $change) {
        $at = now()->parse($change->changed_at);
        Notices::stored($store, 'order.status_changed', array_filter([
            'reference' => $reference, 'order_id' => $order, 'status' => $change->to_status,
            'reason_code' => $change->reason_code, 'reason' => $change->reason_text,
        ]), $at, $at < now()->subDays(3));
    }
}

$incoming = DB::table('orders')->join('suppliers', 'suppliers.id', '=', 'orders.supplier_id')
    ->where('suppliers.user_id', $user('supplier@preview.test'))->latest('orders.id')->first(['orders.id', 'orders.reference_number']);
if ($incoming !== null) {
    Notices::stored($user('supplier@preview.test'), 'order.submitted', ['reference' => $incoming->reference_number, 'order_id' => $incoming->id]);
}
$applicant = DB::table('suppliers')->where('approval_status', 'pending')->value('user_id');
if ($applicant !== null) {
    Notices::stored($user('admin@preview.test'), 'registration.submitted', ['user_id' => $applicant]);
}

echo "Preview notifications ready.\n";
