<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

use App\Models\SmtpAccount;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * TLS Reporting Service
 *
 * Monitors TLS delivery failures and certificate issues.
 * Collects TLS failure reports from receivers.
 * Analyzes failure patterns.
 * Alerts on certificate issues.
 * Suggests fixes (renew certs, update cipher suites).
 */
final class TlsReportingService
{
    private const CACHE_KEY_REPORTS = 'tls_failure_reports';
    private const CACHE_TTL = 86400; // 24 hours
    private const ALERT_THRESHOLD = 10; // Alert if more than 10 failures in 24 hours

    /**
     * Process TLS failure report from email receiver.
     *
     * This would be called by a webhook or email parser when a TLS failure
     * report is received.
     *
     * @param array $report The TLS failure report data
     */
    public function processFailureReport(array $report): void
    {
        $relayId = $report['relay_id'] ?? null;
        $recipientDomain = $report['recipient_domain'] ?? null;
        $failureType = $report['failure_type'] ?? 'unknown';
        $errorMessage = $report['error_message'] ?? 'Unknown error';
        $certificateInfo = $report['certificate_info'] ?? null;

        if ($relayId === null || $recipientDomain === null) {
            Log::warning('TlsReportingService: invalid report data', $report);
            return;
        }

        // Store the report
        $this->storeFailureReport($relayId, $recipientDomain, $failureType, $errorMessage, $certificateInfo);

        Log::info('TlsReportingService: processed failure report', [
            'relay_id' => $relayId,
            'recipient_domain' => $recipientDomain,
            'failure_type' => $failureType,
            'error_message' => $errorMessage,
        ]);

        // Check if we should alert
        $this->checkAndAlert($relayId);
    }

    /**
     * Store a TLS failure report.
     */
    private function storeFailureReport(
        string $relayId,
        string $recipientDomain,
        string $failureType,
        string $errorMessage,
        ?array $certificateInfo,
    ): void {
        $cacheKey = self::CACHE_KEY_REPORTS . ':' . $relayId;

        $reports = Cache::get($cacheKey, []);

        $reports[] = [
            'timestamp' => now()->toIso8601String(),
            'recipient_domain' => $recipientDomain,
            'failure_type' => $failureType,
            'error_message' => $errorMessage,
            'certificate_info' => $certificateInfo,
        ];

        // Keep only last 1000 reports
        if (count($reports) > 1000) {
            $reports = array_slice($reports, -1000);
        }

        Cache::put($cacheKey, $reports, self::CACHE_TTL);
    }

    /**
     * Check if we should alert based on failure count.
     */
    private function checkAndAlert(string $relayId): void
    {
        $reports = $this->getFailureReports($relayId);
        $recentReports = $this->filterRecentReports($reports, 86400); // Last 24 hours

        if (count($recentReports) > self::ALERT_THRESHOLD) {
            $this->sendAlert($relayId, $recentReports);
        }
    }

    /**
     * Get failure reports for a relay.
     *
     * @return array List of failure reports
     */
    public function getFailureReports(string $relayId): array
    {
        $cacheKey = self::CACHE_KEY_REPORTS . ':' . $relayId;

        return Cache::get($cacheKey, []);
    }

    /**
     * Filter reports to only include recent ones.
     *
     * @param array $reports All reports
     * @param int $maxAge Maximum age in seconds
     * @return array Filtered reports
     */
    private function filterRecentReports(array $reports, int $maxAge): array
    {
        $cutoff = now()->subSeconds($maxAge);

        return array_filter($reports, function ($report) use ($cutoff) {
            $timestamp = \Carbon\Carbon::parse($report['timestamp']);
            return $timestamp->gte($cutoff);
        });
    }

    /**
     * Analyze failure patterns.
     *
     * @return array{total_failures: int, unique_domains: int, failure_types: array, common_errors: array}
     */
    public function analyzeFailurePatterns(string $relayId): array
    {
        $reports = $this->getFailureReports($relayId);

        $failureTypes = [];
        $commonErrors = [];
        $uniqueDomains = [];

        foreach ($reports as $report) {
            $failureType = $report['failure_type'] ?? 'unknown';
            $errorMessage = $report['error_message'] ?? 'Unknown error';
            $domain = $report['recipient_domain'] ?? 'unknown';

            $failureTypes[$failureType] = ($failureTypes[$failureType] ?? 0) + 1;
            $commonErrors[$errorMessage] = ($commonErrors[$errorMessage] ?? 0) + 1;
            $uniqueDomains[$domain] = true;
        }

        // Sort failure types by count
        arsort($failureTypes);

        // Sort common errors by count
        arsort($commonErrors);

        return [
            'total_failures' => count($reports),
            'unique_domains' => count($uniqueDomains),
            'failure_types' => $failureTypes,
            'common_errors' => array_slice($commonErrors, 0, 10, true), // Top 10 errors
        ];
    }

    /**
     * Send alert about TLS failures.
     */
    private function sendAlert(string $relayId, array $reports): void
    {
        $relay = SmtpAccount::withoutGlobalScopes()->find($relayId);

        if ($relay === null) {
            Log::warning('TlsReportingService: relay not found for alert', [
                'relay_id' => $relayId,
            ]);
            return;
        }

        $patterns = $this->analyzeFailurePatterns($relayId);
        $suggestions = $this->generateSuggestions($patterns, $reports);

        $message = $this->formatAlertMessage($relay, $patterns, $suggestions);

        Log::error('TlsReportingService: TLS failure alert', [
            'relay_id' => $relayId,
            'tenant_id' => $relay->tenant_id,
            'total_failures' => $patterns['total_failures'],
            'unique_domains' => $patterns['unique_domains'],
            'message' => $message,
        ]);

        // TODO: Send actual notification to tenant
        // - Email notification
        // - In-app notification
        // - Webhook notification

        // Prevent duplicate alerts within 1 hour
        $alertCacheKey = 'tls_alert_sent:' . $relayId;
        Cache::put($alertCacheKey, true, 3600);
    }

    /**
     * Generate suggestions for fixing TLS issues.
     *
     * @return array List of suggestions
     */
    private function generateSuggestions(array $patterns, array $reports): array
    {
        $suggestions = [];

        // Analyze failure types
        $failureTypes = $patterns['failure_types'];

        // Certificate expired
        if (isset($failureTypes['certificate_expired']) && $failureTypes['certificate_expired'] > 5) {
            $suggestions[] = "🔒 Certificate Issue: Your SMTP relay's SSL certificate appears to be expired or invalid. " .
                           "Please renew your certificate immediately.";
        }

        // Certificate name mismatch
        if (isset($failureTypes['certificate_name_mismatch']) && $failureTypes['certificate_name_mismatch'] > 5) {
            $suggestions[] = "🔒 Certificate Issue: The SSL certificate doesn't match the relay's hostname. " .
                           "Please ensure the certificate is issued for the correct domain.";
        }

        // Weak cipher suite
        if (isset($failureTypes['weak_cipher_suite']) && $failureTypes['weak_cipher_suite'] > 5) {
            $suggestions[] = "🔒 Security Issue: Weak cipher suites detected. " .
                           "Please update your SMTP relay to use modern cipher suites (TLS 1.2+).";
        }

        // Connection refused
        if (isset($failureTypes['connection_refused']) && $failureTypes['connection_refused'] > 10) {
            $suggestions[] = "🔌 Connection Issue: Many connections are being refused. " .
                           "Please check your SMTP relay's firewall settings and ensure it's accepting connections.";
        }

        // Timeout
        if (isset($failureTypes['timeout']) && $failureTypes['timeout'] > 10) {
            $suggestions[] = "⏱️ Performance Issue: Many connections are timing out. " .
                           "Please check your SMTP relay's performance and capacity.";
        }

        // Generic suggestions
        if (empty($suggestions)) {
            $suggestions[] = "🔍 TLS Failure Issue: Multiple TLS failures detected. " .
                           "Please review your SMTP relay's SSL/TLS configuration and ensure it meets modern security standards.";
        }

        // Add general best practices
        $suggestions[] = "📚 Best Practice: Ensure your SMTP relay supports TLS 1.2 or higher and uses " .
                        "strong cipher suites (e.g., ECDHE-RSA-AES256-GCM-SHA384).";

        return $suggestions;
    }

    /**
     * Format alert message.
     */
    private function formatAlertMessage(SmtpAccount $relay, array $patterns, array $suggestions): string
    {
        $message = "🚨 TLS Failure Alert: {$relay->name}\n\n";
        $message .= "Total Failures (24h): {$patterns['total_failures']}\n";
        $message .= "Unique Domains Affected: {$patterns['unique_domains']}\n\n";

        $message .= "Failure Types:\n";
        foreach ($patterns['failure_types'] as $type => $count) {
            $message .= "  - {$type}: {$count}\n";
        }

        $message .= "\nCommon Errors:\n";
        foreach ($patterns['common_errors'] as $error => $count) {
            $message .= "  - {$error}: {$count}\n";
        }

        $message .= "\nSuggestions:\n";
        foreach ($suggestions as $suggestion) {
            $message .= "  {$suggestion}\n";
        }

        return $message;
    }

    /**
     * Check if TLS reporting is enabled for a relay.
     */
    public function isTlsReportingEnabled(SmtpAccount $relay): bool
    {
        // In a real implementation, this would check the relay's configuration
        // For now, assume it's enabled for all relays
        return true;
    }

    /**
     * Generate TLS reporting DNS record for a domain.
     *
     * @return array{record_type: string, record_name: string, record_value: string}
     */
    public function generateDnsRecord(string $domain): array
    {
        // TLS reporting DNS record format:
        // _smtp._tls.example.com. TXT "v=TLSRPTv1; rua=mailto:tls-reports@example.com"

        return [
            'record_type' => 'TXT',
            'record_name' => "_smtp._tls.{$domain}",
            'record_value' => "v=TLSRPTv1; rua=mailto:tls-reports@{$domain}",
        ];
    }

    /**
     * Get TLS reporting statistics for monitoring.
     *
     * @return array{total_relays: int, total_failures: int, relays_with_issues: int}
     */
    public function getStatistics(string $tenantId): array
    {
        $relays = SmtpAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->get();

        $totalRelays = $relays->count();
        $totalFailures = 0;
        $relaysWithIssues = 0;

        foreach ($relays as $relay) {
            $reports = $this->getFailureReports($relay->getKey());
            $recentReports = $this->filterRecentReports($reports, 86400);

            $totalFailures += count($recentReports);

            if (count($recentReports) > self::ALERT_THRESHOLD) {
                $relaysWithIssues++;
            }
        }

        return [
            'total_relays' => $totalRelays,
            'total_failures' => $totalFailures,
            'relays_with_issues' => $relaysWithIssues,
        ];
    }

    /**
     * Clear failure reports for a relay.
     */
    public function clearReports(string $relayId): void
    {
        $cacheKey = self::CACHE_KEY_REPORTS . ':' . $relayId;
        Cache::forget($cacheKey);

        Log::info('TlsReportingService: cleared reports for relay', [
            'relay_id' => $relayId,
        ]);
    }
}