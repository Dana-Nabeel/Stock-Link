<?php

declare(strict_types=1);

namespace App\Domain\Identity;

enum Role: string
{
    case Admin = 'admin';
    case Supplier = 'supplier';
    case Store = 'store';

    /** Registration accepts only these (domain invariant 7, AC 13.14). */
    public static function forApplicant(string $value): ?self
    {
        return match ($value) {
            'supplier' => self::Supplier,
            'store' => self::Store,
            default => null,
        };
    }
}
