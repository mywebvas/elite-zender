<?php

use App\Models\Campaign;
use App\Models\CampaignEvent;
use App\Models\Contact;
use App\Models\User;

test('pixel endpoint marks apple mpp pre-fetches as machine opens', function (): void {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['tenant_id' => $user->tenant_id]);
    $contact = Contact::factory()->create(['tenant_id' => $user->tenant_id]);

    $appleMppUa = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko)';

    $this->withHeaders(['User-Agent' => $appleMppUa])
        ->get(route('tracking.open', ['campaign' => $campaign->id, 'contact' => $contact->id]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/gif');

    $this->assertDatabaseHas('campaign_events', [
        'campaign_id' => $campaign->id,
        'contact_id' => $contact->id,
        'type' => 'open',
        'is_machine_open' => true,
    ]);
});

test('pixel endpoint marks regular browsers as human opens', function (): void {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['tenant_id' => $user->tenant_id]);
    $contact = Contact::factory()->create(['tenant_id' => $user->tenant_id]);

    $chromeUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    $this->withHeaders(['User-Agent' => $chromeUa])
        ->get(route('tracking.open', ['campaign' => $campaign->id, 'contact' => $contact->id]))
        ->assertOk();

    $this->assertDatabaseHas('campaign_events', [
        'campaign_id' => $campaign->id,
        'contact_id' => $contact->id,
        'type' => 'open',
        'is_machine_open' => false,
    ]);
});

test('click event confirms human engagement and cleans up machine open flag', function (): void {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['tenant_id' => $user->tenant_id]);
    $contact = Contact::factory()->create(['tenant_id' => $user->tenant_id]);

    // 1. Initial Apple MPP open
    $appleMppUa = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko)';
    $this->withHeaders(['User-Agent' => $appleMppUa])
        ->get(route('tracking.open', ['campaign' => $campaign->id, 'contact' => $contact->id]));

    $openEvent = CampaignEvent::where('campaign_id', $campaign->id)
        ->where('contact_id', $contact->id)
        ->where('type', 'open')
        ->firstOrFail();

    expect($openEvent->is_machine_open)->toBeTrue();

    // 2. Human clicks link in email
    $url = 'https://example.com/special-offer';
    $signedUrl = Illuminate\Support\Facades\URL::signedRoute('tracking.click', [
        'campaign' => $campaign->id,
        'contact' => $contact->id,
        'url' => base64_encode($url),
    ]);
    $this->get($signedUrl)->assertRedirect($url);

    // 3. Open event has been promoted to human open
    expect($openEvent->fresh()->is_machine_open)->toBeFalse();
});
