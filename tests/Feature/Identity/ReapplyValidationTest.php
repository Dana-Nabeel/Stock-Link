<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\Identity;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
});

/**
 * AC 13.8: a re-application with a bad field is refused with ValidationFailed, changes nothing,
 * and leaves the link usable for a corrected form.
 */
test('ac_13_8_invalid_fields_change_nothing', function (array $overrides, string $field, string $reason) {
    $email = 'sales@almajd.test';
    Identity::applicant($email, 'supplier', verified: true, approval: 'rejected');
    $this->postJson('/api/registrations', Identity::supplierForm())->assertStatus(202);
    $token = Identity::lastReapplicationToken($email);

    $secret = 'renewed-'.str_repeat('k', 4).'-9';
    $send = fn (array $changes) => $this->postJson('/api/reapplications', array_merge([
        'token' => $token,
        'name' => 'Yousef Al-Majd Jr',
        'password' => $secret,
        'password_confirmation' => $secret,
        'business_name' => 'Al-Majd Distribution Co',
        'license_number' => '562-999-000',
        'phone' => '0599999999',
    ], $changes), ['Accept-Language' => 'en']);
    $before = Identity::snapshot();

    $response = $send($overrides);

    $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
    expect($response->json('details.errors'))->toBe([$field => __('identity.reasons.'.$reason, ['field' => __('identity.fields.'.$field, [], 'en')], 'en')]);
    expect(Identity::snapshot())->toBe($before);
    $send([])->assertStatus(200)->assertJsonPath('code', 'ReapplicationReceived');
})->with([
    'blank name' => [['name' => '   '], 'name', 'blank'],
    'long name' => [['name' => str_repeat('n', 121)], 'name', 'too_long'],
    'short password' => [['password' => 'short1', 'password_confirmation' => 'short1'], 'password', 'too_short'],
    'password mismatch' => [['password_confirmation' => 'different-'.str_repeat('z', 4)], 'password', 'mismatch'],
    'blank business name' => [['business_name' => ''], 'business_name', 'blank'],
    'long licence' => [['license_number' => str_repeat('7', 51)], 'license_number', 'too_long'],
    'long phone' => [['phone' => str_repeat('5', 21)], 'phone', 'too_long'],
]);
