<?php

use App\Models\SmtpAccount;
use App\Models\Tenant;
use App\Services\SmtpPool;
use App\Tenancy\TenantContext;

beforeEach(function (): void {
    $this->user = actingAsTenantUser();
    $this->tenant = Tenant::findOrFail($this->user->tenant_id);
});

it('uses raw daily limit when warmup mode is disabled', function (): void {
    $account = new SmtpAccount([
        'daily_limit' => 5000,
        'is_warmup' => false,
        'warmup_day' => 1,
        'sent_today' => 100,
    ]);

    expect($account->effectiveDailyLimit())->toBe(5000)
        ->and($account->remainingQuotaToday())->toBe(4900);
});

it('enforces progressive schedule limits when warmup is active', function (): void {
    $account = new SmtpAccount([
        'daily_limit' => 20000,
        'is_warmup' => true,
        'warmup_day' => 1,
        'sent_today' => 0,
    ]);

    // Day 1 cap: 50
    expect($account->effectiveDailyLimit())->toBe(50);

    // Day 2 cap: 100
    $account->warmup_day = 2;
    expect($account->effectiveDailyLimit())->toBe(100);

    // Day 7 cap: 2000
    $account->warmup_day = 7;
    expect($account->effectiveDailyLimit())->toBe(2000);

    // Day 9 cap: 5000
    $account->warmup_day = 9;
    expect($account->effectiveDailyLimit())->toBe(5000);

    // Day 11 cap: 5000 + 2*1000 = 7000
    $account->warmup_day = 11;
    expect($account->effectiveDailyLimit())->toBe(7000);

    // Hard ceiling cannot exceed configured daily_limit
    $account->daily_limit = 500;
    expect($account->effectiveDailyLimit())->toBe(500);
});

it('limits SmtpPool allocation to the warmup quota', function (): void {
    TenantContext::run($this->tenant, function (): void {
        $account = SmtpAccount::factory()->create([
            'tenant_id' => $this->tenant->id,
            'daily_limit' => 10000,
            'is_warmup' => true,
            'warmup_day' => 1, // Cap is 50
            'sent_today' => 48, // Quota remaining: 2
            'status' => SmtpAccount::STATUS_ACTIVE,
        ]);

        $pool = new SmtpPool(collect([$account]));

        expect($account->remainingQuotaToday())->toBe(2);
        expect($pool->next())->not->toBeNull();
        expect($pool->next())->not->toBeNull();
        expect($pool->next())->toBeNull(); // exhausted warmup quota!
    });
});
