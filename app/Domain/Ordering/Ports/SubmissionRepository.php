<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Ports;

use App\Domain\Ordering\NewSubmission;
use App\Domain\Ordering\PlacedOrder;
use App\Domain\Ordering\Submission;
use App\Domain\Ordering\SubmissionLine;

/** A store's submissions and what they need from its cart. The caller holds the store's lock (CartRepository). */
interface SubmissionRepository
{
    /** The store's earlier submission with that key, or null. */
    public function find(int $storeUserId, string $key): ?Submission;

    /**
     * The cart beside the products as they are now, in product id order. The products, and what decides whether they
     * are available, stay locked against changes until the transaction ends (threat model 6, "Tampering").
     *
     * @return list<SubmissionLine>
     */
    public function lines(int $storeId): array;

    /** The cart line now shows this price (AC 6.9). */
    public function refreshPrice(int $lineId, string $price): void;

    /** Takes the day's next `$count` numbers and returns the first, or null when they would pass 999,999. */
    public function reserveReferences(string $day, int $count): ?int;

    /**
     * Stores the submission with its orders, their lines and their first status change.
     *
     * @return list<PlacedOrder>
     */
    public function create(NewSubmission $submission): array;

    public function emptyCart(int $storeId): void;
}
