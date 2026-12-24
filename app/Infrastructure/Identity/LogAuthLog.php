<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Ports\AuthLog;
use DateTimeImmutable;
use Illuminate\Support\Facades\Log;

/**
 * Spec 4.1 "Audit records": time, result code, IP and an HMAC of the email keyed by the application key, so records of
 * one email can be grouped without storing it. Never the email or the password.
 */
final class LogAuthLog implements AuthLog
{
    public function record(string $email, string $code, string $ip, DateTimeImmutable $at): void
    {
        Log::info('login.attempt', [
            'code' => $code,
            'ip' => $ip,
            'email_hmac' => hash_hmac('sha256', $email, (string) config('app.key')),
            'at' => $at->format(DATE_ATOM),
        ]);
    }
}
