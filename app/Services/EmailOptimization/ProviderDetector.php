<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

/**
 * Detect email provider from recipient address.
 *
 * Used to apply provider-specific optimizations and routing decisions.
 */
final class ProviderDetector
{
    /**
     * Known email providers and their domains.
     */
    private const PROVIDER_DOMAINS = [
        'gmail' => ['gmail.com', 'googlemail.com'],
        'outlook' => ['outlook.com', 'hotmail.com', 'live.com', 'msn.com'],
        'yahoo' => ['yahoo.com', 'ymail.com', 'rocketmail.com'],
        'aol' => ['aol.com', 'aim.com'],
        'icloud' => ['icloud.com', 'me.com', 'mac.com'],
        'protonmail' => ['protonmail.com', 'proton.me'],
        'zoho' => ['zoho.com'],
        'fastmail' => ['fastmail.com', 'fastmail.fm'],
    ];

    /**
     * Detect provider from email address.
     *
     * @return string Provider name (gmail, outlook, yahoo, etc.) or 'unknown'
     */
    public static function detect(string $email): string
    {
        $domain = strtolower(substr(strrchr($email, '@'), 1));

        foreach (self::PROVIDER_DOMAINS as $provider => $domains) {
            if (in_array($domain, $domains, true)) {
                return $provider;
            }
        }

        return 'unknown';
    }

    /**
     * Get provider-specific MIME preferences.
     *
     * @return array{preferred_content_type: string, max_message_size: int, supports_8bit: bool}
     */
    public static function getPreferences(string $provider): array
    {
        return match($provider) {
            'gmail' => [
                'preferred_content_type' => 'text/html',
                'max_message_size' => 102 * 1024 * 1024, // 102MB (including attachments)
                'supports_8bit' => true,
            ],
            'outlook' => [
                'preferred_content_type' => 'text/html',
                'max_message_size' => 150 * 1024 * 1024, // 150MB
                'supports_8bit' => true,
            ],
            'yahoo' => [
                'preferred_content_type' => 'multipart/alternative',
                'max_message_size' => 50 * 1024 * 1024, // 50MB
                'supports_8bit' => false, // Requires quoted-printable
            ],
            'protonmail' => [
                'preferred_content_type' => 'text/html',
                'max_message_size' => 25 * 1024 * 1024, // 25MB
                'supports_8bit' => true,
            ],
            default => [
                'preferred_content_type' => 'multipart/alternative',
                'max_message_size' => 25 * 1024 * 1024, // Conservative 25MB
                'supports_8bit' => true,
            ],
        };
    }

    /**
     * Check if provider is known to be strict about deliverability.
     */
    public static function isStrictProvider(string $provider): bool
    {
        return in_array($provider, ['gmail', 'yahoo', 'aol', 'outlook'], true);
    }

    /**
     * Get recommended sending reputation threshold for provider.
     *
     * Higher thresholds mean we should be more conservative with this provider.
     */
    public static function getReputationThreshold(string $provider): float
    {
        return match($provider) {
            'gmail' => 0.95, // Very strict
            'yahoo' => 0.90, // Strict
            'aol' => 0.90,   // Strict
            'outlook' => 0.85, // Moderate
            default => 0.80,  // Permissive
        };
    }
}