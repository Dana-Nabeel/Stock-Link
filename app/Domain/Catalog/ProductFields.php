<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Shared\Text;

/**
 * The product fields of Story 3 with the limits of spec 4.1: name 1–150 characters, unit 1–30, price above zero and at
 * most 99,999,999.99 with at most 2 decimals, stock a whole number from 0 to 1,000,000. Whether the category exists
 * and is active needs the repository, so this only checks that it is a whole number.
 */
final class ProductFields
{
    public const int NAME_MAX = 150;

    public const int UNIT_MAX = 30;

    public const int PRICE_DIGITS = 8;

    public const int STOCK_MAX = 1_000_000;

    /**
     * The cleaned fields, or a reason per invalid field (in the order name, category, unit, price, stock).
     *
     * @param  array<string, mixed>  $input
     * @return array{0: array{name: string, category_id: int, unit: string, price: string, stock_quantity: int}, 1: array<string, string>}
     */
    public static function check(array $input): array
    {
        $errors = [];
        $name = self::text($input['name'] ?? null, self::NAME_MAX, 'name', $errors);
        $category = self::category($input['category_id'] ?? null, $errors);
        $unit = self::text($input['unit'] ?? null, self::UNIT_MAX, 'unit', $errors);
        $price = self::price($input['price'] ?? null, $errors);
        $stock = self::stock($input['stock_quantity'] ?? null, $errors);

        return [['name' => $name, 'category_id' => $category, 'unit' => $unit, 'price' => $price, 'stock_quantity' => $stock], $errors];
    }

    /** @param  array<string, string>  $errors */
    private static function text(mixed $value, int $max, string $field, array &$errors): string
    {
        $text = Text::clean(is_string($value) ? $value : '');
        if (Text::isBlank($text)) {
            $errors[$field] = 'blank';
        } elseif (Text::length($text) > $max) {
            $errors[$field] = 'too_long';
        }

        return $text;
    }

    /** @param  array<string, string>  $errors */
    private static function category(mixed $value, array &$errors): int
    {
        if ($value === null || $value === '') {
            $errors['category_id'] = 'blank';

            return 0;
        }
        $id = self::wholeNumber($value);
        if ($id === null || $id < 1) {
            $errors['category_id'] = 'unavailable';

            return 0;
        }

        return $id;
    }

    /** @param  array<string, string>  $errors */
    private static function price(mixed $value, array &$errors): string
    {
        if ($value === null || (is_string($value) && Text::isBlank($value))) {
            $errors['price'] = 'blank';

            return '';
        }
        $text = match (true) {
            is_int($value), is_float($value) => (string) $value,
            is_string($value) => trim($value),
            default => '',
        };
        if (preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $text, $parts) !== 1) {
            $errors['price'] = 'invalid';

            return '';
        }
        [, $sign, $whole, $decimals] = $parts + [3 => ''];
        $whole = ltrim($whole, '0');
        $decimals = rtrim($decimals, '0');

        $reason = match (true) {
            strlen($decimals) > 2 => 'too_many_decimals',
            $sign === '-' || ($whole === '' && $decimals === '') => 'not_positive',
            strlen($whole) > self::PRICE_DIGITS => 'too_large',
            default => null,
        };
        if ($reason !== null) {
            $errors['price'] = $reason;

            return '';
        }

        return ($whole === '' ? '0' : $whole).'.'.str_pad($decimals, 2, '0');
    }

    /** @param  array<string, string>  $errors */
    private static function stock(mixed $value, array &$errors): int
    {
        if ($value === null || $value === '') {
            $errors['stock_quantity'] = 'blank';

            return 0;
        }
        $stock = self::wholeNumber($value);
        $reason = match (true) {
            $stock === null => 'invalid',
            $stock < 0 => 'negative',
            $stock > self::STOCK_MAX => 'too_large',
            default => null,
        };
        if ($reason !== null) {
            $errors['stock_quantity'] = $reason;

            return 0;
        }

        return (int) $stock;
    }

    /** An int, or a string of digits with an optional minus sign; anything else (fractions, text, booleans) is null. */
    private static function wholeNumber(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && preg_match('/^\s*-?\d{1,10}\s*$/', $value) === 1) {
            return (int) trim($value);
        }

        return null;
    }
}
