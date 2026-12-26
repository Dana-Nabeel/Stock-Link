<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/** Error codes of category management (Story 12); values are the codes of spec 4.0. */
enum CategoryError: string
{
    case NotFound = 'NotFound';
    case ValidationFailed = 'ValidationFailed';
    case CategoryNameTaken = 'CategoryNameTaken';
    case CategoryLimitReached = 'CategoryLimitReached';
}
