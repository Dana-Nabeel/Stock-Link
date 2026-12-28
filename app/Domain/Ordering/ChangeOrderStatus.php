<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use App\Domain\Ordering\Ports\OrderNotifier;
use App\Domain\Ordering\Ports\OrderRepository;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;
use App\Domain\Shared\Text;

/**
 * Story 7: the supplier confirms, rejects, marks ready or completes an order addressed to it. The checks run in this
 * order: the order is the supplier's, it has not expired, the step exists, the reason of a rejection, the stock.
 * Confirming takes the stock in the same transaction, so a shortage leaves the order pending (AC 7.10).
 */
final readonly class ChangeOrderStatus
{
    public const int REASON_MAX = 500;

    public function __construct(
        private OrderRepository $orders,
        private OrderNotifier $notifier,
        private OrderExpiry $expiry,
        private Clock $clock,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<null, OrderStatusError> */
    public function __invoke(int $supplierUserId, int $orderId, OrderStatus $to, mixed $reason = null): Result
    {
        $expired = false;
        $result = $this->unitOfWork->run(function () use ($supplierUserId, $orderId, $to, $reason, &$expired): Result {
            $now = $this->clock->now();
            $order = $this->orders->findForSupplier($orderId, $supplierUserId);
            if ($order === null) {
                return Result::fail(OrderStatusError::NotFound);
            }
            if (OrderExpiry::isDue($order, $now)) {
                // The cancellation is kept, so this is not an error for the transaction.
                $expired = $this->expiry->cancel($order, $now);

                return $expired ? Result::ok() : Result::fail(OrderStatusError::InvalidTransition);
            }
            // Cancelling is for the system and the administrator, never for the supplier (domain model, section 4).
            if ($to === OrderStatus::Cancelled || ! $order->status->canTransitionTo($to)) {
                return Result::fail(OrderStatusError::InvalidTransition);
            }

            return $this->move($order, $to, $reason, $now);
        });

        return $expired ? Result::fail(OrderStatusError::OrderExpired) : $result;
    }

    /** @return Result<null, OrderStatusError> */
    private function move(IncomingOrder $order, OrderStatus $to, mixed $reason, \DateTimeImmutable $now): Result
    {
        $change = new StatusChange($to, $order->supplierUserId, $now);
        if ($to === OrderStatus::Rejected) {
            $problem = self::reasonProblem($reason);
            if ($problem !== null) {
                return Result::fail(OrderStatusError::ValidationFailed, ['errors' => ['reason' => $problem]]);
            }
            $change = new StatusChange($to, $order->supplierUserId, $now, ReasonCode::SupplierReason, Text::clean($reason));
        }
        if (! $this->orders->changeStatus($order, $change)) {
            return Result::fail(OrderStatusError::InvalidTransition);
        }
        $shortages = $to === OrderStatus::Confirmed ? $this->orders->takeStock($order->id) : [];
        if ($shortages !== []) {
            return Result::fail(OrderStatusError::InsufficientStock, ['lines' => array_map(fn (StockShortage $line) => [
                'product_id' => $line->productId,
                'name' => $line->name,
                'stock' => $line->stock,
                'quantity' => $line->quantity,
            ], $shortages)]);
        }
        $this->notifier->statusChanged($order->storeUserId, $order, $change);

        return Result::ok();
    }

    /** AC 7.6 and spec 4.1: a rejection needs a reason text of 1–500 characters after trimming. */
    private static function reasonProblem(mixed $reason): ?string
    {
        $reason ??= '';

        // PostgreSQL text cannot hold a null character.
        return match (true) {
            ! is_string($reason) || str_contains($reason, "\0") => 'invalid',
            Text::isBlank($reason) => 'blank',
            Text::length(Text::clean($reason)) > self::REASON_MAX => 'too_long',
            default => null,
        };
    }
}
