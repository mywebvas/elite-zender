<?php

namespace App\Http\Controllers;

use App\Models\AffiliateReferral;
use App\Models\AffiliateReward;
use App\Models\Campaign;
use App\Models\SmtpAccount;
use App\Platform\Settings;
use App\Services\AmbassadorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class AmbassadorController extends Controller
{
    public function index(Request $request, AmbassadorService $ambassadorService): View
    {
        $tenant = $request->user()?->tenant;

        if ($tenant === null) {
            abort(403, 'Workspace context required.');
        }

        // Ensure tenant has an active referral code
        if (blank($tenant->referral_code)) {
            $tenant->forceFill([
                'referral_code' => \App\Models\Tenant::generateUniqueReferralCode(),
            ])->save();
        }

        $stats = $ambassadorService->statsFor($tenant);

        // Milestones verification
        $hasVerifiedRelay = SmtpAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenant->getKey())
            ->whereNull('deleted_at')
            ->exists();

        $hasCompletedCampaign = Campaign::withoutGlobalScopes()
            ->where('tenant_id', $tenant->getKey())
            ->where('status', Campaign::STATUS_COMPLETED)
            ->exists();

        $hasDnsReward = AffiliateReward::withoutGlobalScopes()
            ->where('tenant_id', $tenant->getKey())
            ->where('reason', 'like', '%first_relay_dns_verified%')
            ->exists();

        $hasCampaignReward = AffiliateReward::withoutGlobalScopes()
            ->where('tenant_id', $tenant->getKey())
            ->where('reason', 'like', '%first_campaign_completed%')
            ->exists();

        $milestones = [
            [
                'id' => 'signup',
                'title' => 'Workspace Activation',
                'description' => 'Create your account and claim your ambassador identifier.',
                'reward' => '+1,000 Monthly Sends & +5 AI Scans',
                'completed' => true,
                'completed_at' => $tenant->created_at?->diffForHumans() ?? 'Active',
            ],
            [
                'id' => 'first_relay_dns_verified',
                'title' => 'Connect & Verify 1st Relay',
                'description' => 'Add your custom SMTP sending pool and run live DNS diagnostics (SPF / DMARC).',
                'reward' => '+500 Monthly Sends',
                'completed' => $hasVerifiedRelay || $hasDnsReward,
                'action_url' => route('smtp-accounts.index'),
                'action_label' => 'Configure Relay',
            ],
            [
                'id' => 'first_campaign_completed',
                'title' => 'Launch 1st Verified Campaign',
                'description' => 'Deliver your first campaign with clean inbox score and low bounce rate.',
                'reward' => '+10 AI Deliverability Audits',
                'completed' => $hasCompletedCampaign || $hasCampaignReward,
                'action_url' => route('campaigns.create'),
                'action_label' => 'Launch Campaign',
            ],
            [
                'id' => 'first_upgrade',
                'title' => 'First Paid Customer Referral',
                'description' => 'Refer a business or team who activates a Pro or Enterprise subscription.',
                'reward' => '20% Recurring Lifetime Commission',
                'completed' => ($stats['paying_referrals'] ?? 0) > 0,
                'action_url' => '#share',
                'action_label' => 'Share Link',
            ],
        ];

        $referrals = AffiliateReferral::withoutGlobalScopes()
            ->where('referrer_tenant_id', $tenant->getKey())
            ->with('referredTenant')
            ->latest()
            ->paginate(10, ['*'], 'referrals_page');

        $rewards = AffiliateReward::withoutGlobalScopes()
            ->where('tenant_id', $tenant->getKey())
            ->latest()
            ->paginate(10, ['*'], 'rewards_page');

        $programConfig = [
            'commission_rate' => (int) Settings::value('affiliate.commission_rate', 20),
            'cookie_days' => (int) Settings::value('affiliate.cookie_days', 60),
            'min_payout_usd' => (int) Settings::value('affiliate.min_payout_amount', 50),
            'min_payout_ngn' => ((int) Settings::value('affiliate.min_payout_amount', 50)) * 1000,
        ];

        return view('ambassador.index', [
            'tenant' => $tenant,
            'stats' => $stats,
            'milestones' => $milestones,
            'referrals' => $referrals,
            'rewards' => $rewards,
            'programConfig' => $programConfig,
        ]);
    }
}
