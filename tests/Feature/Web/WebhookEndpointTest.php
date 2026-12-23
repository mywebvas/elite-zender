<?php

use App\Jobs\DispatchWebhookJob;
use App\Models\Role;
use App\Models\SuppressionEntry;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    $this->user = actingAsTenantUser(['role' => Role::ADMIN]);
    $this->tenant = Tenant::findOrFail($this->user->tenant_id);
});

it('registers a new webhook endpoint with auto-generated secret', function (): void {
    $response = $this->post(route('settings.webhooks.store'), [
        'url' => 'https://api.external.com/webhooks/listener',
        'events' => [
            WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED,
            WebhookEndpoint::EVENT_BOUNCE_HARD,
        ],
    ]);

    $response->assertRedirect(route('settings.index', ['tab' => 'webhooks']));

    $endpoint = WebhookEndpoint::where('url', 'https://api.external.com/webhooks/listener')->first();
    expect($endpoint)->not->toBeNull()
        ->and($endpoint->tenant_id)->toBe($this->tenant->id)
        ->and($endpoint->secret)->toStartWith('whsec_')
        ->and($endpoint->is_active)->toBeTrue()
        ->and($endpoint->events)->toBe([
            WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED,
            WebhookEndpoint::EVENT_BOUNCE_HARD,
        ]);
});

it('dispatches a ping test to an endpoint', function (): void {
    Queue::fake([DispatchWebhookJob::class]);

    $endpoint = WebhookEndpoint::create([
        'tenant_id' => $this->tenant->id,
        'url' => 'https://api.external.com/webhooks/test',
        'events' => [WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED],
    ]);

    $response = $this->post(route('settings.webhooks.ping', $endpoint->id));
    $response->assertRedirect(route('settings.index', ['tab' => 'webhooks']));

    Queue::assertPushed(DispatchWebhookJob::class, function ($job) use ($endpoint): bool {
        return $job->endpoint->id === $endpoint->id && $job->event === WebhookEndpoint::EVENT_PING;
    });
});

it('deletes a webhook endpoint', function (): void {
    $endpoint = WebhookEndpoint::create([
        'tenant_id' => $this->tenant->id,
        'url' => 'https://api.external.com/webhooks/delete-me',
        'events' => [WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED],
    ]);

    $response = $this->delete(route('settings.webhooks.destroy', $endpoint->id));
    $response->assertRedirect(route('settings.index', ['tab' => 'webhooks']));

    expect(WebhookEndpoint::find($endpoint->id))->toBeNull();
});

it('delivers signed HTTP payload via DispatchWebhookJob', function (): void {
    Http::fake([
        'https://api.external.com/*' => Http::response(['status' => 'ok'], 200),
    ]);

    $endpoint = WebhookEndpoint::create([
        'tenant_id' => $this->tenant->id,
        'url' => 'https://api.external.com/webhooks/receiver',
        'secret' => 'whsec_testsecret1234567890',
        'events' => [WebhookEndpoint::EVENT_BOUNCE_HARD],
    ]);

    $job = new DispatchWebhookJob($endpoint, WebhookEndpoint::EVENT_BOUNCE_HARD, [
        'email' => 'bounced@recipient.com',
        'reason' => 'mailbox_not_found',
    ]);

    $job->handle();

    Http::assertSent(function ($request) use ($endpoint): bool {
        $signatureHeader = $request->header('X-EliteSender-Signature')[0] ?? '';
        expect($signatureHeader)->toStartWith('t=')
            ->and($signatureHeader)->toContain(',v1=');

        return $request->url() === $endpoint->url
            && $request['event'] === WebhookEndpoint::EVENT_BOUNCE_HARD
            && $request['data']['email'] === 'bounced@recipient.com';
    });

    $endpoint->refresh();
    expect($endpoint->last_called_at)->not->toBeNull()
        ->and($endpoint->failure_count)->toBe(0);
});

it('auto-disables endpoint after 10 consecutive failures', function (): void {
    Http::fake([
        'https://failing.external.com/*' => Http::response('Server Error', 500),
    ]);

    $endpoint = WebhookEndpoint::create([
        'tenant_id' => $this->tenant->id,
        'url' => 'https://failing.external.com/webhooks',
        'failure_count' => 9,
        'is_active' => true,
        'events' => [WebhookEndpoint::EVENT_BOUNCE_HARD],
    ]);

    $job = new DispatchWebhookJob($endpoint, WebhookEndpoint::EVENT_BOUNCE_HARD, ['test' => true]);

    $job->handle();

    $endpoint->refresh();
    expect($endpoint->failure_count)->toBe(10)
        ->and($endpoint->is_active)->toBeFalse();
});

it('dispatches webhook on hard bounce and contact suppression', function (): void {
    Queue::fake([DispatchWebhookJob::class]);

    $endpoint = WebhookEndpoint::create([
        'tenant_id' => $this->tenant->id,
        'url' => 'https://api.external.com/events',
        'events' => [
            WebhookEndpoint::EVENT_BOUNCE_HARD,
            WebhookEndpoint::EVENT_CONTACT_SUPPRESSED,
        ],
    ]);

    // Test suppression hook
    SuppressionEntry::suppress('unsub@external.com', SuppressionEntry::REASON_MANUAL, $this->tenant->id);

    Queue::assertPushed(DispatchWebhookJob::class, function ($job) use ($endpoint): bool {
        return $job->endpoint->id === $endpoint->id
            && $job->event === WebhookEndpoint::EVENT_CONTACT_SUPPRESSED
            && $job->payload['email'] === 'unsub@external.com';
    });
});

it('strictly blocks cross-tenant webhook management', function (): void {
    $otherTenant = Tenant::factory()->create();
    $otherEndpoint = TenantContext::run($otherTenant, fn () => WebhookEndpoint::create([
        'tenant_id' => $otherTenant->id,
        'url' => 'https://other.external.com/webhooks',
        'events' => [WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED],
    ]));

    $this->delete(route('settings.webhooks.destroy', $otherEndpoint->id))
        ->assertNotFound();

    $this->post(route('settings.webhooks.ping', $otherEndpoint->id))
        ->assertNotFound();
});

it('prevents viewers from managing webhook endpoints', function (): void {
    $viewer = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => Role::VIEWER,
    ]);

    $endpoint = WebhookEndpoint::create([
        'tenant_id' => $this->tenant->id,
        'url' => 'https://api.external.com/view-only',
        'events' => [WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED],
    ]);

    $this->actingAs($viewer)
        ->post(route('settings.webhooks.store'), [
            'url' => 'https://hacked.com',
            'events' => [WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED],
        ])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->delete(route('settings.webhooks.destroy', $endpoint->id))
        ->assertForbidden();
});

it('supports registering the full suite of webhook events', function (): void {
    $allEvents = array_keys(WebhookEndpoint::AVAILABLE_EVENTS);

    $response = $this->post(route('settings.webhooks.store'), [
        'url' => 'https://api.external.com/webhooks/all-events',
        'events' => $allEvents,
    ]);

    $response->assertRedirect(route('settings.index', ['tab' => 'webhooks']));

    $endpoint = WebhookEndpoint::where('url', 'https://api.external.com/webhooks/all-events')->first();
    expect($endpoint)->not->toBeNull()
        ->and($endpoint->events)->toBe($allEvents)
        ->and($endpoint->isSubscribedTo(WebhookEndpoint::EVENT_EMAIL_OPENED))->toBeTrue()
        ->and($endpoint->isSubscribedTo(WebhookEndpoint::EVENT_EMAIL_CLICKED))->toBeTrue()
        ->and($endpoint->isSubscribedTo(WebhookEndpoint::EVENT_LEAD_CAPTURED))->toBeTrue()
        ->and($endpoint->isSubscribedTo(WebhookEndpoint::EVENT_CONTACT_CREATED))->toBeTrue()
        ->and($endpoint->isSubscribedTo(WebhookEndpoint::EVENT_CONTACT_UNSUBSCRIBED))->toBeTrue();
});
