<?php

use App\Models\Campaign;
use App\Models\ContactList;
use App\Models\SmtpAccount;
use App\Models\User;
use App\Tenancy\TenantContext;

function apiAuthHeaders(User $user): array
{
    return [
        'Authorization' => 'Bearer '.$user->createToken('api-test')->plainTextToken,
        'Accept' => 'application/json',
    ];
}

beforeEach(function (): void {
    $this->owner = User::factory()->create();
    $this->tenant = $this->owner->tenant;

    TenantContext::run($this->tenant, function (): void {
        $this->list = ContactList::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->smtp = SmtpAccount::factory()->create(['tenant_id' => $this->tenant->id]);
    });

    TenantContext::set(null);
});

it('creates a new campaign via REST API', function (): void {
    $headers = apiAuthHeaders($this->owner);

    $response = $this->withHeaders($headers)->postJson('/api/v1/campaigns', [
        'name' => 'API Launch Announcement',
        'subject' => 'Important: EliteSender API is live',
        'body_html' => '<p>Hello world from API</p>',
        'list_id' => $this->list->id,
        'smtp_account_ids' => [$this->smtp->id],
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.name', 'API Launch Announcement')
        ->assertJsonPath('data.subject', 'Important: EliteSender API is live');

    $campaign = Campaign::where('name', 'API Launch Announcement')->first();
    expect($campaign)->not->toBeNull()
        ->and($campaign->tenant_id)->toBe($this->tenant->id);
});

it('rejects creating campaign with another tenant list or smtp account', function (): void {
    $otherOwner = User::factory()->create();
    $otherTenant = $otherOwner->tenant;

    $otherList = TenantContext::run($otherTenant, fn () => ContactList::factory()->create(['tenant_id' => $otherTenant->id]));

    $headers = apiAuthHeaders($this->owner);

    $response = $this->withHeaders($headers)->postJson('/api/v1/campaigns', [
        'name' => 'Exploit Campaign',
        'subject' => 'Test',
        'body_html' => '<p>Content</p>',
        'list_id' => $otherList->id,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['list_id']);
});

it('pauses and resumes a campaign via REST API', function (): void {
    Illuminate\Support\Facades\Queue::fake([App\Jobs\DispatchCampaignJob::class]);

    $campaign = TenantContext::run($this->tenant, fn () => Campaign::factory()->create([
        'tenant_id' => $this->tenant->id,
        'list_id' => $this->list->id,
        'status' => 'sending',
    ]));

    $headers = apiAuthHeaders($this->owner);

    $pauseResponse = $this->withHeaders($headers)->postJson("/api/v1/campaigns/{$campaign->id}/pause");
    $pauseResponse->assertOk()->assertJsonPath('message', 'Campaign sending paused.');

    expect($campaign->refresh()->status)->toBe('paused');

    $resumeResponse = $this->withHeaders($headers)->postJson("/api/v1/campaigns/{$campaign->id}/resume");
    $resumeResponse->assertOk()->assertJsonPath('message', 'Campaign sending resumed.');

    expect($campaign->refresh()->status)->toBe('queued');
});

it('fetches campaign analytics stats via REST API', function (): void {
    $campaign = TenantContext::run($this->tenant, fn () => Campaign::factory()->create([
        'tenant_id' => $this->tenant->id,
        'recipients_count' => 100,
        'sent_count' => 80,
    ]));

    $headers = apiAuthHeaders($this->owner);

    $response = $this->withHeaders($headers)->getJson("/api/v1/campaigns/{$campaign->id}/stats");

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                'campaign_id',
                'status',
                'recipients',
                'sent',
                'failed',
                'skipped',
                'opens',
                'clicks',
                'bounces',
                'open_rate',
                'click_rate',
            ],
        ])
        ->assertJsonPath('data.sent', 80);
});

it('strictly blocks access to another tenant campaign', function (): void {
    $otherOwner = User::factory()->create();
    $otherTenant = $otherOwner->tenant;

    $otherCampaign = TenantContext::run($otherTenant, fn () => Campaign::factory()->create([
        'tenant_id' => $otherTenant->id,
        'name' => 'Secret Other Campaign',
    ]));

    $headers = apiAuthHeaders($this->owner);

    $this->withHeaders($headers)->getJson("/api/v1/campaigns/{$otherCampaign->id}")
        ->assertNotFound();

    $this->withHeaders($headers)->postJson("/api/v1/campaigns/{$otherCampaign->id}/pause")
        ->assertNotFound();

    $this->withHeaders($headers)->deleteJson("/api/v1/campaigns/{$otherCampaign->id}")
        ->assertNotFound();
});
