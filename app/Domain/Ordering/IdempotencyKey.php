<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** The key a client sends with a submission, so a repeated request creates nothing new (AC 6.5, spec 4.1). */
final class IdempotencyKey
{
    /** Why the text is not a key (`invalid`), or null when it has 8 to 100 characters of A–Z a–z 0–9 - _. */
    public static function reason(string $key): ?string
    {
        return preg_match('/\A[A-Za-z0-9_-]{8,100}\z/', $key) === 1 ? null : 'invalid';
    }
}
