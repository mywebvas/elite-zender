<?php

use App\Models\Contact;
use App\Models\Role;
use App\Models\SuppressionEntry;
use App\Models\User;
use App\Tenancy\TenantContext;

function suppressionAuthHeaders(User $user): array
{
    return [
        'Authorization' => 'Bearer '.$user->createToken('api-test')->plainTextToken,
        'Accept' => 'application/json',
    ];
}

beforeEach(function (): void {
    $this->owner = User::factory()->create(['role' => Role::OWNER]);
    $this->tenant = $this->owner->tenant;
    TenantContext::set(null);
});

it('lists suppression entries for the workspace', function (): void {
    TenantContext::run($this->tenant, function (): void {
        SuppressionEntry::suppress('bounced@example.com', SuppressionEntry::REASON_HARD_BOUNCE, $this->tenant->id);
    });

    $headers = suppressionAuthHeaders($this->owner);

    $response = $this->withHeaders($headers)->getJson('/api/v1/suppressions');

    $response->assertOk()
        ->assertJsonStructure(['data' => [['id', 'email_hash', 'reason']]])
        ->assertJsonPath('data.0.reason', SuppressionEntry::REASON_HARD_BOUNCE);
});

it('suppresses an email address and updates contact status', function (): void {
    $contact = TenantContext::run($this->tenant, fn () => Contact::factory()->create([
        'tenant_id' => $this->tenant->id,
        'email' => 'victim@example.com',
        'status' => Contact::STATUS_ACTIVE,
    ]));

    $headers = suppressionAuthHeaders($this->owner);

    $response = $this->withHeaders($headers)->postJson('/api/v1/suppressions', [
        'email' => 'victim@example.com',
        'reason' => SuppressionEntry::REASON_MANUAL,
        'detail' => 'Customer requested unsubscribe via external ticket',
    ]);

    $response->assertCreated()
        ->assertJsonPath('message', 'Subscriber has been suppressed.')
        ->assertJsonPath('data.reason', SuppressionEntry::REASON_MANUAL);

    expect(SuppressionEntry::suppresses('victim@example.com', $this->tenant->id))->toBeTrue()
        ->and($contact->refresh()->status)->toBe(Contact::STATUS_BOUNCED);
});

it('allows admin or owner to remove suppression entry', function (): void {
    $entry = TenantContext::run($this->tenant, fn () => SuppressionEntry::suppress('pardon@example.com', SuppressionEntry::REASON_MANUAL, $this->tenant->id));

    $headers = suppressionAuthHeaders($this->owner);

    $response = $this->withHeaders($headers)->deleteJson("/api/v1/suppressions/{$entry->id}");
    $response->assertOk()->assertJsonPath('message', 'Suppression entry removed.');

    expect(SuppressionEntry::suppresses('pardon@example.com', $this->tenant->id))->toBeFalse();
});

it('strictly isolates suppression entries across tenants', function (): void {
    $otherOwner = User::factory()->create(['role' => Role::OWNER]);
    $otherTenant = $otherOwner->tenant;

    $otherEntry = TenantContext::run($otherTenant, fn () => SuppressionEntry::suppress('secret@rival.com', SuppressionEntry::REASON_HARD_BOUNCE, $otherTenant->id));

    $headers = suppressionAuthHeaders($this->owner);

    // List does not leak other tenant entry
    $listResponse = $this->withHeaders($headers)->getJson('/api/v1/suppressions');
    $listResponse->assertOk();
    $hashes = collect($listResponse->json('data'))->pluck('email_hash')->all();
    expect($hashes)->not->toContain($otherEntry->email_hash);

    // Delete fails with 404
    $this->withHeaders($headers)->deleteJson("/api/v1/suppressions/{$otherEntry->id}")
        ->assertNotFound();
});

it('enforces RBAC permissions on suppression endpoints', function (): void {
    $viewer = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => Role::VIEWER,
    ]);

    $member = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => Role::MEMBER,
    ]);

    $entry = TenantContext::run($this->tenant, fn () => SuppressionEntry::suppress('test@example.com', SuppressionEntry::REASON_MANUAL, $this->tenant->id));

    // Viewer cannot store
    $this->withHeaders(suppressionAuthHeaders($viewer))
        ->postJson('/api/v1/suppressions', ['email' => 'nope@example.com'])
        ->assertForbidden();

    // Member cannot delete
    $this->withHeaders(suppressionAuthHeaders($member))
        ->deleteJson("/api/v1/suppressions/{$entry->id}")
        ->assertForbidden();
});
