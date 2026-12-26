<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/** An administrator-managed product class with an Arabic and an English display name. */
final readonly class Category
{
    public const int LIMIT = 500;

    public function __construct(
        public int $id,
        public string $nameAr,
        public string $nameEn,
        public bool $isActive,
    ) {}
}
