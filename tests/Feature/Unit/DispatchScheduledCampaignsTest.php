<?php

use App\Console\Commands\DispatchScheduledCampaigns;
use App\Jobs\DispatchCampaignJob;
use App\Models\Campaign;
use App\Models\ContactList;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    $this->user = actingAsTenantUser();
    $this->list = ContactList::factory()->create(['tenant_id' => $this->user->tenant_id]);
});

it('dispatches campaigns whose scheduled_at timestamp has passed', function (): void {
    Queue::fake();

    $due = Campaign::factory()->create([
        'tenant_id' => $this->user->tenant_id,
        'list_id' => $this->list->id,
        'status' => Campaign::STATUS_DRAFT,
        'scheduled_at' => now()->subMinute(),
    ]);

    $future = Campaign::factory()->create([
        'tenant_id' => $this->user->tenant_id,
        'list_id' => $this->list->id,
        'status' => Campaign::STATUS_DRAFT,
        'scheduled_at' => now()->addHour(),
    ]);

    $this->artisan(DispatchScheduledCampaigns::class)->assertSuccessful();

    expect($due->fresh()->status)->toBe(Campaign::STATUS_QUEUED)
        ->and($future->fresh()->status)->toBe(Campaign::STATUS_DRAFT);

    Queue::assertPushed(DispatchCampaignJob::class, function ($job) use ($due) {
        return $job->campaign->id === $due->id;
    });

    Queue::assertNotPushed(DispatchCampaignJob::class, function ($job) use ($future) {
        return $job->campaign->id === $future->id;
    });
});
