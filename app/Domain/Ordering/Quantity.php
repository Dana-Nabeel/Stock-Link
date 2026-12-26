<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** A cart quantity is a whole number from 1 to 1,000,000 (AC 5.3, spec 4.1). A JSON 2.0 or "2" is not one. */
final class Quantity
{
    public const int MAX = 1_000_000;

    /** Why the value is not a quantity (`invalid`, `not_positive`, `too_large`), or null when it is one. */
    public static function reason(mixed $value): ?string
    {
        if (! is_int($value)) {
            return 'invalid';
        }
        if ($value < 1) {
            return 'not_positive';
        }

        return $value > self::MAX ? 'too_large' : null;
    }
}
