<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

use Symfony\Component\Mime\Email;

/**
 * Result of email optimization.
 *
 * Contains the optimized email and metadata about what was done.
 */
final class OptimizedEmail
{
    public function __construct(
        public readonly Email $email,
        public readonly bool $optimized,
        public readonly string $reason,
        public readonly float $processingTimeMs,
        public readonly ?array $contentAnalysis = null,
        public readonly ?OptimizationTier $tier = null,
        public readonly ?string $provider = null,
        public readonly ?\Throwable $error = null,
    ) {}

    /**
     * Check if optimization was successful.
     */
    public function isSuccess(): bool
    {
        return $this->optimized && $this->error === null;
    }

    /**
     * Check if optimization failed.
     */
    public function isFailed(): bool
    {
        return !$this->optimized || $this->error !== null;
    }

    /**
     * Get content score (0-1, higher is better).
     */
    public function getContentScore(): ?float
    {
        return $this->contentAnalysis['score'] ?? null;
    }

    /**
     * Get content issues found.
     *
     * @return list<string>
     */
    public function getContentIssues(): array
    {
        return $this->contentAnalysis['issues'] ?? [];
    }

    /**
     * Get content recommendations.
     *
     * @return list<string>
     */
    public function getContentRecommendations(): array
    {
        return $this->contentAnalysis['recommendations'] ?? [];
    }

    /**
     * Get optimization summary for logging/reporting.
     */
    public function getSummary(): array
    {
        return [
            'optimized' => $this->optimized,
            'reason' => $this->reason,
            'processing_time_ms' => round($this->processingTimeMs, 2),
            'tier' => $this->tier?->value,
            'provider' => $this->provider,
            'content_score' => $this->getContentScore(),
            'content_issues' => count($this->getContentIssues()),
            'has_error' => $this->error !== null,
        ];
    }

    /**
     * Convert to user-friendly report.
     */
    public function getUserReport(): string
    {
        if (!$this->optimized) {
            return "Email was not optimized: {$this->reason}";
        }

        $report = "Email optimized for {$this->provider} using {$this->tier->strategyName()} strategy.\n";
        $report .= "Processing time: " . round($this->processingTimeMs, 2) . "ms\n";

        if ($this->getContentScore() !== null) {
            $report .= "Content score: " . round($this->getContentScore() * 100) . "%\n";
        }

        if (!empty($this->getContentIssues())) {
            $report .= "\nIssues found:\n";
            foreach ($this->getContentIssues() as $issue) {
                $report .= "- {$issue}\n";
            }
        }

        if (!empty($this->getContentRecommendations())) {
            $report .= "\nRecommendations:\n";
            foreach ($this->getContentRecommendations() as $rec) {
                $report .= "- {$rec}\n";
            }
        }

        return $report;
    }
}