<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/** Error codes of the registration use cases; values are the codes of spec 4.0. */
enum IdentityError: string
{
    case ValidationFailed = 'ValidationFailed';
    case LinkExpired = 'LinkExpired';
}
