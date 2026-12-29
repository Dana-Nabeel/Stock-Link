<?php

namespace App\Http\Controllers\Notifications;

use App\Domain\Notifications\MarkAsRead;
use App\Domain\Notifications\NotificationError;
use App\Domain\Notifications\Ports\NotificationRepository;
use App\Http\ApiResponse;
use App\Http\Controllers\Ordering\ReadsOrderRequest;
use App\Infrastructure\Notifications\Queries\UserNotifications;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Story 9, every role: the logged-in user's own notifications, and marking one as read. */
final class NotificationController
{
    use ReadsOrderRequest;

    public function __construct(private readonly NotificationRepository $notifications) {}

    /** `channel` is the private channel the user's live notifications arrive on. */
    public function index(Request $request, UserNotifications $list): JsonResponse
    {
        $user = self::user($request);

        return new JsonResponse([
            ...$list->page($user, self::page($request)),
            'unread_count' => $this->notifications->unreadCount($user),
            'channel' => User::channel($user),
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return new JsonResponse(['unread_count' => $this->notifications->unreadCount(self::user($request))]);
    }

    public function show(Request $request, string $notification, UserNotifications $list): JsonResponse
    {
        $found = $list->find(self::user($request), $notification);

        return $found === null ? ApiResponse::error('NotFound', 404) : new JsonResponse($found);
    }

    public function read(Request $request, string $notification, MarkAsRead $mark): JsonResponse
    {
        $result = $mark(self::user($request), $notification);

        return match ($result->error) {
            null => ApiResponse::success('NotificationRead', group: 'notifications', details: ['unread_count' => $result->value]),
            NotificationError::NotFound => ApiResponse::error($result->error->value, 404),
        };
    }
}
