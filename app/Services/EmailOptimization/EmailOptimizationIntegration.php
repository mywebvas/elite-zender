<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

use App\Models\Tenant;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\SmtpAccount;
use App\Jobs\SendCampaignChunkJob;
use Illuminate\Support\Facades\Log;

/**
 * Integration service for email optimization in the sending pipeline.
 *
 * Shows how to integrate the optimization system with existing
 * campaign sending infrastructure.
 */
final class EmailOptimizationIntegration
{
    private EmailOptimizationService $optimizer;

    public function __construct()
    {
        $this->optimizer = app(EmailOptimizationService::class);
    }

    /**
     * Optimize email before sending in campaign context.
     *
     * This is the main integration point for campaign sends.
     *
     * @param Tenant $tenant The tenant sending the email
     * @param Campaign $campaign The campaign being sent
     * @param Contact $contact The recipient contact
     * @param string $subject Email subject
     * @param string $htmlBody HTML body
     * @param string|null $textBody Plain text body (optional)
     * @param array $attachments Attachments (optional)
     * @param array $inlineImages Inline images (optional)
     * @return OptimizedEmail Optimization result
     */
    public function optimizeForCampaignSend(
        Tenant $tenant,
        Campaign $campaign,
        Contact $contact,
        string $subject,
        string $htmlBody,
        ?string $textBody = null,
        array $attachments = [],
        array $inlineImages = [],
    ): OptimizedEmail {
        $context = $this->optimizer->createContextForCampaign(
            tenant: $tenant,
            campaign: $campaign,
            contact: $contact,
            subject: $subject,
            htmlBody: $htmlBody,
            textBody: $textBody,
        );

        // Build the email
        $email = new \Symfony\Component\Mime\Email();
        $email->subject($subject);
        $email->html($htmlBody);

        if ($textBody !== null) {
            $email->text($textBody);
        }

        // Add attachments
        foreach ($attachments as $attachment) {
            $email->attach($attachment['path'], [
                'as' => $attachment['name'] ?? null,
                'mime' => $attachment['mime'] ?? null,
            ]);
        }

        // Add inline images
        foreach ($inlineImages as $cid => $image) {
            $email->embed($image['path'], $cid, [
                'mime' => $image['mime'] ?? null,
            ]);
        }

        // Optimize
        $optimized = $this->optimizer->optimize($email, $context);

        // Log optimization results for monitoring
        $this->logOptimizationResults($optimized, $campaign, $contact);

        return $optimized;
    }

    /**
     * Optimize email for transactional sends.
     */
    public function optimizeForTransactionalSend(
        Tenant $tenant,
        Contact $contact,
        string $subject,
        string $htmlBody,
        ?string $textBody = null,
    ): OptimizedEmail {
        $context = $this->optimizer->createContextForTransactional(
            tenant: $tenant,
            contact: $contact,
            subject: $subject,
            htmlBody: $htmlBody,
            textBody: $textBody,
        );

        $email = new \Symfony\Component\Mime\Email();
        $email->subject($subject);
        $email->html($htmlBody);

        if ($textBody !== null) {
            $email->text($textBody);
        }

        $optimized = $this->optimizer->optimize($email, $context);

        $this->logOptimizationResults($optimized, null, $contact);

        return $optimized;
    }

    /**
     * Handle optimization failure based on user preference.
     *
     * @param OptimizedEmail $result Optimization result
     * @param string $fallbackStrategy Strategy: 'block', 'degrade', or 'retry'
     * @return bool True if send should proceed, false if blocked
     */
    public function handleOptimizationFailure(
        OptimizedEmail $result,
        string $fallbackStrategy = 'degrade',
    ): bool {
        return match($fallbackStrategy) {
            'block' => false,
            'degrade' => true,
            'retry' => $this->retryOptimization($result),
            default => true, // Default to degrade
        };
    }

    /**
     * Retry optimization with different strategy.
     */
    private function retryOptimization(OptimizedEmail $result): bool
    {
        // For now, just log the retry attempt
        // In production, you might:
        // 1. Try with a different tier
        // 2. Try with simplified optimization
        // 3. Queue for manual review

        Log::info('Retrying email optimization', [
            'original_error' => $result->error?->getMessage(),
            'original_tier' => $result->tier?->value,
        ]);

        // For MVP, we just degrade
        return true;
    }

    /**
     * Log optimization results for monitoring.
     */
    private function logOptimizationResults(
        OptimizedEmail $result,
        ?Campaign $campaign,
        Contact $contact,
    ): void {
        $logData = [
            'contact_id' => $contact->getKey(),
            'campaign_id' => $campaign?->getKey(),
            'optimized' => $result->optimized,
            'processing_time_ms' => round($result->processingTimeMs, 2),
            'provider' => $result->provider,
            'tier' => $result->tier?->value,
            'content_score' => $result->getContentScore(),
        ];

        if ($result->isSuccess()) {
            Log::info('Email optimization successful', $logData);
        } elseif ($result->isFailed()) {
            Log::warning('Email optimization failed', array_merge($logData, [
                'error' => $result->error?->getMessage(),
                'reason' => $result->reason,
            ]));
        }

        // Log content issues if any
        $issues = $result->getContentIssues();
        if (!empty($issues)) {
            Log::info('Email content issues', array_merge($logData, [
                'issues' => $issues,
                'recommendations' => $result->getContentRecommendations(),
            ]));
        }
    }

    /**
     * Get optimization report for a campaign.
     *
     * This would integrate with your reporting system.
     */
    public function getCampaignOptimizationReport(Campaign $campaign): array
    {
        // This is a placeholder - in production, you'd query your metrics
        return [
            'campaign_id' => $campaign->getKey(),
            'total_emails' => 0,
            'optimized_count' => 0,
            'avg_content_score' => 0.0,
            'common_issues' => [],
        ];
    }

    /**
     * Check if optimization should be applied for a tenant.
     */
    public function shouldOptimizeForTenant(Tenant $tenant): bool
    {
        $setting = $tenant->setting('email_optimization_enabled');

        // Default to true if not set
        return $setting === null || $setting === true;
    }

    /**
     * Get optimization settings for a tenant.
     */
    public function getOptimizationSettings(Tenant $tenant): array
    {
        return [
            'enabled' => $this->shouldOptimizeForTenant($tenant),
            'tier' => $tenant->subscription?->plan?->code ?? 'free',
            'fallback_strategy' => $tenant->setting('email_optimization_fallback') ?? 'degrade',
            'content_analysis' => $tenant->setting('email_optimization_content_analysis') ?? true,
        ];
    }
}