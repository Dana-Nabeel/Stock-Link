<?php

use App\Http\Controllers\Identity\CurrentAccountController;
use App\Http\Controllers\Identity\EmailVerificationController;
use App\Http\Controllers\Identity\ReapplicationController;
use App\Http\Controllers\Identity\RegistrationController;
use App\Http\Controllers\Identity\RegistrationReviewController;
use App\Http\Controllers\Identity\SessionController;
use Illuminate\Support\Facades\Route;

// Story 13: public routes, limited to 5 requests a minute per client IP (spec 4.1).
Route::middleware('throttle:identity')->group(function () {
    Route::post('registrations', RegistrationController::class);
    Route::post('email-verifications', EmailVerificationController::class);
    Route::post('reapplications', ReapplicationController::class);
});

// Story 1: login is public and limited to 10 requests a minute per client IP (spec 4.1).
Route::post('sessions', SessionController::class)->middleware('throttle:login');

// Every route below needs a session whose account is still approved and active (spec 4.1 "Sessions"). Role groups
// add `role:supplier`, `role:store` or `role:admin` (NFR-3).
Route::middleware(['auth:sanctum', 'account.active', 'throttle:authenticated'])->group(function () {
    Route::get('me', CurrentAccountController::class);

    // Story 14: the administrator reviews registrations.
    Route::middleware('role:admin')->prefix('admin/registrations')->controller(RegistrationReviewController::class)->group(function () {
        Route::get('/', 'queue');
        Route::get('{registration}', 'show');
        Route::post('{registration}/approval', 'approve');
        Route::post('{registration}/rejection', 'reject');
    });
});
