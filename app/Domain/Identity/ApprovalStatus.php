<?php

declare(strict_types=1);

namespace App\Domain\Identity;

enum ApprovalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
