<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use DateTimeImmutable;

/** An order as its supplier acts on it, with the two users who are told about its changes. */
final readonly class IncomingOrder
{
    public function __construct(
        public int $id,
        public string $reference,
        public OrderStatus $status,
        public DateTimeImmutable $createdAt,
        public int $storeUserId,
        public int $supplierUserId,
    ) {}
}
