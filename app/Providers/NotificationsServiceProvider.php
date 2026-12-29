<?php

namespace App\Providers;

use App\Domain\Notifications\Ports\LiveConnections;
use App\Domain\Notifications\Ports\NotificationRepository;
use App\Infrastructure\Notifications\DatabaseNotificationRepository;
use App\Infrastructure\Notifications\ReverbLiveConnections;
use Illuminate\Support\ServiceProvider;

final class NotificationsServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        NotificationRepository::class => DatabaseNotificationRepository::class,
        LiveConnections::class => ReverbLiveConnections::class,
    ];
}
