<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Spec 4.0 "Blank": a text is blank when nothing is left after removing Unicode whitespace, zero-width characters and
 * the Arabic tatweel. Stored texts are trimmed of the same characters at both ends.
 */
final class Text
{
    private const string IGNORABLE = '[\s\p{Z}\x{200B}-\x{200D}\x{2060}\x{FEFF}\x{0640}]';

    public static function clean(string $text): string
    {
        return (string) preg_replace('/^'.self::IGNORABLE.'+|'.self::IGNORABLE.'+$/u', '', $text);
    }

    public static function isBlank(string $text): bool
    {
        return preg_replace('/'.self::IGNORABLE.'+/u', '', $text) === '';
    }

    public static function length(string $text): int
    {
        return mb_strlen($text, 'UTF-8');
    }
}
