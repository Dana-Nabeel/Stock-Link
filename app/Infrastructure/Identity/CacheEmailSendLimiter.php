<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Email;
use App\Domain\Identity\Ports\EmailSendLimiter;
use Illuminate\Cache\RateLimiter;

/** Domain invariant 5: at most 3 registration emails per address per hour. The key holds a hash, not the address. */
final readonly class CacheEmailSendLimiter implements EmailSendLimiter
{
    public const int PER_HOUR = 3;

    public function __construct(private RateLimiter $limiter) {}

    public function tryConsume(Email $email): bool
    {
        $key = 'registration-mail:'.hash('sha256', $email->value);
        if ($this->limiter->tooManyAttempts($key, self::PER_HOUR)) {
            return false;
        }
        $this->limiter->hit($key, 3600);

        return true;
    }
}
