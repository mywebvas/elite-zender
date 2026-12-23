<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\PerformanceMonitorServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    PerformanceMonitorServiceProvider::class,
];
