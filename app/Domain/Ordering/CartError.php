<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** Error codes of the cart (Story 5); values are the codes of spec 4.0. */
enum CartError: string
{
    case NotFound = 'NotFound';
    case ValidationFailed = 'ValidationFailed';
    case ProductUnavailable = 'ProductUnavailable';
    case InsufficientStock = 'InsufficientStock';
}
