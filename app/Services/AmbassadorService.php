<?php

namespace App\Services;

use App\Models\AffiliateReferral;
use App\Models\AffiliateReward;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Platform\Settings;
use Illuminate\Support\Facades\DB;

final class AmbassadorService
{
    /**
     * Resolve a tenant by their public referral code.
     */
    public function resolveReferrer(?string $code): ?Tenant
    {
        if (blank($code)) {
            return null;
        }

        /** @var Tenant|null $tenant */
        $tenant = Tenant::withoutGlobalScopes()
            ->where('referral_code', strtoupper(trim((string) $code)))
            ->first();

        return $tenant;
    }

    /**
     * Record a newly registered tenant under their referrer.
     */
    public function recordReferral(Tenant $newTenant, ?string $referralCode): ?AffiliateReferral
    {
        if (! (bool) Settings::value('affiliate.enabled', true)) {
            return null;
        }

        $referrer = $this->resolveReferrer($referralCode);

        if ($referrer === null || $referrer->is($newTenant)) {
            return null;
        }

        return DB::transaction(function () use ($newTenant, $referrer): AffiliateReferral {
            $newTenant->forceFill(['referred_by_tenant_id' => $referrer->id])->save();

            $referral = AffiliateReferral::create([
                'referrer_tenant_id' => $referrer->id,
                'referred_tenant_id' => $newTenant->id,
                'referral_code' => $referrer->referral_code ?? '',
                'status' => AffiliateReferral::STATUS_ACTIVE_FREE,
            ]);

            $bonusSends = (int) Settings::value('affiliate.signup_bonus_sends', 1000);
            $bonusAi = (int) Settings::value('affiliate.signup_bonus_ai', 5);

            if ($bonusSends > 0) {
                $referrer->forceFill(['bonus_emails_per_month' => ((int) $referrer->bonus_emails_per_month) + $bonusSends])->save();
                $newTenant->forceFill(['bonus_emails_per_month' => ((int) $newTenant->bonus_emails_per_month) + $bonusSends])->save();

                AffiliateReward::create([
                    'tenant_id' => $referrer->id,
                    'source_tenant_id' => $newTenant->id,
                    'type' => AffiliateReward::TYPE_BONUS_SENDS,
                    'currency' => 'POINTS',
                    'amount' => $bonusSends,
                    'status' => AffiliateReward::STATUS_APPLIED,
                    'reason' => "Referral bonus: Workspace {$newTenant->name} registered",
                ]);
            }

            if ($bonusAi > 0) {
                $referrer->forceFill(['bonus_ai_checks' => ((int) $referrer->bonus_ai_checks) + $bonusAi])->save();
                $newTenant->forceFill(['bonus_ai_checks' => ((int) $newTenant->bonus_ai_checks) + $bonusAi])->save();

                AffiliateReward::create([
                    'tenant_id' => $referrer->id,
                    'source_tenant_id' => $newTenant->id,
                    'type' => AffiliateReward::TYPE_BONUS_AI,
                    'currency' => 'POINTS',
                    'amount' => $bonusAi,
                    'status' => AffiliateReward::STATUS_APPLIED,
                    'reason' => "Referral bonus: Workspace {$newTenant->name} registered",
                ]);
            }

            return $referral;
        });
    }

    /**
     * Calculate and attribute recurring commission when a referred tenant pays an invoice.
     */
    public function recordPaymentCommission(Invoice $invoice): ?AffiliateReward
    {
        if (! (bool) Settings::value('affiliate.enabled', true)) {
            return null;
        }

        $tenant = $invoice->tenant;
        if ($tenant === null || $tenant->referred_by_tenant_id === null) {
            return null;
        }

        $referrer = Tenant::withoutGlobalScopes()->find($tenant->referred_by_tenant_id);
        if ($referrer === null || $referrer->is($tenant)) {
            return null;
        }

        $rate = (int) Settings::value('affiliate.commission_rate', 20);
        if ($rate <= 0 || $invoice->total <= 0) {
            return null;
        }

        $commissionAmount = (int) round($invoice->total * ($rate / 100));
        $currency = strtoupper((string) ($invoice->currency ?? 'USD'));

        return DB::transaction(function () use ($referrer, $tenant, $invoice, $commissionAmount, $currency, $rate): AffiliateReward {
            if ($currency === 'NGN') {
                $referrer->forceFill(['invoice_credit_ngn' => ((int) $referrer->invoice_credit_ngn) + $commissionAmount])->save();
            } else {
                $referrer->forceFill(['invoice_credit_usd' => ((int) $referrer->invoice_credit_usd) + $commissionAmount])->save();
            }

            $referral = AffiliateReferral::where('referrer_tenant_id', $referrer->id)
                ->where('referred_tenant_id', $tenant->id)
                ->first();

            if ($referral !== null) {
                $referral->status = AffiliateReferral::STATUS_SUBSCRIBED_PAID;
                if ($currency === 'NGN') {
                    $referral->total_commission_ngn += $commissionAmount;
                } else {
                    $referral->total_commission_usd += $commissionAmount;
                }
                $referral->last_converted_at = now();
                $referral->save();
            }

            return AffiliateReward::create([
                'tenant_id' => $referrer->id,
                'source_tenant_id' => $tenant->id,
                'type' => AffiliateReward::TYPE_INVOICE_CREDIT,
                'currency' => $currency,
                'amount' => $commissionAmount,
                'status' => AffiliateReward::STATUS_APPLIED,
                'reason' => "{$rate}% recurring commission on invoice #{$invoice->number}",
                'metadata' => [
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->number,
                    'invoice_total' => $invoice->total,
                    'commission_rate' => $rate,
                ],
            ]);
        });
    }

    /**
     * Award milestone achievements once per workspace.
     */
    public function awardMilestone(Tenant $tenant, string $milestoneKey): bool
    {
        $existing = AffiliateReward::where('tenant_id', $tenant->id)
            ->where('reason', 'LIKE', "Milestone: {$milestoneKey}%")
            ->exists();

        if ($existing) {
            return false;
        }

        return match ($milestoneKey) {
            'first_relay_dns_verified' => $this->awardRelayDnsMilestone($tenant),
            'first_campaign_completed' => $this->awardFirstCampaignMilestone($tenant),
            default => false,
        };
    }

    private function awardRelayDnsMilestone(Tenant $tenant): bool
    {
        $sends = (int) Settings::value('affiliate.milestone_relay_sends', 500);
        if ($sends <= 0) {
            return false;
        }

        $tenant->forceFill(['bonus_emails_per_month' => ((int) $tenant->bonus_emails_per_month) + $sends])->save();

        AffiliateReward::create([
            'tenant_id' => $tenant->id,
            'type' => AffiliateReward::TYPE_BONUS_SENDS,
            'currency' => 'POINTS',
            'amount' => $sends,
            'status' => AffiliateReward::STATUS_APPLIED,
            'reason' => 'Milestone: first_relay_dns_verified — SPF/DKIM/DMARC passed',
        ]);

        return true;
    }

    private function awardFirstCampaignMilestone(Tenant $tenant): bool
    {
        $aiChecks = (int) Settings::value('affiliate.milestone_first_campaign_ai', 10);
        if ($aiChecks <= 0) {
            return false;
        }

        $tenant->forceFill(['bonus_ai_checks' => ((int) $tenant->bonus_ai_checks) + $aiChecks])->save();

        AffiliateReward::create([
            'tenant_id' => $tenant->id,
            'type' => AffiliateReward::TYPE_BONUS_AI,
            'currency' => 'POINTS',
            'amount' => $aiChecks,
            'status' => AffiliateReward::STATUS_APPLIED,
            'reason' => 'Milestone: first_campaign_completed — First broadcast delivered cleanly',
        ]);

        return true;
    }

    /**
     * Aggregate referral statistics for a workspace.
     *
     * @return array{
     *     referral_code: string,
     *     referral_url: string,
     *     total_referrals: int,
     *     active_paid: int,
     *     available_credit_usd: int,
     *     available_credit_ngn: int,
     *     total_commission_usd: int,
     *     total_commission_ngn: int,
     *     bonus_emails: int,
     *     bonus_ai: int,
     *     milestones: array<string, bool>
     * }
     */
    public function statsFor(Tenant $tenant): array
    {
        $referrals = AffiliateReferral::where('referrer_tenant_id', $tenant->id)->get();
        $code = (string) ($tenant->referral_code ?? 'ES-'.substr($tenant->id, 0, 6));

        $hasDnsMilestone = AffiliateReward::where('tenant_id', $tenant->id)
            ->where('reason', 'LIKE', 'Milestone: first_relay_dns_verified%')
            ->exists();

        $hasCampaignMilestone = AffiliateReward::where('tenant_id', $tenant->id)
            ->where('reason', 'LIKE', 'Milestone: first_campaign_completed%')
            ->exists();

        return [
            'referral_code' => $code,
            'referral_url' => url("/r/{$code}"),
            'total_referrals' => $referrals->count(),
            'paying_referrals' => $referrals->where('status', AffiliateReferral::STATUS_SUBSCRIBED_PAID)->count(),
            'active_paid' => $referrals->where('status', AffiliateReferral::STATUS_SUBSCRIBED_PAID)->count(),
            'available_credit_usd' => (int) ($tenant->invoice_credit_usd ?? 0),
            'available_credit_ngn' => (int) ($tenant->invoice_credit_ngn ?? 0),
            'total_commission_usd' => (int) $referrals->sum('total_commission_usd'),
            'total_commission_ngn' => (int) $referrals->sum('total_commission_ngn'),
            'bonus_emails' => (int) ($tenant->bonus_emails_per_month ?? 0),
            'bonus_ai' => (int) ($tenant->bonus_ai_checks ?? 0),
            'milestones' => [
                'first_relay_dns_verified' => $hasDnsMilestone,
                'first_campaign_completed' => $hasCampaignMilestone,
            ],
        ];
    }
}
