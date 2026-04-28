<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\LoginServiceProvider;
use App\Providers\TelescopeServiceProvider;

return [
    AppServiceProvider::class,
    LoginServiceProvider::class,
    TelescopeServiceProvider::class,
    Akaunting\Setting\Provider::class,
];
