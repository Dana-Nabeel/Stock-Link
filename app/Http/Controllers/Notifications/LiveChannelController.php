<?php

namespace App\Http\Controllers\Notifications;

use App\Http\ApiResponse;
use App\Infrastructure\Notifications\LiveServer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * AC 9.8: lets a browser listen on the logged-in user's own private channel and on nothing else. It replaces Laravel's
 * /broadcasting/auth, which skips the CSRF check. The answer also signs the user's id: Reverb keeps it with the
 * connection, and closing a user's connections (AC 11.1) finds them by it.
 */
final class LiveChannelController
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = (int) $request->user()?->getAuthIdentifier();
        $channel = 'private-'.User::channel($user);
        $socket = $request->json('socket_id');
        $live = LiveServer::client();

        if ($live === null || $request->json('channel_name') !== $channel || ! is_string($socket) || preg_match('/\A\d+\.\d+\z/', $socket) !== 1) {
            return ApiResponse::error('Forbidden', 403);
        }

        return JsonResponse::fromJsonString($live->authorizeChannel($channel, $socket, (string) json_encode(['user_id' => (string) $user])));
    }
}
