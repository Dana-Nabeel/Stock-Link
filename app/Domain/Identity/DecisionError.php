<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/** Error codes of a registration decision (Story 14); values are the codes of spec 4.0. */
enum DecisionError: string
{
    case NotFound = 'NotFound';
    case NotPending = 'NotPending';
    case ValidationFailed = 'ValidationFailed';
}
