<?php

namespace App\Http\Controllers\Identity;

use App\Domain\Notifications\Ports\LiveConnections;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * DELETE /api/sessions/current (Story 16): ends the session of the browser that asks and nothing else. The body is
 * ignored. The user's live connections close after the session is gone: Reverb knows users, not sessions, so the
 * account's other browsers connect again, and this one is refused (domain invariant 36).
 */
final class LogoutController
{
    public function __invoke(Request $request, LiveConnections $connections): Response
    {
        $userId = (int) $request->user()?->getAuthIdentifier();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        // The API guard still remembers the user, whose id would be stored with the browser's new, empty session.
        Auth::forgetGuards();
        $connections->close($userId);

        return response()->noContent();
    }
}
