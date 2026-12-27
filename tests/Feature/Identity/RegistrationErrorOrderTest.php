<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Identity;

uses(RefreshDatabase::class);

test('sec_13_errors_come_in_form_order', function () {
    $response = $this->postJson('/api/registrations', Identity::supplierForm([
        'role' => 'admin',
        'name' => ' ',
        'email' => 'not-an-email',
        'password' => 'short',
        'password_confirmation' => 'short',
        'business_name' => '',
        'license_number' => str_repeat('7', 51),
        'phone' => '',
    ]), ['Accept-Language' => 'en']);

    $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
    expect(array_keys($response->json('details.errors')))
        ->toBe(['role', 'name', 'email', 'password', 'business_name', 'license_number', 'phone']);
});
