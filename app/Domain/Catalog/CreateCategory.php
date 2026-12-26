<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Catalog\Ports\CategoryRepository;
use App\Domain\Shared\Ports\AuditLog;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/** AC 12.1, 12.2, 12.5: the administrator adds an active category; checks run names, limit, then duplicates. */
final readonly class CreateCategory
{
    public function __construct(
        private CategoryRepository $categories,
        private AuditLog $audit,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<int, CategoryError> */
    public function __invoke(int $administratorId, ?string $nameAr, ?string $nameEn): Result
    {
        [$names, $errors] = CategoryName::check($nameAr, $nameEn);
        if ($errors !== []) {
            return Result::fail(CategoryError::ValidationFailed, ['errors' => $errors]);
        }

        return $this->unitOfWork->run(function () use ($administratorId, $names): Result {
            if ($this->categories->count() >= Category::LIMIT) {
                return Result::fail(CategoryError::CategoryLimitReached);
            }

            $arKey = CategoryName::key($names['name_ar']);
            $enKey = CategoryName::key($names['name_en']);
            $taken = $this->categories->takenName($arKey, $enKey);
            if ($taken !== null) {
                return Result::fail(CategoryError::CategoryNameTaken, ['field' => $taken]);
            }

            $id = $this->categories->create($names['name_ar'], $names['name_en'], $arKey, $enKey);
            if ($id === null) {
                return Result::fail(CategoryError::CategoryNameTaken);
            }

            $this->audit->record($administratorId, 'category.created', 'category', $id, [], $names);

            return Result::ok($id);
        });
    }
}
