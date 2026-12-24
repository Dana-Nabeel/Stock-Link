<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/** Error codes of login (Story 1); values are the codes of spec 4.0. */
enum LoginError: string
{
    case ValidationFailed = 'ValidationFailed';
    case InvalidCredentials = 'InvalidCredentials';
    case AccountLocked = 'AccountLocked';
    case NotApproved = 'NotApproved';
    case AccountSuspended = 'AccountSuspended';
}
