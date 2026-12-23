<?php

use App\Billing\PlanGate;
use App\Models\Admin;
use App\Models\Campaign;
use App\Models\CampaignEvent;
use App\Models\Contact;
use App\Models\LeadCaptureForm;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\Services\OpenRouterService;
use App\Support\SafeRedirect;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

/**
 * Defensive Security & Penetration Hardening Regression Suite.
 *
 * Covers:
 *  - ES-SEC-01: Webhook SSRF protection (loopback, metadata, private IPs)
 *  - ES-SEC-02: Click tracking cryptographic signature enforcement & open redirect defense
 *  - ES-SEC-03: Multi-tenant boundary enforcement in tracking relays
 *  - ES-SEC-04: Sanctum API token ability enforcement across REST endpoints
 *  - ES-SEC-05: Add-on billing activation verification
 *  - ES-SEC-06: Lead capture disposable email & quota enforcement
 *  - ES-SEC-07: Operator console dual-key rate limiting (per IP and per account)
 *  - ES-SEC-08: Encryption at rest for customer BYOK credentials
 *  - ES-SEC-09: SafeRedirect private IP and link-local rejection
 */
beforeEach(function (): void {
    seedPlans();
});

// ── ES-SEC-01: Webhook SSRF Prevention ──────────────────────────────────────
it('[ES-SEC-01] rejects registering webhooks pointing to cloud metadata or loopback', function (): void {
    $user = actingAsTenantUser(['role' => Role::ADMIN]);

    // AWS/GCP link-local metadata
    $this->post(route('settings.webhooks.store'), [
        'url' => 'http://169.254.169.254/latest/meta-data/',
        'events' => [WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED],
    ])->assertSessionHasErrors('url');

    // Internal loopback
    $this->post(route('settings.webhooks.store'), [
        'url' => 'http://127.0.0.1:6379',
        'events' => [WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED],
    ])->assertSessionHasErrors('url');

    // Embedded credentials
    $this->post(route('settings.webhooks.store'), [
        'url' => 'https://user:pass@example.com/webhook',
        'events' => [WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED],
    ])->assertSessionHasErrors('url');

    expect(WebhookEndpoint::count())->toBe(0);
});

// ── ES-SEC-02: Click Tracking Signature & Open Redirect Defense ─────────────
it('[ES-SEC-02] rejects unsigned and tampered click tracking links', function (): void {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['tenant_id' => $user->tenant_id]);
    $contact = Contact::factory()->create(['tenant_id' => $user->tenant_id]);

    $legitUrl = 'https://example.com/landing';
    $phishingUrl = 'https://phishing-site.attacker.com/login';

    // 1. Unsigned request is forbidden
    $this->get(route('tracking.click', [
        'campaign' => $campaign->id,
        'contact' => $contact->id,
        'url' => base64_encode($legitUrl),
    ]))->assertForbidden();

    // 2. Tampered URL with legit signature is forbidden
    $signedLegit = URL::signedRoute('tracking.click', [
        'campaign' => $campaign->id,
        'contact' => $contact->id,
        'url' => base64_encode($legitUrl),
    ]);

    // Swap query param 'url' to point to phishing URL while keeping old signature
    $tampered = str_replace(urlencode(base64_encode($legitUrl)), urlencode(base64_encode($phishingUrl)), $signedLegit);
    $this->get($tampered)->assertForbidden();

    // 3. Legitimately signed link redirects successfully
    $this->get($signedLegit)->assertRedirect($legitUrl);
});

// ── ES-SEC-03: Cross-Tenant Isolation in Tracking Relays ────────────────────
it('[ES-SEC-03] blocks cross-tenant campaign and contact pairing in tracking endpoints', function (): void {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $campaignA = Campaign::factory()->create(['tenant_id' => $tenantA->id]);
    $contactB = Contact::factory()->create(['tenant_id' => $tenantB->id, 'bounce_count' => 5]);

    // 1. Cross-tenant open pixel
    $this->get(route('tracking.open', ['campaign' => $campaignA->id, 'contact' => $contactB->id]))
        ->assertOk(); // Returns 1x1 GIF so scanner never learns IDs

    // Must NOT write cross-tenant campaign event
    expect(CampaignEvent::count())->toBe(0)
        ->and($contactB->fresh()->bounce_count)->toBe(5); // Must not reset bounce count on mismatched tenant

    // 2. Cross-tenant click relay
    $signedUrl = URL::signedRoute('tracking.click', [
        'campaign' => $campaignA->id,
        'contact' => $contactB->id,
        'url' => base64_encode('https://example.com/promo'),
    ]);

    $this->get($signedUrl)->assertRedirect('https://example.com/promo');

    // Must NOT record event under mismatched tenant
    expect(CampaignEvent::where('campaign_id', $campaignA->id)->count())->toBe(0);
});

// ── ES-SEC-04: Sanctum Token Abilities Enforcement ──────────────────────────
it('[ES-SEC-04] forbids read-only API tokens from executing campaign dispatches or contacts writes', function (): void {
    $user = User::factory()->create();
    $tenant = $user->tenant;

    TenantContext::run($tenant, function () use ($user, $tenant): void {
        $campaign = Campaign::factory()->create(['tenant_id' => $tenant->id]);
        $readToken = $user->createToken('ReadOnlyToken', ['campaigns:read', 'contacts:read'])->plainTextToken;
        $writeToken = $user->createToken('WriteToken', ['campaigns:write', 'contacts:write'])->plainTextToken;

        // Read token can view campaigns
        $this->withHeaders(['Authorization' => 'Bearer '.$readToken, 'Accept' => 'application/json'])
            ->getJson('/api/v1/campaigns')
            ->assertOk();

        // Read token CANNOT dispatch campaigns
        $this->withHeaders(['Authorization' => 'Bearer '.$readToken, 'Accept' => 'application/json'])
            ->postJson("/api/v1/campaigns/{$campaign->id}/dispatch")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN_TOKEN_ABILITY');

        // Read token CANNOT delete contacts
        $contact = Contact::factory()->create(['tenant_id' => $tenant->id]);
        $this->withHeaders(['Authorization' => 'Bearer '.$readToken, 'Accept' => 'application/json'])
            ->deleteJson("/api/v1/contacts/{$contact->id}")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN_TOKEN_ABILITY');

        // Full write token can delete contact
        app('auth')->forgetGuards();
        $this->withHeaders(['Authorization' => 'Bearer '.$writeToken, 'Accept' => 'application/json'])
            ->deleteJson("/api/v1/contacts/{$contact->id}")
            ->assertNoContent();
    });
});

// ── ES-SEC-05: Add-on Billing Gating ────────────────────────────────────────
it('[ES-SEC-05] refuses activating paid add-on when tenant has no active subscription', function (): void {
    $user = actingAsTenantUser(['role' => Role::ADMIN]);
    $tenant = Tenant::findOrFail($user->tenant_id);

    // No subscription row exists for this tenant yet
    $response = $this->post(route('billing.addon'), [
        'addon' => 'ai_deliverability',
        'active' => 1,
    ]);

    $response->assertRedirect()->assertSessionHasErrors();
    expect(data_get($tenant->fresh()->settings, 'addons.ai_deliverability.active'))->toBeNull();
});

// ── ES-SEC-06: Lead Capture Disposable Domain & Quota Enforcement ───────────
it('[ES-SEC-06] rejects disposable email addresses on public lead forms', function (): void {
    $owner = User::factory()->create();
    $form = LeadCaptureForm::factory()->create(['tenant_id' => $owner->tenant_id]);

    $response = $this->postJson('/api/v1/leads/capture', [
        'form_key' => $form->public_key,
        'email' => 'spammer@tempmail.com',
    ]);

    $response->assertStatus(422)
        ->assertJsonPath('error.code', 'DISPOSABLE_EMAIL_REJECTED');

    expect(Contact::count())->toBe(0);
});

it('[ES-SEC-06] rejects public lead submissions when workspace contact quota is exhausted', function (): void {
    $owner = User::factory()->create();
    $tenant = $owner->tenant;
    $form = LeadCaptureForm::factory()->create(['tenant_id' => $tenant->id]);

    // Create a plan with a contact limit of 0
    $cappedPlan = App\Models\Plan::create([
        'name' => 'Capped Plan',
        'code' => 'capped_'.uniqid(),
        'price_usd' => 0,
        'limits' => ['contacts' => 0],
        'features' => [],
        'is_active' => true,
    ]);

    App\Models\Subscription::create([
        'tenant_id' => $tenant->id,
        'plan_id' => $cappedPlan->id,
        'status' => 'active',
        'amount' => 0,
        'currency' => 'USD',
    ]);

    app(PlanGate::class)->flush();

    $response = $this->postJson('/api/v1/leads/capture', [
        'form_key' => $form->public_key,
        'email' => 'valid.lead@example.com',
    ]);

    $response->assertStatus(422)
        ->assertJsonPath('error.code', 'CONTACT_LIMIT_EXCEEDED');
});

// ── ES-SEC-07: Admin Dual-Key Rate Limiting ─────────────────────────────────
it('[ES-SEC-07] throttles operator authentication by targeted email across distributed IPs', function (): void {
    $admin = Admin::factory()->create([
        'email' => 'operator@elitesender.app',
        'password' => bcrypt('correct-password'),
        'is_active' => true,
    ]);

    $accountKey = 'admin-login-account:operator@elitesender.app';
    RateLimiter::clear($accountKey);

    // Hit 10 failed login attempts across different simulated IPs
    for ($i = 1; $i <= 10; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => "198.51.100.{$i}"])
            ->post(route('admin.login.store'), [
                'email' => 'operator@elitesender.app',
                'password' => 'wrong-guess',
            ]);
    }

    // 11th attempt from a fresh, unseen IP should be blocked by the account rate limiter
    $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])
        ->post(route('admin.login.store'), [
            'email' => 'operator@elitesender.app',
            'password' => 'correct-password',
        ]);

    $response->assertSessionHasErrors('email');
    RateLimiter::clear($accountKey);
});

// ── ES-SEC-08: Encryption at Rest for Tenant BYOK Credentials ───────────────
it('[ES-SEC-08] encrypts workspace OpenRouter API key at rest in PostgreSQL', function (): void {
    $user = actingAsTenantUser(['role' => Role::ADMIN]);
    $tenant = Tenant::findOrFail($user->tenant_id);

    // Give tenant BYOK permission via add-on setting
    $settings = $tenant->settings ?? [];
    $settings['addons']['ai_byok'] = ['active' => true];
    $tenant->forceFill(['settings' => $settings])->save();

    $this->put(route('settings.ai'), [
        'openrouter_api_key' => 'sk-or-v1-secret-custom-token-xyz',
    ])->assertRedirect();

    $tenant->refresh();
    $rawCiphertext = $tenant->setting('ai.openrouter_api_key');

    // Must be encrypted and NOT match plaintext in raw settings JSON
    expect($rawCiphertext)->not->toBe('sk-or-v1-secret-custom-token-xyz')
        ->and(Crypt::decryptString($rawCiphertext))->toBe('sk-or-v1-secret-custom-token-xyz');

    // OpenRouterService resolves and decrypts it seamlessly
    app(PlanGate::class)->flush();
    $resolvedKey = app(OpenRouterService::class)->getApiKey($tenant);
    expect($resolvedKey)->toBe('sk-or-v1-secret-custom-token-xyz');
});

// ── ES-SEC-09: SafeRedirect Link-Local and Private Space Rejection ──────────
it('[ES-SEC-09] SafeRedirect strictly rejects link-local metadata and loopback addresses', function (): void {
    expect(SafeRedirect::isAllowed('http://169.254.169.254/latest/meta-data'))->toBeFalse()
        ->and(SafeRedirect::isAllowed('http://127.0.0.1:8000/internal'))->toBeFalse()
        ->and(SafeRedirect::isAllowed('http://localhost/dashboard'))->toBeFalse()
        ->and(SafeRedirect::isAllowed('https://metadata.google.internal/computeMetadata'))->toBeFalse()
        ->and(SafeRedirect::isAllowed('http://10.0.0.1/admin'))->toBeFalse();
});
