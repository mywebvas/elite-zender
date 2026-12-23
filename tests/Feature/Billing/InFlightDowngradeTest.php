<?php

use App\Billing\BillingService;
use App\Billing\PlanGate;
use App\Models\Campaign;
use App\Models\Plan;
use App\Models\Role;
use Illuminate\Support\Facades\Artisan;

beforeEach(function (): void {
    seedPlans();
    $this->user = actingAsTenantUser(['role' => Role::OWNER]);
    $this->tenant = $this->user->tenant;
    $this->billing = app(BillingService::class);
    $this->planGate = app(PlanGate::class);
});

it('downgrades idle tenant immediately without delay', function (): void {
    $growth = Plan::query()->where('code', 'growth')->firstOrFail();
    $starter = Plan::query()->where('code', 'starter')->firstOrFail();

    // Tenant is currently on Growth
    $this->billing->activate($this->tenant, $growth, 'USD');

    // Downgrade to Starter while idle
    $this->post(route('billing.subscribe'), [
        'plan' => 'starter',
    ])->assertRedirect(route('billing.index'))
        ->assertSessionHas('success');

    $sub = $this->planGate->subscriptionFor($this->tenant);
    expect($sub->plan_id)->toBe($starter->id)
        ->and($sub->pending_plan_id)->toBeNull()
        ->and($sub->hasInFlightHold())->toBeFalse();
});

it('places safe completion hold when tenant has active campaign sending', function (): void {
    $growth = Plan::query()->where('code', 'growth')->firstOrFail();
    $starter = Plan::query()->where('code', 'starter')->firstOrFail();

    // Tenant is on Growth
    $this->billing->activate($this->tenant, $growth, 'USD');

    // Create an active sending campaign
    Campaign::factory()->create([
        'tenant_id' => $this->tenant->getKey(),
        'name' => 'Black Friday Blast',
        'status' => Campaign::STATUS_SENDING,
        'recipients_count' => 500,
        'sent_count' => 100,
        'failed_count' => 0,
        'skipped_count' => 0,
    ]);

    // Request downgrade to Starter
    $response = $this->post(route('billing.subscribe'), [
        'plan' => 'starter',
    ]);

    $response->assertRedirect(route('billing.index'));
    $response->assertSessionHas('warning');

    $sub = $this->planGate->subscriptionFor($this->tenant);
    expect($sub->plan_id)->toBe($growth->id)
        ->and($sub->pending_plan_id)->toBe($starter->id)
        ->and($sub->hasInFlightHold())->toBeTrue()
        ->and($sub->pending_plan_reasons)->not->toBeEmpty()
        ->and($sub->pending_plan_reasons[0])->toContain('Black Friday Blast');

    // Billing page renders safe completion hold warning and reasons
    $this->get(route('billing.index'))
        ->assertOk()
        ->assertSee('Safe Completion Hold Active')
        ->assertSee('Black Friday Blast')
        ->assertSee('Force immediate switch');
});

it('cancels scheduled downgrade and clears hold when keep-plan is invoked', function (): void {
    $growth = Plan::query()->where('code', 'growth')->firstOrFail();
    $starter = Plan::query()->where('code', 'starter')->firstOrFail();

    $this->billing->activate($this->tenant, $growth, 'USD');

    // Manually place a hold
    $sub = $this->planGate->subscriptionFor($this->tenant);
    $sub->forceFill([
        'pending_plan_id' => $starter->id,
        'pending_plan_expires_at' => now()->addHours(24),
        'pending_plan_reasons' => ['Active campaign ongoing'],
    ])->save();

    expect($sub->fresh()->hasInFlightHold())->toBeTrue();

    $this->post(route('billing.keep-plan'))
        ->assertRedirect()
        ->assertSessionHas('success');

    $freshSub = $sub->fresh();
    expect($freshSub->pending_plan_id)->toBeNull()
        ->and($freshSub->pending_plan_expires_at)->toBeNull()
        ->and($freshSub->pending_plan_reasons)->toBeNull()
        ->and($freshSub->hasInFlightHold())->toBeFalse();
});

it('allows user to force immediate switch to bypass safe hold', function (): void {
    $growth = Plan::query()->where('code', 'growth')->firstOrFail();
    $starter = Plan::query()->where('code', 'starter')->firstOrFail();

    $this->billing->activate($this->tenant, $growth, 'USD');

    $sub = $this->planGate->subscriptionFor($this->tenant);
    $sub->forceFill([
        'pending_plan_id' => $starter->id,
        'pending_plan_expires_at' => now()->addHours(24),
        'pending_plan_reasons' => ['Campaign sending in progress'],
    ])->save();

    // Call forceDowngrade
    $this->post(route('billing.force-downgrade'))
        ->assertRedirect(route('billing.index'))
        ->assertSessionHas('success');

    $freshSub = $sub->fresh();
    expect($freshSub->plan_id)->toBe($starter->id)
        ->and($freshSub->pending_plan_id)->toBeNull()
        ->and($freshSub->hasInFlightHold())->toBeFalse();
});

it('drains safe holds when billing cycle command executes', function (): void {
    $growth = Plan::query()->where('code', 'growth')->firstOrFail();
    $starter = Plan::query()->where('code', 'starter')->firstOrFail();

    $this->billing->activate($this->tenant, $growth, 'USD');

    $sub = $this->planGate->subscriptionFor($this->tenant);
    // Hold expired 1 minute ago
    $sub->forceFill([
        'pending_plan_id' => $starter->id,
        'pending_plan_expires_at' => now()->subMinute(),
        'pending_plan_reasons' => ['Expired hold'],
    ])->save();

    Artisan::call('elitesender:billing-cycle');

    $freshSub = $sub->fresh();
    expect($freshSub->plan_id)->toBe($starter->id)
        ->and($freshSub->pending_plan_id)->toBeNull();
});

it('detects when in-flight campaign finishes and clears workload', function (): void {
    $growth = Plan::query()->where('code', 'growth')->firstOrFail();
    $starter = Plan::query()->where('code', 'starter')->firstOrFail();

    $this->billing->activate($this->tenant, $growth, 'USD');

    $campaign = Campaign::factory()->create([
        'tenant_id' => $this->tenant->getKey(),
        'name' => 'Flash Sale',
        'status' => Campaign::STATUS_SENDING,
        'recipients_count' => 10,
        'sent_count' => 5,
        'failed_count' => 0,
        'skipped_count' => 0,
    ]);

    $inFlightBefore = $this->billing->detectInFlightWorkload($this->tenant, $starter);
    expect($inFlightBefore['has_in_flight'])->toBeTrue();

    // Finish campaign
    $campaign->update([
        'status' => Campaign::STATUS_COMPLETED,
        'sent_count' => 10,
    ]);

    $inFlightAfter = $this->billing->detectInFlightWorkload($this->tenant, $starter);
    expect($inFlightAfter['has_in_flight'])->toBeFalse();
});
