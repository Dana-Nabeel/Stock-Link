<?php

namespace App\Infrastructure\Ordering;

use App\Domain\Ordering\Ports\SubmissionLimiter;
use Illuminate\Cache\RateLimiter;

/** Spec 4.1: 10 new submissions a minute per store. A store has exactly one user, so the user's id stands for it. */
final readonly class CacheSubmissionLimiter implements SubmissionLimiter
{
    public const int PER_MINUTE = 10;

    public function __construct(private RateLimiter $limiter) {}

    public function secondsToWait(int $storeUserId): ?int
    {
        $key = 'order-submission:'.$storeUserId;
        if ($this->limiter->tooManyAttempts($key, self::PER_MINUTE)) {
            return max(1, $this->limiter->availableIn($key));
        }
        $this->limiter->hit($key, 60);

        return null;
    }
}
