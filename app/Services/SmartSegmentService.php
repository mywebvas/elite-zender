<?php

namespace App\Services;

use App\Models\CampaignEvent;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Builder;

final class SmartSegmentService
{
    public const SEGMENT_SUPERFANS = 'superfans';

    public const SEGMENT_ENGAGED_30D = 'engaged_30d';

    public const SEGMENT_AT_RISK = 'at_risk';

    public const SEGMENT_SUNSET = 'sunset';

    public const SEGMENT_APPLE_MPP = 'apple_mpp';

    public const SEGMENT_NEVER_OPENED = 'never_opened';

    /** @var array<string, string> */
    public const AVAILABLE_SEGMENTS = [
        self::SEGMENT_SUPERFANS => '🌟 Superfans (Active 14d)',
        self::SEGMENT_ENGAGED_30D => '📬 Engaged (30d)',
        self::SEGMENT_AT_RISK => '💤 At Risk (Sleeping 60-120d)',
        self::SEGMENT_SUNSET => '🚫 Sunset Candidates (120d+)',
        self::SEGMENT_APPLE_MPP => '🛡️ Apple MPP Shielded',
        self::SEGMENT_NEVER_OPENED => '👻 Unengaged (No Opens)',
    ];

    /**
     * Apply a smart segment filter to a Contact query builder.
     *
     * @param  Builder<Contact>  $query
     * @return Builder<Contact>
     */
    public function apply(Builder $query, ?string $segment): Builder
    {
        return match ($segment) {
            self::SEGMENT_SUPERFANS => $query->where('status', Contact::STATUS_ACTIVE)
                ->whereExists(function ($sub): void {
                    $sub->selectRaw(1)
                        ->from('campaign_events')
                        ->whereColumn('campaign_events.contact_id', 'contacts.id')
                        ->whereIn('campaign_events.type', [CampaignEvent::TYPE_OPEN, CampaignEvent::TYPE_CLICK])
                        ->where('campaign_events.created_at', '>=', now()->subDays(14));
                }),

            self::SEGMENT_ENGAGED_30D => $query->where('status', Contact::STATUS_ACTIVE)
                ->whereExists(function ($sub): void {
                    $sub->selectRaw(1)
                        ->from('campaign_events')
                        ->whereColumn('campaign_events.contact_id', 'contacts.id')
                        ->whereIn('campaign_events.type', [CampaignEvent::TYPE_OPEN, CampaignEvent::TYPE_CLICK])
                        ->where('campaign_events.created_at', '>=', now()->subDays(30));
                }),

            self::SEGMENT_AT_RISK => $query->where('status', Contact::STATUS_ACTIVE)
                ->whereNotExists(function ($sub): void {
                    $sub->selectRaw(1)
                        ->from('campaign_events')
                        ->whereColumn('campaign_events.contact_id', 'contacts.id')
                        ->whereIn('campaign_events.type', [CampaignEvent::TYPE_OPEN, CampaignEvent::TYPE_CLICK])
                        ->where('campaign_events.created_at', '>=', now()->subDays(60));
                })
                ->whereExists(function ($sub): void {
                    $sub->selectRaw(1)
                        ->from('campaign_events')
                        ->whereColumn('campaign_events.contact_id', 'contacts.id')
                        ->where('campaign_events.type', CampaignEvent::TYPE_SENT)
                        ->where('campaign_events.created_at', '<=', now()->subDays(60));
                }),

            self::SEGMENT_SUNSET => $query->where('status', Contact::STATUS_ACTIVE)
                ->whereNotExists(function ($sub): void {
                    $sub->selectRaw(1)
                        ->from('campaign_events')
                        ->whereColumn('campaign_events.contact_id', 'contacts.id')
                        ->whereIn('campaign_events.type', [CampaignEvent::TYPE_OPEN, CampaignEvent::TYPE_CLICK]);
                })
                ->whereExists(function ($sub): void {
                    $sub->selectRaw(1)
                        ->from('campaign_events')
                        ->whereColumn('campaign_events.contact_id', 'contacts.id')
                        ->where('campaign_events.type', CampaignEvent::TYPE_SENT)
                        ->where('campaign_events.created_at', '<=', now()->subDays(120));
                }),

            self::SEGMENT_APPLE_MPP => $query->where('status', Contact::STATUS_ACTIVE)
                ->whereExists(function ($sub): void {
                    $sub->selectRaw(1)
                        ->from('campaign_events')
                        ->whereColumn('campaign_events.contact_id', 'contacts.id')
                        ->where('campaign_events.type', CampaignEvent::TYPE_OPEN)
                        ->where('campaign_events.is_machine_open', true);
                }),

            self::SEGMENT_NEVER_OPENED => $query->where('status', Contact::STATUS_ACTIVE)
                ->whereExists(function ($sub): void {
                    $sub->selectRaw(1)
                        ->from('campaign_events')
                        ->whereColumn('campaign_events.contact_id', 'contacts.id')
                        ->where('campaign_events.type', CampaignEvent::TYPE_SENT);
                })
                ->whereNotExists(function ($sub): void {
                    $sub->selectRaw(1)
                        ->from('campaign_events')
                        ->whereColumn('campaign_events.contact_id', 'contacts.id')
                        ->whereIn('campaign_events.type', [CampaignEvent::TYPE_OPEN, CampaignEvent::TYPE_CLICK]);
                }),

            default => $query,
        };
    }

    /**
     * Compute a 0–100 subscriber engagement rating.
     */
    public function engagementScore(Contact $contact): int
    {
        if ($contact->status !== Contact::STATUS_ACTIVE) {
            return 0;
        }

        $latestInteraction = CampaignEvent::withoutGlobalScopes()
            ->where('contact_id', $contact->id)
            ->whereIn('type', [CampaignEvent::TYPE_OPEN, CampaignEvent::TYPE_CLICK])
            ->latest('created_at')
            ->value('created_at');

        if ($latestInteraction === null) {
            return 10;
        }

        $days = now()->diffInDays($latestInteraction);

        return match (true) {
            $days <= 7 => 100,
            $days <= 14 => 85,
            $days <= 30 => 70,
            $days <= 60 => 50,
            $days <= 90 => 30,
            default => 15,
        };
    }
}
