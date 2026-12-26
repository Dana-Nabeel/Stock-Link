<?php

namespace App\Http\Controllers\Catalog;

use App\Domain\Catalog\CategoryError;
use App\Domain\Catalog\CreateCategory;
use App\Domain\Catalog\DeactivateCategory;
use App\Domain\Catalog\RenameCategory;
use App\Domain\Shared\Result;
use App\Http\ApiResponse;
use App\Infrastructure\Catalog\Queries\Categories;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Story 12: every logged-in user reads the active categories; the administrator lists, creates, renames, deactivates. */
final class CategoryController
{
    public function active(Categories $categories): JsonResponse
    {
        return new JsonResponse(['items' => $categories->active()]);
    }

    public function index(Categories $categories): JsonResponse
    {
        return new JsonResponse(['items' => $categories->all()]);
    }

    public function store(Request $request, CreateCategory $create): JsonResponse
    {
        $result = $create(self::administrator($request), self::text($request, 'name_ar'), self::text($request, 'name_en'));

        return self::answer($result, 'CategoryCreated', 201);
    }

    public function update(Request $request, string $category, RenameCategory $rename): JsonResponse
    {
        if (! ctype_digit($category)) {
            return ApiResponse::error('NotFound', 404);
        }

        return self::answer($rename(self::administrator($request), (int) $category,
            self::text($request, 'name_ar'), self::text($request, 'name_en')), 'CategoryRenamed');
    }

    public function deactivate(Request $request, string $category, DeactivateCategory $deactivate): JsonResponse
    {
        if (! ctype_digit($category)) {
            return ApiResponse::error('NotFound', 404);
        }

        return self::answer($deactivate(self::administrator($request), (int) $category), 'CategoryDeactivated');
    }

    /** @param  Result<mixed, CategoryError>  $result */
    private static function answer(Result $result, string $success, int $status = 200): JsonResponse
    {
        return match ($result->error) {
            null => ApiResponse::success($success, $status, 'catalog'),
            CategoryError::NotFound => ApiResponse::error('NotFound', 404),
            CategoryError::ValidationFailed => ApiResponse::validationFailed($result->details['errors']),
            CategoryError::CategoryNameTaken => ApiResponse::error('CategoryNameTaken', 409, $result->details),
            CategoryError::CategoryLimitReached => ApiResponse::error('CategoryLimitReached', 409),
        };
    }

    private static function text(Request $request, string $field): ?string
    {
        $value = $request->json($field);

        return is_string($value) ? $value : null;
    }

    private static function administrator(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }
}
