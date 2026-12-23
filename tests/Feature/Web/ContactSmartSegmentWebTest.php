<?php

use App\Models\Campaign;
use App\Models\CampaignEvent;
use App\Models\Contact;
use App\Models\User;
use App\Tenancy\TenantContext;

test('contacts index renders smart segment filter options', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('contacts.index'))
        ->assertOk()
        ->assertSee('All Smart Segments')
        ->assertSee('Superfans')
        ->assertSee('Sunset Candidates');
});

test('contacts index filters by superfans segment correctly', function (): void {
    $user = User::factory()->create();

    TenantContext::run($user->tenant, function () use ($user): void {
        $activeContact = Contact::factory()->create([
            'tenant_id' => $user->tenant_id,
            'email' => 'superfan@example.com',
            'status' => 'active',
        ]);

        $dormantContact = Contact::factory()->create([
            'tenant_id' => $user->tenant_id,
            'email' => 'dormant@example.com',
            'status' => 'active',
        ]);

        $campaign = Campaign::factory()->create([
            'tenant_id' => $user->tenant_id,
        ]);

        $event = new CampaignEvent;
        $event->forceFill([
            'tenant_id' => $user->tenant_id,
            'campaign_id' => $campaign->id,
            'contact_id' => $activeContact->id,
            'type' => CampaignEvent::TYPE_OPEN,
            'created_at' => now()->subDays(2),
        ])->save();
    });

    $this->actingAs($user)
        ->get(route('contacts.index', ['segment' => 'superfans']))
        ->assertOk()
        ->assertSee('superfan@example.com')
        ->assertDontSee('dormant@example.com');
});
