<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

use App\Models\SmtpAccount;
use App\Models\Campaign;
use App\Models\CampaignEvent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Real-Time Reputation Tracking
 *
 * Monitors and tracks sender reputation per relay in real-time.
 * Tracks bounce rates, spam complaints, open rates, and other metrics.
 * Alerts when reputation drops below threshold.
 * Automatically pauses relays with poor reputation.
 */
final class ReputationTracker
{
    private const CACHE_KEY_METRICS = 'relay_reputation_metrics';
    private const CACHE_TTL = 300; // 5 minutes
    private const REPUTATION_THRESHOLD = 60.0; // Pause relay if reputation drops below this
    private const WARNING_THRESHOLD = 70.0; // Alert if reputation drops below this

    /**
     * Track campaign results for a relay.
     *
     * This should be called after campaign completion or periodically
     * to update reputation metrics.
     */
    public function trackCampaignResults(SmtpAccount $relay, Campaign $campaign): void
    {
        $metrics = $this->calculateMetrics($relay, $campaign);

        $this->updateCachedMetrics($relay, $metrics);

        Log::info('ReputationTracker: tracked campaign results', [
            'relay_id' => $relay->getKey(),
            'campaign_id' => $campaign->getKey(),
            'bounce_rate' => $metrics['bounce_rate'],
            'complaint_rate' => $metrics['complaint_rate'],
            'reputation_score' => $metrics['reputation_score'],
        ]);

        // Check if reputation is below threshold
        if ($metrics['reputation_score'] < self::REPUTATION_THRESHOLD) {
            $this->handleReputationDrop($relay, $metrics);
        } elseif ($metrics['reputation_score'] < self::WARNING_THRESHOLD) {
            $this->alertReputationWarning($relay, $metrics);
        }
    }

    /**
     * Calculate reputation metrics for a relay.
     *
     * @return array{bounce_rate: float, complaint_rate: float, open_rate: float, reputation_score: float}
     */
    private function calculateMetrics(SmtpAccount $relay, Campaign $campaign): array
    {
        // Get campaign events for this relay
        $events = CampaignEvent::withoutGlobalScopes()
            ->where('campaign_id', $campaign->getKey())
            ->where('smtp_account_id', $relay->getKey())
            ->get();

        $totalSent = $events->where('type', CampaignEvent::TYPE_SENT)->count();

        if ($totalSent === 0) {
            return [
                'bounce_rate' => 0.0,
                'complaint_rate' => 0.0,
                'open_rate' => 0.0,
                'reputation_score' => 100.0, // Perfect score if no data
            ];
        }

        $bounces = $events->where('type', CampaignEvent::TYPE_BOUNCE)->count();
        $complaints = $events->where('type', CampaignEvent::TYPE_COMPLAINT)->count();
        $opens = $events->where('type', CampaignEvent::TYPE_OPEN)->count();

        $bounceRate = $bounces / $totalSent;
        $complaintRate = $complaints / $totalSent;
        $openRate = $opens / $totalSent;

        // Calculate reputation score (0-100)
        $reputationScore = $this->calculateReputationScore($bounceRate, $complaintRate, $openRate);

        return [
            'bounce_rate' => $bounceRate,
            'complaint_rate' => $complaintRate,
            'open_rate' => $openRate,
            'reputation_score' => $reputationScore,
        ];
    }

    /**
     * Calculate reputation score based on metrics.
     *
     * Formula:
     * - Base score: 100
     * - Bounce rate penalty: up to -40 points (10% bounce rate = -40)
     * - Complaint rate penalty: up to -30 points (5% complaint rate = -30)
     * - Open rate bonus: up to +20 points (50% open rate = +20)
     */
    private function calculateReputationScore(float $bounceRate, float $complaintRate, float $openRate): float
    {
        $score = 100.0;

        // Bounce rate penalty (0-10% bounce rate = 0 to -40 points)
        $bounceRate = min($bounceRate, 0.10); // Cap at 10%
        $bouncePenalty = ($bounceRate / 0.10) * 40.0;
        $score -= $bouncePenalty;

        // Complaint rate penalty (0-5% complaint rate = 0 to -30 points)
        $complaintRate = min($complaintRate, 0.05); // Cap at 5%
        $complaintPenalty = ($complaintRate / 0.05) * 30.0;
        $score -= $complaintPenalty;

        // Open rate bonus (0-50% open rate = 0 to +20 points)
        $openRate = min($openRate, 0.50); // Cap at 50%
        $openBonus = ($openRate / 0.50) * 20.0;
        $score += $openBonus;

        return max(0.0, min(100.0, $score));
    }

    /**
     * Update cached metrics for a relay.
     */
    private function updateCachedMetrics(SmtpAccount $relay, array $metrics): void
    {
        $cacheKey = self::CACHE_KEY_METRICS . ':' . $relay->getKey();

        Cache::put($cacheKey, function ($current) use ($metrics) {
            $current = $current ?? [
                'bounce_rate' => 0.0,
                'complaint_rate' => 0.0,
                'open_rate' => 0.0,
                'reputation_score' => 100.0,
                'sample_size' => 0,
            ];

            // Use exponential moving average to smooth out fluctuations
            $alpha = 0.3; // Weight for new data

            $current['bounce_rate'] = ($alpha * $metrics['bounce_rate']) + ((1 - $alpha) * $current['bounce_rate']);
            $current['complaint_rate'] = ($alpha * $metrics['complaint_rate']) + ((1 - $alpha) * $current['complaint_rate']);
            $current['open_rate'] = ($alpha * $metrics['open_rate']) + ((1 - $alpha) * $current['open_rate']);
            $current['reputation_score'] = ($alpha * $metrics['reputation_score']) + ((1 - $alpha) * $current['reputation_score']);
            $current['sample_size'] = ($current['sample_size'] ?? 0) + 1;

            return $current;
        }, 86400); // Cache for 24 hours
    }

    /**
     * Get current metrics for a relay.
     *
     * @return array{bounce_rate: float, complaint_rate: float, open_rate: float, reputation_score: float, sample_size: int}
     */
    public function getMetrics(SmtpAccount $relay): array
    {
        $cacheKey = self::CACHE_KEY_METRICS . ':' . $relay->getKey();

        return Cache::get($cacheKey, [
            'bounce_rate' => 0.0,
            'complaint_rate' => 0.0,
            'open_rate' => 0.0,
            'reputation_score' => 100.0,
            'sample_size' => 0,
        ]);
    }

    /**
     * Handle reputation drop (below threshold).
     */
    private function handleReputationDrop(SmtpAccount $relay, array $metrics): void
    {
        Log::warning('ReputationTracker: reputation below threshold, pausing relay', [
            'relay_id' => $relay->getKey(),
            'relay_name' => $relay->name,
            'reputation_score' => $metrics['reputation_score'],
            'threshold' => self::REPUTATION_THRESHOLD,
            'bounce_rate' => $metrics['bounce_rate'],
            'complaint_rate' => $metrics['complaint_rate'],
        ]);

        // Pause the relay
        $relay->update([
            'status' => SmtpAccount::STATUS_PAUSED,
            'paused_reason' => 'Reputation score below threshold: ' . round($metrics['reputation_score'], 2),
        ]);

        // Send alert to tenant
        $this->sendReputationAlert($relay, $metrics, 'critical');
    }

    /**
     * Alert on reputation warning (below warning threshold).
     */
    private function alertReputationWarning(SmtpAccount $relay, array $metrics): void
    {
        Log::notice('ReputationTracker: reputation warning', [
            'relay_id' => $relay->getKey(),
            'relay_name' => $relay->name,
            'reputation_score' => $metrics['reputation_score'],
            'warning_threshold' => self::WARNING_THRESHOLD,
            'bounce_rate' => $metrics['bounce_rate'],
            'complaint_rate' => $metrics['complaint_rate'],
        ]);

        // Send alert to tenant
        $this->sendReputationAlert($relay, $metrics, 'warning');
    }

    /**
     * Send reputation alert to tenant.
     */
    private function sendReputationAlert(SmtpAccount $relay, array $metrics, string $severity): void
    {
        // In a real implementation, this would send a notification
        // For now, just log it
        Log::{$severity === 'critical' ? 'error' : 'warning'}('ReputationTracker: alert sent', [
            'relay_id' => $relay->getKey(),
            'tenant_id' => $relay->tenant_id,
            'severity' => $severity,
            'message' => $this->formatAlertMessage($relay, $metrics, $severity),
        ]);

        // TODO: Send actual notification to tenant
        // - Email notification
        // - In-app notification
        // - Webhook notification
    }

    /**
     * Format alert message for notification.
     */
    private function formatAlertMessage(SmtpAccount $relay, array $metrics, string $severity): string
    {
        $emoji = $severity === 'critical' ? '🚨' : '⚠️';

        $message = "{$emoji} Relay Reputation Alert: {$relay->name}\n\n";
        $message .= "Reputation Score: " . round($metrics['reputation_score'], 2) . "/100\n";
        $message .= "Bounce Rate: " . round($metrics['bounce_rate'] * 100, 2) . "%\n";
        $message .= "Complaint Rate: " . round($metrics['complaint_rate'] * 100, 2) . "%\n";
        $message .= "Open Rate: " . round($metrics['open_rate'] * 100, 2) . "%\n\n";

        if ($severity === 'critical') {
            $message .= "CRITICAL: This relay has been automatically paused due to poor reputation.\n";
            $message .= "Please review your sending practices and improve reputation before reactivating.";
        } else {
            $message .= "WARNING: This relay's reputation is declining.\n";
            $message .= "Consider reducing sending volume or improving list quality to prevent further decline.";
        }

        return $message;
    }

    /**
     * Check if a relay should be paused.
     */
    public function shouldPauseRelay(SmtpAccount $relay): bool
    {
        $metrics = $this->getMetrics($relay);

        return $metrics['reputation_score'] < self::REPUTATION_THRESHOLD &&
               $metrics['sample_size'] >= 100; // Need at least 100 samples
    }

    /**
     * Get reputation statistics for monitoring.
     *
     * @return array{total_relays: int, avg_reputation: float, paused_relays: int, warning_relays: int}
     */
    public function getStatistics(string $tenantId): array
    {
        $relays = SmtpAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->get();

        $totalRelays = $relays->count();
        $pausedRelays = $relays->where('status', SmtpAccount::STATUS_PAUSED)->count();

        $reputationScores = [];
        $warningRelays = 0;

        foreach ($relays as $relay) {
            $metrics = $this->getMetrics($relay);
            $reputationScores[] = $metrics['reputation_score'];

            if ($metrics['reputation_score'] < self::WARNING_THRESHOLD &&
                $metrics['reputation_score'] >= self::REPUTATION_THRESHOLD) {
                $warningRelays++;
            }
        }

        $avgReputation = !empty($reputationScores)
            ? array_sum($reputationScores) / count($reputationScores)
            : 100.0;

        return [
            'total_relays' => $totalRelays,
            'avg_reputation' => $avgReputation,
            'paused_relays' => $pausedRelays,
            'warning_relays' => $warningRelays,
        ];
    }

    /**
     * Reset reputation metrics for a relay.
     *
     * This should be used when a relay is reactivated after being paused.
     */
    public function resetMetrics(SmtpAccount $relay): void
    {
        $cacheKey = self::CACHE_KEY_METRICS . ':' . $relay->getKey();
        Cache::forget($cacheKey);

        Log::info('ReputationTracker: reset metrics for relay', [
            'relay_id' => $relay->getKey(),
        ]);
    }
}