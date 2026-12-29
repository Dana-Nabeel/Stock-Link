<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Ports\AdminNotifier;
use App\Infrastructure\Identity\Notifications\RegistrationSubmitted;
use App\Infrastructure\Notifications\UserNotifier;
use App\Models\User;

final readonly class DatabaseAdminNotifier implements AdminNotifier
{
    public function __construct(private UserNotifier $notifier) {}

    public function registrationSubmitted(int $applicantUserId): void
    {
        $admins = User::query()->where('role', 'admin')->where('status', 'active')->orderBy('id')->get();

        foreach ($admins as $admin) {
            $this->notifier->send($admin, new RegistrationSubmitted($applicantUserId));
        }
    }
}
