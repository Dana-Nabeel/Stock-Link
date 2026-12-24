<?php

declare(strict_types=1);

namespace App\Domain\Identity;

enum EmailLinkPurpose: string
{
    case VerifyEmail = 'verify_email';
    case Reapply = 'reapply';
}
