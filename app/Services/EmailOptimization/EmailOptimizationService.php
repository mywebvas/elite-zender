<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

use App\Models\Tenant;
use App\Models\Campaign;
use App\Models\Contact;
use Symfony\Component\Mime\Email;
use Illuminate\Support\Facades\Log;

/**
 * Main orchestrator for email optimization.
 *
 * Coordinates all optimization components and provides a single
 * entry point for optimizing emails before sending.
 */
final class EmailOptimizationService
{
    private MimeOptimizer $mimeOptimizer;
    private HeaderOptimizer $headerOptimizer;
    private ContentAnalyzer $contentAnalyzer;

    public function __construct()
    {
        $this->mimeOptimizer = new MimeOptimizer();
        $this->headerOptimizer = new HeaderOptimizer();
        $this->contentAnalyzer = new ContentAnalyzer();
    }

    /**
     * Optimize an email for deliverability.
     *
     * @param Email $email The email to optimize
     * @param OptimizationContext $context Optimization context
     * @return OptimizedEmail Result with optimized email and metadata
     */
    public function optimize(Email $email, OptimizationContext $context): OptimizedEmail
    {
        $startTime = microtime(true);

        // Check if optimization is enabled
        if (!$context->shouldOptimize()) {
            return new OptimizedEmail(
                email: $email,
                optimized: false,
                reason: 'Optimization disabled',
                processingTimeMs: 0,
            );
        }

        $tier = $context->optimizationTier();
        $provider = $context->recipientProvider();

        Log::debug('Starting email optimization', [
            'tier' => $tier->value,
            'provider' => $provider,
            'campaign_id' => $context->campaign?->getKey(),
            'contact_id' => $context->contact->getKey(),
        ]);

        try {
            // Apply optimizations in order
            $email = $this->mimeOptimizer->optimize($email, $context);
            $email = $this->headerOptimizer->optimize($email, $context);

            // Content analysis (tier-dependent)
            $contentAnalysis = null;
            if ($tier->supportsContentAnalysis()) {
                $htmlBody = $email->getHtmlBody() ?? '';
                $textBody = $email->getTextBody();

                $contentAnalysis = $this->contentAnalyzer->analyze($htmlBody, $textBody, $context);

                // Log content issues for monitoring
                if (!empty($contentAnalysis['issues'])) {
                    Log::info('Email content issues detected', [
                        'campaign_id' => $context->campaign?->getKey(),
                        'contact_id' => $context->contact->getKey(),
                        'issues' => $contentAnalysis['issues'],
                        'score' => $contentAnalysis['score'],
                    ]);
                }
            }

            $processingTime = (microtime(true) - $startTime) * 1000;

            // Validate processing time against tier limit
            $maxTime = $tier->maxProcessingTimeMs();
            if ($processingTime > $maxTime) {
                Log::warning('Email optimization exceeded time budget', [
                    'tier' => $tier->value,
                    'processing_time_ms' => $processingTime,
                    'max_time_ms' => $maxTime,
                ]);
            }

            Log::debug('Email optimization completed', [
                'tier' => $tier->value,
                'provider' => $provider,
                'processing_time_ms' => $processingTime,
                'content_score' => $contentAnalysis['score'] ?? null,
            ]);

            return new OptimizedEmail(
                email: $email,
                optimized: true,
                reason: 'Optimized for ' . $provider . ' using ' . $tier->strategyName() . ' strategy',
                processingTimeMs: $processingTime,
                contentAnalysis: $contentAnalysis,
                tier: $tier,
                provider: $provider,
            );

        } catch (\Throwable $e) {
            Log::error('Email optimization failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'campaign_id' => $context->campaign?->getKey(),
                'contact_id' => $context->contact->getKey(),
            ]);

            // On failure, return unoptimized email
            // User choice determines if we should block or degrade
            return new OptimizedEmail(
                email: $email,
                optimized: false,
                reason: 'Optimization failed: ' . $e->getMessage(),
                processingTimeMs: (microtime(true) - $startTime) * 1000,
                error: $e,
            );
        }
    }

    /**
     * Create optimization context from campaign send.
     */
    public function createContextForCampaign(
        Tenant $tenant,
        Campaign $campaign,
        Contact $contact,
        string $subject,
        string $htmlBody,
        ?string $textBody = null,
    ): OptimizationContext {
        return OptimizationContext::fromCampaign(
            tenant: $tenant,
            campaign: $campaign,
            contact: $contact,
            subject: $subject,
            htmlBody: $htmlBody,
            textBody: $textBody,
        );
    }

    /**
     * Create optimization context for transactional email.
     */
    public function createContextForTransactional(
        Tenant $tenant,
        Contact $contact,
        string $subject,
        string $htmlBody,
        ?string $textBody = null,
    ): OptimizationContext {
        return new OptimizationContext(
            tenant: $tenant,
            campaign: null,
            contact: $contact,
            subject: $subject,
            htmlBody: $htmlBody,
            textBody: $textBody,
        );
    }

    /**
     * Batch optimize multiple emails (for high-volume sends).
     *
     * @param array<Email> $emails Emails to optimize
     * @param OptimizationContext $context Base context (will be cloned per email)
     * @return array<OptimizedEmail> Optimized emails
     */
    public function batchOptimize(array $emails, OptimizationContext $context): array
    {
        $results = [];

        foreach ($emails as $email) {
            $results[] = $this->optimize($email, $context);
        }

        return $results;
    }

    /**
     * Get optimization statistics for monitoring.
     *
     * @return array{total_optimized: int, avg_processing_time_ms: float, issues_found: int}
     */
    public function getStatistics(): array
    {
        // This would integrate with your metrics/monitoring system
        // For now, return placeholder structure
        return [
            'total_optimized' => 0,
            'avg_processing_time_ms' => 0.0,
            'issues_found' => 0,
        ];
    }
}