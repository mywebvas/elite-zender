<?php

namespace App\Jobs;

use App\Models\WebhookEndpoint;
use App\Support\SafeHost;
use App\Support\SafeRedirect;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DispatchWebhookJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    public int $timeout = 15;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public WebhookEndpoint $endpoint,
        public string $event,
        public array $payload,
    ) {
        $this->onQueue('low');
    }

    public function handle(): void
    {
        if (! $this->endpoint->is_active && $this->event !== WebhookEndpoint::EVENT_PING) {
            return;
        }

        $url = (string) $this->endpoint->url;
        $host = parse_url($url, PHP_URL_HOST);

        if (! SafeRedirect::isAllowed($url) || ! is_string($host) || ! SafeHost::isSafe($host)) {
            $this->recordFailure("Prohibited or unsafe destination [{$url}]");

            return;
        }

        $timestamp = time();
        $envelope = [
            'id' => (string) Str::uuid(),
            'event' => $this->event,
            'created_at' => $timestamp,
            'data' => $this->payload,
        ];

        $json = json_encode($envelope, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', "{$timestamp}.{$json}", $this->endpoint->secret);

        try {
            $response = Http::timeout(5)
                ->connectTimeout(3)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'EliteSender-Webhooks/1.0',
                    'X-EliteSender-Timestamp' => (string) $timestamp,
                    'X-EliteSender-Signature' => "t={$timestamp},v1={$signature}",
                ])
                ->withBody($json, 'application/json')
                ->post($this->endpoint->url);

            if ($response->successful()) {
                $this->endpoint->update([
                    'last_called_at' => now(),
                    'failure_count' => 0,
                ]);

                return;
            }

            $this->recordFailure("HTTP status {$response->status()}");
        } catch (Throwable $e) {
            $this->recordFailure($e->getMessage());
            throw $e;
        }
    }

    private function recordFailure(string $reason): void
    {
        $newFailures = $this->endpoint->failure_count + 1;
        $updates = ['failure_count' => $newFailures];

        if ($newFailures >= 10) {
            $updates['is_active'] = false;
            Log::warning('Webhook endpoint auto-disabled after 10 consecutive failures', [
                'endpoint_id' => $this->endpoint->id,
                'url' => $this->endpoint->url,
                'last_reason' => $reason,
            ]);
        }

        $this->endpoint->update($updates);

        if ($newFailures < 10) {
            throw new RuntimeException("Webhook delivery failed: {$reason}");
        }
    }
}
