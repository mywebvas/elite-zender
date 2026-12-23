<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

use Symfony\Component\Mime\Email;

/**
 * Optimize email headers for deliverability and compliance.
 *
 * Handles List-Unsubscribe, Precedence, Message-ID, and other
 * headers that affect inbox placement and compliance.
 */
final class HeaderOptimizer
{
    /**
     * Optimize email headers.
     *
     * @param Email $email The email to optimize
     * @param OptimizationContext $context Optimization context
     * @return Email Optimized email
     */
    public function optimize(Email $email, OptimizationContext $context): Email
    {
        $provider = $context->recipientProvider();
        $tier = $context->optimizationTier();

        // Add List-Unsubscribe headers (RFC 8058)
        $email = $this->addListUnsubscribeHeaders($email, $context);

        // Add Precedence header for bulk mail
        $email = $this->addPrecedenceHeader($email, $context);

        // Ensure proper Message-ID
        $email = $this->ensureMessageId($email);

        // Add tracking headers (tier-dependent)
        if ($tier->supportsContentAnalysis()) {
            $headers = $email->getHeaders();
            $headers->addTextHeader('X-Entity', 'elitesender');
            $headers->addTextHeader('X-Optimization-Tier', $tier->value);
            $headers->addTextHeader('X-Provider', $context->recipientProvider());

            if ($context->campaign !== null) {
                $headers->addTextHeader('X-Campaign-ID', $context->campaign->getKey());
            }
        }

        // Optimize subject line
        $subject = $email->getSubject();
        if (strlen($subject) > 100) {
            $truncated = substr($subject, 0, 97);
            $lastSpace = strrpos($truncated, ' ');
            if ($lastSpace !== false) {
                $truncated = substr($truncated, 0, $lastSpace);
            }
            $subject = $truncated . '...';
            $email->subject($subject);
        }

        return $email;
    }

    /**
     * Add List-Unsubscribe headers (RFC 8058).
     *
     * Gmail and Yahoo require these for bulk senders.
     */
    private function addListUnsubscribeHeaders(Email $email, OptimizationContext $context): Email
    {
        $provider = $context->recipientProvider();

        // Only add for providers that require it
        if (!ProviderDetector::isStrictProvider($provider)) {
            return $email;
        }

        // Generate unsubscribe URL
        $unsubscribeUrl = $this->generateUnsubscribeUrl($context);

        if ($unsubscribeUrl !== null) {
            // Add both one-click and manual unsubscribe
            $headers = $email->getHeaders();
            $headers->addTextHeader('List-Unsubscribe', "<{$unsubscribeUrl}>");
            $headers->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        }

        return $email;
    }

    /**
     * Add Precedence header for bulk mail.
     */
    private function addPrecedenceHeader(Email $email, OptimizationContext $context): Email
    {
        // Only add for campaign emails, not transactional
        if ($context->campaign !== null) {
            $headers = $email->getHeaders();
            $headers->addTextHeader('Precedence', 'bulk');
        }

        return $email;
    }

    /**
     * Ensure proper Message-ID header.
     * 
     * Note: Symfony Email handles this automatically during transport.
     * We skip manual generation to avoid RFC 5322 compliance issues.
     */
    private function ensureMessageId(Email $email): Email
    {
        // Symfony handles Message-ID automatically during transport
        // Manual generation can cause RFC 5322 compliance issues
        // So we let Symfony handle it
        
        return $email;
    }

    /**
     * Add tracking headers (tier-dependent).
     */
    private function addTrackingHeaders(Email $email, OptimizationContext $context): Email
    {
        $tier = $context->optimizationTier();

        // Add X-entity for internal tracking
        $email->updateHeaders(function ($headers) use ($context, $tier) {
            $headers->addTextHeader('X-Entity', 'elitesender');
            $headers->addTextHeader('X-Optimization-Tier', $tier->value);
            $headers->addTextHeader('X-Provider', $context->recipientProvider());

            if ($context->campaign !== null) {
                $headers->addTextHeader('X-Campaign-ID', $context->campaign->getKey());
            }
        });

        return $email;
    }

    /**
     * Optimize subject line.
     */
    private function optimizeSubject(Email $email, OptimizationContext $context): Email
    {
        $subject = $email->getSubject();

        // Ensure subject is not too long (Gmail truncates at ~78 chars)
        if (strlen($subject) > 100) {
            // Truncate at word boundary
            $truncated = substr($subject, 0, 97);
            $lastSpace = strrpos($truncated, ' ');
            if ($lastSpace !== false) {
                $truncated = substr($truncated, 0, $lastSpace);
            }
            $subject = $truncated . '...';

            $email->subject($subject);
        }

        // Ensure proper encoding
        $email->charset('utf-8');

        return $email;
    }

    /**
     * Add compliance headers.
     */
    private function addComplianceHeaders(Email $email, OptimizationContext $context): Email
    {
        $requirements = $context->complianceRequirements();

        $email->updateHeaders(function ($headers) use ($requirements, $context) {
            // Add CAN-SPAM compliance headers
            if (in_array('canspam', $requirements, true)) {
                // Sender identification is already in From header
                // Physical address should be in body (we'll add it there)

                // Add X-Compliance header for audit
                $headers->addTextHeader('X-Compliance', 'CAN-SPAM');
            }

            // Add GDPR compliance headers
            if (in_array('gdpr', $requirements, true)) {
                $headers->addTextHeader('X-Compliance', 'GDPR');
            }

            // Add CASL compliance headers
            if (in_array('casl', $requirements, true)) {
                $headers->addTextHeader('X-Compliance', 'CASL');
            }
        });

        return $email;
    }

    /**
     * Generate unsubscribe URL for List-Unsubscribe.
     */
    private function generateUnsubscribeUrl(OptimizationContext $context): ?string
    {
        if ($context->campaign === null) {
            return null;
        }

        // Build unsubscribe URL with campaign and contact identifiers
        // This would integrate with your existing unsubscribe system
        $campaignId = $context->campaign->getKey();
        $contactId = $context->contact->getKey();

        // Use your existing unsubscribe route
        // This is a placeholder - adjust to your actual route
        return url("/unsubscribe/{$campaignId}/{$contactId}");
    }

    /**
     * Extract domain from email address.
     */
    private function extractDomain(string $email): string
    {
        $parts = explode('@', $email);

        return $parts[1] ?? 'localhost';
    }

    /**
     * Generate unique ID for Message-ID.
     */
    private function generateUniqueId(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * Validate headers are compliant.
     *
     * @return array{valid: bool, errors: list<string>}
     */
    public function validate(Email $email, OptimizationContext $context): array
    {
        $errors = [];
        $provider = $context->recipientProvider();
        $requirements = $context->complianceRequirements();

        // Check List-Unsubscribe for strict providers
        if (ProviderDetector::isStrictProvider($provider)) {
            $listUnsubscribe = $email->getHeaders()->get('List-Unsubscribe');
            if ($listUnsubscribe === null) {
                $errors[] = "Missing List-Unsubscribe header (required by {$provider})";
            }
        }

        // Check compliance headers
        if (in_array('canspam', $requirements, true)) {
            // CAN-SPAM requires physical address in body (we check this separately)
            // and clear unsubscribe mechanism
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }
}