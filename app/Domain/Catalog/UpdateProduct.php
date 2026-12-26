<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Catalog\Ports\CategoryRepository;
use App\Domain\Catalog\Ports\ProductRepository;
use App\Domain\Shared\Ports\AuditLog;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/**
 * AC 3.3, 3.4, 3.6 and 12.4: the supplier edits one of its products. Fields left out keep their value; a new category
 * must be active, while a product may keep a category that was deactivated. A price change writes one audit entry.
 */
final readonly class UpdateProduct
{
    public function __construct(
        private ProductRepository $products,
        private CategoryRepository $categories,
        private AuditLog $audit,
        private UnitOfWork $unitOfWork,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return Result<null, ProductError>
     */
    public function __invoke(int $supplierUserId, int $productId, array $input): Result
    {
        return $this->unitOfWork->run(function () use ($supplierUserId, $productId, $input): Result {
            $product = $this->products->findOwned($supplierUserId, $productId);
            if ($product === null) {
                return Result::fail(ProductError::NotFound);
            }

            $current = $product->fields();
            [$fields, $errors] = ProductFields::check(array_merge($current, array_intersect_key($input, $current)));
            $categoryChanged = ! isset($errors['category_id']) && $fields['category_id'] !== $product->categoryId;
            if ($categoryChanged && $this->categories->find($fields['category_id'])?->isActive !== true) {
                $errors['category_id'] = 'unavailable';
            }
            if ($errors !== []) {
                return Result::fail(ProductError::ValidationFailed, ['errors' => CreateProduct::ordered($errors)]);
            }

            if ($fields !== $current) {
                $this->products->update($productId, $fields);
            }
            if ($fields['price'] !== $product->price) {
                $this->audit->record($supplierUserId, 'product.price_changed', 'product', $productId,
                    ['price' => $product->price], ['price' => $fields['price']]);
            }

            return Result::ok(null);
        });
    }
}
