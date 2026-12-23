<?php

use App\Models\Admin;
use App\Models\Plan;
use App\Platform\Settings;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    seedPlans();
    $this->admin = Admin::factory()->create(['email' => 'root@elitesender.app']);

    app(Settings::class)->put([
        'ai.openrouter.api_key' => 'sk-or-v1-test-platform-key',
    ]);
});

it('allows operator to enable ai_deliverability on plans', function (): void {
    $plan = Plan::where('code', 'growth')->firstOrFail();

    $this->actingAs($this->admin, 'admin')
        ->put(route('admin.plans.update', $plan), [
            'name' => 'Growth Plan',
            'description' => 'Upgraded with AI',
            'monthly_price_usd' => 4900,
            'features' => [
                'ai_deliverability' => '1',
            ],
            'limits' => [
                'contacts' => 10000,
                'emails_per_month' => 50000,
                'smtp_accounts' => 5,
                'users' => 5,
            ],
        ])
        ->assertRedirect();

    $plan->refresh();
    expect($plan->hasFeature('ai_deliverability'))->toBeTrue();
});

it('allows operator to test OpenRouter connection from settings', function (): void {
    Http::fake([
        'https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'OK']],
            ],
        ], 200),
        'https://openrouter.ai/api/v1/models' => Http::response([
            'data' => [
                [
                    'id' => 'google/gemini-2.0-flash-exp:free',
                    'name' => 'Google: Gemini 2.0 Flash (free)',
                    'context_length' => 1048576,
                    'pricing' => ['prompt' => '0', 'completion' => '0'],
                ],
            ],
        ], 200),
    ]);

    $response = $this->actingAs($this->admin, 'admin')
        ->postJson(route('admin.settings.test-openrouter'));

    $response->assertOk()
        ->assertJson([
            'success' => true,
        ])
        ->assertJsonStructure(['success', 'message', 'latency_ms', 'resolved_model', 'free_models_count']);
});
