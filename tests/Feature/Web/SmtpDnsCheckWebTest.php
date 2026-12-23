<?php

use App\Models\Role;
use App\Models\SmtpAccount;
use App\Models\Tenant;
use App\Tenancy\TenantContext;

beforeEach(function (): void {
    $this->user = actingAsTenantUser(['role' => Role::ADMIN]);
    $this->tenant = Tenant::findOrFail($this->user->tenant_id);

    $this->account = TenantContext::run($this->tenant, fn () => SmtpAccount::factory()->create([
        'tenant_id' => $this->tenant->id,
        'from_email' => 'deliverability@google.com',
    ]));
});

it('returns live DNS deliverability diagnostic data for an SMTP relay', function (): void {
    $response = $this->getJson(route('smtp-accounts.dns-check', $this->account->id));

    $response->assertOk()
        ->assertJsonStructure([
            'domain',
            'status',
            'spf' => ['valid', 'record', 'includes', 'all', 'advisory'],
            'dmarc' => ['valid', 'record', 'policy', 'rua', 'advisory'],
            'mx' => ['valid', 'records', 'advisory'],
            'recommendations',
        ])
        ->assertJsonPath('domain', 'google.com');
});

it('strictly denies cross-tenant access to another workspace relay DNS check', function (): void {
    $otherTenant = Tenant::factory()->create();
    $otherAccount = TenantContext::run($otherTenant, fn () => SmtpAccount::factory()->create([
        'tenant_id' => $otherTenant->id,
        'from_email' => 'secret@rival.com',
    ]));

    $this->getJson(route('smtp-accounts.dns-check', $otherAccount->id))
        ->assertNotFound();
});
