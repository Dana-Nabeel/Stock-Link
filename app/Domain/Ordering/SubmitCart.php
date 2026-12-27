<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use App\Domain\Ordering\Ports\CartRepository;
use App\Domain\Ordering\Ports\SubmissionLimiter;
use App\Domain\Ordering\Ports\SubmissionRepository;
use App\Domain\Ordering\Ports\SupplierNotifier;
use App\Domain\Shared\Money;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/**
 * Story 6: the store owner submits the cart once and each supplier gets its own order. The checks run in the order of
 * the spec: key present, key already used, cart empty, cart changed, create. The store's lock makes two submissions of
 * one store run one after the other, so a key that is used twice at once still creates one set of orders (AC 6.7).
 */
final readonly class SubmitCart
{
    public function __construct(
        private CartRepository $cart,
        private SubmissionRepository $submissions,
        private SubmissionLimiter $limiter,
        private SupplierNotifier $suppliers,
        private Clock $clock,
        private UnitOfWork $unitOfWork,
    ) {}

    /** @return Result<Submission, SubmitError> */
    public function __invoke(int $storeUserId, ?string $key, mixed $noteInput): Result
    {
        if ($key === null || $key === '') {
            return Result::fail(SubmitError::IdempotencyKeyRequired);
        }
        $note = OrderNote::from($noteInput);
        $errors = array_filter(['idempotency_key' => IdempotencyKey::reason($key), 'note' => $note->reason]);
        if ($errors !== []) {
            return Result::fail(SubmitError::ValidationFailed, ['errors' => $errors]);
        }

        // Counted outside the transaction, so a refused submission still counts; a used key does not (spec 4.1).
        if ($this->submissions->find($storeUserId, $key) === null) {
            $wait = $this->limiter->secondsToWait($storeUserId);
            if ($wait !== null) {
                return Result::fail(SubmitError::RateLimited, ['retry_after' => $wait]);
            }
        }

        $changes = [];
        $result = $this->unitOfWork->run(function () use ($storeUserId, $key, $note, &$changes): Result {
            $storeId = $this->cart->lockStore($storeUserId);
            $used = $this->submissions->find($storeUserId, $key);
            if ($used !== null) {
                return $used->noteHash === $note->hash()
                    ? Result::ok($used)
                    : Result::fail(SubmitError::IdempotencyKeyReused);
            }
            $lines = $this->submissions->lines($storeId);
            if ($lines === []) {
                return Result::fail(SubmitError::CartEmpty);
            }
            $changes = $this->bringUpToDate($lines);
            if ($changes !== []) {
                // Not an error for the transaction: the refreshed cart is kept (domain invariant 15).
                return Result::ok(null);
            }

            return $this->place($storeId, $storeUserId, $key, $note, $lines);
        });

        return $changes === [] ? $result : Result::fail(SubmitError::CartChanged, ['changes' => $changes]);
    }

    /**
     * AC 6.9–6.11: refreshes changed prices, removes unavailable lines and lists every difference. A line whose price
     * and stock both changed is listed twice; one above the stock stays for the store owner to fix.
     *
     * @param  list<SubmissionLine>  $lines
     * @return list<array<string, int|string>>
     */
    private function bringUpToDate(array $lines): array
    {
        $changes = [];
        foreach ($lines as $line) {
            $named = ['line_id' => $line->id, 'product_id' => $line->productId, 'name' => $line->name];
            if (! $line->available) {
                $this->cart->remove($line->id);
                $changes[] = $named + ['change' => 'unavailable'];

                continue;
            }
            if ($line->price !== $line->priceSeen) {
                $this->submissions->refreshPrice($line->id, $line->price);
                $changes[] = $named + ['change' => 'price_changed', 'old_price' => $line->priceSeen, 'new_price' => $line->price];
            }
            if ($line->quantity > $line->stock) {
                $changes[] = $named + ['change' => 'insufficient_stock', 'stock' => $line->stock, 'quantity' => $line->quantity];
            }
        }

        return $changes;
    }

    /**
     * @param  non-empty-list<SubmissionLine>  $lines
     * @return Result<Submission, SubmitError>
     */
    private function place(int $storeId, int $storeUserId, string $key, OrderNote $note, array $lines): Result
    {
        $bySupplier = [];
        foreach ($lines as $line) {
            $bySupplier[$line->supplierId][] = $line;
        }
        ksort($bySupplier);

        $now = $this->clock->now();
        $number = $this->submissions->reserveReferences(OrderReference::day($now), count($bySupplier));
        if ($number === null) {
            return Result::fail(SubmitError::ReferenceSequenceExhausted);
        }

        $orders = [];
        foreach ($bySupplier as $supplierId => $supplierLines) {
            $orders[] = self::order($supplierId, OrderReference::of($now, $number++), $supplierLines);
        }
        $placed = $this->submissions->create(new NewSubmission($storeId, $storeUserId, $key, $note->hash(),
            $note->text === '' ? null : $note->text, $now, $orders));
        $this->submissions->emptyCart($storeId);
        foreach ($placed as $order) {
            $this->suppliers->orderSubmitted($order);
        }

        return Result::ok(new Submission($note->hash(), $placed, false));
    }

    /** @param  list<SubmissionLine>  $lines */
    private static function order(int $supplierId, string $reference, array $lines): NewOrder
    {
        $total = 0;
        $orderLines = [];
        foreach ($lines as $line) {
            $cents = Money::cents($line->price) * $line->quantity;
            $total += $cents;
            $orderLines[] = new NewOrderLine($line->productId, $line->quantity, $line->price, Money::format($cents));
        }

        return new NewOrder($supplierId, $reference, Money::format($total), $orderLines);
    }
}
