<?php

namespace App\Providers;

use App\Domain\Ordering\Ports\CartRepository;
use App\Domain\Ordering\Ports\SubmissionLimiter;
use App\Domain\Ordering\Ports\SubmissionRepository;
use App\Domain\Ordering\Ports\SupplierNotifier;
use App\Infrastructure\Ordering\CacheSubmissionLimiter;
use App\Infrastructure\Ordering\DatabaseCartRepository;
use App\Infrastructure\Ordering\DatabaseSubmissionRepository;
use App\Infrastructure\Ordering\DatabaseSupplierNotifier;
use Illuminate\Support\ServiceProvider;

final class OrderingServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        CartRepository::class => DatabaseCartRepository::class,
        SubmissionRepository::class => DatabaseSubmissionRepository::class,
        SubmissionLimiter::class => CacheSubmissionLimiter::class,
        SupplierNotifier::class => DatabaseSupplierNotifier::class,
    ];
}
