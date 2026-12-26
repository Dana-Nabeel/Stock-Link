<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Shared\Text;

/**
 * Category names (Story 12, domain invariant 11): 1–80 characters per language after trimming, compared by a key
 * that is lower-cased and, for Arabic, without diacritics and tatweel, with أ إ آ → ا, ى → ي and ة → ه.
 */
final class CategoryName
{
    public const int MAX = 80;

    private const array ARABIC_LETTERS = ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه'];

    public static function key(string $name): string
    {
        $key = mb_strtolower(Text::clean($name), 'UTF-8');
        $key = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $key);

        return strtr($key, self::ARABIC_LETTERS);
    }

    /**
     * The trimmed display forms, or the field reasons that make them invalid.
     *
     * @return array{0: array{name_ar: string, name_en: string}, 1: array<string, string>}
     */
    public static function check(?string $nameAr, ?string $nameEn): array
    {
        $names = ['name_ar' => Text::clean($nameAr ?? ''), 'name_en' => Text::clean($nameEn ?? '')];
        $errors = [];
        foreach ($names as $field => $name) {
            if (Text::isBlank($name)) {
                $errors[$field] = 'blank';
            } elseif (Text::length($name) > self::MAX) {
                $errors[$field] = 'too_long';
            }
        }

        return [$names, $errors];
    }
}
