<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/** Error codes of product management (Story 3); values are the codes of spec 4.0. */
enum ProductError: string
{
    case NotFound = 'NotFound';
    case ValidationFailed = 'ValidationFailed';
    case ProductUnavailable = 'ProductUnavailable';
}
