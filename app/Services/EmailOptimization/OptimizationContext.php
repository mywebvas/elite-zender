<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

use App\Models\Tenant;
use App\Models\Campaign;
use App\Models\Contact;

/**
 * Immutable context for email optimization decisions.
 *
 * Carries all information needed to make optimization decisions without
 * reaching back into the database or service container.
 */
final class OptimizationContext
{
    public function __construct(
        public readonly Tenant $tenant,
        public readonly ?Campaign $campaign,
        public readonly Contact $contact,
        public readonly string $subject,
        public readonly string $htmlBody,
        public readonly ?string $textBody,
        public readonly array $attachments = [],
        public readonly array $inlineImages = [],
        public readonly ?string $fromAddress = null,
        public readonly ?string $fromName = null,
        public readonly ?string $replyTo = null,
        public readonly array $customHeaders = [],
    ) {}

    /**
     * Create context from a campaign send.
     */
    public static function fromCampaign(
        Tenant $tenant,
        Campaign $campaign,
        Contact $contact,
        string $subject,
        string $htmlBody,
        ?string $textBody = null,
    ): self {
        return new self(
            tenant: $tenant,
            campaign: $campaign,
            contact: $contact,
            subject: $subject,
            htmlBody: $htmlBody,
            textBody: $textBody,
        );
    }

    /**
     * Get the recipient's email address.
     */
    public function recipientEmail(): string
    {
        return $this->contact->email;
    }

    /**
     * Get the recipient's email provider (gmail, outlook, yahoo, etc.).
     */
    public function recipientProvider(): string
    {
        return ProviderDetector::detect($this->recipientEmail());
    }

    /**
     * Check if this is a high-volume send (batch optimization mode).
     */
    public function isHighVolume(): bool
    {
        if ($this->campaign === null) {
            return false;
        }

        // For now, return false - in production, you'd check recipient count
        // This would require a relationship or query
        return false;
    }

    /**
     * Get optimization tier based on tenant's plan.
     */
    public function optimizationTier(): OptimizationTier
    {
        $plan = $this->tenant->subscription?->plan;

        return match(true) {
            $plan === null => OptimizationTier::Fast,
            $plan->code === 'free' => OptimizationTier::Fast,
            $plan->code === 'starter' => OptimizationTier::Balanced,
            $plan->code === 'growth' => OptimizationTier::Balanced,
            $plan->code === 'scale' => OptimizationTier::Deep,
            $plan->code === 'enterprise' => OptimizationTier::Deep,
            default => OptimizationTier::Balanced,
        };
    }

    /**
     * Check if user has opted out of optimizations.
     */
    public function shouldOptimize(): bool
    {
        // Check campaign-level override
        if ($this->campaign !== null) {
            $campaignMeta = $this->campaign->metadata ?? [];
            if (isset($campaignMeta['optimization_disabled']) && $campaignMeta['optimization_disabled'] === true) {
                return false;
            }
        }

        // Check tenant-level setting
        $tenantSetting = $this->tenant->setting('email_optimization_enabled');
        if ($tenantSetting !== null && $tenantSetting === false) {
            return false;
        }

        return true;
    }

    /**
     * Get compliance requirements based on recipient location.
     */
    public function complianceRequirements(): array
    {
        $requirements = ['canspam']; // Always include CAN-SPAM

        // Detect recipient region from email domain or contact metadata
        $region = $this->detectRecipientRegion();

        return match($region) {
            'US' => ['canspam', 'fcc'],
            'CA' => ['canspam', 'casl'],
            'EU', 'UK' => ['canspam', 'gdpr'],
            'AU' => ['canspam', 'spamact'],
            default => ['canspam'],
        };
    }

    /**
     * Detect recipient's region for compliance.
     */
    private function detectRecipientRegion(): string
    {
        // Check contact metadata first
        $metadata = $this->contact->metadata ?? [];
        if (isset($metadata['region'])) {
            return strtoupper($metadata['region']);
        }

        // Fallback to domain-based detection
        $domain = substr(strrchr($this->recipientEmail(), '@'), 1);

        // Country-code TLDs
        $tldMap = [
            'ca' => 'CA',
            'uk' => 'UK',
            'fr' => 'EU',
            'de' => 'EU',
            'it' => 'EU',
            'es' => 'EU',
            'nl' => 'EU',
            'pl' => 'EU',
            'se' => 'EU',
            'no' => 'EU',
            'dk' => 'EU',
            'fi' => 'EU',
            'au' => 'AU',
            'nz' => 'AU',
        ];

        $tld = strtolower(substr(strrchr($domain, '.'), 1));

        return $tldMap[$tld] ?? 'US'; // Default to US
    }
}