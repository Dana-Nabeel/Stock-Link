<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Outcome of a use case: a value, or an error code from spec 4.0 with optional details (coding standards section 1).
 *
 * @template-covariant T
 * @template-covariant E of \BackedEnum = never
 */
final readonly class Result
{
    /**
     * @param  T|null  $value
     * @param  E|null  $error
     * @param  array<string, mixed>  $details
     */
    private function __construct(
        public bool $ok,
        public mixed $value,
        public ?\BackedEnum $error,
        public array $details,
    ) {}

    /**
     * @template V
     *
     * @param  V  $value
     * @return self<V, never>
     */
    public static function ok(mixed $value = null): self
    {
        return new self(true, $value, null, []);
    }

    /**
     * @template F of \BackedEnum
     *
     * @param  F  $error
     * @param  array<string, mixed>  $details
     * @return self<never, F>
     */
    public static function fail(\BackedEnum $error, array $details = []): self
    {
        return new self(false, null, $error, $details);
    }
}
