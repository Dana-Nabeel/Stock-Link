<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

/** Error codes of a submission (Story 6); values are the codes of spec 4.0. */
enum SubmitError: string
{
    case IdempotencyKeyRequired = 'IdempotencyKeyRequired';
    case ValidationFailed = 'ValidationFailed';
    case RateLimited = 'RateLimited';
    case IdempotencyKeyReused = 'IdempotencyKeyReused';
    case CartEmpty = 'CartEmpty';
    case CartChanged = 'CartChanged';
    case ReferenceSequenceExhausted = 'ReferenceSequenceExhausted';
}
