<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    Notification::fake();
    $this->user = actingAsTenantUser();
});

it('allows a member to create an API token with appropriate abilities', function (): void {
    $response = $this->postJson(route('settings.api-tokens.store'), [
        'name' => 'Zapier Sync',
    ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'message',
            'token',
            'data' => ['id', 'name', 'abilities', 'created_at'],
        ]);

    expect($this->user->tokens()->count())->toBe(1)
        ->and($this->user->tokens()->first()->name)->toBe('Zapier Sync');
});

it('allows revoking an API token', function (): void {
    $token = $this->user->createToken('Webhook Key');

    $this->deleteJson('/settings/api-tokens/'.$token->accessToken->id)
        ->assertOk()
        ->assertJsonPath('message', 'API token revoked successfully.');

    expect($this->user->tokens()->count())->toBe(0);
});

it('prevents viewer from generating tokens', function (): void {
    $viewer = User::factory()->create([
        'tenant_id' => $this->user->tenant_id,
        'role' => Role::VIEWER,
    ]);

    $this->actingAs($viewer)
        ->postJson(route('settings.api-tokens.store'), ['name' => 'Illegal'])
        ->assertForbidden();
});
