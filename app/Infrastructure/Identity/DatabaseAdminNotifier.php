<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\Ports\AdminNotifier;
use App\Infrastructure\Identity\Notifications\RegistrationSubmitted;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

final class DatabaseAdminNotifier implements AdminNotifier
{
    public function registrationSubmitted(int $applicantUserId): void
    {
        $admins = User::query()->where('role', 'admin')->where('status', 'active')->orderBy('id')->get();

        Notification::sendNow($admins, new RegistrationSubmitted($applicantUserId));
    }
}
