<?php

namespace App\Http\Controllers\Identity;

use App\Infrastructure\Identity\Queries\CurrentAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/me (Story 1). */
final class CurrentAccountController
{
    public function __invoke(Request $request, CurrentAccount $account): JsonResponse
    {
        return new JsonResponse($account->forUser((int) $request->user()?->getAuthIdentifier()));
    }
}
