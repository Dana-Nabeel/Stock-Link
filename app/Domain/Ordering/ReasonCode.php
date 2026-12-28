<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** Why a status change happened, when it needs a reason (domain model, glossary). Story 11 adds the deactivations. */
enum ReasonCode: string
{
    case SupplierReason = 'supplier_reason';
    case Expired = 'expired';
}
