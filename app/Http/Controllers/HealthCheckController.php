<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Health Check Controller
 *
 * Provides health check endpoint for load balancers and monitoring:
 * - Database connectivity
 * - Redis connectivity
 * - Queue status
 * - Disk space
 * - Memory usage
 *
 * Endpoint: GET /health
 */
class HealthCheckController extends Controller
{
    /**
     * Health check endpoint.
     */
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
            'cache' => $this->checkCache(),
            'disk' => $this->checkDiskSpace(),
            'memory' => $this->checkMemory(),
        ];

        $healthy = collect($checks)->every(fn ($check) => $check['status'] === 'healthy');

        return response()->json([
            'status' => $healthy ? 'healthy' : 'unhealthy',
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
            'version' => config('app.version', '1.0.0'),
            'environment' => app()->environment(),
        ], $healthy ? 200 : 503);
    }

    /**
     * Check database connectivity.
     */
    private function checkDatabase(): array
    {
        try {
            $start = microtime(true);
            DB::connection()->getPdo();
            $queryTime = (microtime(true) - $start) * 1000;

            return [
                'status' => 'healthy',
                'connection' => config('database.default'),
                'query_time_ms' => round($queryTime, 2),
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check Redis connectivity.
     */
    private function checkRedis(): array
    {
        try {
            $start = microtime(true);
            Redis::connection()->ping();
            $responseTime = (microtime(true) - $start) * 1000;

            return [
                'status' => 'healthy',
                'response_time_ms' => round($responseTime, 2),
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check cache connectivity.
     */
    private function checkCache(): array
    {
        try {
            $start = microtime(true);
            Cache::put('health_check', 'ok', 10);
            $value = Cache::get('health_check');
            $responseTime = (microtime(true) - $start) * 1000;

            if ($value !== 'ok') {
                throw new \Exception('Cache read/write failed');
            }

            return [
                'status' => 'healthy',
                'driver' => config('cache.default'),
                'response_time_ms' => round($responseTime, 2),
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check disk space.
     */
    private function checkDiskSpace(): array
    {
        try {
            $path = storage_path();
            $free = disk_free_space($path);
            $total = disk_total_space($path);
            $used = $total - $free;
            $percentage = ($used / $total) * 100;

            $status = 'healthy';
            if ($percentage > 90) {
                $status = 'critical';
            } elseif ($percentage > 80) {
                $status = 'warning';
            }

            return [
                'status' => $status,
                'free_mb' => round($free / 1024 / 1024, 2),
                'total_mb' => round($total / 1024 / 1024, 2),
                'used_percentage' => round($percentage, 2),
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check memory usage.
     */
    private function checkMemory(): array
    {
        try {
            $current = memory_get_usage(true);
            $peak = memory_get_peak_usage(true);
            $limit = ini_get('memory_limit');

            // Convert memory_limit to bytes
            if ($limit === '-1') {
                $limitBytes = PHP_INT_MAX;
            } else {
                $limitBytes = $this->convertToBytes($limit);
            }

            $percentage = ($current / $limitBytes) * 100;

            $status = 'healthy';
            if ($percentage > 90) {
                $status = 'critical';
            } elseif ($percentage > 80) {
                $status = 'warning';
            }

            return [
                'status' => $status,
                'current_mb' => round($current / 1024 / 1024, 2),
                'peak_mb' => round($peak / 1024 / 1024, 2),
                'limit_mb' => round($limitBytes / 1024 / 1024, 2),
                'usage_percentage' => round($percentage, 2),
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Convert memory limit string to bytes.
     */
    private function convertToBytes(string $limit): int
    {
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit) - 1]);
        $limit = (int) $limit;

        switch ($last) {
            case 'g':
                $limit *= 1024;
            case 'm':
                $limit *= 1024;
            case 'k':
                $limit *= 1024;
        }

        return $limit;
    }
}