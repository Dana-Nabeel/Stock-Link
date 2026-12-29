<?php

namespace App\Infrastructure\Notifications;

use App\Domain\Notifications\Ports\LiveConnections;
use Illuminate\Support\Facades\Log;

/** Reverb finds the user's connections by the `user_id` signed in LiveChannelController. */
final readonly class ReverbLiveConnections implements LiveConnections
{
    public function close(int $userId): void
    {
        try {
            LiveServer::client()?->terminateUserConnections((string) $userId);
        } catch (\Throwable) {
            Log::error('live_connections_not_closed', ['event' => 'live_connections_not_closed', 'user_id' => $userId]);
        }
    }
}
