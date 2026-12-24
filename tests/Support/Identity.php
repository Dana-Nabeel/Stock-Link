<?php

namespace Tests\Support;

use App\Infrastructure\Identity\Mail\ReapplicationEmail;
use App\Infrastructure\Identity\Mail\VerificationEmail;
use App\Infrastructure\Identity\Queries\PendingRegistrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Builders and readers shared by the Story 13 tests. Rows are written with the query builder so the tests do not
 * depend on the code under test to set up their "Given".
 */
final class Identity
{
    /** @return array<string, string|null> */
    public static function supplierForm(array $overrides = []): array
    {
        return array_merge([
            'role' => 'supplier',
            'name' => 'Yousef Al-Majd',
            'email' => 'sales@almajd.test',
            'password' => 'correct-horse-1',
            'password_confirmation' => 'correct-horse-1',
            'business_name' => 'Al-Majd Distribution',
            'license_number' => '562-000-111',
            'phone' => '0590000001',
        ], $overrides);
    }

    /** @return array<string, string|null> */
    public static function storeForm(array $overrides = []): array
    {
        return array_merge([
            'role' => 'store',
            'name' => 'Mohammed Salem',
            'email' => 'owner@alnoor.test',
            'password' => 'correct-horse-2',
            'password_confirmation' => 'correct-horse-2',
            'business_name' => 'Al-Noor Store',
            'license_number' => '562-000-222',
            'phone' => '0590000002',
        ], $overrides);
    }

    /**
     * Inserts an applicant with its profile.
     *
     * @param  'supplier'|'store'  $role
     * @param  'pending'|'approved'|'rejected'  $approval
     */
    public static function applicant(string $email, string $role = 'store', bool $verified = false, string $approval = 'pending'): int
    {
        $now = now();
        $id = DB::table('users')->insertGetId([
            'name' => 'Existing Applicant',
            'email' => $email,
            'password' => Hash::make('existing-password'),
            'role' => $role,
            'status' => 'active',
            'email_verified_at' => $verified ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $admin = $approval === 'pending' ? null : self::admin('decider-'.$id.'@stocklink.test');

        DB::table($role === 'supplier' ? 'suppliers' : 'stores')->insert([
            'user_id' => $id,
            'business_name' => 'Existing Business',
            'license_number' => '111-111',
            'phone' => '0590000009',
            'approval_status' => $approval,
            'rejection_reason' => $approval === 'rejected' ? 'License number could not be checked.' : null,
            'decided_by' => $admin,
            'decided_at' => $admin === null ? null : $now,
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
            'password' => Hash::make('admin-password'),
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function user(string $email): ?object
    {
        return DB::table('users')->where('email', $email)->first();
    }

    public static function profile(int $userId): ?object
    {
        return DB::table('suppliers')->where('user_id', $userId)->first()
            ?? DB::table('stores')->where('user_id', $userId)->first();
    }

    /** A fingerprint of every Identity table, to prove that "nothing changes". */
    public static function snapshot(): string
    {
        $rows = [];
        foreach (['users', 'suppliers', 'stores', 'email_links', 'notifications'] as $table) {
            $rows[$table] = DB::table($table)->orderBy(DB::raw('1'))->get()->map(fn ($row) => (array) $row)->all();
        }

        return md5(json_encode($rows, JSON_THROW_ON_ERROR));
    }

    public static function lastVerificationToken(string $email): string
    {
        $token = null;
        Mail::assertQueued(VerificationEmail::class, function (VerificationEmail $mail) use ($email, &$token): bool {
            if ($mail->hasTo($email)) {
                $token = $mail->token;
            }

            return $mail->hasTo($email);
        });

        return (string) $token;
    }

    public static function lastReapplicationToken(string $email): string
    {
        $token = null;
        Mail::assertQueued(ReapplicationEmail::class, function (ReapplicationEmail $mail) use ($email, &$token): bool {
            if ($mail->hasTo($email)) {
                $token = $mail->token;
            }

            return $mail->hasTo($email);
        });

        return (string) $token;
    }

    /** Pending queue as Story 2 will show it: verified, pending, oldest first. */
    public static function pendingQueueUserIds(): array
    {
        return app(PendingRegistrations::class)->page(1)['items']
            |> (fn (array $items) => array_column($items, 'user_id'));
    }
}
