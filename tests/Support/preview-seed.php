<?php

/*
 * Preview data for the owner's manual checks (never served over HTTP, testing database only). Creates three fixed
 * accounts (a store, a supplier and an administrator) with demo suppliers, categories and products, and prints how to
 * log in. Safe to run again: what already exists is kept. Run it after any test run, which empties the database.
 * Usage: php tests/Support/preview-seed.php   (with APP_ENV=testing)
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Catalog;
use Tests\Support\Products;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "preview-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

$exists = fn (string $email) => DB::table('users')->where('email', $email)->exists();

$accounts = [
    'store' => ['store@preview.test', 'محمد سالم', 'سوبرماركت النور'],
    'supplier' => ['supplier@preview.test', 'أحمد خليل', 'شركة المجد للتوزيع'],
];
foreach ($accounts as $role => [$email, $name, $business]) {
    if (! $exists($email)) {
        $id = Accounts::member($email, $role);
        DB::table('users')->where('id', $id)->update(['name' => $name]);
        DB::table($role === 'supplier' ? 'suppliers' : 'stores')->where('user_id', $id)->update(['business_name' => $business]);
    }
}
if (! $exists('admin@preview.test')) {
    Accounts::admin('admin@preview.test');
}

$categories = [];
foreach ([['مواد غذائية', 'Groceries'], ['مشروبات', 'Beverages'], ['منظفات', 'Cleaning supplies'], ['حلويات', 'Sweets']] as [$ar, $en]) {
    $categories[$en] = DB::table('categories')->where('name_en', $en)->value('id') ?? Catalog::category($ar, $en);
}

foreach (['مخازن الريان', 'النور للتجارة العامة', 'مؤسسة الأقصى للمواد الغذائية', 'حلويات السلطان'] as $business) {
    if (! DB::table('suppliers')->where('business_name', $business)->exists()) {
        Browse::supplier($business);
    }
}
if (! DB::table('suppliers')->where('business_name', 'مورد قيد المراجعة')->exists()) {
    Browse::supplier('مورد قيد المراجعة', 'pending');
}

$majd = Products::supplierRow((int) DB::table('users')->where('email', 'supplier@preview.test')->value('id'));
$products = [
    ['أرز بسمتي 5 كغ', 'Groceries', 'كرتونة', '42.00'], ['زيت زيتون 1 لتر', 'Groceries', 'زجاجة', '35.50'],
    ['سكر أبيض 10 كغ', 'Groceries', 'كيس', '48.00'], ['عصير برتقال 1 لتر', 'Beverages', 'كرتونة', '27.00'],
    ['مياه معدنية 0.5 لتر', 'Beverages', 'ربطة', '9.50'], ['مسحوق غسيل 3 كغ', 'Cleaning supplies', 'علبة', '31.75'],
    ['معجون طماطم 400 غ', 'Groceries', 'كرتونة', '58.00'], ['كعك بالسمسم', 'Sweets', 'صندوق', '22.00'],
];
foreach ($products as [$name, $category, $unit, $price]) {
    if (! DB::table('products')->where('supplier_id', $majd)->where('name', $name)->exists()) {
        DB::table('products')->insert([
            'supplier_id' => $majd, 'category_id' => $categories[$category], 'name' => $name, 'unit' => $unit,
            'price' => $price, 'stock_quantity' => 50, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}

echo "Preview ready at http://127.0.0.1:8124/login\n";
echo "  store:    store@preview.test\n  supplier: supplier@preview.test\n  admin:    admin@preview.test\n";
echo '  password (all three): '.Accounts::password()."\n";
