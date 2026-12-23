<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

/**
 * Performance Monitoring Service Provider
 *
 * Enables query monitoring and slow query logging for performance optimization.
 */
class PerformanceMonitorServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerQueryMonitor();
    }

    /**
     * Register query monitoring for slow query detection.
     */
    private function registerQueryMonitor(): void
    {
        $threshold = config('performance.database.slow_query_threshold', 1000);

        DB::listen(function ($query) use ($threshold) {
            // Log slow queries
            if ($query->time > $threshold) {
                Log::warning('Slow query detected', [
                    'sql' => $query->sql,
                    'bindings' => $query->bindings,
                    'time_ms' => $query->time,
                    'connection' => $query->connectionName,
                ]);
            }

            // In development, log all queries over 100ms
            if (app()->environment('local') && $query->time > 100) {
                Log::debug('Query performance', [
                    'sql' => $query->sql,
                    'time_ms' => $query->time,
                ]);
            }
        });
    }
}