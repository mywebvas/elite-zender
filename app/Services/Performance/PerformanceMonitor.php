<?php

declare(strict_types=1);

namespace App\Services\Performance;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * Performance Monitor
 *
 * Tracks Core Web Vitals and performance metrics:
 * - Largest Contentful Paint (LCP)
 * - First Input Delay (FID)
 * - Cumulative Layout Shift (CLS)
 * - Time to First Byte (TTFB)
 * - First Contentful Paint (FCP)
 */
class PerformanceMonitor
{
    private array $metrics = [];
    private array $timings = [];

    /**
     * Start timing a operation.
     */
    public function start(string $name): void
    {
        $this->timings[$name] = microtime(true);
    }

    /**
     * End timing an operation and record the duration.
     */
    public function end(string $name): float
    {
        if (!isset($this->timings[$name])) {
            return 0;
        }

        $duration = (microtime(true) - $this->timings[$name]) * 1000; // Convert to ms
        $this->metrics[$name] = $duration;

        return $duration;
    }

    /**
     * Record a metric.
     */
    public function record(string $name, float $value): void
    {
        $this->metrics[$name] = $value;
    }

    /**
     * Get all recorded metrics.
     */
    public function getMetrics(): array
    {
        return $this->metrics;
    }

    /**
     * Get metrics summary.
     */
    public function getSummary(): array
    {
        return [
            'total_metrics' => count($this->metrics),
            'slowest' => $this->getSlowest(),
            'fastest' => $this->getFastest(),
            'average' => $this->getAverage(),
            'metrics' => $this->metrics,
        ];
    }

    /**
     * Get slowest operation.
     */
    private function getSlowest(): array
    {
        if (empty($this->metrics)) {
            return [];
        }

        arsort($this->metrics);
        $name = array_key_first($this->metrics);

        return ['name' => $name, 'value' => $this->metrics[$name]];
    }

    /**
     * Get fastest operation.
     */
    private function getFastest(): array
    {
        if (empty($this->metrics)) {
            return [];
        }

        asort($this->metrics);
        $name = array_key_first($this->metrics);

        return ['name' => $name, 'value' => $this->metrics[$name]];
    }

    /**
     * Get average operation time.
     */
    private function getAverage(): float
    {
        if (empty($this->metrics)) {
            return 0;
        }

        return array_sum($this->metrics) / count($this->metrics);
    }

    /**
     * Log performance metrics.
     */
    public function log(): void
    {
        $summary = $this->getSummary();

        Log::info('Performance metrics', [
            'total_metrics' => $summary['total_metrics'],
            'slowest' => $summary['slowest'],
            'fastest' => $summary['fastest'],
            'average_ms' => round($summary['average'], 2),
            'metrics' => $summary['metrics'],
        ]);
    }

    /**
     * Check if performance is within acceptable thresholds.
     */
    public function checkThresholds(): array
    {
        $thresholds = [
            'lcp' => 2500, // Largest Contentful Paint (ms)
            'fid' => 100,  // First Input Delay (ms)
            'cls' => 0.1,  // Cumulative Layout Shift (score)
            'ttfb' => 800, // Time to First Byte (ms)
            'fcp' => 1800, // First Contentful Paint (ms)
        ];

        $violations = [];

        foreach ($thresholds as $metric => $threshold) {
            if (isset($this->metrics[$metric]) && $this->metrics[$metric] > $threshold) {
                $violations[] = [
                    'metric' => $metric,
                    'value' => $this->metrics[$metric],
                    'threshold' => $threshold,
                    'exceeded_by' => $this->metrics[$metric] - $threshold,
                ];
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'thresholds' => $thresholds,
        ];
    }

    /**
     * Record Core Web Vitals from JavaScript.
     */
    public function recordWebVitals(array $vitals): void
    {
        foreach ($vitals as $name => $value) {
            $this->record($name, $value);
        }
    }

    /**
     * Get performance report.
     */
    public function getReport(): array
    {
        $summary = $this->getSummary();
        $thresholds = $this->checkThresholds();

        return [
            'summary' => $summary,
            'thresholds' => $thresholds,
            'recommendations' => $this->getRecommendations(),
        ];
    }

    /**
     * Get performance recommendations.
     */
    private function getRecommendations(): array
    {
        $recommendations = [];

        if (isset($this->metrics['lcp']) && $this->metrics['lcp'] > 2500) {
            $recommendations[] = 'LCP is slow. Optimize largest content element (images, videos).';
        }

        if (isset($this->metrics['fid']) && $this->metrics['fid'] > 100) {
            $recommendations[] = 'FID is slow. Reduce JavaScript execution time.';
        }

        if (isset($this->metrics['cls']) && $this->metrics['cls'] > 0.1) {
            $recommendations[] = 'CLS is high. Set width/height for images and embeds.';
        }

        if (isset($this->metrics['ttfb']) && $this->metrics['ttfb'] > 800) {
            $recommendations[] = 'TTFB is slow. Optimize server response time, enable caching.';
        }

        if (isset($this->metrics['fcp']) && $this->metrics['fcp'] > 1800) {
            $recommendations[] = 'FCP is slow. Inline critical CSS, defer non-critical assets.';
        }

        return $recommendations;
    }
}