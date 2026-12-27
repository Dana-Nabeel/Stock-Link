<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use DateTimeImmutable;

/** Everything one successful submit stores: the key with the note's hash, and one order per supplier. */
final readonly class NewSubmission
{
    /** @param  list<NewOrder>  $orders */
    public function __construct(
        public int $storeId,
        public int $storeUserId,
        public string $key,
        public string $noteHash,
        public ?string $note,
        public DateTimeImmutable $at,
        public array $orders,
    ) {}
}
