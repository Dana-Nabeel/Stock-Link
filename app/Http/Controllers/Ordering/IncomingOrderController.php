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
    public function __construct(private readonly ChangeOrderStatus $change) {}

    public function index(Request $request, IncomingOrders $orders): JsonResponse
    {
        return new JsonResponse($orders->page(self::supplier($request), self::page($request)));
    }

    public function show(Request $request, string $order, IncomingOrderDetails $details): JsonResponse
    {
        $found = $details->find(self::id($order), self::supplier($request));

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
        $result = ($this->change)(self::supplier($request), self::id($order), $to, $request->json('reason'));

        return match ($result->error) {
            null => ApiResponse::success($success, 200, 'ordering'),
            OrderStatusError::NotFound => ApiResponse::error('NotFound', 404),
            OrderStatusError::OrderExpired => ApiResponse::error('OrderExpired', 409),
            OrderStatusError::InvalidTransition => ApiResponse::error('InvalidTransition', 409),
            OrderStatusError::ValidationFailed => ApiResponse::validationFailed($result->details['errors'], 'ordering.status_fields'),
            OrderStatusError::InsufficientStock => ApiResponse::error('InsufficientStock', 409, $result->details),
        };
    }

    /** 0, which is no order, for a text that is not a whole number. */
    private static function id(string $order): int
    {
        return ctype_digit($order) ? (int) $order : 0;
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

    private static function supplier(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }
}
