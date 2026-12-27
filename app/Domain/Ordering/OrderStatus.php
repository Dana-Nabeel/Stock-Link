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
}
