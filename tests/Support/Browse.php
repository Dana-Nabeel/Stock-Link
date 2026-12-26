<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

/** Story 4 helpers: suppliers in each state and named products, written with the query builder. */
final class Browse
{
    public const string DIRECTORY = '/api/suppliers';

    /**
     * An approved supplier with the business name; returns [user id, supplier row id].
     *
     * @param  'pending'|'approved'|'rejected'  $approval
     * @param  'active'|'suspended'  $status
     */
    public static function supplier(string $business, string $approval = 'approved', string $status = 'active'): array
    {
        $email = 'sales-'.bin2hex(random_bytes(3)).'@supplier.test';
        $userId = Reviews::registration($email, 'supplier', $approval, business: $business);
        DB::table('users')->where('id', $userId)->update(['status' => $status]);

        return [$userId, Products::supplierRow($userId)];
    }

    public static function product(int $supplierRow, int $categoryId, string $name, bool $active = true, string $price = '12.50'): int
    {
        return DB::table('products')->insertGetId([
            'supplier_id' => $supplierRow,
            'category_id' => $categoryId,
            'name' => $name,
            'unit' => 'carton',
            'price' => $price,
            'stock_quantity' => 40,
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function catalog(int $supplierRow, string $query = ''): string
    {
        return self::DIRECTORY."/{$supplierRow}/products{$query}";
    }
}
