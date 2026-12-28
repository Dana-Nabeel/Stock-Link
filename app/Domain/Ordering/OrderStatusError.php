<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** Error codes of a supplier's status change (Story 7); values are the codes of spec 4.0. */
enum OrderStatusError: string
{
    case NotFound = 'NotFound';
    case OrderExpired = 'OrderExpired';
    case InvalidTransition = 'InvalidTransition';
    case ValidationFailed = 'ValidationFailed';
    case InsufficientStock = 'InsufficientStock';
}
