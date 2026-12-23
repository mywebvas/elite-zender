<?php

namespace App\Services;

/**
 * Detects Apple Mail Privacy Protection (MPP), Google Image Proxy, Yahoo Proxy,
 * and machine pre-fetches to separate real human engagement from automated bots.
 */
final class AppleMppDetector
{
    public const CLIENT_HUMAN = 'human';

    public const CLIENT_APPLE_MPP = 'apple_mpp';

    public const CLIENT_GOOGLE_PROXY = 'google_proxy';

    public const CLIENT_YAHOO_PROXY = 'yahoo_proxy';

    public const CLIENT_BOT = 'bot';

    /**
     * Determine whether an email open was triggered by an automated machine or proxy.
     */
    public function isMachineOpen(?string $userAgent, ?string $ipAddress = null): bool
    {
        return $this->detectClientType($userAgent) !== self::CLIENT_HUMAN;
    }

    /**
     * Classify the client type based on user-agent signatures.
     */
    public function detectClientType(?string $userAgent): string
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return self::CLIENT_BOT;
        }

        // Google Image Proxy pre-fetch
        if (str_contains($userAgent, 'GoogleImageProxy')) {
            return self::CLIENT_GOOGLE_PROXY;
        }

        // Yahoo Image Proxy
        if (str_contains($userAgent, 'YahooMailProxy')) {
            return self::CLIENT_YAHOO_PROXY;
        }

        // Apple Mail Privacy Protection (MPP)
        // Apple Mail's privacy proxy fetches remote images via Cloudflare/Fastly egress
        // and sends characteristic user agents such as:
        // "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko)"
        // or containing CFNetwork/Darwin/AppleMail without standard Safari version strings.
        if ($this->matchesAppleMpp($userAgent)) {
            return self::CLIENT_APPLE_MPP;
        }

        // Generic crawlers / security scanners
        $crawlerPatterns = ['bot', 'crawler', 'spider', 'curl', 'wget', 'python', 'go-http-client'];
        $lowerAgent = strtolower($userAgent);
        foreach ($crawlerPatterns as $bot) {
            if (str_contains($lowerAgent, $bot)) {
                return self::CLIENT_BOT;
            }
        }

        return self::CLIENT_HUMAN;
    }

    private function matchesAppleMpp(string $userAgent): bool
    {
        // Explicit Apple Mail / CFNetwork headers
        if (str_contains($userAgent, 'CFNetwork') || str_contains($userAgent, 'AppleMail')) {
            return true;
        }

        // Apple MPP Proxy signature:
        // Mozilla/5.0 (...) AppleWebKit/605.1.15 (KHTML, like Gecko)
        // Noticeably missing "Version/X.X Safari/X.X" and "Chrome"
        if (
            str_contains($userAgent, 'AppleWebKit')
            && ! str_contains($userAgent, 'Chrome')
            && ! str_contains($userAgent, 'Firefox')
            && ! str_contains($userAgent, 'Edge')
        ) {
            // Standard browser Safari has "Version/17.x Safari/605.1.15"
            // Apple Mail MPP strips the "Version/..." token completely
            if (! str_contains($userAgent, 'Version/') && str_contains($userAgent, 'Macintosh')) {
                return true;
            }

            // iOS MPP proxy: "Mozilla/5.0 AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148"
            if (! str_contains($userAgent, 'Version/') && str_contains($userAgent, 'Mobile/')) {
                return true;
            }
        }

        return false;
    }
}
