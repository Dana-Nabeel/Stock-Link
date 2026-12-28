<?php

namespace App\Http\Controllers\Ordering;

use App\Http\ApiResponse;
use App\Infrastructure\Ordering\Queries\OrderDetails;
use App\Infrastructure\Ordering\Queries\OrderHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Story 8, store owner only: the logged-in store's orders, and one order with its lines and timeline. */
final class OrderHistoryController
{
    use ReadsOrderRequest;

    public function index(Request $request, OrderHistory $orders): JsonResponse
    {
        return new JsonResponse($orders->page(self::user($request), self::page($request)));
    }

    public function show(Request $request, string $order, OrderDetails $details): JsonResponse
    {
        $found = $details->find(self::id($order), self::user($request));

        return $found === null ? ApiResponse::error('NotFound', 404) : new JsonResponse($found);
    }
}
