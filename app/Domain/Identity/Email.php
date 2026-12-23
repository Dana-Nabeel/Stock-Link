<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Shared\Text;

/** An email address trimmed and lower-cased, as stored and compared (domain invariant 2, AC 13.17). */
final readonly class Email
{
    private function __construct(public string $value) {}

    public static function fromInput(string $input): ?self
    {
        $value = mb_strtolower(Text::clean($input), 'UTF-8');

        if (Text::length($value) > 254 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        return new self($value);
    }

    public static function fromStored(string $value): self
    {
        return new self($value);
    }
}
