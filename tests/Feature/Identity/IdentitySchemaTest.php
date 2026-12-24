<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Identity;

/*
 * Domain invariants 2, 6, 7, 8 and 9 hold in the database too: each test tries to break one with raw SQL.
 */
uses(RefreshDatabase::class);

function rawUser(array $overrides = []): int
{
    return DB::table('users')->insertGetId(array_merge([
        'name' => 'Raw', 'email' => 'raw-'.uniqid().'@db.test', 'password' => 'x', 'role' => 'store', 'status' => 'active',
        'created_at' => now(), 'updated_at' => now(),
    ], $overrides));
}

function rawProfile(string $table, int $userId, array $overrides = []): void
{
    DB::table($table)->insert(array_merge([
        'user_id' => $userId, 'business_name' => 'Raw Co', 'license_number' => '123', 'phone' => '059',
        'approval_status' => 'pending', 'registered_ip' => '127.0.0.1', 'created_at' => now(), 'updated_at' => now(),
    ], $overrides));
}

function expectDbRejects(Closure $write): void
{
    try {
        DB::transaction($write);
    } catch (QueryException) {
        expect(true)->toBeTrue();

        return;
    }
    test()->fail('The database accepted a row that breaks an invariant.');
}

test('sec_13_db_role_is_closed', fn () => expectDbRejects(fn () => rawUser(['role' => 'superuser'])));

test('sec_13_db_email_is_normalised', fn () => expectDbRejects(fn () => rawUser(['email' => ' Shop@X.com'])));

test('sec_13_db_email_is_unique', function () {
    rawUser(['email' => 'same@db.test']);
    expectDbRejects(fn () => rawUser(['email' => 'same@db.test']));
});

test('sec_13_db_supplier_license_not_blank', function (?string $license) {
    $userId = rawUser(['role' => 'supplier']);
    expectDbRejects(fn () => rawProfile('suppliers', $userId, ['license_number' => $license]));
})->with([null, '', '   ']);

test('sec_13_db_license_at_most_50', function (string $table) {
    $userId = rawUser();
    expectDbRejects(fn () => rawProfile($table, $userId, ['license_number' => str_repeat('9', 51)]));
})->with(['suppliers', 'stores']);

test('sec_13_db_store_license_may_be_null', function () {
    rawProfile('stores', rawUser(), ['license_number' => null]);
    expect(DB::table('stores')->count())->toBe(1);
});

test('sec_13_db_one_profile_per_user', function () {
    $userId = rawUser();
    rawProfile('stores', $userId);
    expectDbRejects(fn () => rawProfile('stores', $userId));
});

test('sec_13_db_approval_status_is_closed', function () {
    $userId = rawUser();
    expectDbRejects(fn () => rawProfile('stores', $userId, ['approval_status' => 'maybe']));
});

test('sec_13_db_rejection_needs_reason', function (?string $reason) {
    $userId = rawUser();
    $admin = Identity::admin();
    expectDbRejects(fn () => rawProfile('stores', $userId, [
        'approval_status' => 'rejected', 'rejection_reason' => $reason, 'decided_by' => $admin, 'decided_at' => now(),
    ]));
})->with([null, '', '  ']);

test('sec_13_db_name_lengths', function (string $column, int $length) {
    $userId = rawUser();
    expectDbRejects(fn () => rawProfile('stores', $userId, [$column => str_repeat('n', $length)]));
})->with([['business_name', 151], ['phone', 21]]);

test('sec_13_db_link_purpose_is_closed', function () {
    $userId = rawUser();
    expectDbRejects(fn () => DB::table('email_links')->insert([
        'user_id' => $userId, 'purpose' => 'login', 'token_hash' => hash('sha256', 't'), 'sent_at' => now(), 'expires_at' => now()->addDay(),
    ]));
});

test('sec_13_db_link_token_hash_unique', function () {
    $userId = rawUser();
    $row = ['user_id' => $userId, 'purpose' => 'verify_email', 'token_hash' => hash('sha256', 'same'), 'sent_at' => now(), 'expires_at' => now()->addDay()];
    DB::table('email_links')->insert($row);
    expectDbRejects(fn () => DB::table('email_links')->insert($row));
});
