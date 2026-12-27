<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use App\Domain\Shared\Text;

/** The note every supplier of a submission sees: up to 500 characters, trimmed; a missing note reads as empty. */
final readonly class OrderNote
{
    public const int MAX = 500;

    private function __construct(public string $text, public ?string $reason) {}

    public static function from(mixed $note): self
    {
        $note ??= '';
        // PostgreSQL text cannot hold a null character.
        if (! is_string($note) || str_contains($note, "\0")) {
            return new self('', 'invalid');
        }
        $text = Text::clean($note);

        return Text::length($text) > self::MAX ? new self('', 'too_long') : new self($text, null);
    }

    public function hash(): string
    {
        return hash('sha256', $this->text);
    }
}
