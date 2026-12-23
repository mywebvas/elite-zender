<?php

use App\Billing\BillingService;
use App\Billing\PlanGate;
use App\Models\Automation;
use App\Models\AutomationStep;
use App\Models\ContactList;
use App\Models\LeadCaptureForm;
use App\Models\Plan;
use App\Models\Role;
use App\Models\WebhookEndpoint;

beforeEach(function (): void {
    seedPlans();
    $this->user = actingAsTenantUser(['role' => Role::OWNER]);
    $this->tenant = $this->user->tenant;
    $this->billing = app(BillingService::class);
    $this->planGate = app(PlanGate::class);
});

it('denies activating automations when automations_max limit is reached', function (): void {
    // Free plan allows 1 active automation
    $this->billing->activate($this->tenant, Plan::where('code', 'free')->sole(), 'USD', 'manual');

    // Create 1 active automation
    Automation::factory()->create([
        'tenant_id' => $this->tenant->getKey(),
        'name' => 'Active Flow 1',
        'is_active' => true,
    ]);

    // Attempting to create a second active automation should be denied
    $this->from(route('automations.create'))
        ->post(route('automations.store'), [
            'name' => 'Active Flow 2',
            'trigger_type' => Automation::TRIGGER_SUBSCRIBED,
            'is_active' => true,
        ])
        ->assertRedirect(route('automations.create'))
        ->assertSessionHasErrors('is_active');

    // But creating an inactive draft should succeed
    $this->post(route('automations.store'), [
        'name' => 'Draft Flow 2',
        'trigger_type' => Automation::TRIGGER_SUBSCRIBED,
        'is_active' => false,
    ])
        ->assertRedirect(route('automations.index'))
        ->assertSessionHasNoErrors();
});

it('denies activating automation with webhook steps if plan lacks automation_webhooks', function (): void {
    $this->billing->activate($this->tenant, Plan::where('code', 'free')->sole(), 'USD', 'manual');

    $this->from(route('automations.create'))
        ->post(route('automations.store'), [
            'name' => 'Webhook Flow',
            'trigger_type' => Automation::TRIGGER_SUBSCRIBED,
            'is_active' => true,
            'steps' => [
                ['type' => AutomationStep::TYPE_WEBHOOK, 'config' => ['url' => 'https://example.com/webhook']],
            ],
        ])
        ->assertRedirect(route('automations.create'))
        ->assertSessionHasErrors('steps.0.type');
});

it('allows webhook steps in active automation when plan has automation_webhooks', function (): void {
    $this->billing->activate($this->tenant, Plan::where('code', 'growth')->sole(), 'USD', 'manual');

    $this->post(route('automations.store'), [
        'name' => 'Growth Webhook Flow',
        'trigger_type' => Automation::TRIGGER_SUBSCRIBED,
        'is_active' => true,
        'steps' => [
            ['type' => AutomationStep::TYPE_WEBHOOK, 'config' => ['url' => 'https://example.com/growth-webhook']],
        ],
    ])
        ->assertRedirect(route('automations.index'))
        ->assertSessionHasNoErrors();

    expect(Automation::where('name', 'Growth Webhook Flow')->exists())->toBeTrue();
});

it('denies creating webhook endpoint when plan denies webhooks', function (): void {
    // Free plan has webhooks_max = 0
    $this->billing->activate($this->tenant, Plan::where('code', 'free')->sole(), 'USD', 'manual');

    $this->from(route('settings.index', ['tab' => 'webhooks']))
        ->post(route('settings.webhooks.store'), [
            'url' => 'https://example.com/webhook-destination',
            'events' => [WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED],
        ])
        ->assertRedirect(route('settings.index', ['tab' => 'webhooks']))
        ->assertSessionHasErrors('url');
});

it('allows creating webhook endpoint when plan has webhook capacity', function (): void {
    $this->billing->activate($this->tenant, Plan::where('code', 'growth')->sole(), 'USD', 'manual');

    $this->post(route('settings.webhooks.store'), [
        'url' => 'https://example.com/growth-hook',
        'events' => [WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED],
    ])
        ->assertRedirect(route('settings.index', ['tab' => 'webhooks']))
        ->assertSessionHasNoErrors();

    expect(WebhookEndpoint::where('url', 'https://example.com/growth-hook')->exists())->toBeTrue();
});

it('denies creating lead capture form when plan limit is reached', function (): void {
    // Free plan has lead_forms_max = 1
    $this->billing->activate($this->tenant, Plan::where('code', 'free')->sole(), 'USD', 'manual');

    $list = ContactList::factory()->create(['tenant_id' => $this->tenant->getKey()]);

    LeadCaptureForm::create([
        'name' => 'Existing Form',
        'list_id' => $list->getKey(),
        'is_active' => true,
    ]);

    $this->from(route('lead-forms.create'))
        ->post(route('lead-forms.store'), [
            'name' => 'Second Form',
            'list_id' => $list->getKey(),
        ])
        ->assertRedirect(route('lead-forms.create'))
        ->assertSessionHasErrors('name');
});

it('enforces api token limit based on plan', function (): void {
    // Free plan has api_tokens_max = 1
    $this->billing->activate($this->tenant, Plan::where('code', 'free')->sole(), 'USD', 'manual');

    // Create 1 token
    $this->postJson(route('settings.api-tokens.store'), ['name' => 'First Token'])
        ->assertCreated();

    // Second token should be rejected with 422
    $this->postJson(route('settings.api-tokens.store'), ['name' => 'Second Token'])
        ->assertStatus(422)
        ->assertJsonFragment(['message' => 'Your plan allows up to 1 API access tokens. Upgrade to expand this limit.']);
});

it('allows admin to edit plan quotas and feature switches', function (): void {
    $admin = App\Models\Admin::factory()->create([
        'role' => App\Models\Admin::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);
    $plan = Plan::where('code', 'starter')->sole();

    $this->actingAs($admin, 'admin')
        ->from(route('admin.plans.index'))
        ->put(route('admin.plans.update', $plan->id), [
            'name' => 'Starter Enhanced',
            'price_usd' => 2000,
            'price_ngn' => 1500000,
            'limits' => [
                'contacts' => 7500,
                'emails_per_month' => 45000,
                'automations_max' => 5,
                'automation_steps_max' => 15,
                'webhooks_max' => 4,
                'lead_forms_max' => 8,
                'api_tokens_max' => 5,
                'csv_max_rows' => 15000,
                'tracking_domains_max' => 2,
            ],
            'features' => [
                'automation_webhooks' => true,
                'white_label_forms' => true,
                'smtp_smart_routing' => true,
                'smtp_warmup_schedules' => true,
                'imap_bounce_listener' => true,
                'mpp_filtering' => true,
                'annual_discount_percent' => 25,
            ],
            'is_active' => true,
            'is_public' => true,
        ])
        ->assertRedirect(route('admin.plans.index'))
        ->assertSessionHas('success');

    $plan->refresh();

    expect($plan->name)->toBe('Starter Enhanced')
        ->and($plan->limit('contacts'))->toBe(7500)
        ->and($plan->limit('automations_max'))->toBe(5)
        ->and($plan->limit('automation_steps_max'))->toBe(15)
        ->and($plan->limit('webhooks_max'))->toBe(4)
        ->and($plan->limit('lead_forms_max'))->toBe(8)
        ->and($plan->limit('api_tokens_max'))->toBe(5)
        ->and($plan->limit('csv_max_rows'))->toBe(15000)
        ->and($plan->limit('tracking_domains_max'))->toBe(2)
        ->and($plan->allowsAutomationWebhooks())->toBeTrue()
        ->and($plan->allowsWhiteLabel())->toBeTrue()
        ->and($plan->annualDiscountPercent())->toBe(25);
});
