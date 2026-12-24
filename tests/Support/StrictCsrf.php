<?php

namespace Tests\Support;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

/** Laravel skips the CSRF check while unit tests run; this one checks, so a test can prove the 419 (threat model 1). */
final class StrictCsrf extends ValidateCsrfToken
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}
