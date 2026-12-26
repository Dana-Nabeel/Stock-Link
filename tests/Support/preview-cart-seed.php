<?php

/*
 * Story 5 preview data, run after tests/Support/preview-seed.php (testing database only, never served over HTTP):
 * products for two more demo suppliers, so the preview store's cart can hold lines of several suppliers.
 * Usage: php tests/Support/preview-cart-seed.php   (with APP_ENV=testing)
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "preview-cart-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

$categories = DB::table('categories')->pluck('id', 'name_en');
$products = [
    'النور للتجارة العامة' => [['مسحوق غسيل 3 كغ', 'Cleaning supplies', 'علبة', '29.90'], ['معطر جو', 'Cleaning supplies', 'علبة', '12.00']],
    'حلويات السلطان' => [['معمول بالتمر', 'Sweets', 'صندوق', '38.00'], ['كعك بالسمسم', 'Sweets', 'صندوق', '21.50']],
];
foreach ($products as $business => $items) {
    $supplier = DB::table('suppliers')->where('business_name', $business)->value('id');
    if ($supplier === null) {
        fwrite(STDERR, "Run tests/Support/preview-seed.php first.\n");
        exit(1);
    }
    foreach ($items as [$name, $category, $unit, $price]) {
        if (! DB::table('products')->where('supplier_id', $supplier)->where('name', $name)->exists()) {
            DB::table('products')->insert([
                'supplier_id' => $supplier, 'category_id' => $categories[$category], 'name' => $name, 'unit' => $unit,
                'price' => $price, 'stock_quantity' => 30, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}

echo "Cart preview products ready.\n";
