<?php

/*
 * Child process for sec_1_concurrent_sixth_attempt_is_locked: one wrong login through the real use case on its own
 * database connection; prints the outcome as JSON. Usage: php tests/Support/login-child.php <email>
 */

use App\Domain\Identity\Authenticate;
use App\Domain\Identity\LoginInput;
use Illuminate\Contracts\Console\Kernel;
use Tests\Support\Accounts;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$result = $app->make(Authenticate::class)(new LoginInput($argv[1], Accounts::wrong(), '10.0.0.2'));

echo json_encode(['ok' => $result->ok, 'error' => $result->error?->value]);
