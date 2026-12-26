<?php

/*
 * Child process for ac_14_11: runs one decision through the real use case on its own database connection and prints
 * the outcome as JSON. Usage: php tests/Support/review-child.php <approve|reject> <registration id> <administrator id>
 */

use App\Domain\Identity\ApproveRegistration;
use App\Domain\Identity\RejectRegistration;
use App\Infrastructure\Identity\Mail\ApprovalEmail;
use App\Infrastructure\Identity\Mail\RejectionEmail;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Mail;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
Mail::fake();

[$script, $kind, $registration, $administrator] = $argv;

$result = $kind === 'approve'
    ? $app->make(ApproveRegistration::class)((int) $registration, (int) $administrator)
    : $app->make(RejectRegistration::class)((int) $registration, (int) $administrator, 'Rejected by the second request.');

echo json_encode(['ok' => $result->ok, 'error' => $result->error?->value, 'mails' => count(Mail::queued(RejectionEmail::class)) + count(Mail::queued(ApprovalEmail::class))]);
