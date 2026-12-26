<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Ports;

use App\Domain\Catalog\Category;

interface CategoryRepository
{
    /** The number of categories; inside a write it also holds the lock that keeps the 500 limit exact. */
    public function count(): int;

    public function find(int $id): ?Category;

    /** 'name_ar' or 'name_en' when another category already has that key, else null. */
    public function takenName(string $arKey, string $enKey, ?int $exceptId = null): ?string;

    /** The new id, or null when a unique index rejected the keys (a concurrent create won). */
    public function create(string $nameAr, string $nameEn, string $arKey, string $enKey): ?int;

    /** False when a unique index rejected the keys. */
    public function rename(int $id, string $nameAr, string $nameEn, string $arKey, string $enKey): bool;

    public function deactivate(int $id): void;
}
