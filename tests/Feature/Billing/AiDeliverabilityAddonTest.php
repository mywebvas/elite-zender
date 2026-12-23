<?php

use App\Models\Role;
use App\Models\Tenant;

beforeEach(function (): void {
    seedPlans();
    $this->user = actingAsTenantUser(['role' => Role::ADMIN]);
    $this->tenant = Tenant::findOrFail($this->user->tenant_id);
    app(App\Billing\BillingService::class)->startTrial($this->tenant);
});

it('allows workspace admin to activate and deactivate AI Deliverability add-on', function (): void {
    $response = $this->post(route('billing.addon'), [
        'addon' => 'ai_deliverability',
        'active' => 1,
    ]);

    $response->assertRedirect()->assertSessionHas('success');

    $this->tenant->refresh();
    expect(data_get($this->tenant->settings, 'addons.ai_deliverability.active'))->toBeTrue();

    // Deactivate
    $response = $this->post(route('billing.addon'), [
        'addon' => 'ai_deliverability',
        'active' => 0,
    ]);

    $response->assertRedirect()->assertSessionHas('success');

    $this->tenant->refresh();
    expect(data_get($this->tenant->settings, 'addons.ai_deliverability.active'))->toBeFalse();
});

it('allows workspace admin to update workspace BYOK OpenRouter API key', function (): void {
    $response = $this->put(route('settings.ai'), [
        'openrouter_api_key' => 'sk-or-v1-test-workspace-key',
    ]);

    $response->assertRedirect()->assertSessionHas('success');

    $this->tenant->refresh();
    expect($this->tenant->setting('ai.openrouter_api_key'))->not->toBe('sk-or-v1-test-workspace-key')
        ->and(Illuminate\Support\Facades\Crypt::decryptString((string) $this->tenant->setting('ai.openrouter_api_key')))->toBe('sk-or-v1-test-workspace-key');
});

it('forbids members without admin privileges from toggling add-on or setting AI key', function (): void {
    $member = actingAsTenantUser(['role' => Role::MEMBER]);

    $this->post(route('billing.addon'), [
        'addon' => 'ai_deliverability',
        'active' => 1,
    ])->assertForbidden();

    $this->put(route('settings.ai'), [
        'openrouter_api_key' => 'sk-or-v1-unauthorized-key',
    ])->assertForbidden();
});
