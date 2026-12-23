<?php

use App\Billing\PlanGate;
use App\Models\Admin;
use App\Models\Campaign;
use App\Models\Plan;
use App\Models\Tenant;
use App\Platform\Settings;
use App\Services\OpenRouterService;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    // Configure default platform settings with test key
    app(Settings::class)->put([
        'ai.openrouter.api_key' => 'sk-or-test-platform-key',
        'ai.openrouter.model' => 'google/gemini-2.0-flash-exp:free',
        'ai.openrouter.auto_select_free' => false,
        'ai.byok.enabled' => true,
    ]);

    $this->user = actingAsTenantUser();
    $this->tenant = TenantContext::tenant();
});

it('enforces monthly and per-campaign quota limits based on plan tier', function (): void {
    // Create a plan with Low tier and strict limits: 2 monthly, 1 per campaign
    $plan = Plan::withoutGlobalScopes()->create([
        'code' => 'low_test_tier_'.uniqid(),
        'name' => 'Low Tier Plan',
        'price_usd' => 1000,
        'price_ngn' => 1000000,
        'limits' => [
            'ai_optimizations_monthly' => 2,
            'ai_optimizations_per_campaign' => 1,
        ],
        'features' => [
            'ai_deliverability' => true,
            'ai_level' => 'low',
            'ai_byok' => false,
        ],
        'sort_order' => 1,
    ]);

    // Assign plan to tenant via subscription
    App\Models\Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $this->tenant->id,
        'plan_id' => $plan->id,
        'status' => 'active',
        'amount' => 1000,
        'currency' => 'USD',
        'current_period_start' => now(),
        'current_period_end' => now()->addMonth(),
    ]);

    $campaignA = Campaign::factory()->create(['tenant_id' => $this->tenant->id]);
    $campaignB = Campaign::factory()->create(['tenant_id' => $this->tenant->id]);

    Http::fake([
        'https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'content' => json_encode([
                            'subject' => 'Optimized Subject',
                            'preheader' => 'Optimized Preheader',
                            'body_html' => '<p>Optimized Body</p>',
                            'improvements' => ['Removed spam triggers'],
                            'explanation' => 'Scrubbed',
                        ]),
                    ],
                ],
            ],
        ], 200),
    ]);

    // 1st optimization on Campaign A: succeeds (1/1 for campaign, 1/2 for month)
    $res1 = $this->postJson(route('campaigns.ai-optimize'), [
        'campaign_id' => $campaignA->id,
        'mode' => 'deliverability_scrub',
        'subject' => 'Buy cheap watches now free free free',
    ]);

    $res1->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('quota.campaign_used', 1)
        ->assertJsonPath('quota.campaign_remaining', 0)
        ->assertJsonPath('quota.monthly_used', 1)
        ->assertJsonPath('quota.monthly_remaining', 1);

    // 2nd optimization on Campaign A: fails because per-campaign limit of 1 is reached
    $res2 = $this->postJson(route('campaigns.ai-optimize'), [
        'campaign_id' => $campaignA->id,
        'mode' => 'deliverability_scrub',
        'subject' => 'Another subject',
    ]);

    $res2->assertStatus(429)
        ->assertJsonPath('success', false)
        ->assertJsonPath('quota_reached', true)
        ->assertJsonPath('error', 'You have reached the limit of 1 AI optimization per campaign on the Low tier. Upgrade your plan tier for more runs per campaign.');

    // 1st optimization on Campaign B: succeeds (1/1 for campaign, 2/2 for month)
    $res3 = $this->postJson(route('campaigns.ai-optimize'), [
        'campaign_id' => $campaignB->id,
        'mode' => 'deliverability_scrub',
        'subject' => 'Campaign B draft subject',
    ]);

    $res3->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('quota.monthly_used', 2)
        ->assertJsonPath('quota.monthly_remaining', 0);

    // Another call on a new campaign: fails because monthly quota (2) is exhausted
    $campaignC = Campaign::factory()->create(['tenant_id' => $this->tenant->id]);
    $res4 = $this->postJson(route('campaigns.ai-optimize'), [
        'campaign_id' => $campaignC->id,
        'mode' => 'deliverability_scrub',
        'subject' => 'Campaign C draft subject',
    ]);

    $res4->assertStatus(429)
        ->assertJsonPath('success', false)
        ->assertJsonPath('quota_reached', true)
        ->assertJsonPath('error', 'Monthly AI optimization quota reached (2/2). Upgrade your plan tier to get more AI optimizations.');
});

it('exempts optimizations from quota when tenant has authorized BYOK key', function (): void {
    // Plan with 1 monthly limit and BYOK allowed
    $plan = Plan::withoutGlobalScopes()->create([
        'code' => 'byok_tier_'.uniqid(),
        'name' => 'BYOK Tier Plan',
        'price_usd' => 1500,
        'price_ngn' => 1500000,
        'limits' => [
            'ai_optimizations_monthly' => 1,
            'ai_optimizations_per_campaign' => 1,
        ],
        'features' => [
            'ai_deliverability' => true,
            'ai_level' => 'low',
            'ai_byok' => true,
        ],
        'sort_order' => 1,
    ]);

    App\Models\Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $this->tenant->id,
        'plan_id' => $plan->id,
        'status' => 'active',
        'amount' => 1500,
        'currency' => 'USD',
        'current_period_start' => now(),
        'current_period_end' => now()->addMonth(),
    ]);

    // Set tenant workspace BYOK key
    $settings = $this->tenant->settings ?? [];
    $settings['ai']['openrouter_api_key'] = 'sk-or-v1-custom-tenant-key';
    $this->tenant->forceFill(['settings' => $settings])->save();

    $campaign = Campaign::factory()->create(['tenant_id' => $this->tenant->id]);

    Http::fake([
        'https://openrouter.ai/api/v1/chat/completions' => function ($request) {
            // Verify tenant's custom BYOK key was sent
            expect($request->header('Authorization')[0])->toBe('Bearer sk-or-v1-custom-tenant-key');

            return Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'subject' => 'BYOK Subject',
                                'preheader' => 'BYOK Preheader',
                                'body_html' => '<p>BYOK Body</p>',
                                'improvements' => ['Cleaned'],
                            ]),
                        ],
                    ],
                ],
            ], 200);
        },
    ]);

    // Even though limit is 1, multiple calls succeed because BYOK bypasses platform quotas
    $this->postJson(route('campaigns.ai-optimize'), [
        'campaign_id' => $campaign->id,
        'mode' => 'deliverability_scrub',
        'subject' => 'Test 1',
    ])->assertOk()->assertJsonPath('quota.has_byok', true);

    $this->postJson(route('campaigns.ai-optimize'), [
        'campaign_id' => $campaign->id,
        'mode' => 'deliverability_scrub',
        'subject' => 'Test 2',
    ])->assertOk()->assertJsonPath('quota.has_byok', true);
});

it('blocks BYOK key usage if plan does not include BYOK and add-on is inactive', function (): void {
    // Plan with BYOK disabled
    $plan = Plan::withoutGlobalScopes()->create([
        'code' => 'no_byok_tier_'.uniqid(),
        'name' => 'No BYOK Tier Plan',
        'price_usd' => 500,
        'price_ngn' => 500000,
        'limits' => [
            'ai_optimizations_monthly' => 10,
        ],
        'features' => [
            'ai_deliverability' => true,
            'ai_level' => 'low',
            'ai_byok' => false,
        ],
        'sort_order' => 1,
    ]);

    App\Models\Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $this->tenant->id,
        'plan_id' => $plan->id,
        'status' => 'active',
        'amount' => 500,
        'currency' => 'USD',
        'current_period_start' => now(),
        'current_period_end' => now()->addMonth(),
    ]);

    // Set tenant workspace BYOK key
    $settings = $this->tenant->settings ?? [];
    $settings['ai']['openrouter_api_key'] = 'sk-or-v1-unauthorized-key';
    $this->tenant->forceFill(['settings' => $settings])->save();

    $planGate = app(PlanGate::class);
    expect($planGate->canUseByok($this->tenant))->toBeFalse();

    // OpenRouterService resolves platform key, not the unauthorized tenant key
    $openRouter = app(OpenRouterService::class);
    expect($openRouter->getApiKey($this->tenant))->toBe('sk-or-test-platform-key');

    // Tenant activates BYOK add-on
    $this->actingAs($this->user)
        ->post(route('billing.addon'), [
            'addon' => 'ai_byok',
            'active' => true,
        ])->assertRedirect()->assertSessionHas('success');

    $this->tenant->refresh();
    expect($planGate->canUseByok($this->tenant))->toBeTrue();
    expect($openRouter->getApiKey($this->tenant))->toBe('sk-or-v1-unauthorized-key');
});

it('allows admin to create and update plans with AI tiers and quotas', function (): void {
    $admin = Admin::factory()->create();

    $code = 'tier_'.uniqid();

    // Create plan
    $this->actingAs($admin, 'admin')
        ->from(route('admin.plans.index'))
        ->post(route('admin.plans.store'), [
            'code' => $code,
            'name' => 'Pro AI Tier',
            'price_usd' => 4900,
            'price_ngn' => 3900000,
            'sort_order' => 2,
            'description' => 'For scaling senders',
            'features' => [
                'ai_deliverability' => '1',
                'ai_level' => 'high',
                'ai_byok' => '1',
            ],
            'limits' => [
                'contacts' => 50000,
                'emails_per_month' => 500000,
                'smtp_accounts' => 10,
                'users' => 5,
                'ai_optimizations_monthly' => 250,
                'ai_optimizations_per_campaign' => 15,
            ],
        ])
        ->assertRedirect(route('admin.plans.index'))
        ->assertSessionHas('success');

    $plan = Plan::withoutGlobalScopes()->where('code', $code)->firstOrFail();
    expect($plan->aiLevel())->toBe('high')
        ->and($plan->allowsByok())->toBeTrue()
        ->and($plan->limit('ai_optimizations_monthly'))->toBe(250)
        ->and($plan->limit('ai_optimizations_per_campaign'))->toBe(15);

    // Update plan to extra_high tier
    $this->actingAs($admin, 'admin')
        ->from(route('admin.plans.index'))
        ->put(route('admin.plans.update', $plan->id), [
            'name' => 'Enterprise AI Tier',
            'price_usd' => 9900,
            'price_ngn' => 7900000,
            'sort_order' => 3,
            'description' => 'Unlimited enterprise sending',
            'features' => [
                'ai_deliverability' => '1',
                'ai_level' => 'extra_high',
                'ai_byok' => '1',
            ],
            'limits' => [
                'contacts' => 100000,
                'emails_per_month' => 2000000,
                'smtp_accounts' => 25,
                'users' => 20,
                'ai_optimizations_monthly' => 1500,
                'ai_optimizations_per_campaign' => 50,
            ],
        ])
        ->assertRedirect(route('admin.plans.index'))
        ->assertSessionHas('success');

    $plan->refresh();
    expect($plan->aiLevel())->toBe('extra_high')
        ->and($plan->limit('ai_optimizations_monthly'))->toBe(1500);
});
