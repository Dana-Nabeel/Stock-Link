<?php

use App\Infrastructure\Identity\Mail\ReapplicationEmail;
use App\Infrastructure\Identity\Mail\RegistrationAttemptEmail;
use App\Infrastructure\Identity\Mail\VerificationEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Support\Identity;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    $this->travelTo(now()->startOfMinute());
});

function register(array $form): TestResponse
{
    return test()->postJson('/api/registrations', $form, ['Accept-Language' => 'en']);
}

function receivedBody(): array
{
    return register(Identity::storeForm(['email' => 'reference-'.uniqid().'@body.test']))->json();
}

test('ac_13_1', function () {
    $response = register(Identity::supplierForm());

    $response->assertStatus(202)->assertJsonPath('code', 'RegistrationReceived');

    $user = Identity::user('sales@almajd.test');
    expect($user->role)->toBe('supplier')
        ->and($user->email_verified_at)->toBeNull();
    expect(Identity::profile($user->id)->approval_status)->toBe('pending');

    Mail::assertQueued(VerificationEmail::class, 1);
    Mail::assertQueued(VerificationEmail::class, fn (VerificationEmail $mail) => $mail->hasTo('sales@almajd.test'));
    $link = DB::table('email_links')->where('user_id', $user->id)->first();
    expect($link->purpose)->toBe('verify_email')
        ->and(strtotime($link->expires_at) - strtotime($link->sent_at))->toBe(24 * 3600);

    expect(DB::table('notifications')->count())->toBe(0)
        ->and(Identity::pendingQueueUserIds())->toBe([]);
    $this->assertGuest();
});

test('ac_13_2', function () {
    register(Identity::storeForm())->assertStatus(202);
    register(Identity::storeForm(['email' => 'second@alnoor.test', 'license_number' => null]))->assertStatus(202);

    $withLicense = Identity::profile(Identity::user('owner@alnoor.test')->id);
    $withoutLicense = Identity::profile(Identity::user('second@alnoor.test')->id);

    expect(Identity::user('owner@alnoor.test')->role)->toBe('store')
        ->and(Identity::user('second@alnoor.test')->role)->toBe('store')
        ->and($withLicense->license_number)->toBe('562-000-222')
        ->and($withoutLicense->license_number)->toBeNull()
        ->and($withLicense->approval_status)->toBe('pending');
    Mail::assertQueued(VerificationEmail::class, 2);
});

test('ac_13_5', function () {
    $reference = receivedBody();
    Mail::fake();
    $userId = Identity::applicant('owner@alnoor.test', 'store', verified: false);
    DB::table('email_links')->insert([
        'user_id' => $userId, 'purpose' => 'verify_email', 'token_hash' => hash('sha256', 'older-token'),
        'sent_at' => now(), 'expires_at' => now()->addDay(),
    ]);
    $before = [Identity::user('owner@alnoor.test'), Identity::profile($userId)];

    $response = register(Identity::storeForm());

    $response->assertStatus(202)->assertExactJson($reference);
    expect([Identity::user('owner@alnoor.test'), Identity::profile($userId)])->toEqual($before);
    Mail::assertQueued(VerificationEmail::class, 1);
    expect(DB::table('email_links')->where('token_hash', hash('sha256', 'older-token'))->value('revoked_at'))->not->toBeNull();
});

test('ac_13_6', function (string $approval) {
    $reference = receivedBody();
    Mail::fake();
    Identity::applicant('owner@alnoor.test', 'store', verified: true, approval: $approval);
    $before = Identity::snapshot();

    register(Identity::storeForm())->assertStatus(202)->assertExactJson($reference);

    expect(Identity::snapshot())->toBe($before);
    Mail::assertQueued(RegistrationAttemptEmail::class, 1);
    Mail::assertQueued(RegistrationAttemptEmail::class, fn ($mail) => $mail->hasTo('owner@alnoor.test'));
    Mail::assertNotQueued(VerificationEmail::class);
})->with(['pending', 'approved']);

test('ac_13_7', function () {
    $reference = receivedBody();
    Mail::fake();
    $userId = Identity::applicant('owner@alnoor.test', 'store', verified: true, approval: 'rejected');
    DB::table('email_links')->insert([
        'user_id' => $userId, 'purpose' => 'reapply', 'token_hash' => hash('sha256', 'older-reapply'),
        'sent_at' => now(), 'expires_at' => now()->addDay(),
    ]);
    $profileBefore = Identity::profile($userId);

    register(Identity::storeForm())->assertStatus(202)->assertExactJson($reference);

    expect(Identity::profile($userId))->toEqual($profileBefore);
    Mail::assertQueued(ReapplicationEmail::class, 1);
    $link = DB::table('email_links')->where('user_id', $userId)->whereNull('revoked_at')->sole();
    expect($link->purpose)->toBe('reapply')
        ->and(strtotime($link->expires_at) - strtotime($link->sent_at))->toBe(24 * 3600);
    expect(DB::table('email_links')->where('token_hash', hash('sha256', 'older-reapply'))->value('revoked_at'))->not->toBeNull();
});

test('ac_13_11', function () {
    $reference = receivedBody();
    Mail::fake();
    Identity::applicant('owner@alnoor.test', 'store', verified: false);

    foreach (range(1, 3) as $attempt) {
        register(Identity::storeForm())->assertStatus(202);
        $this->travel(5)->minutes(); // stay under the 5-per-minute IP limit
    }
    Mail::assertQueued(VerificationEmail::class, 3);

    register(Identity::storeForm())->assertStatus(202)->assertExactJson($reference);

    Mail::assertQueued(VerificationEmail::class, 3);
});

test('ac_13_12', function (array $override) {
    $response = register(Identity::storeForm($override));

    $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
    expect(array_keys($response->json('details.errors')))->toBe(['password']);
    expect(DB::table('users')->count())->toBe(0);
})->with([
    'shorter than 8' => [['password' => 'short12', 'password_confirmation' => 'short12']],
    'confirmation differs' => [['password_confirmation' => 'different-horse']],
]);

test('ac_13_13', function () {
    Identity::applicant('owner@alnoor.test', 'store', verified: true, approval: 'approved');
    $before = Identity::snapshot();

    $existing = register(Identity::storeForm(['password' => 'seven77', 'password_confirmation' => 'seven77']));
    $new = register(Identity::storeForm(['email' => 'new@alnoor.test', 'password' => 'seven77', 'password_confirmation' => 'seven77']));

    foreach ([$existing, $new] as $response) {
        $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
        expect(array_keys($response->json('details.errors')))->toBe(['password']);
    }
    expect(Identity::snapshot())->toBe($before);
});

test('ac_13_14', function (mixed $role) {
    $response = register(Identity::storeForm(['role' => $role]));

    $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
    expect(array_keys($response->json('details.errors')))->toBe(['role']);
    expect(DB::table('users')->count())->toBe(0);
})->with(['admin', 'ADMIN', 'customer', '', null]);

test('ac_13_15', function () {
    $response = register(Identity::storeForm([
        'approval_status' => 'approved',
        'status' => 'suspended',
        'email_verified_at' => '2026-01-01 00:00:00',
        'is_admin' => true,
    ]));

    $response->assertStatus(202);
    $user = Identity::user('owner@alnoor.test');
    expect($user->role)->toBe('store')
        ->and($user->status)->toBe('active')
        ->and($user->email_verified_at)->toBeNull()
        ->and(Identity::profile($user->id)->approval_status)->toBe('pending');
});

test('ac_13_16', function () {
    register(Identity::storeForm())->assertStatus(202);

    $stored = Identity::user('owner@alnoor.test')->password;

    expect($stored)->not->toBe('correct-horse-2')
        ->and(Hash::check('correct-horse-2', $stored))->toBeTrue()
        ->and(password_get_info($stored)['algoName'])->toBe('bcrypt')
        ->and(password_get_info($stored)['options']['cost'])->toBeGreaterThanOrEqual(10);
});

test('ac_13_17', function (bool $verified, string $approval, string $mail) {
    $reference = receivedBody();
    Mail::fake();
    Identity::applicant('shop@x.com', 'store', verified: $verified, approval: $approval);

    register(Identity::storeForm(['email' => ' Shop@X.com ']))->assertStatus(202)->assertExactJson($reference);

    expect(DB::table('users')->where('email', 'like', '%shop@x.com%')->count())->toBe(1);
    Mail::assertQueued($mail, fn ($queued) => $queued->hasTo('shop@x.com'));
})->with([
    'unverified (13.5)' => [false, 'pending', VerificationEmail::class],
    'verified pending (13.6)' => [true, 'pending', RegistrationAttemptEmail::class],
    'rejected (13.7)' => [true, 'rejected', ReapplicationEmail::class],
]);

test('ac_13_18', function (?string $license) {
    $response = register(Identity::supplierForm(['license_number' => $license]));

    $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
    expect(array_keys($response->json('details.errors')))->toBe(['license_number']);
    expect(DB::table('users')->count())->toBe(0);
})->with([
    'missing' => [null],
    'empty' => [''],
    'only spaces, tatweel and zero-width' => [" \u{0640}\u{200B} "],
    '51 characters' => [str_repeat('7', 51)],
]);

test('ac_13_19', function () {
    $response = register(Identity::storeForm(['license_number' => str_repeat('7', 51)]));

    $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
    expect(array_keys($response->json('details.errors')))->toBe(['license_number']);
    expect(DB::table('users')->count())->toBe(0);
});

test('ac_13_19_store_license_at_50_is_accepted', function () {
    register(Identity::storeForm(['license_number' => str_repeat('7', 50)]))->assertStatus(202);
});
