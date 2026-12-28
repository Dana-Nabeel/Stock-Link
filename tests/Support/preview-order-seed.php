<?php

/*
 * Stories 7 and 15 preview data, run after tests/Support/preview-seed.php (testing database only, never served over
 * HTTP): incoming orders of the preview supplier in every status, one that has expired and one that the stock cannot
 * cover. Run again, it adds nothing.
 * Usage: php tests/Support/preview-order-seed.php   (with APP_ENV=testing)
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
    fwrite(STDERR, "preview-order-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

$supplier = DB::table('suppliers')->join('users', 'users.id', '=', 'suppliers.user_id')->where('users.email', 'supplier@preview.test')->value('suppliers.id');
if ($supplier === null) {
    fwrite(STDERR, "Run tests/Support/preview-seed.php first.\n");
    exit(1);
}
if (DB::table('orders')->where('supplier_id', $supplier)->exists()) {
    echo "Preview orders already there.\n";
    exit(0);
}

$products = DB::table('products')->where('supplier_id', $supplier)->pluck('id', 'name');
$stores = ['سوبرماركت النور' => DB::table('stores')->join('users', 'users.id', '=', 'stores.user_id')->where('users.email', 'store@preview.test')->value('stores.id')];
foreach (['بقالة الأمل', 'ميني ماركت السلام', 'أسواق الرمال'] as $index => $business) {
    $stores[$business] = Cart::storeRow(Accounts::member("store{$index}@preview.test", 'store'));
    DB::table('stores')->where('id', $stores[$business])->update(['business_name' => $business]);
}

$orders = [
    ['أسواق الرمال', ['كعك بالسمسم' => 6], 'cancelled', 110, null],
    ['بقالة الأمل', ['سكر أبيض 10 كغ' => 5], 'rejected', 96, null],
    ['ميني ماركت السلام', ['أرز بسمتي 5 كغ' => 3, 'معجون طماطم 400 غ' => 2], 'completed', 80, null],
    ['سوبرماركت النور', ['عصير برتقال 1 لتر' => 4], 'pending', 73, null],
    ['بقالة الأمل', ['مياه معدنية 0.5 لتر' => 12], 'ready', 30, 'يرجى الاتصال قبل الاستلام.'],
    ['ميني ماركت السلام', ['زيت زيتون 1 لتر' => 8], 'confirmed', 9, null],
    ['أسواق الرمال', ['أرز بسمتي 5 كغ' => 60, 'سكر أبيض 10 كغ' => 2], 'pending', 5, null],
    ['سوبرماركت النور', ['أرز بسمتي 5 كغ' => 4, 'زيت زيتون 1 لتر' => 3, 'مياه معدنية 0.5 لتر' => 4], 'pending', 1, "الاستلام بعد العاشرة صباحًا.\nمن الباب الخلفي للمتجر."],
];
foreach ($orders as [$business, $lines, $status, $age, $note]) {
    $items = [];
    foreach ($lines as $name => $quantity) {
        $items[$products[$name]] = $quantity;
    }
    Incoming::order((int) $supplier, (int) $stores[$business], $items, $status, $note, now()->subHours($age));
}

echo "Preview orders ready.\n";
