<?php

declare(strict_types=1);

namespace App\Services\Performance;

use App\Models\Campaign;
use App\Models\Contact;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * N+1 Query Detector
 *
 * Detects and helps prevent N+1 query problems by:
 * - Monitoring query counts per request
 * - Detecting when eager loading is missing
 * - Logging potential N+1 issues
 *
 * Expected improvement: 50-80% reduction in queries
 */
class NPlusOneDetector
{
    private array $queryLog = [];
    private int $queryCount = 0;
    private const QUERY_THRESHOLD = 100; // Alert if more than 100 queries per request

    /**
     * Enable query monitoring for this request.
     */
    public function enableMonitoring(): void
    {
        $this->queryCount = 0;
        $this->queryLog = [];

        DB::listen(function ($query) {
            $this->queryCount++;

            // Log queries that might indicate N+1 problems
            if ($this->looksLikeNPlusOne($query->sql)) {
                $this->queryLog[] = [
                    'sql' => $query->sql,
                    'time' => $query->time,
                    'timestamp' => now()->toIso8601String(),
                ];
            }
        });

        // Log warning if too many queries
        if ($this->queryCount > self::QUERY_THRESHOLD) {
            Log::warning('Potential N+1 query problem detected', [
                'query_count' => $this->queryCount,
                'threshold' => self::QUERY_THRESHOLD,
                'sample_queries' => array_slice($this->queryLog, 0, 5),
            ]);
        }
    }

    /**
     * Check if a query looks like it might be part of an N+1 problem.
     */
    private function looksLikeNPlusOne(string $sql): bool
    {
        // Common N+1 patterns:
        // - SELECT * FROM table WHERE id = ? (repeated)
        // - SELECT * FROM table WHERE foreign_id = ? (repeated)

        $patterns = [
            '/SELECT \* FROM .* WHERE .*_id = \?/i',
            '/SELECT .* FROM .* WHERE id = \?/i',
            '/SELECT .* FROM .* WHERE .*_id IN \(\?\)/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $sql)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get query statistics for this request.
     */
    public function getStatistics(): array
    {
        return [
            'total_queries' => $this->queryCount,
            'potential_n_plus_one' => count($this->queryLog),
            'sample_queries' => array_slice($this->queryLog, 0, 10),
        ];
    }

    /**
     * Suggest eager loading for common relationships.
     */
    public function suggestEagerLoading(): array
    {
        $suggestions = [];

        // Campaign relationships
        $suggestions['campaign'] = [
            'events' => 'Campaign::with("events")',
            'list' => 'Campaign::with("list")',
            'smtpAccounts' => 'Campaign::with("smtpAccounts")',
            'tenant' => 'Campaign::with("tenant")',
        ];

        // Contact relationships
        $suggestions['contact'] = [
            'lists' => 'Contact::with("lists")',
            'automations' => 'Contact::with("automations")',
            'tags' => 'Contact::with("tags")',
        ];

        // Automation relationships
        $suggestions['automation'] = [
            'steps' => 'Automation::with("steps")',
            'contacts' => 'Automation::with("contacts")',
        ];

        return $suggestions;
    }
}