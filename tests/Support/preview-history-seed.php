<?php

/*
 * Story 8 preview data, run after tests/Support/preview-seed.php (testing database only, never served over HTTP):
 * orders of the preview store in every status, with timelines that name who acted. Run again, it adds nothing.
 * Usage: php tests/Support/preview-history-seed.php   (with APP_ENV=testing)
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\Cart;
use Tests\Support\History;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "preview-history-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

$store = DB::table('stores')->join('users', 'users.id', '=', 'stores.user_id')->where('users.email', 'store@preview.test')->value('stores.id');
if ($store === null) {
    fwrite(STDERR, "Run tests/Support/preview-seed.php first.\n");
    exit(1);
}
if (DB::table('orders')->where('store_id', $store)->where('reference_number', 'like', 'SL-20200102-%')->exists()) {
    echo "Preview history already there.\n";
    exit(0);
}

$supplier = fn (string $business): int => (int) DB::table('suppliers')->where('business_name', $business)->value('id');
$category = (int) DB::table('categories')->where('name_en', 'Groceries')->value('id');
$products = [];
foreach (['شركة المجد للتوزيع', 'مخازن الريان', 'مؤسسة الأقصى للمواد الغذائية'] as $business) {
    $products[$business] = [
        Cart::product($supplier($business), $category, 'طحين قمح 25 كغ', '58.00'),
        Cart::product($supplier($business), $category, 'عدس أحمر 1 كغ', '6.50'),
    ];
    DB::table('products')->whereIn('id', $products[$business])->update(['unit' => 'كيس']);
}

$orders = [
    ['مخازن الريان', [3, 10], 'cancelled', 200, null, []],
    ['مؤسسة الأقصى للمواد الغذائية', [1, 6], 'completed', 120, null, []],
    ['مخازن الريان', [20, 4], 'rejected', 50, 'الاستلام صباح الأحد.', ['reason_text' => 'نفد الطحين من المخزن حتى الأسبوع القادم.']],
    ['شركة المجد للتوزيع', [2, 12], 'confirmed', 26, null, []],
    ['مؤسسة الأقصى للمواد الغذائية', [1, 1], 'pending', 3, null, []],
    ['شركة المجد للتوزيع', [4, 5], 'ready', 2, "الاستلام بعد العاشرة صباحًا.\nمن الباب الخلفي للمتجر.", []],
];
foreach ($orders as [$business, $quantities, $status, $age, $note, $last]) {
    History::order($supplier($business), (int) $store, array_combine($products[$business], $quantities), $status, $note, now()->subHours($age), $last);
}

echo "Preview history ready.\n";
