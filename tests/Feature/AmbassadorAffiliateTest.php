<?php

use App\Billing\BillingService;
use App\Models\Admin;
use App\Models\AffiliateReferral;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AmbassadorService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('referral link redirects to register and sets tracking cookie', function (): void {
    $response = $this->get('/r/ELITE-TEST-99');

    $response->assertRedirect('/register?ref=ELITE-TEST-99');
    $response->assertCookie('es_ref', 'ELITE-TEST-99');
});

test('signing up with referral code links tenants and credits bonus allowance', function (): void {
    $referrerTenant = Tenant::factory()->create([
        'referral_code' => 'SUPERREF123',
        'bonus_emails_per_month' => 0,
        'bonus_ai_checks' => 0,
    ]);

    $response = $this->post('/register', [
        'name' => 'Referred Owner',
        'email' => 'referred@example.com',
        'password' => 'SecurePass123!#',
        'password_confirmation' => 'SecurePass123!#',
        'ref' => 'SUPERREF123',
    ]);

    $response->assertRedirect('/dashboard');

    $newTenant = Tenant::where('name', "Referred's Workspace")->first();
    expect($newTenant)->not->toBeNull();
    expect($newTenant->referred_by_tenant_id)->toBe($referrerTenant->id);

    $referrerTenant->refresh();
    expect($referrerTenant->bonus_emails_per_month)->toBeGreaterThan(0);
    expect($referrerTenant->bonus_ai_checks)->toBeGreaterThan(0);

    expect(AffiliateReferral::where('referrer_tenant_id', $referrerTenant->id)->exists())->toBeTrue();
});

test('paying an invoice generates recurring commission reward for referrer', function (): void {
    $referrer = Tenant::factory()->create(['referral_code' => 'EARNER99']);
    $buyer = Tenant::factory()->create(['referred_by_tenant_id' => $referrer->id]);

    AffiliateReferral::create([
        'referrer_tenant_id' => $referrer->id,
        'referred_tenant_id' => $buyer->id,
        'referral_code' => 'EARNER99',
        'status' => AffiliateReferral::STATUS_ACTIVE_FREE,
    ]);

    $plan = Plan::create([
        'name' => 'Pro Tier',
        'code' => 'pro_tier_'.uniqid(),
        'price_usd' => 2900,
        'price_ngn' => 2900000,
        'limits' => [],
        'features' => [],
        'is_active' => true,
    ]);

    $billingService = app(BillingService::class);
    $invoice = $billingService->invoiceForPlan($buyer, $plan);

    expect($invoice)->not->toBeNull();

    $ambassadorService = app(AmbassadorService::class);
    $reward = $ambassadorService->recordPaymentCommission($invoice);

    expect($reward)->not->toBeNull();
    expect($reward->amount)->toBe((int) round(2900 * 0.20));

    $referrer->refresh();
    expect($referrer->invoice_credit_usd)->toBe($reward->amount);
});

test('available invoice credit is automatically deducted upon invoice creation', function (): void {
    $tenant = Tenant::factory()->create([
        'invoice_credit_usd' => 1000, // $10.00 credit
    ]);

    $plan = Plan::create([
        'name' => 'Growth Tier',
        'code' => 'growth_tier_'.uniqid(),
        'price_usd' => 2900, // $29.00
        'price_ngn' => 2900000,
        'limits' => [],
        'features' => [],
        'is_active' => true,
    ]);

    $billingService = app(BillingService::class);
    $invoice = $billingService->invoiceForPlan($tenant, $plan);

    expect($invoice)->not->toBeNull();
    expect($invoice->subtotal)->toBe(2900);
    expect($invoice->total)->toBe(1900); // 2900 - 1000

    $tenant->refresh();
    expect($tenant->invoice_credit_usd)->toBe(0); // Credit consumed
});

test('authenticated user can view ambassador portal', function (): void {
    $tenant = Tenant::factory()->create(['referral_code' => 'AMBASSADOR01']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $response = $this->actingAs($user)->get('/ambassador');

    $response->assertOk();
    $response->assertSee('AMBASSADOR01');
    $response->assertSee('Ambassador Program');
});

test('tenant without a referral code generates one on first visit to ambassador portal', function (): void {
    $tenant = Tenant::factory()->create(['referral_code' => null]);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $response = $this->actingAs($user)->get('/ambassador');

    $response->assertOk();
    $tenant->refresh();
    expect($tenant->referral_code)->not->toBeNull();
    expect($tenant->referral_code)->toStartWith('ES-');
});

test('super admin can view affiliate directory and adjust balance', function (): void {
    $admin = Admin::factory()->superAdmin()->create();
    $tenant = Tenant::factory()->create(['invoice_credit_usd' => 0]);

    $response = $this->actingAs($admin, 'admin')->get('/admin/affiliates');
    $response->assertOk();
    $response->assertSee($tenant->name);

    $adjustResponse = $this->actingAs($admin, 'admin')->post("/admin/affiliates/{$tenant->id}/adjust", [
        'credit_usd' => '50.00',
        'bonus_emails' => 2000,
        'reason' => 'Top influencer partnership bonus',
    ]);

    $adjustResponse->assertRedirect();

    $tenant->refresh();
    expect($tenant->invoice_credit_usd)->toBe(5000);
    expect($tenant->bonus_emails_per_month)->toBe(2000);
});
