<?php

/*
 * Test-only seeding for the Story 3 Playwright tests (never served over HTTP). Prints the new row's id.
 * Usage: php tests/Support/e2e-catalog-seed.php category <name_ar> <name_en> [inactive]
 *        php tests/Support/e2e-catalog-seed.php product <supplier email> <category id> <name> [price]
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\Catalog;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "e2e-catalog-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

echo match ($argv[1] ?? '') {
    'category' => Catalog::category($argv[2], $argv[3], ($argv[4] ?? '') !== 'inactive'),
    'product' => DB::table('products')->insertGetId([
        'supplier_id' => DB::table('suppliers')
            ->where('user_id', DB::table('users')->where('email', $argv[2])->value('id'))
            ->value('id'),
        'category_id' => (int) $argv[3],
        'name' => $argv[4],
        'unit' => 'carton',
        'price' => $argv[5] ?? '12.50',
        'stock_quantity' => 40,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]),
    default => throw new InvalidArgumentException('Unknown seed: '.($argv[1] ?? '')),
};
