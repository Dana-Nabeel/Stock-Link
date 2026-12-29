<?php

namespace App\Infrastructure\Notifications;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Stores a notification in the caller's transaction and broadcasts it once that transaction commits, so nobody hears
 * of a change that was rolled back (ADR-0005). The stored row is the source of truth: a live server that is down is
 * logged and never undoes or fails the action.
 */
final readonly class UserNotifier
{
    public function send(User $user, UserNotification $notification): void
    {
        $notification = clone $notification;
        // Version 7 ids grow with time, so notifications of the same second keep their order in the list.
        $notification->id = (string) Str::uuid7();

        Notification::sendNow($user, $notification, ['database']);
        DB::afterCommit(fn () => $this->broadcast($user, $notification));
    }

    private function broadcast(User $user, UserNotification $notification): void
    {
        try {
            Notification::sendNow($user, $notification, ['broadcast']);
        } catch (\Throwable) {
            Log::error('broadcast_failed', ['event' => 'broadcast_failed', 'user_id' => $user->getKey(), 'type' => $notification->type()]);
        }
    }
}
