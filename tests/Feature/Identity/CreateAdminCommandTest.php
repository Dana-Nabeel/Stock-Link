<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\Accounts;

uses(RefreshDatabase::class);

/*
 * Administrators are created only by a command (spec section 5, domain glossary). The owner types the password at a
 * hidden prompt, so it never appears in the shell history or the output.
 */
test('sec_1_create_admin_command_hashes_the_hidden_password', function () {
    $this->artisan('stocklink:create-admin')
        ->expectsQuestion('Name', 'Platform Admin')
        ->expectsQuestion('Email', ' Admin@StockLink.test ')
        ->expectsQuestion('Password', Accounts::password())
        ->expectsQuestion('Confirm the password', Accounts::password())
        ->doesntExpectOutputToContain(Accounts::password())
        ->assertSuccessful();

    $admin = DB::table('users')->where('email', 'admin@stocklink.test')->first();
    expect($admin->role)->toBe('admin')
        ->and($admin->status)->toBe('active')
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and($admin->password)->not->toBe(Accounts::password())
        ->and(Hash::check(Accounts::password(), $admin->password))->toBeTrue();

    Accounts::login('admin@stocklink.test')->assertOk()->assertJsonPath('role', 'admin');
});

test('sec_1_create_admin_command_refuses_bad_input', function (string $email, string $password, string $confirmation) {
    Accounts::admin('taken@stocklink.test');

    $this->artisan('stocklink:create-admin')
        ->expectsQuestion('Name', 'Platform Admin')
        ->expectsQuestion('Email', $email)
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Confirm the password', $confirmation)
        ->assertFailed();

    expect(DB::table('users')->where('role', 'admin')->count())->toBe(1);
})->with([
    'email already used' => ['taken@stocklink.test', implode('-', ['long', 'enough', 'one']), implode('-', ['long', 'enough', 'one'])],
    'invalid email' => ['not-an-email', implode('-', ['long', 'enough', 'one']), implode('-', ['long', 'enough', 'one'])],
    'too short' => ['new@stocklink.test', 'short', 'short'],
    'confirmation differs' => ['new@stocklink.test', implode('-', ['long', 'enough', 'one']), implode('-', ['other', 'one', 'here'])],
]);
