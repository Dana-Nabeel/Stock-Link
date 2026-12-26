<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/** Story 5 helpers: store sessions, products with a chosen price and stock, and the cart requests. */
final class Cart
{
    public const string BASE = '/api/cart';

    public const string LINES = '/api/cart/lines';

    /** Logs in as a new approved store; returns [user id, session id]. */
    public static function store(string $email): array
    {
        $id = Accounts::member($email, 'store');

        return [$id, (string) Accounts::sessionId(Accounts::login($email))];
    }

    public static function product(int $supplierRow, int $categoryId, string $name, string $price = '10.00',
        int $stock = 40, bool $active = true): int
    {
        return DB::table('products')->insertGetId([
            'supplier_id' => $supplierRow,
            'category_id' => $categoryId,
            'name' => $name,
            'unit' => 'carton',
            'price' => $price,
            'stock_quantity' => $stock,
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @param  array<string, mixed>  $extra */
    public static function add(?string $session, mixed $productId, mixed $quantity, array $extra = []): TestResponse
    {
        return Reviews::post($session, self::LINES, ['product_id' => $productId, 'quantity' => $quantity] + $extra);
    }

    public static function change(?string $session, int|string $lineId, mixed $quantity): TestResponse
    {
        return Products::patch((string) $session, self::LINES."/{$lineId}", ['quantity' => $quantity]);
    }

    public static function remove(?string $session, int|string $lineId): TestResponse
    {
        Accounts::forgetRequest();
        $test = test()->withCredentials();
        if ($session !== null) {
            $test = $test->withCookie(config('session.cookie'), $session);
        }

        return $test->deleteJson(self::LINES."/{$lineId}", [], Accounts::SPA);
    }

    public static function storeRow(int $storeUserId): int
    {
        return (int) DB::table('stores')->where('user_id', $storeUserId)->value('id');
    }

    /** @return array<int, int> product id => quantity, for one store */
    public static function lines(int $storeUserId): array
    {
        return DB::table('cart_items')->where('store_id', self::storeRow($storeUserId))->orderBy('product_id')
            ->pluck('quantity', 'product_id')->map(fn ($quantity) => (int) $quantity)->all();
    }

    public static function lineId(int $storeUserId, int $productId): int
    {
        return (int) DB::table('cart_items')->where('store_id', self::storeRow($storeUserId))
            ->where('product_id', $productId)->value('id');
    }

    /** Every cart row, to prove "the cart is unchanged". */
    public static function snapshot(): array
    {
        return DB::table('cart_items')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
    }
}
