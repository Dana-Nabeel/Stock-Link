<?php

use App\Http\Controllers\Identity\EmailVerificationController;
use App\Http\Controllers\Identity\ReapplicationController;
use App\Http\Controllers\Identity\RegistrationController;
use Illuminate\Support\Facades\Route;

// Story 13: public routes, limited to 5 requests a minute per client IP (spec 4.1).
Route::middleware('throttle:identity')->group(function () {
    Route::post('registrations', RegistrationController::class);
    Route::post('email-verifications', EmailVerificationController::class);
    Route::post('reapplications', ReapplicationController::class);
});
