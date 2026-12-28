<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** The order state machine's statuses (domain model, section 4). A submission creates `pending` orders. */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Ready = 'ready';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    /** The arrows of the state machine, whoever may follow them (domain invariant 20). */
    public function canTransitionTo(self $to): bool
    {
        return in_array($to, match ($this) {
            self::Pending => [self::Confirmed, self::Rejected, self::Cancelled],
            self::Confirmed => [self::Ready, self::Cancelled],
            self::Ready => [self::Completed, self::Cancelled],
            self::Completed, self::Rejected, self::Cancelled => [],
        }, true);
    }
}
