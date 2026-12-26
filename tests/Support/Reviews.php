<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;

/**
 * Registrations and administrator requests for the Story 14 tests. Rows are written with the query builder, so the
 * "Given" does not depend on the code under test; passwords come from Accounts (built at run time).
 */
final class Reviews
{
    /**
     * @param  'supplier'|'store'  $role
     * @param  'pending'|'approved'|'rejected'  $approval
     */
    public static function registration(string $email, string $role = 'store', string $approval = 'pending',
        bool $verified = true, ?string $submittedAt = null, ?string $license = '562-000-222',
        string $name = 'Applicant Name', string $business = 'Applicant Business'): int
    {
        $now = now();
        $id = DB::table('users')->insertGetId([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make(Accounts::password()),
            'role' => $role,
            'status' => 'active',
            'email_verified_at' => $verified ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $decider = $approval === 'pending' ? null : Accounts::admin('decider-'.$id.'@stocklink.test');

        DB::table($role === 'supplier' ? 'suppliers' : 'stores')->insert([
            'user_id' => $id,
            'business_name' => $business,
            'license_number' => $license,
            'phone' => '0590000'.str_pad((string) $id, 3, '0', STR_PAD_LEFT),
            'approval_status' => $approval,
            'rejection_reason' => $approval === 'rejected' ? 'License number could not be checked.' : null,
            'decided_by' => $decider,
            'decided_at' => $decider === null ? null : $now,
            'registered_ip' => '10.0.0.9',
            'submitted_at' => $verified ? ($submittedAt ?? $now) : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $id;
    }

    /** Logs in as a new administrator and returns [user id, session id]. */
    public static function adminSession(string $email = 'admin@stocklink.test'): array
    {
        $id = Accounts::admin($email);

        return [$id, (string) Accounts::sessionId(Accounts::login($email))];
    }

    /** Logs in as an approved supplier or store and returns its session id. */
    public static function memberSession(string $role): string
    {
        $email = $role.'-member@stocklink.test';
        Accounts::member($email, $role);

        return (string) Accounts::sessionId(Accounts::login($email));
    }

    public static function get(?string $session, string $uri): TestResponse
    {
        Accounts::forgetRequest();
        $test = test()->withCredentials();
        if ($session !== null) {
            $test = $test->withCookie(config('session.cookie'), $session);
        }

        return $test->getJson($uri, Accounts::SPA);
    }

    /** @param  array<string, mixed>  $body */
    public static function post(?string $session, string $uri, array $body = []): TestResponse
    {
        Accounts::forgetRequest();
        $test = test()->withCredentials();
        if ($session !== null) {
            $test = $test->withCookie(config('session.cookie'), $session);
        }

        return $test->postJson($uri, $body, Accounts::SPA);
    }

    public static function profile(int $userId): object
    {
        return DB::table('suppliers')->where('user_id', $userId)->first()
            ?? DB::table('stores')->where('user_id', $userId)->first();
    }

    /** Every profile row, to prove "nothing changes". */
    public static function snapshot(): array
    {
        return [
            DB::table('suppliers')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            DB::table('stores')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
        ];
    }
}
