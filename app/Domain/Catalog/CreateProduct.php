<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Catalog\Ports\CategoryRepository;
use App\Domain\Catalog\Ports\ProductRepository;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/** AC 3.1–3.3: the supplier adds an active product in an active category. */
final readonly class CreateProduct
{
    public function __construct(
        private ProductRepository $products,
        private CategoryRepository $categories,
        private UnitOfWork $unitOfWork,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return Result<int, ProductError>
     */
    public function __invoke(int $supplierUserId, array $input): Result
    {
        return $this->unitOfWork->run(function () use ($supplierUserId, $input): Result {
            [$fields, $errors] = ProductFields::check($input);
            if (! isset($errors['category_id']) && $this->categories->find($fields['category_id'])?->isActive !== true) {
                $errors['category_id'] = 'unavailable';
            }
            if ($errors !== []) {
                return Result::fail(ProductError::ValidationFailed, ['errors' => self::ordered($errors)]);
            }

            return Result::ok($this->products->create($supplierUserId, $fields));
        });
    }

    /**
     * Field reasons in form order.
     *
     * @param  array<string, string>  $errors
     * @return array<string, string>
     */
    public static function ordered(array $errors): array
    {
        $order = ['name', 'category_id', 'unit', 'price', 'stock_quantity'];

        return array_filter(array_merge(array_fill_keys($order, null), $errors), fn (?string $reason) => $reason !== null);
    }
}
