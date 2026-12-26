<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Catalog\Ports\CategoryRepository;
use App\Domain\Shared\Ports\AuditLog;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/**
 * AC 12.4: the administrator deactivates a category. Suppliers no longer see it in the list; products that have it
 * keep it. Deactivating an inactive category changes nothing and writes no audit entry.
 */
final readonly class DeactivateCategory
{
    public function __construct(
        private CategoryRepository $categories,
        private AuditLog $audit,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, CategoryError> */
    public function __invoke(int $administratorId, int $categoryId): Result
    {
        return $this->unitOfWork->run(function () use ($administratorId, $categoryId): Result {
            $category = $this->categories->find($categoryId);
            if ($category === null) {
                return Result::fail(CategoryError::NotFound);
            }
            if (! $category->isActive) {
                return Result::ok();
            }

            $this->categories->deactivate($categoryId);
            $this->audit->record($administratorId, 'category.deactivated', 'category', $categoryId,
                ['is_active' => true], ['is_active' => false]);

            return Result::ok();
        });
    }
}
