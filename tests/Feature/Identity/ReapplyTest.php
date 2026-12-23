<?php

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

/** Registers again with a rejected email and returns the re-application token from the mail. */
function rejectedWithLink(string $role = 'supplier'): array
{
    $email = $role === 'supplier' ? 'sales@almajd.test' : 'owner@alnoor.test';
    $userId = Identity::applicant($email, $role, verified: true, approval: 'rejected');
    $form = $role === 'supplier' ? Identity::supplierForm() : Identity::storeForm();
    test()->postJson('/api/registrations', $form)->assertStatus(202);

    return [$userId, Identity::lastReapplicationToken($email)];
}

function reapply(string $token, array $overrides = []): TestResponse
{
    return test()->postJson('/api/reapplications', array_merge([
        'token' => $token,
        'name' => 'Yousef Al-Majd Jr',
        'password' => 'brand-new-pass-9',
        'password_confirmation' => 'brand-new-pass-9',
        'business_name' => 'Al-Majd Distribution Co',
        'license_number' => '562-999-000',
        'phone' => '0599999999',
        'role' => 'admin',
        'email' => 'hijack@evil.test',
    ], $overrides), ['Accept-Language' => 'en']);
}

test('ac_13_8', function () {
    $admin = Identity::admin();
    [$userId, $token] = rejectedWithLink('supplier');
    $this->travel(24 * 60 - 1)->minutes();

    reapply($token)->assertStatus(200)->assertJsonPath('code', 'ReapplicationReceived');

    $user = DB::table('users')->find($userId);
    $profile = Identity::profile($userId);
    expect($user->name)->toBe('Yousef Al-Majd Jr')
        ->and(Hash::check('brand-new-pass-9', $user->password))->toBeTrue()
        ->and($user->email)->toBe('sales@almajd.test')
        ->and($user->role)->toBe('supplier')
        ->and($profile->business_name)->toBe('Al-Majd Distribution Co')
        ->and($profile->license_number)->toBe('562-999-000')
        ->and($profile->phone)->toBe('0599999999')
        ->and($profile->approval_status)->toBe('pending')
        ->and($profile->rejection_reason)->toBeNull()
        ->and($profile->decided_by)->toBeNull()
        ->and($profile->decided_at)->toBeNull();
    expect(DB::table('notifications')->where('notifiable_id', $admin)->value('type'))->toBe('registration.submitted');

    reapply($token)->assertStatus(410)->assertJsonPath('code', 'LinkExpired');
});

test('ac_13_8_supplier_needs_license', function () {
    [$userId, $token] = rejectedWithLink('supplier');
    $before = Identity::snapshot();

    $response = reapply($token, ['license_number' => '']);

    $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
    expect(array_keys($response->json('details.errors')))->toBe(['license_number']);
    expect(Identity::snapshot())->toBe($before);
    reapply($token)->assertStatus(200);
});

test('ac_13_8_store_license_optional', function () {
    [$userId, $token] = rejectedWithLink('store');

    reapply($token, ['license_number' => null])->assertStatus(200);

    expect(Identity::profile($userId)->license_number)->toBeNull();
});

test('ac_13_9', function (int $minutesLater) {
    [$userId, $token] = rejectedWithLink('supplier');
    $this->travel($minutesLater)->minutes();
    $before = Identity::snapshot();

    reapply($token)->assertStatus(410)->assertJsonPath('code', 'LinkExpired');

    expect(Identity::snapshot())->toBe($before);
})->with(['exactly 24 h' => [24 * 60], 'after 24 h' => [24 * 60 + 30]]);

test('ac_13_9_verification_token_is_not_a_reapply_token', function () {
    test()->postJson('/api/registrations', Identity::storeForm())->assertStatus(202);
    $verificationToken = Identity::lastVerificationToken('owner@alnoor.test');

    reapply($verificationToken)->assertStatus(410);
});
