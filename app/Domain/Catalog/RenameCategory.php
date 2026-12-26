<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Catalog\Ports\CategoryRepository;
use App\Domain\Shared\Ports\AuditLog;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/**
 * AC 12.2, 12.3, 12.5: the administrator renames a category. Its id stays, so its products keep it; an unchanged
 * name writes no audit entry.
 */
final readonly class RenameCategory
{
    public function __construct(
        private CategoryRepository $categories,
        private AuditLog $audit,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, CategoryError> */
    public function __invoke(int $administratorId, int $categoryId, ?string $nameAr, ?string $nameEn): Result
    {
        return $this->unitOfWork->run(function () use ($administratorId, $categoryId, $nameAr, $nameEn): Result {
            $category = $this->categories->find($categoryId);
            if ($category === null) {
                return Result::fail(CategoryError::NotFound);
            }

            [$names, $errors] = CategoryName::check($nameAr, $nameEn);
            if ($errors !== []) {
                return Result::fail(CategoryError::ValidationFailed, ['errors' => $errors]);
            }

            $arKey = CategoryName::key($names['name_ar']);
            $enKey = CategoryName::key($names['name_en']);
            $taken = $this->categories->takenName($arKey, $enKey, $categoryId);
            if ($taken !== null) {
                return Result::fail(CategoryError::CategoryNameTaken, ['field' => $taken]);
            }

            $old = ['name_ar' => $category->nameAr, 'name_en' => $category->nameEn];
            if ($old === $names) {
                return Result::ok();
            }

            if (! $this->categories->rename($categoryId, $names['name_ar'], $names['name_en'], $arKey, $enKey)) {
                return Result::fail(CategoryError::CategoryNameTaken);
            }

            $this->audit->record($administratorId, 'category.renamed', 'category', $categoryId, $old, $names);

            return Result::ok();
        });
    }
}
