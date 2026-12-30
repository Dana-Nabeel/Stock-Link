<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/** Error codes of deactivating and reactivating an account (Story 11); values are the codes of spec 4.0. */
enum AccountError: string
{
    case NotFound = 'NotFound';
    case CannotDeactivateAdmin = 'CannotDeactivateAdmin';
    case NotApproved = 'NotApproved';
    case AlreadySuspended = 'AlreadySuspended';
    case AlreadyActive = 'AlreadyActive';
}
