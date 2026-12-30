<?php

namespace App\Providers;

use App\Domain\Ordering\Ports\AccountOrders;
use App\Domain\Ordering\Ports\CancellationNotifier;
use App\Domain\Ordering\Ports\CartRepository;
use App\Domain\Ordering\Ports\OrderNotifier;
use App\Domain\Ordering\Ports\OrderRepository;
use App\Domain\Ordering\Ports\SubmissionLimiter;
use App\Domain\Ordering\Ports\SubmissionRepository;
use App\Domain\Ordering\Ports\SupplierNotifier;
use App\Infrastructure\Ordering\CacheSubmissionLimiter;
use App\Infrastructure\Ordering\DatabaseAccountOrders;
use App\Infrastructure\Ordering\DatabaseCancellationNotifier;
use App\Infrastructure\Ordering\DatabaseCartRepository;
use App\Infrastructure\Ordering\DatabaseOrderNotifier;
use App\Infrastructure\Ordering\DatabaseOrderRepository;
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
        OrderRepository::class => DatabaseOrderRepository::class,
        OrderNotifier::class => DatabaseOrderNotifier::class,
        AccountOrders::class => DatabaseAccountOrders::class,
        CancellationNotifier::class => DatabaseCancellationNotifier::class,
    ];
}
