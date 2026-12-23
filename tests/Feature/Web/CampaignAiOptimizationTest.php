<?php

use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Platform\Settings;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    seedPlans();
    $this->user = actingAsTenantUser(['role' => Role::ADMIN]);
    $this->tenant = Tenant::findOrFail($this->user->tenant_id);

    app(Settings::class)->put([
        'ai.openrouter.api_key' => 'sk-or-v1-test-platform-key',
    ]);
});

it('forbids AI optimization when tenant has no plan entitlement, add-on, or BYOK', function (): void {
    $response = $this->postJson(route('campaigns.ai-optimize'), [
        'mode' => 'deliverability_scrub',
        'subject' => 'Huge Sale Free Money',
        'editor_html' => '<p>Click here now</p>',
    ]);

    $response->assertStatus(403)
        ->assertJson([
            'success' => false,
            'entitled' => false,
        ])
        ->assertJsonStructure(['error', 'upgrade_url', 'addon']);
});

it('authorizes and optimizes campaign copy when plan includes ai_deliverability feature', function (): void {
    $plan = Plan::where('code', 'growth')->firstOrFail();
    $plan->features = array_merge($plan->features ?? [], ['ai_deliverability' => true]);
    $plan->save();

    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $this->tenant->id,
        'plan_id' => $plan->id,
        'status' => Subscription::STATUS_ACTIVE,
        'current_period_start' => now(),
        'current_period_end' => now()->addMonth(),
    ]);

    Http::fake([
        'https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'content' => json_encode([
                            'subject' => 'Exclusive Member Announcement: Your New Access Details',
                            'preheader' => 'Review the updated perks and activation timeline inside.',
                            'body_html' => '<p>Welcome to your complimentary membership perks.</p>',
                            'explanation' => 'Scrubbed high-risk spam words like Free and replaced with value copy.',
                            'improvements' => ['Eliminated spam trigger "Free"', 'Balanced subject line length'],
                            'ab_variants' => [
                                [
                                    'label' => 'Curiosity Hook',
                                    'angle' => 'Curiosity',
                                    'subject' => 'The one strategy we tested this month',
                                    'preheader' => 'Early results inside.',
                                ],
                            ],
                        ]),
                    ],
                ],
            ],
        ], 200),
        'https://openrouter.ai/api/v1/models' => Http::response([
            'data' => [
                [
                    'id' => 'google/gemini-2.0-flash-exp:free',
                    'name' => 'Gemini 2.0 Flash',
                    'context_length' => 1048576,
                    'pricing' => ['prompt' => '0', 'completion' => '0'],
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson(route('campaigns.ai-optimize'), [
        'mode' => 'deliverability_scrub',
        'target' => 'all',
        'subject' => '100% Free Gift Inside!',
        'preheader' => 'Open now to get free money',
        'editor_html' => '<p>Claim your 100% free cash bonus!</p>',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'mode' => 'deliverability_scrub',
        ])
        ->assertJsonStructure([
            'success',
            'mode',
            'model_used',
            'original' => ['subject', 'preheader', 'editor_html'],
            'optimized' => ['subject', 'preheader', 'editor_html', 'changes_made', 'ab_variants'],
            'scores' => [
                'before' => ['score', 'grade'],
                'after' => ['score', 'grade'],
            ],
        ]);

    expect($response->json('optimized.subject'))->toBe('Exclusive Member Announcement: Your New Access Details');
});

it('authorizes AI optimization when tenant has active ai_deliverability add-on', function (): void {
    $settings = $this->tenant->settings ?? [];
    $settings['addons'] = [
        'ai_deliverability' => [
            'active' => true,
            'started_at' => now()->toIso8601String(),
        ],
    ];
    $this->tenant->forceFill(['settings' => $settings])->save();

    Http::fake([
        'https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'content' => json_encode([
                            'subject' => 'Updated Strategy Guide',
                            'preheader' => 'Your guide is ready for review.',
                            'body_html' => '<p>Here is your copy.</p>',
                            'explanation' => 'Scrubbed spam words.',
                            'improvements' => ['Inbox ready'],
                            'ab_variants' => [],
                        ]),
                    ],
                ],
            ],
        ], 200),
        'https://openrouter.ai/api/v1/models' => Http::response([
            'data' => [
                [
                    'id' => 'google/gemini-2.0-flash-exp:free',
                    'name' => 'Gemini 2.0 Flash',
                    'context_length' => 1048576,
                    'pricing' => ['prompt' => '0', 'completion' => '0'],
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson(route('campaigns.ai-optimize'), [
        'mode' => 'deliverability_scrub',
        'subject' => 'Free report for you',
        'editor_html' => '<p>Read now</p>',
    ]);

    $response->assertOk()->assertJson(['success' => true]);
});

it('authorizes AI optimization when tenant has BYOK OpenRouter key and entitlement', function (): void {
    $settings = $this->tenant->settings ?? [];
    $settings['ai'] = [
        'openrouter_api_key' => 'sk-or-v1-custom-tenant-key',
    ];
    $settings['addons'] = [
        'ai_byok' => ['active' => true],
    ];
    $this->tenant->forceFill(['settings' => $settings])->save();

    Http::fake([
        'https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'content' => json_encode([
                            'subject' => 'BYOK Optimized Subject',
                            'preheader' => 'BYOK Preheader',
                            'body_html' => '<p>BYOK Body</p>',
                            'explanation' => 'Optimized via custom key.',
                            'improvements' => [],
                            'ab_variants' => [],
                        ]),
                    ],
                ],
            ],
        ], 200),
        'https://openrouter.ai/api/v1/models' => Http::response([
            'data' => [
                [
                    'id' => 'google/gemini-2.0-flash-exp:free',
                    'name' => 'Gemini 2.0 Flash',
                    'context_length' => 1048576,
                    'pricing' => ['prompt' => '0', 'completion' => '0'],
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson(route('campaigns.ai-optimize'), [
        'mode' => 'deliverability_scrub',
        'subject' => 'Testing BYOK',
        'editor_html' => '<p>Testing</p>',
    ]);

    $response->assertOk()->assertJson(['success' => true]);
});

it('returns 422 if OpenRouter optimization fails', function (): void {
    $settings = $this->tenant->settings ?? [];
    $settings['addons'] = ['ai_deliverability' => ['active' => true]];
    $this->tenant->forceFill(['settings' => $settings])->save();

    Http::fake([
        'https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'error' => ['message' => 'Rate limit exceeded on OpenRouter.'],
        ], 429),
        'https://openrouter.ai/api/v1/models' => Http::response([
            'data' => [],
        ], 200),
    ]);

    $response = $this->postJson(route('campaigns.ai-optimize'), [
        'mode' => 'deliverability_scrub',
        'subject' => 'Testing Failure',
        'editor_html' => '<p>Testing</p>',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
        ]);
});
