<?php

namespace App\Http\Controllers\Ordering;

use App\Domain\Ordering\ChangeOrderStatus;
use App\Domain\Ordering\OrderStatus;
use App\Domain\Ordering\OrderStatusError;
use App\Http\ApiResponse;
use App\Infrastructure\Ordering\Queries\IncomingOrderDetails;
use App\Infrastructure\Ordering\Queries\IncomingOrders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Stories 7 and 15, supplier only: the orders addressed to the logged-in supplier, one order's details, and its status
 * changes. An order of another supplier, or an id that is not a possible one, is NotFound.
 */
final class IncomingOrderController
{
    use ReadsOrderRequest;

    public function __construct(private readonly ChangeOrderStatus $change) {}

    public function index(Request $request, IncomingOrders $orders): JsonResponse
    {
        return new JsonResponse($orders->page(self::user($request), self::page($request)));
    }

    public function show(Request $request, string $order, IncomingOrderDetails $details): JsonResponse
    {
        $found = $details->find(self::id($order), self::user($request));

        return $found === null ? ApiResponse::error('NotFound', 404) : new JsonResponse($found);
    }

    public function confirm(Request $request, string $order): JsonResponse
    {
        return $this->move($request, $order, OrderStatus::Confirmed, 'OrderConfirmed');
    }

    public function reject(Request $request, string $order): JsonResponse
    {
        return $this->move($request, $order, OrderStatus::Rejected, 'OrderRejected');
    }

    public function ready(Request $request, string $order): JsonResponse
    {
        return $this->move($request, $order, OrderStatus::Ready, 'OrderReady');
    }

    public function complete(Request $request, string $order): JsonResponse
    {
        return $this->move($request, $order, OrderStatus::Completed, 'OrderCompleted');
    }

    private function move(Request $request, string $order, OrderStatus $to, string $success): JsonResponse
    {
        $result = ($this->change)(self::user($request), self::id($order), $to, $request->json('reason'));

        return match ($result->error) {
            null => ApiResponse::success($success, 200, 'ordering'),
            OrderStatusError::NotFound => ApiResponse::error('NotFound', 404),
            OrderStatusError::OrderExpired => ApiResponse::error('OrderExpired', 409),
            OrderStatusError::InvalidTransition => ApiResponse::error('InvalidTransition', 409),
            OrderStatusError::ValidationFailed => ApiResponse::validationFailed($result->details['errors'], 'ordering.status_fields'),
            OrderStatusError::InsufficientStock => ApiResponse::error('InsufficientStock', 409, $result->details),
        };
    }
}
