<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;

/**
 * Accounts for the Story 1 tests, written with the query builder so the "Given" does not depend on the code under
 * test. The test password is built at run time, so no password literal sits in the repository (GitGuardian).
 */
final class Accounts
{
    /** The SPA's origin: Sanctum starts a session only for requests from a stateful domain. */
    public const array SPA = ['Origin' => 'http://localhost', 'Accept-Language' => 'en'];

    public static function password(): string
    {
        return implode('-', ['right', 'horse', 'battery', 1]);
    }

    public static function wrong(): string
    {
        return implode('-', ['not', 'this', 'one']);
    }

    /**
     * @param  'supplier'|'store'  $role
     * @param  'pending'|'approved'|'rejected'  $approval
     * @param  'active'|'suspended'  $status
     */
    public static function member(string $email, string $role = 'supplier', string $approval = 'approved',
        string $status = 'active', bool $verified = true): int
    {
        $now = now();
        $id = DB::table('users')->insertGetId([
            'name' => 'Member '.$email,
            'email' => $email,
            'password' => Hash::make(self::password()),
            'role' => $role,
            'status' => $status,
            'email_verified_at' => $verified ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $decider = $approval === 'pending' ? null : self::admin('decider-'.$id.'@stocklink.test');

        DB::table($role === 'supplier' ? 'suppliers' : 'stores')->insert([
            'user_id' => $id,
            'business_name' => 'Business of '.$email,
            'license_number' => '111-111',
            'phone' => '0590000009',
            'approval_status' => $approval,
            'rejection_reason' => $approval === 'rejected' ? 'License number could not be checked.' : null,
            'decided_by' => $decider,
            'decided_at' => $decider === null ? null : $now,
            'registered_ip' => '10.0.0.9',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $id;
    }

    public static function admin(string $email = 'admin@stocklink.test'): int
    {
        return DB::table('users')->insertGetId([
            'name' => 'Platform Admin',
            'email' => $email,
            'password' => Hash::make(self::password()),
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @param  array<string, string>  $cookies */
    public static function login(string $email, ?string $password = null, array $extra = [], array $cookies = []): TestResponse
    {
        return test()->withCredentials()->withCookies($cookies)->postJson('/api/sessions', array_merge([
            'email' => $email,
            'password' => $password ?? self::password(),
        ], $extra), self::SPA);
    }

    public static function forgetRequest(): void
    {
        app('auth')->forgetGuards();
        app('session')->driver()->flush();
    }

    public static function failedCount(string $email): int
    {
        return (int) (DB::table('login_attempts')->where('email', $email)->value('failed_count') ?? 0);
    }

    /** The session id the response sets, decrypted. */
    public static function sessionId(TestResponse $response): ?string
    {
        return $response->getCookie(config('session.cookie'))?->getValue();
    }

    /**
     * A later request from the same browser: it carries only the session cookie. The guard and the in-memory session
     * forget the earlier request, as a new PHP process would; the session handler still holds the stored sessions.
     */
    public static function getAs(string $sessionId, string $uri): TestResponse
    {
        self::forgetRequest();

        return test()->withCredentials()->withCookie(config('session.cookie'), $sessionId)->getJson($uri, self::SPA);
    }
}
