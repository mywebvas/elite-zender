<?php

namespace App\Billing;

use App\Models\Contact;
use App\Models\SmtpAccount;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Plan limits.
 *
 * A `null` limit means unlimited and must never be confused with 0, which means
 * "none allowed" — conflating the two is how Enterprise customers get locked
 * out of their own account.
 *
 * Workspaces with no subscription row at all are treated as free-tier rather
 * than blocked: an account created before billing existed, or one whose
 * subscription failed to write, should degrade to limited, not to broken.
 */
final class PlanGate
{
    public const METRIC_EMAILS = 'emails_sent';

    /**
     * Per-instance subscription memo, keyed by tenant.
     *
     * Rendering the billing page asked for four limits and four usages, and
     * every single one of those eight calls re-queried the subscription (with
     * its plan eager-loaded). Every authenticated request paid for one more
     * on top, because the tenant middleware resolves the same row to decide
     * whether to show a banner.
     *
     * The container binds this class as `scoped`, so the memo lives exactly as
     * long as one request or one queued job, and `Subscription` flushes it on
     * every write. Nothing here is allowed to outlive a change to the row.
     *
     * @var array<string, Subscription|null>
     */
    private array $subscriptions = [];

    /** Drop the memo — called whenever a subscription row is written. */
    public function flush(): void
    {
        $this->subscriptions = [];
    }

    /** Remaining headroom, or null when unlimited. */
    public function remaining(Tenant $tenant, string $limit): ?int
    {
        $max = $this->limitFor($tenant, $limit);

        if ($max === null) {
            return null;
        }

        return max(0, $max - $this->usage($tenant, $limit));
    }

    public function allows(Tenant $tenant, string $limit, int $additional = 1): bool
    {
        $remaining = $this->remaining($tenant, $limit);

        return $remaining === null || $remaining >= $additional;
    }

    /** Human-readable refusal, or null when the action is permitted. */
    public function denialReason(Tenant $tenant, string $limit, int $additional = 1): ?string
    {
        if ($this->allows($tenant, $limit, $additional)) {
            return null;
        }

        $max = $this->limitFor($tenant, $limit);

        $labels = [
            'contacts' => 'contacts',
            'smtp_accounts' => 'sending relays',
            'users' => 'team members',
            'emails_per_month' => 'emails this month',
            'automations_max' => 'active automations',
            'automation_steps_max' => 'steps per automation',
            'webhooks_max' => 'webhook endpoints',
            'lead_forms_max' => 'lead capture forms',
            'api_tokens_max' => 'API access tokens',
            'csv_max_rows' => 'CSV rows per import',
            'tracking_domains_max' => 'custom tracking domains',
        ];

        $label = $labels[$limit] ?? str_replace('_', ' ', $limit);

        if ($max === 0) {
            return "Your current plan does not include {$label}. Upgrade your plan to unlock this capability.";
        }

        return "Your plan allows up to {$max} {$label}. Upgrade to expand this limit.";
    }

    public function limitFor(Tenant $tenant, string $limit): ?int
    {
        $base = $this->planFor($tenant)?->limit($limit);

        if ($base === null) {
            return null;
        }

        if ($limit === 'emails_per_month') {
            return $base + (int) ($tenant->bonus_emails_per_month ?? 0);
        }

        return $base;
    }

    public function usage(Tenant $tenant, string $limit): int
    {
        return match ($limit) {
            'contacts' => Contact::withoutGlobalScopes()->where('tenant_id', $tenant->getKey())->whereNull('deleted_at')->count(),
            'smtp_accounts' => SmtpAccount::withoutGlobalScopes()->where('tenant_id', $tenant->getKey())->whereNull('deleted_at')->count(),
            'users' => User::withoutGlobalScopes()->where('tenant_id', $tenant->getKey())->count(),
            'emails_per_month' => $this->monthlyEmails($tenant),
            'automations_max' => \App\Models\Automation::withoutGlobalScopes()->where('tenant_id', $tenant->getKey())->where('is_active', true)->whereNull('deleted_at')->count(),
            'webhooks_max' => \App\Models\WebhookEndpoint::withoutGlobalScopes()->where('tenant_id', $tenant->getKey())->count(),
            'lead_forms_max' => \App\Models\LeadCaptureForm::withoutGlobalScopes()->where('tenant_id', $tenant->getKey())->count(),
            'api_tokens_max' => (int) DB::table('personal_access_tokens')
                ->join('users', 'personal_access_tokens.tokenable_id', '=', 'users.id')
                ->where('users.tenant_id', $tenant->getKey())
                ->count(),
            default => 0,
        };
    }

    public function hasFeature(Tenant $tenant, string $feature): bool
    {
        return (bool) ($this->planFor($tenant)?->hasFeature($feature) ?? false);
    }

    public function canCreateAutomation(Tenant $tenant): bool
    {
        return $this->allows($tenant, 'automations_max');
    }

    public function canCreateWebhook(Tenant $tenant): bool
    {
        return $this->allows($tenant, 'webhooks_max');
    }

    public function canCreateLeadForm(Tenant $tenant): bool
    {
        return $this->allows($tenant, 'lead_forms_max');
    }

    public function canCreateApiToken(Tenant $tenant): bool
    {
        return $this->allows($tenant, 'api_tokens_max');
    }

    public function maxAutomationSteps(Tenant $tenant): ?int
    {
        return $this->limitFor($tenant, 'automation_steps_max');
    }

    public function maxCsvImportRows(Tenant $tenant): ?int
    {
        return $this->limitFor($tenant, 'csv_max_rows');
    }

    /**
     * A usage snapshot for the billing page.
     *
     * @return array<string, array{used: int, limit: int|null, percent: int|null}>
     */
    public function snapshot(Tenant $tenant): array
    {
        $snapshot = [];

        foreach (['contacts', 'emails_per_month', 'smtp_accounts', 'users'] as $limit) {
            $max = $this->limitFor($tenant, $limit);
            $used = $this->usage($tenant, $limit);

            $snapshot[$limit] = [
                'used' => $used,
                'limit' => $max,
                'percent' => $max === null || $max === 0 ? null : min(100, (int) round($used / $max * 100)),
            ];
        }

        return $snapshot;
    }

    /**
     * Where a workspace currently sits above its plan.
     *
     * A downgrade — chosen, or applied when a cancellation reaches period
     * end — leaves the workspace holding more than the new plan allows: ten
     * seats on a one-seat tier, twenty thousand contacts on a five-hundred
     * tier. Nothing deletes that, and nothing should: silently destroying a
     * customer's contact list to fit a cheaper plan is the single most
     * unforgivable thing a tool like this could do.
     *
     * So the overage is surfaced rather than enforced destructively. Adding
     * *more* is already blocked by `allows()`; this is what lets the product
     * say which limit, by how much, and what to do about it — instead of a
     * customer discovering it when an invitation silently fails.
     *
     * @return array<string, array{used: int, limit: int, over: int, label: string}>
     */
    public function overages(Tenant $tenant): array
    {
        $labels = [
            'users' => 'team members',
            'contacts' => 'contacts',
            'smtp_accounts' => 'SMTP relays',
        ];

        $overages = [];

        foreach ($labels as $limit => $label) {
            $max = $this->limitFor($tenant, $limit);

            // Unlimited, or a plan that allows none of something, is not an
            // overage to nag about — the latter is a feature gate.
            if ($max === null || $max <= 0) {
                continue;
            }

            $used = $this->usage($tenant, $limit);

            if ($used > $max) {
                $overages[$limit] = [
                    'used' => $used,
                    'limit' => $max,
                    'over' => $used - $max,
                    'label' => $label,
                ];
            }
        }

        return $overages;
    }

    /** Is the workspace entitled to send at all? */
    public function canSend(Tenant $tenant): bool
    {
        return $this->sendBlockReason($tenant) === null;
    }

    /**
     * Why sending is blocked, in words a customer can act on — or null when it
     * is not blocked.
     *
     * Only the actions that cost money stop when billing lapses. The workspace
     * keeps its data and its interface: blanket-403ing someone who is one click
     * from paying is how you turn a late invoice into a cancellation.
     */
    public function sendBlockReason(Tenant $tenant): ?string
    {
        // Anti-abuse before commerce. A workspace where nobody has confirmed
        // their address is a workspace that may have been opened with someone
        // else's — and a sending platform that lets those through is a
        // sending platform whose IP ranges get listed. Everything else in the
        // product stays open; only the send button waits.
        if ($this->awaitingEmailVerification($tenant)) {
            return 'Confirm your email address before sending. We sent you a link when you signed up — check spam, or request a new one from Settings.';
        }

        $subscription = $this->subscriptionFor($tenant);

        if ($subscription !== null && ! $subscription->isUsable()) {
            return 'Sending is paused while your subscription is unpaid. Settle the open invoice on the billing page and it resumes immediately.';
        }

        if (! $this->allows($tenant, 'emails_per_month')) {
            $limit = $this->limitFor($tenant, 'emails_per_month');

            return sprintf(
                'You have used all %s emails included in your plan this month. Upgrade to keep sending — your allowance also resets on %s.',
                number_format((int) $limit),
                now()->endOfMonth()->addDay()->toFormattedDayDateString(),
            );
        }

        return null;
    }

    /** Atomic monthly counter increment, called by the send workers. */
    public function recordEmailsSent(Tenant|string $tenant, int $count): void
    {
        if ($count < 1) {
            return;
        }

        $tenantId = $tenant instanceof Tenant ? $tenant->getKey() : $tenant;

        DB::table('usage_counters')->upsert(
            [[
                'id' => (string) \Illuminate\Support\Str::uuid7(),
                'tenant_id' => $tenantId,
                'metric' => self::METRIC_EMAILS,
                'period' => now()->format('Y-m'),
                'value' => $count,
                'created_at' => now(),
                'updated_at' => now(),
            ]],
            ['tenant_id', 'metric', 'period'],
            // Concurrent chunk workers must accumulate, not overwrite.
            ['value' => DB::raw('usage_counters.value + '.$count), 'updated_at' => now()],
        );
    }

    /**
     * Does this workspace still have nobody with a confirmed address?
     *
     * A workspace with no users at all is not "unverified", it is empty — it
     * cannot have initiated anything, and blocking it would break fixtures
     * and system jobs for no security gain. One verified member is enough:
     * the point is to prove a human owns an inbox, not to police every seat.
     */
    public function awaitingEmailVerification(Tenant $tenant): bool
    {
        /** @var object{total: int, verified: int}|null $counts */
        $counts = User::withoutGlobalScopes()
            ->where('tenant_id', $tenant->getKey())
            ->selectRaw('count(*) as total, count(email_verified_at) as verified')
            ->first();

        return $counts !== null && (int) $counts->total > 0 && (int) $counts->verified === 0;
    }

    public function subscriptionFor(Tenant $tenant): ?Subscription
    {
        $key = (string) $tenant->getKey();

        if (! array_key_exists($key, $this->subscriptions)) {
            $this->subscriptions[$key] = Subscription::withoutGlobalScopes()
                ->with('plan')
                ->firstWhere('tenant_id', $key);
        }

        return $this->subscriptions[$key];
    }

    /**
     * The plan code a workspace is actually on — `free` when it has no
     * subscription, which is how an account created before billing existed is
     * treated everywhere else.
     */
    public function planCodeFor(Tenant $tenant): string
    {
        $code = $this->planFor($tenant)?->code;

        return is_string($code) && $code !== '' ? $code : 'free';
    }

    public function planFor(Tenant $tenant): ?\App\Models\Plan
    {
        $subscription = $this->subscriptionFor($tenant);

        if ($subscription?->plan !== null) {
            return $subscription->plan;
        }

        // No subscription yet: fall back to the free tier's limits rather than
        // granting unlimited access by accident.
        return \App\Models\Plan::query()->where('code', 'free')->first();
    }

    /**
     * Determine if a tenant is entitled to use the AI Deliverability Copilot.
     *
     * Permitted if:
     *  1. Included in their active Plan tier (`features.ai_deliverability === true`), OR
     *  2. Workspace has an active paid add-on (`settings.addons.ai_deliverability.active === true`), OR
     *  3. Workspace is permitted to use BYOK and has configured their OpenRouter API key.
     */
    public function canUseAiDeliverability(Tenant $tenant): bool
    {
        // 0. Bonus AI checks earned via milestones/gamification
        if ((int) ($tenant->bonus_ai_checks ?? 0) > 0) {
            return true;
        }

        // 1. Plan-level feature entitlement
        $plan = $this->planFor($tenant);
        if (($plan?->features['ai_deliverability'] ?? false) === true) {
            return true;
        }

        // 2. Active Add-on subscription
        if ($this->hasActiveAddon($tenant, 'ai_deliverability')) {
            return true;
        }

        // 3. BYOK (Bring Your Own Key) exemption (only if BYOK is permitted via plan or add-on)
        if ($this->canUseByok($tenant) && filled($tenant->setting('ai.openrouter_api_key'))) {
            return true;
        }

        return false;
    }

    /**
     * Whether this tenant is allowed to use BYOK (Bring Your Own Key).
     */
    public function canUseByok(Tenant $tenant): bool
    {
        if (! (bool) \App\Platform\Settings::value('ai.byok.enabled', true)) {
            return false;
        }

        $plan = $this->planFor($tenant);
        if (($plan?->features['ai_byok'] ?? false) === true) {
            return true;
        }

        if ($this->hasActiveAddon($tenant, 'ai_byok')) {
            return true;
        }

        return false;
    }

    /**
     * Get the AI tier level for a tenant: 'none', 'low', 'medium', 'high', 'extra_high', 'unlimited', or 'byok'.
     */
    public function aiLevelFor(Tenant $tenant): string
    {
        if ($this->canUseByok($tenant) && filled($tenant->setting('ai.openrouter_api_key'))) {
            return 'byok';
        }

        $plan = $this->planFor($tenant);
        if (($plan?->features['ai_deliverability'] ?? false) === true) {
            return (string) ($plan->features['ai_level'] ?? 'medium');
        }

        if ($this->hasActiveAddon($tenant, 'ai_deliverability')) {
            return (string) \App\Platform\Settings::value('ai.addon.default_level', 'medium');
        }

        return 'none';
    }

    /**
     * Get monthly AI optimization limit (null = unlimited).
     */
    public function aiMonthlyLimit(Tenant $tenant): ?int
    {
        $level = $this->aiLevelFor($tenant);
        if ($level === 'byok' || $level === 'unlimited') {
            return null;
        }

        $baseLimit = match ($level) {
            'low' => 10,
            'medium' => 50,
            'high' => 200,
            'extra_high' => 1000,
            'none' => 0,
            default => 50,
        };

        $plan = $this->planFor($tenant);
        if ($plan !== null && array_key_exists('ai_optimizations_monthly', $plan->limits ?? [])) {
            $val = $plan->limits['ai_optimizations_monthly'];
            $baseLimit = $val === null ? null : (int) $val;
        }

        if ($baseLimit === null) {
            return null;
        }

        return $baseLimit + (int) ($tenant->bonus_ai_checks ?? 0);
    }

    /**
     * Get per-campaign AI optimization limit (null = unlimited).
     */
    public function aiCampaignLimit(Tenant $tenant): ?int
    {
        $level = $this->aiLevelFor($tenant);
        if ($level === 'byok' || $level === 'unlimited') {
            return null;
        }

        $plan = $this->planFor($tenant);
        if ($plan !== null && array_key_exists('ai_optimizations_per_campaign', $plan->limits ?? [])) {
            $val = $plan->limits['ai_optimizations_per_campaign'];

            return $val === null ? null : (int) $val;
        }

        return match ($level) {
            'low' => 1,
            'medium' => 3,
            'high' => 10,
            'extra_high' => 50,
            'none' => 0,
            default => 3,
        };
    }

    /**
     * Get current month's used count for this tenant.
     */
    public function aiMonthlyUsed(Tenant $tenant): int
    {
        $cacheKey = $tenant->keyPrefix().'ai_monthly:'.now()->format('Y_m');

        return (int) Cache::get($cacheKey, 0);
    }

    /**
     * Get campaign optimizations used for a specific campaign draft.
     */
    public function aiCampaignUsed(Tenant $tenant, ?string $campaignId = null): int
    {
        if ($campaignId === null || $campaignId === '') {
            return 0;
        }

        $cacheKey = $tenant->keyPrefix().'ai_campaign:'.$campaignId;

        return (int) Cache::get($cacheKey, 0);
    }

    /**
     * Record an AI optimization execution against quotas.
     */
    public function recordAiOptimization(Tenant $tenant, ?string $campaignId = null): void
    {
        $monthlyKey = $tenant->keyPrefix().'ai_monthly:'.now()->format('Y_m');
        Cache::increment($monthlyKey);
        // Ensure TTL covers the billing cycle + buffer (60 days)
        Cache::put($monthlyKey, Cache::get($monthlyKey), now()->addDays(60));

        if ($campaignId !== null && $campaignId !== '') {
            $campaignKey = $tenant->keyPrefix().'ai_campaign:'.$campaignId;
            Cache::increment($campaignKey);
            Cache::put($campaignKey, Cache::get($campaignKey), now()->addDays(30));
        }
    }

    /**
     * Check if tenant is blocked from using AI due to monthly or per-campaign quotas.
     * Returns null if allowed, or human-friendly explanation if blocked.
     */
    public function checkAiQuota(Tenant $tenant, ?string $campaignId = null): ?string
    {
        $level = $this->aiLevelFor($tenant);
        if ($level === 'byok' || $level === 'unlimited') {
            return null; // Unlimited runs
        }

        // 1. Check monthly quota
        $monthlyLimit = $this->aiMonthlyLimit($tenant);
        if ($monthlyLimit !== null) {
            $monthlyUsed = $this->aiMonthlyUsed($tenant);
            if ($monthlyUsed >= $monthlyLimit) {
                return "Monthly AI optimization quota reached ({$monthlyUsed}/{$monthlyLimit}). Upgrade your plan tier to get more AI optimizations.";
            }
        }

        // 2. Check per-campaign quota
        if ($campaignId !== null && $campaignId !== '') {
            $campaignLimit = $this->aiCampaignLimit($tenant);
            if ($campaignLimit !== null) {
                $campaignUsed = $this->aiCampaignUsed($tenant, $campaignId);
                if ($campaignUsed >= $campaignLimit) {
                    $tierLabel = ucfirst($level);

                    return "You have reached the limit of {$campaignLimit} AI optimization".($campaignLimit > 1 ? 's' : '')." per campaign on the {$tierLabel} tier. Upgrade your plan tier for more runs per campaign.";
                }
            }
        }

        return null;
    }

    /**
     * Check if a tenant has an active paid add-on.
     */
    public function hasActiveAddon(Tenant $tenant, string $addon): bool
    {
        $addonData = $tenant->setting("addons.{$addon}");

        if (! is_array($addonData)) {
            return false;
        }

        if (! ($addonData['active'] ?? false)) {
            return false;
        }

        $expiresAt = $addonData['expires_at'] ?? null;
        if ($expiresAt !== null && now()->greaterThan($expiresAt)) {
            return false;
        }

        return true;
    }

    private function monthlyEmails(Tenant $tenant): int
    {
        return (int) DB::table('usage_counters')
            ->where('tenant_id', $tenant->getKey())
            ->where('metric', self::METRIC_EMAILS)
            ->where('period', now()->format('Y-m'))
            ->value('value');
    }
}
