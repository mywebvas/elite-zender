<?php

declare(strict_types=1);

namespace App\Services\Performance;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * A/B Testing Framework
 *
 * Simple A/B testing framework for feature flags and UI variations:
 * - Feature flags
 * - A/B test assignment
 * - Variant tracking
 * - Conversion tracking
 * - Statistical analysis
 */
class ABTestingFramework
{
    private const CACHE_PREFIX = 'ab_test_';
    private const DEFAULT_VARIANTS = ['control', 'variant_a', 'variant_b'];

    /**
     * Get user's variant for a test.
     */
    public function getVariant(string $testName, string $userId): string
    {
        $cacheKey = self::CACHE_PREFIX . $testName . '_' . $userId;

        // Check if user already assigned
        $variant = Cache::get($cacheKey);

        if ($variant) {
            return $variant;
        }

        // Assign new variant
        $variant = $this->assignVariant($testName, $userId);

        // Cache assignment
        Cache::put($cacheKey, $variant, 86400 * 30); // 30 days

        return $variant;
    }

    /**
     * Assign user to a variant.
     */
    private function assignVariant(string $testName, string $userId): string
    {
        $test = $this->getTest($testName);

        if (!$test) {
            return 'control'; // Default to control if test not found
        }

        // Use consistent hashing for deterministic assignment
        $hash = crc32($testName . $userId);
        $variants = $test['variants'] ?? self::DEFAULT_VARIANTS;
        $weights = $test['weights'] ?? array_fill(0, count($variants), 1 / count($variants));

        $random = ($hash % 10000) / 10000;
        $cumulative = 0;

        foreach ($variants as $index => $variant) {
            $cumulative += $weights[$index];
            if ($random <= $cumulative) {
                return $variant;
            }
        }

        return $variants[0]; // Fallback to first variant
    }

    /**
     * Get test configuration.
     */
    private function getTest(string $testName): ?array
    {
        // In production, this would come from database or config
        // For now, return a simple structure
        $tests = [
            'campaign_cta_color' => [
                'variants' => ['control', 'variant_a', 'variant_b'],
                'weights' => [0.33, 0.33, 0.34],
                'active' => true,
            ],
            'dashboard_layout' => [
                'variants' => ['control', 'variant_a'],
                'weights' => [0.5, 0.5],
                'active' => true,
            ],
            'onboarding_steps' => [
                'variants' => ['control', 'variant_a', 'variant_b'],
                'weights' => [0.33, 0.33, 0.34],
                'active' => false,
            ],
        ];

        return $tests[$testName] ?? null;
    }

    /**
     * Track conversion for a test.
     */
    public function trackConversion(string $testName, string $userId, string $conversionType, array $metadata = []): void
    {
        $variant = $this->getVariant($testName, $userId);

        Log::info('A/B test conversion', [
            'test' => $testName,
            'variant' => $variant,
            'user_id' => $userId,
            'conversion_type' => $conversionType,
            'metadata' => $metadata,
            'timestamp' => now()->toIso8601String(),
        ]);

        // In production, this would save to database
        // For now, just log
    }

    /**
     * Track impression for a test.
     */
    public function trackImpression(string $testName, string $userId): void
    {
        $variant = $this->getVariant($testName, $userId);

        Log::info('A/B test impression', [
            'test' => $testName,
            'variant' => $variant,
            'user_id' => $userId,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get test results.
     */
    public function getResults(string $testName): array
    {
        // In production, this would query database
        // For now, return mock data
        return [
            'test' => $testName,
            'status' => 'running',
            'start_date' => now()->subDays(7)->toIso8601String(),
            'variants' => [
                'control' => [
                    'impressions' => 1250,
                    'conversions' => 87,
                    'conversion_rate' => 6.96,
                ],
                'variant_a' => [
                    'impressions' => 1198,
                    'conversions' => 94,
                    'conversion_rate' => 7.85,
                ],
                'variant_b' => [
                    'impressions' => 1203,
                    'conversions' => 102,
                    'conversion_rate' => 8.48,
                ],
            ],
            'winner' => 'variant_b',
            'confidence' => 95.2,
            'recommendation' => 'Variant B shows 21.8% improvement over control with 95.2% confidence',
        ];
    }

    /**
     * Check if feature flag is enabled.
     */
    public function isEnabled(string $featureName, string $userId): bool
    {
        $cacheKey = self::CACHE_PREFIX . 'feature_' . $featureName . '_' . $userId;

        $enabled = Cache::get($cacheKey);

        if ($enabled !== null) {
            return $enabled;
        }

        // Simple percentage-based rollout
        $rolloutPercentage = $this->getFeatureRollout($featureName);
        $hash = crc32($featureName . $userId);
        $random = ($hash % 100);

        $enabled = $random < $rolloutPercentage;

        Cache::put($cacheKey, $enabled, 3600); // 1 hour

        return $enabled;
    }

    /**
     * Get feature rollout percentage.
     */
    private function getFeatureRollout(string $featureName): int
    {
        // In production, this would come from database or config
        $rollouts = [
            'new_dashboard' => 50,
            'ai_optimization' => 25,
            'advanced_analytics' => 10,
            'beta_features' => 5,
        ];

        return $rollouts[$featureName] ?? 0;
    }

    /**
     * Calculate statistical significance.
     */
    public function calculateSignificance(array $control, array $variant): float
    {
        // Simplified statistical significance calculation
        // In production, use proper statistical library

        $controlRate = $control['conversions'] / $control['impressions'];
        $variantRate = $variant['conversions'] / $variant['impressions'];

        $pooledRate = ($control['conversions'] + $variant['conversions']) /
                      ($control['impressions'] + $variant['impressions']);

        $standardError = sqrt($pooledRate * (1 - $pooledRate) *
            (1 / $control['impressions'] + 1 / $variant['impressions']));

        $zScore = abs($variantRate - $controlRate) / $standardError;

        // Convert z-score to confidence (simplified)
        $confidence = min(99.9, $zScore * 33);

        return round($confidence, 1);
    }

    /**
     * Get test recommendation.
     */
    public function getRecommendation(string $testName): array
    {
        $results = $this->getResults($testName);

        if (!$results || $results['status'] !== 'running') {
            return [
                'recommendation' => 'Test not active or completed',
                'action' => 'none',
            ];
        }

        $winner = $results['winner'];
        $confidence = $results['confidence'];

        if ($confidence >= 95) {
            return [
                'recommendation' => $results['recommendation'],
                'action' => 'rollout',
                'confidence' => $confidence,
            ];
        } elseif ($confidence >= 90) {
            return [
                'recommendation' => 'Promising results, continue testing',
                'action' => 'continue',
                'confidence' => $confidence,
            ];
        } else {
            return [
                'recommendation' => 'Insufficient data, continue testing',
                'action' => 'continue',
                'confidence' => $confidence,
            ];
        }
    }
}