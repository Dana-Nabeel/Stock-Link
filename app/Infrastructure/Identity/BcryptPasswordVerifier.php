<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Ports\PasswordVerifier;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Domain invariant 3: an email with no account is checked against a dummy hash of the same cost as real ones
 * (domain invariant 27), so the answer takes as long as a wrong password does. The dummy hash is made once and kept.
 */
final readonly class BcryptPasswordVerifier implements PasswordVerifier
{
    public function __construct(private Cache $cache) {}

    public function verify(string $plain, ?string $hash): bool
    {
        if ($hash === null) {
            password_verify($plain, $this->dummyHash());

            return false;
        }

        return password_verify($plain, $hash);
    }

    private function dummyHash(): string
    {
        return (string) $this->cache->rememberForever('identity:login-dummy-hash', fn () => password_hash(
            bin2hex(random_bytes(16)),
            PASSWORD_BCRYPT,
            ['cost' => BcryptPasswordHasher::COST],
        ));
    }
}
