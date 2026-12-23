<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\WebhookEndpoint;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WebhookEndpoint>
 */
class WebhookEndpointFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'url' => fake()->url(),
            'secret' => 'whsec_'.Str::random(40),
            'events' => [WebhookEndpoint::EVENT_CAMPAIGN_COMPLETED],
            'is_active' => true,
            'failure_count' => 0,
            'last_called_at' => null,
        ];
    }
}
