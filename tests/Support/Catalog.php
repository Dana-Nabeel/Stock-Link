<?php

namespace Tests\Support;

use App\Domain\Catalog\CategoryName;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Categories and products for the Story 12 tests, written with the query builder so the "Given" does not depend on
 * the code under test. Until Stories 3 and 4 add the real supplier list, store catalog and product edit, AC 12.3 and
 * 12.4 read and edit products through the test-only routes below (as AC 1.10 did in Story 1).
 */
final class Catalog
{
    public static function category(string $nameAr, string $nameEn, bool $active = true): int
    {
        return DB::table('categories')->insertGetId([
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'name_ar_key' => CategoryName::key($nameAr),
            'name_en_key' => CategoryName::key($nameEn),
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Products of the supplier (a user id) in the category; returns their ids. */
    public static function products(int $supplierUserId, int $categoryId, int $count): array
    {
        $supplier = (int) DB::table('suppliers')->where('user_id', $supplierUserId)->value('id');

        return array_map(fn (int $i) => DB::table('products')->insertGetId([
            'supplier_id' => $supplier,
            'category_id' => $categoryId,
            'name' => "Product {$i}",
            'unit' => 'carton',
            'price' => '12.50',
            'stock_quantity' => 40,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]), range(1, $count));
    }

    public static function snapshot(): array
    {
        return DB::table('categories')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
    }

    /** Stand-ins for the Story 3 supplier list and price edit and the Story 4 store catalog, with category names. */
    public static function testOnlyRoutes(): void
    {
        $withCategory = fn ($query) => $query->join('categories', 'categories.id', '=', 'products.category_id')
            ->orderBy('products.id')
            ->get(['products.id', 'products.category_id', 'products.price', 'categories.name_ar as category_name_ar', 'categories.name_en as category_name_en']);

        Route::middleware(['api', 'auth:sanctum', 'account.active', 'role:supplier'])->group(function () use ($withCategory) {
            Route::get('/api/test-only/supplier-products', fn () => ['items' => $withCategory(DB::table('products')
                ->where('supplier_id', DB::table('suppliers')->where('user_id', auth()->id())->value('id')))]);
            Route::patch('/api/test-only/products/{product}/price', function (int $product) {
                $supplier = DB::table('suppliers')->where('user_id', auth()->id())->value('id');
                $changed = DB::table('products')->where('id', $product)->where('supplier_id', $supplier)
                    ->update(['price' => request()->json('price'), 'updated_at' => now()]);

                return response()->json(['changed' => $changed]);
            });
        });
        Route::middleware(['api', 'auth:sanctum', 'account.active', 'role:store'])
            ->get('/api/test-only/catalog/{supplier}', fn (int $supplier) => ['items' => $withCategory(DB::table('products')
                ->where('supplier_id', DB::table('suppliers')->where('user_id', $supplier)->value('id')))]);
    }
}
