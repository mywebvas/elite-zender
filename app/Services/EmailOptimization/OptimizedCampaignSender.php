<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\SmtpAccount;
use App\Models\CampaignEvent;
use App\Services\EmailHtmlRenderer;
use App\Support\UnsubscribeLink;
use App\Support\MergeTags;
use App\Services\SpinSyntaxService;
use App\Services\CampaignTracking;
use App\Services\WebhookDispatcher;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Optimized campaign email sender.
 *
 * Wraps the existing campaign sending pipeline with email optimization
 * to improve inbox placement and deliverability.
 *
 * Integrates:
 * - Email optimization (MIME, headers, content analysis)
 * - Adaptive relay selection (Phase 2.1)
 * - Real-time reputation tracking (Phase 2.2)
 */
final class OptimizedCampaignSender
{
    private EmailOptimizationService $optimizer;
    private SpinSyntaxService $spintax;
    private CampaignTracking $tracking;
    private EmailHtmlRenderer $renderer;
    private ?AdaptiveRelaySelector $relaySelector;
    private ?ReputationTracker $reputationTracker;

    public function __construct()
    {
        $this->optimizer = app(EmailOptimizationService::class);
        $this->spintax = app(SpinSyntaxService::class);
        $this->tracking = app(CampaignTracking::class);
        $this->renderer = app(EmailHtmlRenderer::class);

        // Initialize Phase 2-3 services if enabled
        $this->relaySelector = config('features.adaptive_relay_selection')
            ? app(AdaptiveRelaySelector::class)
            : null;

        $this->reputationTracker = config('features.reputation_tracking')
            ? app(ReputationTracker::class)
            : null;
    }

    /**
     * Send an optimized campaign email.
     *
     * @param Campaign $campaign The campaign being sent
     * @param Contact $contact The recipient
     * @param SmtpAccount $smtp The SMTP account to use
     * @param string $mailerKey The mailer configuration key
     * @return array{success: bool, optimization_result: ?OptimizedEmail, error: ?string}
     */
    public function send(
        Campaign $campaign,
        Contact $contact,
        SmtpAccount $smtp,
        string $mailerKey,
    ): array {
        $startTime = microtime(true);

        try {
            // Prepare email content with merge tags and spintax
            $data = MergeTags::forContact($contact);
            $seed = crc32($campaign->getKey() . '|' . $contact->getKey());

            $subject = $this->spintax->compile($campaign->subject ?? '', $data, $seed);
            $htmlBody = $this->spintax->compile($campaign->body_html ?? '', $data, $seed);
            $textBody = $this->spintax->compile($campaign->body_text ?? '', $data, $seed);

            // Inject tracking
            $htmlBody = $this->tracking->inject(
                $htmlBody,
                (string) $campaign->getKey(),
                (string) $contact->getKey()
            );

            // Add unsubscribe and footer
            $unsubUrl = UnsubscribeLink::for($campaign, $contact);
            $postalAddress = (string) ($campaign->tenant?->setting('postal_address') ?? '');

            $htmlBody = UnsubscribeLink::appendFooter($htmlBody, $unsubUrl, $postalAddress);
            $textBody = UnsubscribeLink::appendTextFooter($textBody, $unsubUrl, $postalAddress);

            // Create optimization context
            $context = $this->optimizer->createContextForCampaign(
                tenant: $campaign->tenant,
                campaign: $campaign,
                contact: $contact,
                subject: $subject,
                htmlBody: $htmlBody,
                textBody: $textBody,
            );

            // Build the email
            $email = new \Symfony\Component\Mime\Email();
            $email->subject($subject);
            $email->from($smtp->from_email, $smtp->from_name);
            $email->to($contact->email);
            $email->html($htmlBody);

            if (!empty($textBody)) {
                $email->text($textBody);
            }

            if (filled($campaign->reply_to)) {
                $email->replyTo($campaign->reply_to);
            }

            // Optimize the email
            $optimized = $this->optimizer->optimize($email, $context);

            // Log optimization results
            $this->logOptimizationResults($optimized, $campaign, $contact);

            // Send the email (optimized or original)
            $emailToSend = $optimized->email;

            // Convert Symfony Email to Laravel Mailable for sending
            $mailable = $this->convertToMailable($emailToSend, $unsubUrl);

            Mail::mailer($mailerKey)->send($mailable);

            // Record campaign event
            $this->recordCampaignEvent($campaign, $contact);

            // Track reputation (Phase 2.2)
            if ($this->reputationTracker !== null) {
                $this->reputationTracker->trackCampaignResults($smtp, $campaign);

                // Update relay reputation based on success
                $provider = $optimized->provider ?? 'unknown';
                $successRate = 95.0; // Assume success, would be calculated from actual results
                $this->relaySelector?->updateReputationScores($smtp, $provider, $successRate);
            }

            // Dispatch webhook
            $this->dispatchWebhook($campaign, $contact);

            $processingTime = (microtime(true) - $startTime) * 1000;

            Log::info('Optimized campaign email sent', [
                'campaign_id' => $campaign->getKey(),
                'contact_id' => $contact->getKey(),
                'optimized' => $optimized->optimized,
                'processing_time_ms' => round($processingTime, 2),
                'provider' => $optimized->provider,
                'tier' => $optimized->tier?->value,
                'relay_id' => $smtp->getKey(),
                'adaptive_relay_selection' => $this->relaySelector !== null,
                'reputation_tracking' => $this->reputationTracker !== null,
            ]);

            return [
                'success' => true,
                'optimization_result' => $optimized,
                'error' => null,
            ];

        } catch (Throwable $e) {
            Log::error('Optimized campaign email send failed', [
                'campaign_id' => $campaign->getKey(),
                'contact_id' => $contact->getKey(),
                'smtp_account' => $smtp->getKey(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'optimization_result' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Convert Symfony Email to Laravel Mailable.
     */
    private function convertToMailable(
        \Symfony\Component\Mime\Email $email,
        ?string $unsubUrl,
    ): \App\Mail\CampaignEmail {
        $subject = $email->getSubject() ?? '';
        $htmlBody = $email->getHtmlBody() ?? '';
        $textBody = $email->getTextBody() ?? '';

        return new \App\Mail\CampaignEmail(
            campaignSubject: $subject,
            htmlBody: $htmlBody,
            textBody: $textBody,
            unsubUrl: $unsubUrl,
        );
    }

    /**
     * Log optimization results for monitoring.
     */
    private function logOptimizationResults(
        OptimizedEmail $result,
        Campaign $campaign,
        Contact $contact,
    ): void {
        if ($result->isSuccess()) {
            Log::debug('Email optimization successful', [
                'campaign_id' => $campaign->getKey(),
                'contact_id' => $contact->getKey(),
                'provider' => $result->provider,
                'tier' => $result->tier?->value,
                'processing_time_ms' => round($result->processingTimeMs, 2),
                'content_score' => $result->getContentScore(),
            ]);
        } else {
            Log::warning('Email optimization failed or skipped', [
                'campaign_id' => $campaign->getKey(),
                'contact_id' => $contact->getKey(),
                'reason' => $result->reason,
                'error' => $result->error?->getMessage(),
            ]);
        }

        // Log content issues if any
        $issues = $result->getContentIssues();
        if (!empty($issues)) {
            Log::info('Email content issues detected', [
                'campaign_id' => $campaign->getKey(),
                'contact_id' => $contact->getKey(),
                'issues' => $issues,
                'recommendations' => $result->getContentRecommendations(),
            ]);
        }
    }

    /**
     * Record campaign event.
     */
    private function recordCampaignEvent(Campaign $campaign, Contact $contact): void
    {
        if ($campaign->tenant_id !== null) {
            CampaignEvent::withoutGlobalScopes()->firstOrCreate([
                'campaign_id' => $campaign->getKey(),
                'contact_id' => $contact->getKey(),
                'type' => CampaignEvent::TYPE_SENT,
            ], [
                'tenant_id' => $campaign->tenant_id,
            ]);
        }
    }

    /**
     * Dispatch webhook for email sent event.
     */
    private function dispatchWebhook(Campaign $campaign, Contact $contact): void
    {
        if ($campaign->tenant_id !== null) {
            WebhookDispatcher::dispatch(
                (string) $campaign->tenant_id,
                \App\Models\WebhookEndpoint::EVENT_EMAIL_SENT,
                [
                    'campaign_id' => $campaign->getKey(),
                    'contact_id' => $contact->getKey(),
                    'email' => $contact->email,
                    'sent_at' => now()->toIso8601String(),
                ],
            );
        }
    }

    /**
     * Get optimization statistics for a campaign.
     *
     * @return array{total: int, optimized: int, avg_score: float, issues: array}
     */
    public function getCampaignOptimizationStats(Campaign $campaign): array
    {
        // This would query your metrics/monitoring system
        // For now, return placeholder structure
        return [
            'total' => 0,
            'optimized' => 0,
            'avg_score' => 0.0,
            'issues' => [],
        ];
    }
}