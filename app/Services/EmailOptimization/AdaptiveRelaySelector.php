<?php

declare(strict_types=1);

namespace App\Services\EmailOptimization;

use App\Models\SmtpAccount;
use App\Models\Tenant;
use App\Models\Campaign;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Adaptive Relay Selection
 *
 * Automatically chooses the best SMTP relay for each recipient based on
 * their email provider, relay reputation, and current capacity.
 */
final class AdaptiveRelaySelector
{
    private const CACHE_KEY_REPUTATION = 'relay_reputation_scores';
    private const CACHE_TTL = 3600; // 1 hour

    /**
     * Select the best relay for a recipient.
     *
     * @param Tenant $tenant The tenant sending the email
     * @param Campaign $campaign The campaign being sent
     * @param string $recipientEmail The recipient's email address
     * @return SmtpAccount|null The selected relay, or null if none available
     */
    public function selectBestRelay(Tenant $tenant, Campaign $campaign, string $recipientEmail): ?SmtpAccount
    {
        $provider = ProviderDetector::detect($recipientEmail);

        // Get available relays for this tenant
        $availableRelays = SmtpAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenant->getKey())
            ->where('status', SmtpAccount::STATUS_ACTIVE)
            ->get();

        if ($availableRelays->isEmpty()) {
            Log::warning('AdaptiveRelaySelector: no active relays available', [
                'tenant_id' => $tenant->getKey(),
                'campaign_id' => $campaign->getKey(),
            ]);
            return null;
        }

        // Score each relay based on multiple factors
        $scoredRelays = $availableRelays->map(function (SmtpAccount $relay) use ($provider, $campaign) {
            $score = $this->calculateRelayScore($relay, $provider, $campaign);
            return ['relay' => $relay, 'score' => $score];
        });

        // Sort by score (highest first)
        $scoredRelays = $scoredRelays->sortByDesc('score')->values();

        $bestRelay = $scoredRelays->first()['relay'] ?? null;

        if ($bestRelay !== null) {
            Log::debug('AdaptiveRelaySelector: selected relay', [
                'tenant_id' => $tenant->getKey(),
                'campaign_id' => $campaign->getKey(),
                'recipient' => $recipientEmail,
                'provider' => $provider,
                'relay_id' => $bestRelay->getKey(),
                'relay_name' => $bestRelay->name,
                'score' => $scoredRelays->first()['score'],
            ]);
        }

        return $bestRelay;
    }

    /**
     * Calculate a score for a relay based on multiple factors.
     *
     * @return float Score (higher is better, 0-100)
     */
    private function calculateRelayScore(SmtpAccount $relay, string $provider, Campaign $campaign): float
    {
        $score = 50.0; // Base score

        // Factor 1: Provider reputation (0-30 points)
        $providerScore = $this->getProviderReputationScore($relay, $provider);
        $score += $providerScore;

        // Factor 2: Current capacity (0-25 points)
        $capacityScore = $this->getCapacityScore($relay);
        $score += $capacityScore;

        // Factor 3: Recent performance (0-20 points)
        $performanceScore = $this->getPerformanceScore($relay);
        $score += $performanceScore;

        // Factor 4: Relay health (0-15 points)
        $healthScore = $this->getHealthScore($relay);
        $score += $healthScore;

        // Factor 5: Campaign affinity (0-10 points)
        $affinityScore = $this->getAffinityScore($relay, $campaign);
        $score += $affinityScore;

        return max(0.0, min(100.0, $score));
    }

    /**
     * Get reputation score for this relay with the given provider.
     */
    private function getProviderReputationScore(SmtpAccount $relay, string $provider): float
    {
        $reputations = $this->getReputationScores($relay);

        if (!isset($reputations[$provider])) {
            // No data for this provider yet, give neutral score
            return 15.0;
        }

        $reputation = $reputations[$provider];

        // Reputation is 0-100, higher is better
        // Convert to 0-30 points
        return ($reputation / 100) * 30.0;
    }

    /**
     * Get capacity score based on remaining quota.
     */
    private function getCapacityScore(SmtpAccount $relay): float
    {
        $dailyLimit = $relay->daily_limit ?? 0;
        $dailySent = $relay->daily_sent ?? 0;

        if ($dailyLimit === 0) {
            // No limit set, give full score
            return 25.0;
        }

        $remaining = max(0, $dailyLimit - $dailySent);
        $percentage = ($remaining / $dailyLimit) * 100;

        // More remaining capacity = higher score
        // 100% remaining = 25 points, 0% remaining = 0 points
        return ($percentage / 100) * 25.0;
    }

    /**
     * Get performance score based on recent metrics.
     */
    private function getPerformanceScore(SmtpAccount $relay): float
    {
        // Get recent bounce rate (lower is better)
        $bounceRate = $this->getRecentBounceRate($relay);

        // Get recent spam complaint rate (lower is better)
        $complaintRate = $this->getRecentComplaintRate($relay);

        // Calculate performance score (0-20 points)
        // Perfect performance (0% bounce, 0% complaint) = 20 points
        // Poor performance (10% bounce, 5% complaint) = 0 points

        $bounceScore = max(0.0, 1.0 - ($bounceRate / 0.10)) * 10.0;
        $complaintScore = max(0.0, 1.0 - ($complaintRate / 0.05)) * 10.0;

        return $bounceScore + $complaintScore;
    }

    /**
     * Get health score based on relay status and recent errors.
     */
    private function getHealthScore(SmtpAccount $relay): float
    {
        $score = 15.0; // Base health score

        // Deduct points for recent errors
        $errorCount = $this->getRecentErrorCount($relay);

        if ($errorCount > 10) {
            $score -= 5.0;
        }
        if ($errorCount > 50) {
            $score -= 5.0;
        }

        // Deduct points if relay is in cooldown
        if ($relay->isInCooldown()) {
            $score -= 10.0;
        }

        return max(0.0, $score);
    }

    /**
     * Get affinity score based on past performance with this campaign.
     */
    private function getAffinityScore(SmtpAccount $relay, Campaign $campaign): float
    {
        // Check if this relay has been used successfully for this campaign before
        $successRate = $this->getCampaignRelaySuccessRate($relay, $campaign);

        // Higher success rate = higher score
        // 100% success = 10 points, 0% success = 0 points
        return ($successRate / 100) * 10.0;
    }

    /**
     * Get reputation scores for a relay (cached).
     *
     * @return array<string, float> Provider => reputation score (0-100)
     */
    private function getReputationScores(SmtpAccount $relay): array
    {
        $cacheKey = self::CACHE_KEY_REPUTATION . ':' . $relay->getKey();

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($relay) {
            // In a real implementation, this would query your reputation tracking system
            // For now, return default scores
            return [
                'gmail' => 85.0,
                'outlook' => 80.0,
                'yahoo' => 75.0,
                'aol' => 70.0,
                'icloud' => 75.0,
                'protonmail' => 80.0,
                'unknown' => 70.0,
            ];
        });
    }

    /**
     * Get recent bounce rate for a relay.
     */
    private function getRecentBounceRate(SmtpAccount $relay): float
    {
        // In a real implementation, this would query campaign events
        // For now, return a default value
        return 0.02; // 2% bounce rate
    }

    /**
     * Get recent spam complaint rate for a relay.
     */
    private function getRecentComplaintRate(SmtpAccount $relay): float
    {
        // In a real implementation, this would query campaign events
        // For now, return a default value
        return 0.001; // 0.1% complaint rate
    }

    /**
     * Get recent error count for a relay.
     */
    private function getRecentErrorCount(SmtpAccount $relay): int
    {
        // In a real implementation, this would query logs or error tracking
        // For now, return a default value
        return 0;
    }

    /**
     * Get success rate for a relay with a specific campaign.
     */
    private function getCampaignRelaySuccessRate(SmtpAccount $relay, Campaign $campaign): float
    {
        // In a real implementation, this would query campaign events
        // For now, return a default value
        return 95.0; // 95% success rate
    }

    /**
     * Update reputation scores based on campaign results.
     *
     * This would be called after campaign completion to update reputation data.
     */
    public function updateReputationScores(SmtpAccount $relay, string $provider, float $successRate): void
    {
        $cacheKey = self::CACHE_KEY_REPUTATION . ':' . $relay->getKey();

        Cache::put($cacheKey, function ($current) use ($provider, $successRate) {
            $reputations = $current ?? [];

            // Update reputation using exponential moving average
            $alpha = 0.3; // Weight for new data
            $currentScore = $reputations[$provider] ?? 70.0;
            $newScore = ($alpha * $successRate) + ((1 - $alpha) * $currentScore);

            $reputations[$provider] = max(0.0, min(100.0, $newScore));

            return $reputations;
        }, self::CACHE_TTL);

        Log::info('AdaptiveRelaySelector: updated reputation score', [
            'relay_id' => $relay->getKey(),
            'provider' => $provider,
            'success_rate' => $successRate,
        ]);
    }

    /**
     * Get relay selection statistics for monitoring.
     *
     * @return array{total_selections: int, avg_score: float, provider_distribution: array}
     */
    public function getSelectionStats(Tenant $tenant, Campaign $campaign): array
    {
        // In a real implementation, this would query selection logs
        // For now, return placeholder structure
        return [
            'total_selections' => 0,
            'avg_score' => 0.0,
            'provider_distribution' => [],
        ];
    }
}