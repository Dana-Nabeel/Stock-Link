<?php

namespace App\Http\Controllers\Ordering;

use App\Domain\Ordering\AddToCart;
use App\Domain\Ordering\CartError;
use App\Domain\Ordering\ChangeCartLine;
use App\Domain\Ordering\RemoveCartLine;
use App\Domain\Shared\Result;
use App\Http\ApiResponse;
use App\Infrastructure\Ordering\Queries\CartContents;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Story 5, store owner only: read the cart, add a product, change a line's quantity, remove a line. The store is always
 * the logged-in user's; a `store_id` or a price in the body is ignored. A line id that is not a whole number, or a line
 * of another store, is NotFound.
 */
final class CartController
{
    public function show(Request $request, CartContents $cart): JsonResponse
    {
        return new JsonResponse($cart->forStore(self::store($request)));
    }

    public function add(Request $request, AddToCart $add): JsonResponse
    {
        $result = $add(self::store($request), $request->json('product_id'), $request->json('quantity'));

        return $result->ok ? ApiResponse::success('CartLineAdded', 200, 'ordering') : self::failure($result);
    }

    public function change(Request $request, string $line, ChangeCartLine $change): JsonResponse
    {
        if (! ctype_digit($line)) {
            return ApiResponse::error('NotFound', 404);
        }
        $result = $change(self::store($request), (int) $line, $request->json('quantity'));

        return $result->ok ? ApiResponse::success('CartLineChanged', 200, 'ordering') : self::failure($result);
    }

    public function remove(Request $request, string $line, RemoveCartLine $remove): JsonResponse
    {
        if (! ctype_digit($line)) {
            return ApiResponse::error('NotFound', 404);
        }
        $result = $remove(self::store($request), (int) $line);

        return $result->ok ? ApiResponse::success('CartLineRemoved', 200, 'ordering') : self::failure($result);
    }

    /** @param  Result<mixed, CartError>  $result */
    private static function failure(Result $result): JsonResponse
    {
        return match ($result->error) {
            CartError::ValidationFailed => ApiResponse::validationFailed($result->details['errors'], 'ordering.fields'),
            CartError::ProductUnavailable => ApiResponse::error('ProductUnavailable', 409),
            CartError::InsufficientStock => ApiResponse::error('InsufficientStock', 409, $result->details),
            default => ApiResponse::error('NotFound', 404),
        };
    }

    private static function store(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }
}
