<?php

namespace App\Console\Commands;

use App\Domain\Identity\ApplicationRules;
use App\Domain\Identity\Email;
use App\Domain\Identity\Ports\PasswordHasher;
use App\Domain\Shared\Text;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;

/**
 * Administrators are created only here (spec section 5). The owner types the password at a hidden prompt, so it never
 * reaches the shell history, the output or a file.
 */
final class CreateAdmin extends Command
{
    protected $signature = 'stocklink:create-admin';

    protected $description = 'Create a platform administrator account';

    public function handle(ConnectionInterface $db, PasswordHasher $hasher): int
    {
        $name = Text::clean((string) $this->ask('Name'));
        $email = Email::fromInput((string) $this->ask('Email'));
        $password = (string) $this->secret('Password');
        $confirmation = (string) $this->secret('Confirm the password');

        $problem = match (true) {
            Text::isBlank($name) => 'Enter a name.',
            $email === null => 'The email is not valid.',
            $db->table('users')->where('email', $email->value)->exists() => 'An account with this email already exists.',
            Text::length($password) < ApplicationRules::PASSWORD_MIN => 'The password must have at least '.ApplicationRules::PASSWORD_MIN.' characters.',
            ! hash_equals($password, $confirmation) => 'The password confirmation does not match.',
            default => null,
        };

        if ($problem !== null) {
            $this->error((string) $problem);

            return self::FAILURE;
        }

        $now = now();
        $db->table('users')->insert([
            'name' => $name,
            'email' => $email->value,
            'password' => $hasher->hash($password),
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
