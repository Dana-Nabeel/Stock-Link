<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/** A supplier's product (Story 3). The price is a decimal string with two places, as stored. */
final readonly class Product
{
    public function __construct(
        public int $id,
        public string $name,
        public int $categoryId,
        public string $unit,
        public string $price,
        public int $stockQuantity,
        public bool $isActive,
    ) {}

    /** @return array{name: string, category_id: int, unit: string, price: string, stock_quantity: int} */
    public function fields(): array
    {
        return [
            'name' => $this->name,
            'category_id' => $this->categoryId,
            'unit' => $this->unit,
            'price' => $this->price,
            'stock_quantity' => $this->stockQuantity,
        ];
    }
}
