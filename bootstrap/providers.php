<?php

use App\Providers\AppServiceProvider;
use App\Providers\CatalogServiceProvider;
use App\Providers\IdentityServiceProvider;
use App\Providers\NotificationsServiceProvider;
use App\Providers\OrderingServiceProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    CatalogServiceProvider::class,
    OrderingServiceProvider::class,
    NotificationsServiceProvider::class,
];
