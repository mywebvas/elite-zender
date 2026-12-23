<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmtpAccount;
use App\Models\Tenant;
use App\Services\EmailOptimization\ReputationTracker;
use App\Services\EmailOptimization\TlsReportingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Reputation and TLS Metrics Dashboard
 *
 * Provides admin view of relay reputation scores and TLS reporting metrics.
 */
class ReputationDashboardController extends Controller
{
    public function __construct(
        private readonly ReputationTracker $reputationTracker,
        private readonly TlsReportingService $tlsService,
    ) {}

    /**
     * Display the reputation dashboard.
     */
    public function index(Request $request): View
    {
        $tenantId = $request->user()?->tenant_id;

        if ($tenantId === null) {
            abort(403, 'Unauthorized');
        }

        // Get all relays for this tenant
        $relays = SmtpAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->get();

        // Get reputation statistics
        $reputationStats = $this->reputationTracker->getStatistics($tenantId);

        // Get TLS statistics
        $tlsStats = $this->tlsService->getStatistics($tenantId);

        // Get detailed metrics for each relay
        $relayMetrics = [];
        foreach ($relays as $relay) {
            $metrics = $this->reputationTracker->getMetrics($relay);
            $tlsReports = $this->tlsService->getFailureReports($relay->getKey());

            $relayMetrics[] = [
                'relay' => $relay,
                'metrics' => $metrics,
                'tls_failures' => count($tlsReports),
                'should_pause' => $this->reputationTracker->shouldPauseRelay($relay),
            ];
        }

        return view('admin.reputation-dashboard', [
            'relays' => $relays,
            'reputationStats' => $reputationStats,
            'tlsStats' => $tlsStats,
            'relayMetrics' => $relayMetrics,
        ]);
    }

    /**
     * Get reputation metrics for a specific relay (API endpoint).
     */
    public function relayMetrics(Request $request, SmtpAccount $relay): \Illuminate\Http\JsonResponse
    {
        $tenantId = $request->user()?->tenant_id;

        if ($tenantId === null || $relay->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized');
        }

        $metrics = $this->reputationTracker->getMetrics($relay);
        $tlsReports = $this->tlsService->getFailureReports($relay->getKey());
        $patterns = $this->tlsService->analyzeFailurePatterns($relay->getKey());

        return response()->json([
            'relay' => [
                'id' => $relay->getKey(),
                'name' => $relay->name,
                'status' => $relay->status,
            ],
            'reputation' => $metrics,
            'tls' => [
                'total_failures' => count($tlsReports),
                'patterns' => $patterns,
            ],
            'should_pause' => $this->reputationTracker->shouldPauseRelay($relay),
        ]);
    }

    /**
     * Reset reputation metrics for a relay.
     */
    public function resetMetrics(Request $request, SmtpAccount $relay): \Illuminate\Http\RedirectResponse
    {
        $tenantId = $request->user()?->tenant_id;

        if ($tenantId === null || $relay->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized');
        }

        $this->reputationTracker->resetMetrics($relay);

        return back()->with('success', 'Reputation metrics reset for relay: ' . $relay->name);
    }

    /**
     * Clear TLS reports for a relay.
     */
    public function clearTlsReports(Request $request, SmtpAccount $relay): \Illuminate\Http\RedirectResponse
    {
        $tenantId = $request->user()?->tenant_id;

        if ($tenantId === null || $relay->tenant_id !== $tenantId) {
            abort(403, 'Unauthorized');
        }

        $this->tlsService->clearReports($relay->getKey());

        return back()->with('success', 'TLS reports cleared for relay: ' . $relay->name);
    }
}