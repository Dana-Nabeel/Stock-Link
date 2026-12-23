<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Shared\Text;

/**
 * Field rules shared by registration and re-application (AC 13.12, 13.18, 13.19; spec 4.1 size limits).
 * Every invalid field is collected; nothing stops at the first error.
 */
final class ApplicationRules
{
    public const int PASSWORD_MIN = 8;

    public const int NAME_MAX = 120;

    public const int BUSINESS_NAME_MAX = 150;

    public const int PHONE_MAX = 20;

    public const int LICENSE_MAX = 50;

    /** @return array<string, string> field => reason (blank, too_long, too_short, mismatch, required) */
    public static function check(
        string $name,
        string $password,
        string $passwordConfirmation,
        string $businessName,
        ?string $licenseNumber,
        string $phone,
        bool $licenseRequired,
    ): array {
        $errors = [];

        self::text($errors, 'name', $name, self::NAME_MAX);

        if (Text::length($password) < self::PASSWORD_MIN) {
            $errors['password'] = 'too_short';
        } elseif (! hash_equals($password, $passwordConfirmation)) {
            $errors['password'] = 'mismatch';
        }

        self::text($errors, 'business_name', $businessName, self::BUSINESS_NAME_MAX);

        $license = $licenseNumber === null ? '' : $licenseNumber;
        if (Text::isBlank($license)) {
            if ($licenseRequired) {
                $errors['license_number'] = 'required';
            }
        } elseif (Text::length(Text::clean($license)) > self::LICENSE_MAX) {
            $errors['license_number'] = 'too_long';
        }

        self::text($errors, 'phone', $phone, self::PHONE_MAX);

        return $errors;
    }

    /** The stored form of an optional licence: trimmed, or null when blank. */
    public static function license(?string $licenseNumber): ?string
    {
        return $licenseNumber === null || Text::isBlank($licenseNumber) ? null : Text::clean($licenseNumber);
    }

    /** @param array<string, string> $errors */
    private static function text(array &$errors, string $field, string $value, int $max): void
    {
        if (Text::isBlank($value)) {
            $errors[$field] = 'blank';
        } elseif (Text::length(Text::clean($value)) > $max) {
            $errors[$field] = 'too_long';
        }
    }
}
