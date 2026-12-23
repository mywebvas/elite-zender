<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignEvent;
use App\Models\Contact;
use App\Models\SuppressionEntry;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Applies a classified bounce to the audience: records the event, marks the
 * contact and (for permanent failures) writes a suppression entry.
 */
final class BounceProcessor
{
    public function __construct(
        private readonly BounceClassifier $classifier,
    ) {}

    /**
     * @return array{classification: string, contact_id: string|null}
     */
    public function process(string $tenantId, string $rawMessage, ?string $recipient = null, ?string $campaignId = null): array
    {
        $classification = $this->classifier->classify($rawMessage);
        $email = $recipient ?? $this->classifier->extractRecipient($rawMessage);

        if ($email === null) {
            return ['classification' => $classification, 'contact_id' => null];
        }

        return DB::transaction(function () use ($tenantId, $email, $classification, $campaignId): array {
            $contact = Contact::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('email', $email)
                ->first();

            if ($classification === BounceClassifier::SOFT) {
                // Soft failures are recorded for deliverability reporting.
                // After 3 consecutive soft bounces, auto-suppress to protect reputation.
                $this->recordEvent($tenantId, $contact, $campaignId, CampaignEvent::TYPE_BOUNCE);

                if ($contact !== null) {
                    $newBounceCount = $contact->bounce_count + 1;
                    if ($newBounceCount >= 3) {
                        $contact->forceFill([
                            'status' => Contact::STATUS_BOUNCED,
                            'bounce_count' => $newBounceCount,
                        ])->save();

                        SuppressionEntry::suppress(
                            $email,
                            SuppressionEntry::REASON_SOFT_BOUNCE,
                            $tenantId,
                        );
                    } else {
                        $contact->forceFill(['bounce_count' => $newBounceCount])->save();
                    }

                    WebhookDispatcher::dispatch(
                        $tenantId,
                        \App\Models\WebhookEndpoint::EVENT_BOUNCE_SOFT,
                        [
                            'email' => $email,
                            'campaign_id' => $campaignId,
                            'contact_id' => $contact->getKey(),
                            'bounce_count' => $newBounceCount,
                            'bounced_at' => now()->toIso8601String(),
                        ],
                    );
                }

                return ['classification' => $classification, 'contact_id' => $contact?->getKey()];
            }

            $status = $classification === BounceClassifier::COMPLAINT
                ? Contact::STATUS_COMPLAINED
                : Contact::STATUS_BOUNCED;

            $contact?->forceFill(['status' => $status])->save();

            SuppressionEntry::suppress(
                $email,
                $classification === BounceClassifier::COMPLAINT
                    ? SuppressionEntry::REASON_COMPLAINT
                    : SuppressionEntry::REASON_HARD_BOUNCE,
                $tenantId,
            );

            if ($classification === BounceClassifier::HARD) {
                WebhookDispatcher::dispatch(
                    $tenantId,
                    \App\Models\WebhookEndpoint::EVENT_BOUNCE_HARD,
                    [
                        'email' => $email,
                        'campaign_id' => $campaignId,
                        'contact_id' => $contact?->getKey(),
                        'bounced_at' => now()->toIso8601String(),
                    ],
                );
            } elseif ($classification === BounceClassifier::COMPLAINT) {
                WebhookDispatcher::dispatch(
                    $tenantId,
                    \App\Models\WebhookEndpoint::EVENT_COMPLAINT_SPAM,
                    [
                        'email' => $email,
                        'campaign_id' => $campaignId,
                        'contact_id' => $contact?->getKey(),
                        'complained_at' => now()->toIso8601String(),
                    ],
                );
            }

            $this->recordEvent(
                $tenantId,
                $contact,
                $campaignId,
                $classification === BounceClassifier::COMPLAINT
                    ? CampaignEvent::TYPE_COMPLAINT
                    : CampaignEvent::TYPE_BOUNCE,
            );

            return ['classification' => $classification, 'contact_id' => $contact?->getKey()];
        });
    }

    private function recordEvent(string $tenantId, ?Contact $contact, ?string $campaignId, string $type): void
    {
        if ($contact === null || $campaignId === null) {
            return;
        }

        $exists = Campaign::withoutGlobalScopes()->whereKey($campaignId)->where('tenant_id', $tenantId)->exists();

        if (! $exists) {
            return;
        }

        TenantContext::runWithoutTenant(function () use ($tenantId, $contact, $campaignId, $type): void {
            CampaignEvent::withoutGlobalScopes()->firstOrCreate([
                'campaign_id' => $campaignId,
                'contact_id' => $contact->getKey(),
                'type' => $type,
            ], [
                'tenant_id' => $tenantId,
            ]);
        });
    }
}
