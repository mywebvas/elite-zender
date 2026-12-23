<?php

use App\Models\Campaign;
use App\Models\CampaignEvent;
use App\Models\Contact;
use App\Models\Tenant;
use App\Services\SmartSegmentService;
use App\Tenancy\TenantContext;

beforeEach(function (): void {
    $this->user = actingAsTenantUser();
    $this->tenant = Tenant::findOrFail($this->user->tenant_id);
});

it('filters contacts in the superfans segment', function (): void {
    $service = new SmartSegmentService;

    TenantContext::run($this->tenant, function () use ($service): void {
        $fan = Contact::factory()->create(['tenant_id' => $this->tenant->id, 'email' => 'fan@example.com']);
        $cold = Contact::factory()->create(['tenant_id' => $this->tenant->id, 'email' => 'cold@example.com']);
        $campaign = Campaign::factory()->create(['tenant_id' => $this->tenant->id]);

        // Fan opened 3 days ago
        CampaignEvent::create([
            'tenant_id' => $this->tenant->id,
            'campaign_id' => $campaign->id,
            'contact_id' => $fan->id,
            'type' => CampaignEvent::TYPE_OPEN,
        ])->forceFill(['created_at' => now()->subDays(3)])->save();

        $query = Contact::query();
        $service->apply($query, SmartSegmentService::SEGMENT_SUPERFANS);

        $results = $query->pluck('email')->all();
        expect($results)->toContain('fan@example.com')
            ->and($results)->not->toContain('cold@example.com');
    });
});

it('calculates contact engagement score based on recency', function (): void {
    $service = new SmartSegmentService;

    TenantContext::run($this->tenant, function () use ($service): void {
        $contact = Contact::factory()->create(['tenant_id' => $this->tenant->id]);
        $campaign = Campaign::factory()->create(['tenant_id' => $this->tenant->id]);

        // Unengaged contact has low score
        expect($service->engagementScore($contact))->toBe(10);

        // Clicked 2 days ago has top score
        CampaignEvent::create([
            'tenant_id' => $this->tenant->id,
            'campaign_id' => $campaign->id,
            'contact_id' => $contact->id,
            'type' => CampaignEvent::TYPE_CLICK,
        ])->forceFill(['created_at' => now()->subDays(2)])->save();

        expect($service->engagementScore($contact))->toBe(100);
    });
});
