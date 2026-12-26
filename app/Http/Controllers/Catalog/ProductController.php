<?php

namespace App\Http\Controllers\Catalog;

use App\Domain\Catalog\CreateProduct;
use App\Domain\Catalog\DeactivateProduct;
use App\Domain\Catalog\ProductError;
use App\Domain\Catalog\UpdateProduct;
use App\Domain\Shared\Result;
use App\Http\ApiResponse;
use App\Infrastructure\Catalog\Queries\SupplierProducts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Story 3, supplier only: the supplier's product list, add, edit and deactivate. The supplier is always the logged-in
 * user; a `supplier_id` in the body is ignored. A product id that is not a whole number is NotFound like any other.
 */
final class ProductController
{
    private const array FIELDS = ['name', 'category_id', 'unit', 'price', 'stock_quantity'];

    public function index(Request $request, SupplierProducts $products): JsonResponse
    {
        $page = $request->query('page', '1');

        return new JsonResponse($products->page(self::supplier($request), is_string($page) && ctype_digit($page) ? (int) $page : 1));
    }

    public function store(Request $request, CreateProduct $create): JsonResponse
    {
        $result = $create(self::supplier($request), self::input($request));

        return $result->ok
            ? ApiResponse::success('ProductCreated', 201, 'catalog', ['id' => $result->value])
            : self::failure($result);
    }

    public function update(Request $request, string $product, UpdateProduct $update): JsonResponse
    {
        if (! ctype_digit($product)) {
            return ApiResponse::error('NotFound', 404);
        }
        $result = $update(self::supplier($request), (int) $product, self::input($request));

        return $result->ok ? ApiResponse::success('ProductUpdated', 200, 'catalog') : self::failure($result);
    }

    public function deactivate(Request $request, string $product, DeactivateProduct $deactivate): JsonResponse
    {
        if (! ctype_digit($product)) {
            return ApiResponse::error('NotFound', 404);
        }
        $result = $deactivate(self::supplier($request), (int) $product);

        return $result->ok ? ApiResponse::success('ProductDeactivated', 200, 'catalog') : self::failure($result);
    }

    /** @param  Result<mixed, ProductError>  $result */
    private static function failure(Result $result): JsonResponse
    {
        return match ($result->error) {
            ProductError::ValidationFailed => ApiResponse::validationFailed($result->details['errors'], 'catalog.fields'),
            ProductError::ProductUnavailable => ApiResponse::error('ProductUnavailable', 409),
            default => ApiResponse::error('NotFound', 404),
        };
    }

    /** @return array<string, mixed> only the product fields the body names */
    private static function input(Request $request): array
    {
        return array_intersect_key($request->json()->all(), array_flip(self::FIELDS));
    }

    private static function supplier(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }
}
