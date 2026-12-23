<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignEvent;
use App\Models\Tenant;
use App\Services\AppleMppDetector;
use App\Support\SafeRedirect;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class TrackingController extends Controller
{
    /** Transparent 1×1 GIF served for open tracking. Base64 kept inline to avoid a disk read per pixel. */
    private const PIXEL = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    /** 1×1 transparent GIF — no auth required, rate-limited at route level. */
    public function open(Request $request, string $campaign_id, string $contact_id, AppleMppDetector $mppDetector): Response
    {
        $userAgent = $request->userAgent();
        $isMachineOpen = $mppDetector->isMachineOpen($userAgent, $request->ip());

        $this->recordEvent($campaign_id, $contact_id, function (Campaign $campaign, \App\Models\Contact $contact) use ($request, $campaign_id, $userAgent, $isMachineOpen): void {
            $event = CampaignEvent::firstOrCreate(
                ['campaign_id' => $campaign_id, 'contact_id' => $contact->getKey(), 'type' => CampaignEvent::TYPE_OPEN],
                [
                    'tenant_id' => $campaign->tenant_id,
                    'is_machine_open' => $isMachineOpen,
                    'ip_address' => $request->ip(),
                    'user_agent' => mb_substr($userAgent ?? '', 0, 500),
                ],
            );

            // If an earlier trigger was a bot/MPP prefetch and this request is a real human, upgrade it
            if ($event->is_machine_open && ! $isMachineOpen) {
                $event->update([
                    'is_machine_open' => false,
                    'ip_address' => $request->ip(),
                    'user_agent' => mb_substr($userAgent ?? '', 0, 500),
                ]);
            }

            if ($contact->bounce_count > 0) {
                $contact->forceFill(['bounce_count' => 0])->save();
            }

            $this->fireEngagementTrigger(
                \App\Models\Automation::TRIGGER_CAMPAIGN_OPENED,
                $campaign_id,
                $contact,
            );

            if ($campaign->tenant_id !== null) {
                \App\Services\WebhookDispatcher::dispatch(
                    (string) $campaign->tenant_id,
                    \App\Models\WebhookEndpoint::EVENT_EMAIL_OPENED,
                    [
                        'campaign_id' => $campaign_id,
                        'contact_id' => $contact->getKey(),
                        'email' => $contact->email,
                        'is_machine_open' => $isMachineOpen,
                        'ip_address' => $request->ip(),
                        'opened_at' => now()->toIso8601String(),
                    ],
                );
            }
        });

        return response((string) base64_decode(self::PIXEL, true), 200)
            ->header('Content-Type', 'image/gif')
            ->header('Content-Disposition', 'inline')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate, private')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /** Click relay — validates destination URL before redirecting. */
    public function click(Request $request, string $campaign_id, string $contact_id): RedirectResponse
    {
        $rawUrl = (string) $request->query('url', '');

        $decodedUrl = $rawUrl === '' ? false : base64_decode($rawUrl, true);

        if ($decodedUrl === false || ! SafeRedirect::isAllowed($decodedUrl)) {
            Log::warning('TrackingController: blocked unsafe redirect', [
                'raw_url' => mb_substr($rawUrl, 0, 200),
                'ip' => $request->ip(),
                'campaign' => $campaign_id,
            ]);

            abort(422, 'Invalid redirect URL.');
        }

        $this->recordEvent($campaign_id, $contact_id, function (Campaign $campaign, \App\Models\Contact $contact) use ($request, $campaign_id, $decodedUrl): void {
            CampaignEvent::create([
                'tenant_id' => $campaign->tenant_id,
                'campaign_id' => $campaign_id,
                'contact_id' => $contact->getKey(),
                'type' => CampaignEvent::TYPE_CLICK,
                'is_machine_open' => false,
                'url' => mb_substr($decodedUrl, 0, 1000),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
            ]);

            // Clicks unequivocally prove human intent — update any open record marked as machine
            CampaignEvent::where('campaign_id', $campaign_id)
                ->where('contact_id', $contact->getKey())
                ->where('type', CampaignEvent::TYPE_OPEN)
                ->where('is_machine_open', true)
                ->update(['is_machine_open' => false]);

            if ($contact->bounce_count > 0) {
                $contact->forceFill(['bounce_count' => 0])->save();
            }

            $this->fireEngagementTrigger(
                \App\Models\Automation::TRIGGER_CAMPAIGN_CLICKED,
                $campaign_id,
                $contact,
            );

            if ($campaign->tenant_id !== null) {
                \App\Services\WebhookDispatcher::dispatch(
                    (string) $campaign->tenant_id,
                    \App\Models\WebhookEndpoint::EVENT_EMAIL_CLICKED,
                    [
                        'campaign_id' => $campaign_id,
                        'contact_id' => $contact->getKey(),
                        'email' => $contact->email,
                        'url' => $decodedUrl,
                        'ip_address' => $request->ip(),
                        'clicked_at' => now()->toIso8601String(),
                    ],
                );
            }
        });

        return redirect()->away($decodedUrl);
    }

    /**
     * Enrol the contact into any automation watching this engagement.
     *
     * Wrapped so a misbehaving automation can never stop a tracking pixel from
     * returning its GIF — the recipient's mail client is waiting on it.
     */
    private function fireEngagementTrigger(string $trigger, string $campaignId, \App\Models\Contact $contact): void
    {
        try {
            app(\App\Automations\AutomationEngine::class)
                ->trigger($trigger, $contact, ['campaign_id' => $campaignId]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Resolve the campaign and contact, verify they belong to the same tenant,
     * run the writer inside that context and always restore the previous context.
     *
     * @param  callable(Campaign, \App\Models\Contact): void  $writer
     */
    private function recordEvent(string $campaignId, string $contactId, callable $writer): void
    {
        $campaign = Campaign::withoutGlobalScopes()->find($campaignId);
        $contact = \App\Models\Contact::withoutGlobalScopes()->find($contactId);

        if ($campaign === null || $contact === null) {
            // Unknown campaign or contact: still return a valid pixel/redirect so we never
            // confirm or deny the existence of an id to a scanner.
            return;
        }

        if ($campaign->tenant_id !== $contact->tenant_id) {
            Log::warning('TrackingController: cross-tenant campaign/contact mismatch blocked', [
                'campaign_id' => $campaignId,
                'contact_id' => $contactId,
                'campaign_tenant' => $campaign->tenant_id,
                'contact_tenant' => $contact->tenant_id,
            ]);

            return;
        }

        $tenant = Tenant::find($campaign->tenant_id);

        if ($tenant === null) {
            return;
        }

        TenantContext::run($tenant, fn () => $writer($campaign, $contact));
    }
}
