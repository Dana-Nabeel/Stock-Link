<?php

namespace App\Providers;

use App\Domain\Ordering\Ports\CartRepository;
use App\Infrastructure\Ordering\DatabaseCartRepository;
use Illuminate\Support\ServiceProvider;

final class OrderingServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        CartRepository::class => DatabaseCartRepository::class,
    ];
}
