<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;

uses(RefreshDatabase::class);

test('sec_1_a_valid_email_with_a_blank_password_is_not_counted', function () {
    Accounts::member('sales@almajd.test');

    $response = Accounts::login('sales@almajd.test', '');

    $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
    expect(array_keys($response->json('details.errors')))->toBe(['password'])
        ->and(DB::table('login_attempts')->count())->toBe(0);
});

test('sec_1_a_password_of_255_characters_is_checked_and_256_is_too_long', function () {
    Accounts::member('sales@almajd.test');

    Accounts::login('sales@almajd.test', str_repeat('x', 255))
        ->assertStatus(401)->assertJsonPath('code', 'InvalidCredentials');

    $response = Accounts::login('sales@almajd.test', str_repeat('x', 256));
    $response->assertStatus(422)->assertJsonPath('code', 'ValidationFailed');
    expect(array_keys($response->json('details.errors')))->toBe(['password']);
});
