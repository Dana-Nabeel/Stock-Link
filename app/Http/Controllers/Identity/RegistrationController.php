<?php

namespace App\Http\Controllers\Identity;

use App\Domain\Identity\IdentityError;
use App\Domain\Identity\Register;
use App\Domain\Identity\RegistrationInput;
use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /api/registrations (Story 13). Only the fields of AC 13.1 are read; any other field is ignored (AC 13.15). */
final class RegistrationController
{
    use ReadsText;

    public function __invoke(Request $request, Register $register): JsonResponse
    {
        $result = $register(new RegistrationInput(
            role: self::text($request, 'role'),
            name: self::text($request, 'name'),
            email: self::text($request, 'email'),
            password: self::text($request, 'password'),
            passwordConfirmation: self::text($request, 'password_confirmation'),
            businessName: self::text($request, 'business_name'),
            licenseNumber: self::optionalText($request, 'license_number'),
            phone: self::text($request, 'phone'),
            ip: (string) $request->ip(),
        ));

        return match ($result->error) {
            null => ApiResponse::success('RegistrationReceived', 202),
            IdentityError::ValidationFailed => ApiResponse::validationFailed($result->details['errors']),
            IdentityError::LinkExpired => ApiResponse::error('LinkExpired', 410),
        };
    }
}
