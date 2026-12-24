<?php

namespace App\Http\Controllers\Identity;

use App\Domain\Identity\IdentityError;
use App\Domain\Identity\ReapplicationInput;
use App\Domain\Identity\Reapply;
use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /api/reapplications (Story 13). Email and role are never read: they cannot change (AC 13.8). */
final class ReapplicationController
{
    use ReadsText;

    public function __invoke(Request $request, Reapply $reapply): JsonResponse
    {
        $result = $reapply(new ReapplicationInput(
            token: self::text($request, 'token'),
            name: self::text($request, 'name'),
            password: self::text($request, 'password'),
            passwordConfirmation: self::text($request, 'password_confirmation'),
            businessName: self::text($request, 'business_name'),
            licenseNumber: self::optionalText($request, 'license_number'),
            phone: self::text($request, 'phone'),
            ip: (string) $request->ip(),
        ));

        return match ($result->error) {
            null => ApiResponse::success('ReapplicationReceived'),
            IdentityError::LinkExpired => ApiResponse::error('LinkExpired', 410),
            IdentityError::ValidationFailed => ApiResponse::validationFailed($result->details['errors']),
        };
    }
}
