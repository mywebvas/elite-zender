<?php

use App\Jobs\DispatchCampaignJob;
use App\Models\Campaign;
use App\Models\ContactList;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

test('a user can dispatch a campaign', function (): void {
    Queue::fake();

    $user = User::factory()->create();
    $list = ContactList::factory()->create(['tenant_id' => $user->tenant_id]);
    $campaign = Campaign::factory()->create([
        'tenant_id' => $user->tenant_id,
        'list_id' => $list->id,
        'status' => 'draft',
    ]);

    $this->actingAs($user)
        ->post(route('campaigns.dispatch', $campaign))
        ->assertRedirect()
        ->assertSessionHas('success');

    Queue::assertPushed(DispatchCampaignJob::class, function ($job) use ($campaign) {
        return $job->campaign->id === $campaign->id;
    });
});

test('dispatch is blocked if workspace has no postal address for CAN-SPAM compliance', function (): void {
    Queue::fake();

    $user = User::factory()->create();
    $user->tenant->update(['settings' => []]);

    $list = ContactList::factory()->create(['tenant_id' => $user->tenant_id]);
    $campaign = Campaign::factory()->create([
        'tenant_id' => $user->tenant_id,
        'list_id' => $list->id,
        'status' => 'draft',
    ]);

    $this->actingAs($user)
        ->post(route('campaigns.dispatch', $campaign))
        ->assertRedirect(route('settings.index'))
        ->assertSessionHasErrors();

    Queue::assertNotPushed(DispatchCampaignJob::class);
});

test('a user can pause and resume a campaign', function (): void {
    Queue::fake();

    $user = User::factory()->create();
    $list = ContactList::factory()->create(['tenant_id' => $user->tenant_id]);
    $campaign = Campaign::factory()->create([
        'tenant_id' => $user->tenant_id,
        'list_id' => $list->id,
        'status' => Campaign::STATUS_SENDING,
    ]);

    // Pause
    $this->actingAs($user)
        ->post(route('campaigns.pause', $campaign))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($campaign->fresh()->status)->toBe(Campaign::STATUS_PAUSED);

    // Resume
    $this->actingAs($user)
        ->post(route('campaigns.resume', $campaign))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($campaign->fresh()->status)->toBe(Campaign::STATUS_QUEUED);

    Queue::assertPushed(DispatchCampaignJob::class, function ($job) use ($campaign) {
        return $job->campaign->id === $campaign->id;
    });
});

test('a user cannot pause a draft or resume a non-paused campaign', function (): void {
    $user = User::factory()->create();
    $list = ContactList::factory()->create(['tenant_id' => $user->tenant_id]);
    $campaign = Campaign::factory()->create([
        'tenant_id' => $user->tenant_id,
        'list_id' => $list->id,
        'status' => Campaign::STATUS_DRAFT,
    ]);

    $this->actingAs($user)
        ->post(route('campaigns.pause', $campaign))
        ->assertRedirect()
        ->assertSessionHasErrors();

    $this->actingAs($user)
        ->post(route('campaigns.resume', $campaign))
        ->assertRedirect()
        ->assertSessionHasErrors();
});

test('cross-tenant user cannot pause or resume another tenant campaign', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $campaign = Campaign::factory()->create([
        'tenant_id' => $otherUser->tenant_id,
        'status' => Campaign::STATUS_SENDING,
    ]);

    $this->actingAs($user)
        ->post(route('campaigns.pause', $campaign))
        ->assertNotFound();
});
