<?php

namespace App\Providers;

use App\Domain\Identity\Ports\AccountRepository;
use App\Domain\Identity\Ports\AccountSessions;
use App\Domain\Identity\Ports\AccountStatuses;
use App\Domain\Identity\Ports\AdminNotifier;
use App\Domain\Identity\Ports\AuthLog;
use App\Domain\Identity\Ports\DecisionMailer;
use App\Domain\Identity\Ports\EmailLinkRepository;
use App\Domain\Identity\Ports\EmailSendLimiter;
use App\Domain\Identity\Ports\LoginAttemptRepository;
use App\Domain\Identity\Ports\PasswordHasher;
use App\Domain\Identity\Ports\PasswordVerifier;
use App\Domain\Identity\Ports\RegistrationMailer;
use App\Domain\Identity\Ports\RegistrationReviews;
use App\Domain\Identity\Ports\TokenGenerator;
use App\Domain\Identity\Ports\UserRepository;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Http\ApiResponse;
use App\Infrastructure\Identity\BcryptPasswordHasher;
use App\Infrastructure\Identity\BcryptPasswordVerifier;
use App\Infrastructure\Identity\CacheEmailSendLimiter;
use App\Infrastructure\Identity\DatabaseAccountRepository;
use App\Infrastructure\Identity\DatabaseAccountSessions;
use App\Infrastructure\Identity\DatabaseAccountStatuses;
use App\Infrastructure\Identity\DatabaseAdminNotifier;
use App\Infrastructure\Identity\DatabaseEmailLinkRepository;
use App\Infrastructure\Identity\DatabaseLoginAttemptRepository;
use App\Infrastructure\Identity\DatabaseRegistrationReviews;
use App\Infrastructure\Identity\DatabaseUserRepository;
use App\Infrastructure\Identity\LogAuthLog;
use App\Infrastructure\Identity\QueuedDecisionMailer;
use App\Infrastructure\Identity\QueuedRegistrationMailer;
use App\Infrastructure\Identity\RandomTokenGenerator;
use App\Infrastructure\Shared\DatabaseUnitOfWork;
use App\Infrastructure\Shared\SystemClock;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class IdentityServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        Clock::class => SystemClock::class,
        UnitOfWork::class => DatabaseUnitOfWork::class,
        UserRepository::class => DatabaseUserRepository::class,
        EmailLinkRepository::class => DatabaseEmailLinkRepository::class,
        RegistrationMailer::class => QueuedRegistrationMailer::class,
        AdminNotifier::class => DatabaseAdminNotifier::class,
        PasswordHasher::class => BcryptPasswordHasher::class,
        TokenGenerator::class => RandomTokenGenerator::class,
        EmailSendLimiter::class => CacheEmailSendLimiter::class,
        AccountRepository::class => DatabaseAccountRepository::class,
        LoginAttemptRepository::class => DatabaseLoginAttemptRepository::class,
        PasswordVerifier::class => BcryptPasswordVerifier::class,
        AuthLog::class => LogAuthLog::class,
        RegistrationReviews::class => DatabaseRegistrationReviews::class,
        DecisionMailer::class => QueuedDecisionMailer::class,
        AccountStatuses::class => DatabaseAccountStatuses::class,
        AccountSessions::class => DatabaseAccountSessions::class,
    ];

    public function boot(): void
    {
        // Spec 4.1: registration, re-application and email verification share 5 requests a minute per client IP.
        RateLimiter::for('identity', fn (Request $request) => Limit::perMinute(5)
            ->by('identity:'.$request->ip())
            ->response(fn (Request $request, array $headers) => ApiResponse::error('RateLimited', 429, headers: $headers)));

        // Spec 4.1: every other authenticated route allows 60 requests a minute per logged-in user.
        RateLimiter::for('authenticated', fn (Request $request) => Limit::perMinute(60)
            ->by('user:'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
            ->response(fn (Request $request, array $headers) => ApiResponse::error('RateLimited', 429, headers: $headers)));

        // Spec 4.1: login allows 10 requests a minute per client IP, on top of the per-email lock (domain invariant 4).
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)
            ->by('login:'.$request->ip())
            ->response(fn (Request $request, array $headers) => ApiResponse::error('RateLimited', 429, headers: $headers)));
    }
}
