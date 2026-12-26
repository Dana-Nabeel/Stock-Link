<?php

namespace App\Http\Controllers\Catalog;

use App\Http\ApiResponse;
use App\Infrastructure\Catalog\Queries\AvailableProducts;
use App\Infrastructure\Catalog\Queries\StoreDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Story 4, store owner only: the supplier directory and one supplier's catalog. Only `page` is read from the query
 * string; a supplier the store may not see, or an id that is not a whole number, is NotFound.
 */
final class BrowseController
{
    public function directory(Request $request, StoreDirectory $directory): JsonResponse
    {
        return new JsonResponse($directory->page(self::page($request)));
    }

    public function catalog(Request $request, string $supplier, StoreDirectory $directory, AvailableProducts $products): JsonResponse
    {
        $found = ctype_digit($supplier) ? $directory->find((int) $supplier) : null;
        if ($found === null) {
            return ApiResponse::error('NotFound', 404);
        }

        return new JsonResponse(['supplier' => $found] + $products->page($found['id'], self::page($request)));
    }

    /** A page past any possible list (more than 9 digits) is out of range like page 0: an empty page. */
    private static function page(Request $request): int
    {
        $page = $request->query('page', '1');
        if (! is_string($page) || ! ctype_digit($page)) {
            return 1;
        }

        return strlen(ltrim($page, '0')) > 9 ? 0 : (int) $page;
    }
}
