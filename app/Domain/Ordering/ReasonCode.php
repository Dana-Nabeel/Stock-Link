<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** Why a status change happened, when it needs a reason (domain model, glossary). */
enum ReasonCode: string
{
    case SupplierReason = 'supplier_reason';
    case Expired = 'expired';
    case SupplierDeactivated = 'supplier_deactivated';
    case StoreDeactivated = 'store_deactivated';
}
