<?php

namespace App\Http\Controllers\Identity;

use App\Domain\Identity\Authenticate;
use App\Domain\Identity\LoginError;
use App\Domain\Identity\LoginInput;
use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** POST /api/sessions (Story 1). Only email and password are read; a role or user id in the body is ignored. */
final class SessionController
{
    use ReadsText;

    public function __invoke(Request $request, Authenticate $authenticate): JsonResponse
    {
        $result = $authenticate(new LoginInput(
            email: self::text($request, 'email'),
            password: self::text($request, 'password'),
            ip: (string) $request->ip(),
        ));

        if ($result->ok && $result->value !== null) {
            // A new session id at login (threat model 1, session fixation); no remember-me cookie (spec 4.1).
            Auth::guard('web')->loginUsingId($result->value->id);
            $request->session()->regenerate();

            return new JsonResponse(['role' => $result->value->role->value, 'name' => $result->value->name]);
        }

        return match ($result->error) {
            LoginError::ValidationFailed => ApiResponse::validationFailed($result->details['errors']),
            null, LoginError::InvalidCredentials => ApiResponse::error('InvalidCredentials', 401),
            LoginError::AccountLocked => ApiResponse::error('AccountLocked', 423, $result->details),
            LoginError::NotApproved => ApiResponse::error('NotApproved', 403),
            LoginError::AccountSuspended => ApiResponse::error('AccountSuspended', 403),
        };
    }
}
