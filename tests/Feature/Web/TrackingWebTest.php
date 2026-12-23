<?php

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Support\Facades\URL;

test('pixel endpoint logs open and returns gif', function (): void {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['tenant_id' => $user->tenant_id]);
    $contact = Contact::factory()->create([
        'tenant_id' => $user->tenant_id,
        'bounce_count' => 2,
    ]);

    $this->get(route('tracking.open', ['campaign' => $campaign->id, 'contact' => $contact->id]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/gif');

    expect($contact->fresh()->bounce_count)->toBe(0);

    $this->assertDatabaseHas('campaign_events', [
        'campaign_id' => $campaign->id,
        'contact_id' => $contact->id,
        'type' => 'open',
    ]);
});

test('click endpoint logs click and redirects', function (): void {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['tenant_id' => $user->tenant_id]);
    $contact = Contact::factory()->create(['tenant_id' => $user->tenant_id]);

    $url = 'https://example.com/promo';
    $encodedUrl = base64_encode($url);

    $signedUrl = URL::signedRoute('tracking.click', ['campaign' => $campaign->id, 'contact' => $contact->id, 'url' => $encodedUrl]);

    $this->get($signedUrl)
        ->assertRedirect($url);

    $this->assertDatabaseHas('campaign_events', [
        'campaign_id' => $campaign->id,
        'contact_id' => $contact->id,
        'type' => 'click',
        'url' => $url,
    ]);
});
