<?php

namespace App\Services;

use App\Jobs\DispatchWebhookJob;
use App\Models\WebhookEndpoint;

final class WebhookDispatcher
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public static function dispatch(string $tenantId, string $event, array $payload): void
    {
        $endpoints = WebhookEndpoint::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        foreach ($endpoints as $endpoint) {
            if ($endpoint->isSubscribedTo($event)) {
                DispatchWebhookJob::dispatch($endpoint, $event, $payload);
            }
        }
    }
}
