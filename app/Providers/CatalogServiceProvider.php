<?php

namespace App\Providers;

use App\Domain\Catalog\Ports\CategoryRepository;
use App\Domain\Catalog\Ports\ProductRepository;
use App\Domain\Shared\Ports\AuditLog;
use App\Http\ApiResponse;
use App\Infrastructure\Catalog\DatabaseCategoryRepository;
use App\Infrastructure\Catalog\DatabaseProductRepository;
use App\Infrastructure\Shared\DatabaseAuditLog;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class CatalogServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        CategoryRepository::class => DatabaseCategoryRepository::class,
        ProductRepository::class => DatabaseProductRepository::class,
        AuditLog::class => DatabaseAuditLog::class,
    ];

    public function boot(): void
    {
        // Spec 4.1: directory, catalog and category reads allow 120 requests a minute per logged-in user.
        RateLimiter::for('reads', fn (Request $request) => Limit::perMinute(120)
            ->by('reads:'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
            ->response(fn (Request $request, array $headers) => ApiResponse::error('RateLimited', 429, headers: $headers)));
    }
}
