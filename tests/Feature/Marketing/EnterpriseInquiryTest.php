<?php

use App\Models\EnterpriseInquiry;
use App\Models\Role;
use App\Models\Tenant;
use Illuminate\Support\Facades\Mail;

it('accepts and records an enterprise sales inquiry from an unauthenticated visitor', function (): void {
    Mail::fake();

    $response = $this->postJson(route('enterprise.inquire'), [
        'name' => 'Sarah Connor',
        'email' => 'sarah@cyberdyne-defense.com',
        'company' => 'Cyberdyne Systems',
        'phone' => '+1 555 0199',
        'estimated_volume' => '2m-10m',
        'primary_need' => 'relay_architecture',
        'message' => 'Need dedicated IP rotation for transactional alert dispatches.',
    ]);

    $response->assertSuccessful()
        ->assertJson([
            'success' => true,
        ]);

    $inquiry = EnterpriseInquiry::where('email', 'sarah@cyberdyne-defense.com')->first();
    expect($inquiry)->not->toBeNull()
        ->and($inquiry->name)->toBe('Sarah Connor')
        ->and($inquiry->estimated_volume)->toBe('2m-10m')
        ->and($inquiry->status)->toBe(EnterpriseInquiry::STATUS_PENDING);
});

it('links enterprise sales inquiry to current tenant when authenticated', function (): void {
    Mail::fake();
    $user = actingAsTenantUser(['role' => Role::ADMIN]);
    $tenant = Tenant::findOrFail($user->tenant_id);

    $response = $this->post(route('enterprise.inquire'), [
        'name' => $user->name,
        'email' => $user->email,
        'company' => $tenant->name,
        'estimated_volume' => '10m-50m',
        'primary_need' => 'deliverability_sla',
        'message' => 'Looking to migrate from Klaviyo with zero disruption.',
    ]);

    $response->assertRedirect()
        ->assertSessionHas('success');

    $inquiry = EnterpriseInquiry::where('email', mb_strtolower($user->email))->first();
    expect($inquiry)->not->toBeNull()
        ->and($inquiry->tenant_id)->toBe($tenant->id)
        ->and($inquiry->estimated_volume)->toBe('10m-50m');
});

it('blocks honeypot submissions from spam bots', function (): void {
    $response = $this->postJson(route('enterprise.inquire'), [
        'name' => 'Spam Bot',
        'email' => 'bot@spammer.org',
        'estimated_volume' => '500k-2m',
        'website' => 'https://malicious-spam-link.com',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['website']);

    expect(EnterpriseInquiry::where('email', 'bot@spammer.org')->exists())->toBeFalse();
});

it('rejects disposable email addresses on enterprise inquiries', function (): void {
    $response = $this->postJson(route('enterprise.inquire'), [
        'name' => 'Temp User',
        'email' => 'tempuser@mailinator.com',
        'estimated_volume' => '500k-2m',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);

    expect(EnterpriseInquiry::where('email', 'tempuser@mailinator.com')->exists())->toBeFalse();
});
