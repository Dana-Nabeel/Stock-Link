<?php

/*
 * Child process for AC 13.10: uses one email link through the real use case on its own database connection and prints
 * the outcome as JSON. Usage: php tests/Support/use-link-child.php <verify|reapply> <token>
 */

use App\Domain\Identity\ReapplicationInput;
use App\Domain\Identity\Reapply;
use App\Domain\Identity\VerifyEmail;
use Illuminate\Contracts\Console\Kernel;
use Tests\Support\Identity;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$script, $kind, $token] = $argv;

$result = $kind === 'verify'
    ? $app->make(VerifyEmail::class)($token)
    : $app->make(Reapply::class)(new ReapplicationInput(
        token: $token,
        name: 'Second Request',
        password: Identity::supplierForm()['password'],
        passwordConfirmation: Identity::supplierForm()['password_confirmation'],
        businessName: 'Second Request Co',
        licenseNumber: '000-222',
        phone: '0592222222',
        ip: '10.0.0.2',
    ));

echo json_encode(['ok' => $result->ok, 'error' => $result->error?->value]);
