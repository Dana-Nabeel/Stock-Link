<?php

namespace Tests\Support;

use App\Domain\Catalog\CheckProductAvailability;
use App\Http\ApiResponse;
use App\Infrastructure\Catalog\Queries\AvailableProducts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

/**
 * Story 3 helpers. AC 3.5 also needs the store catalog (Story 4) and the cart (Story 5), which do not exist yet: the
 * test-only routes below run the real availability query and use case behind the store role, and Stories 4 and 5
 * rerun the same checks on their own routes (owner decision, 2026-12-26).
 */
final class Products
{
    public const string BASE = '/api/supplier/products';

    public static function userId(string $email): int
    {
        return (int) DB::table('users')->where('email', $email)->value('id');
    }

    public static function supplierRow(int $userId): int
    {
        return (int) DB::table('suppliers')->where('user_id', $userId)->value('id');
    }

    /** Every product row, to prove "nothing changes". */
    public static function snapshot(): array
    {
        return DB::table('products')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
    }

    /** @param  array<string, mixed>  $body */
    public static function patch(string $session, string $uri, array $body): TestResponse
    {
        Accounts::forgetRequest();

        return test()->withCredentials()->withCookie(config('session.cookie'), $session)->patchJson($uri, $body, Accounts::SPA);
    }

    public static function testOnlyRoutes(): void
    {
        Route::middleware(['api', 'auth:sanctum', 'account.active', 'role:store'])->group(function () {
            Route::get('/api/test-only/store-catalog/{supplier}', fn (int $supplier, AvailableProducts $products) => [
                'items' => array_column($products->forSupplier($supplier), 'id'),
            ]);
            Route::post('/api/test-only/cart-lines', function (CheckProductAvailability $check) {
                $result = $check((int) request()->json('product_id'));

                return $result->ok
                    ? response()->json(['added' => true], 201)
                    : ApiResponse::error($result->error->value, 409);
            });
        });
    }
}
