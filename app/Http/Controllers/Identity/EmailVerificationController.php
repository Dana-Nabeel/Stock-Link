<?php

namespace App\Http\Controllers\Identity;

use App\Domain\Identity\IdentityError;
use App\Domain\Identity\VerifyEmail;
use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /api/email-verifications (Story 13): the page at /verify-email/{token} sends the token here. */
final class EmailVerificationController
{
    use ReadsText;

    public function __invoke(Request $request, VerifyEmail $verify): JsonResponse
    {
        $result = $verify(self::text($request, 'token'));

        return match ($result->error) {
            null => ApiResponse::success('EmailVerified'),
            IdentityError::LinkExpired => ApiResponse::error('LinkExpired', 410),
            IdentityError::ValidationFailed => ApiResponse::validationFailed($result->details['errors']),
        };
    }
}
