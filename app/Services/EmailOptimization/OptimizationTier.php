<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

/**
 * Optimization tiers based on plan level.
 *
 * Higher tiers get more computational budget for deeper analysis
 * and more sophisticated optimization strategies.
 */
final enum OptimizationTier: string
{
    /**
     * Fast tier (<50ms overhead).
     *
     * Minimal processing: basic MIME fixes, essential headers only.
     * Suitable for free tier and high-volume sends.
     */
    case Fast = 'fast';

    /**
     * Balanced tier (100-300ms overhead).
     *
     * Smart optimization with caching: content analysis, provider detection,
     * adaptive relay selection.
     * Suitable for starter and growth plans.
     */
    case Balanced = 'balanced';

    /**
     * Deep tier (500ms-2s overhead).
     *
     * Comprehensive analysis: ML scoring, reputation tracking, A/B testing,
     * automated optimization strategy selection.
     * Suitable for scale and enterprise plans.
     */
    case Deep = 'deep';

    /**
     * Get maximum processing time in milliseconds.
     */
    public function maxProcessingTimeMs(): int
    {
        return match($this) {
            self::Fast => 50,
            self::Balanced => 300,
            self::Deep => 2000,
        };
    }

    /**
     * Check if this tier supports content analysis.
     */
    public function supportsContentAnalysis(): bool
    {
        return $this !== self::Fast;
    }

    /**
     * Check if this tier supports ML-based predictions.
     */
    public function supportsMLPredictions(): bool
    {
        return $this === self::Deep;
    }

    /**
     * Check if this tier supports A/B testing.
     */
    public function supportsABTesting(): bool
    {
        return $this === self::Deep;
    }

    /**
     * Get the optimization strategy name for logging.
     */
    public function strategyName(): string
    {
        return match($this) {
            self::Fast => 'fast-path',
            self::Balanced => 'smart-optimized',
            self::Deep => 'deep-analysis',
        };
    }
}