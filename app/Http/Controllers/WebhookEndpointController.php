<?php

namespace App\Http\Controllers;

use App\Billing\PlanGate;
use App\Jobs\DispatchWebhookJob;
use App\Models\WebhookEndpoint;
use App\Support\SafeHost;
use App\Support\SafeRedirect;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WebhookEndpointController extends Controller
{
    public function store(Request $request, PlanGate $planGate): RedirectResponse
    {
        $this->authorize('create', WebhookEndpoint::class);

        $tenant = TenantContext::tenant();
        if ($tenant !== null && ($reason = $planGate->denialReason($tenant, 'webhooks_max')) !== null) {
            return back()->withInput()->withErrors(['url' => $reason]);
        }

        $tenantId = (string) $request->user()?->tenant_id;

        $validated = $request->validate([
            'url' => [
                'required',
                'url',
                'max:2048',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! SafeRedirect::isAllowed($value)) {
                        $fail('The webhook URL must be a valid, publicly reachable HTTP or HTTPS endpoint.');

                        return;
                    }

                    $host = parse_url($value, PHP_URL_HOST);
                    if (! is_string($host) || ! SafeHost::isSafe($host)) {
                        $fail('The webhook destination host is prohibited or invalid.');
                    }
                },
            ],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', Rule::in(array_keys(WebhookEndpoint::AVAILABLE_EVENTS))],
        ]);

        WebhookEndpoint::create([
            'tenant_id' => $tenantId,
            'url' => $validated['url'],
            'events' => $validated['events'],
            'is_active' => true,
        ]);

        return redirect()->route('settings.index', ['tab' => 'webhooks'])
            ->with('success', 'Webhook endpoint registered successfully.');
    }

    public function ping(Request $request, WebhookEndpoint $webhook_endpoint): RedirectResponse
    {
        $this->authorize('update', $webhook_endpoint);

        DispatchWebhookJob::dispatch($webhook_endpoint, WebhookEndpoint::EVENT_PING, [
            'message' => 'Ping test from EliteSender',
            'timestamp' => time(),
        ]);

        return redirect()->route('settings.index', ['tab' => 'webhooks'])
            ->with('success', 'Ping test queued. Check your receiving server logs.');
    }

    public function destroy(Request $request, WebhookEndpoint $webhook_endpoint): RedirectResponse
    {
        $this->authorize('delete', $webhook_endpoint);

        $webhook_endpoint->delete();

        return redirect()->route('settings.index', ['tab' => 'webhooks'])
            ->with('success', 'Webhook endpoint deleted.');
    }
}
