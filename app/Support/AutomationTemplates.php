<?php

namespace App\Support;

use App\Models\Automation;
use App\Models\AutomationStep;

/**
 * Single source of truth for built-in workflow automation starter blueprints.
 *
 * Each blueprint adheres strictly to valid trigger types and step configurations
 * defined by Automation::TRIGGERS and AutomationStep::TYPES.
 */
final class AutomationTemplates
{
    /**
     * @return array<int, array{
     *     id: string,
     *     name: string,
     *     category: string,
     *     category_label: string,
     *     icon: string,
     *     badge: string,
     *     trigger_type: string,
     *     trigger_config: array<string, string>,
     *     description: string,
     *     steps: array<int, array{
     *         type: string,
     *         config: array<string, mixed>
     *     }>
     * }>
     */
    public static function all(): array
    {
        return [
            [
                'id' => 'welcome_sequence',
                'name' => 'Welcome & Rapid Value Onboarding',
                'category' => 'onboarding',
                'category_label' => 'Audience Onboarding',
                'icon' => '👋',
                'badge' => 'SaaS & Digital',
                'trigger_type' => Automation::TRIGGER_SUBSCRIBED,
                'trigger_config' => [],
                'description' => 'Delivers an instant orientation within 15 minutes of signup, follows up with a pro-tips value guide in 48 hours, and tags contacts once successfully onboarded.',
                'steps' => [
                    [
                        'type' => AutomationStep::TYPE_WAIT,
                        'config' => ['amount' => 15, 'unit' => 'minutes'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_SEND_EMAIL,
                        'config' => ['campaign_id' => ''],
                    ],
                    [
                        'type' => AutomationStep::TYPE_WAIT,
                        'config' => ['amount' => 2, 'unit' => 'days'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_SEND_EMAIL,
                        'config' => ['campaign_id' => ''],
                    ],
                    [
                        'type' => AutomationStep::TYPE_ADD_TAG,
                        'config' => ['tag_name' => 'onboarded'],
                    ],
                ],
            ],
            [
                'id' => 'lead_magnet_delivery',
                'name' => 'High-Converting Lead Magnet Delivery & Drip',
                'category' => 'lead_gen',
                'category_label' => 'Lead Generation',
                'icon' => '🎁',
                'badge' => 'Opt-in Conversion',
                'trigger_type' => Automation::TRIGGER_SUBSCRIBED,
                'trigger_config' => [],
                'description' => 'Instantly delivers a promised cheatsheet or resource download, sends educational follow-up insights 24 hours later, and tags engaged prospects.',
                'steps' => [
                    [
                        'type' => AutomationStep::TYPE_SEND_EMAIL,
                        'config' => ['campaign_id' => ''],
                    ],
                    [
                        'type' => AutomationStep::TYPE_WAIT,
                        'config' => ['amount' => 1, 'unit' => 'days'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_SEND_EMAIL,
                        'config' => ['campaign_id' => ''],
                    ],
                    [
                        'type' => AutomationStep::TYPE_WAIT,
                        'config' => ['amount' => 2, 'unit' => 'days'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_ADD_TAG,
                        'config' => ['tag_name' => 'lead_magnet_nurtured'],
                    ],
                ],
            ],
            [
                'id' => 'broadcast_followup',
                'name' => 'Broadcast Non-Clicker Follow-Up Nudge',
                'category' => 'amplification',
                'category_label' => 'Campaign Amplification',
                'icon' => '🎯',
                'badge' => 'Open & Click Booster',
                'trigger_type' => Automation::TRIGGER_CAMPAIGN_CLICKED,
                'trigger_config' => [],
                'description' => 'Waits 3 days after a broadcast launch, checks engagement conditions, and sends a concise plain-text re-angle nudge to unengaged contacts.',
                'steps' => [
                    [
                        'type' => AutomationStep::TYPE_WAIT,
                        'config' => ['amount' => 3, 'unit' => 'days'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_CONDITION,
                        'config' => ['subject' => 'tag', 'value' => 'clicked'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_SEND_EMAIL,
                        'config' => ['campaign_id' => ''],
                    ],
                    [
                        'type' => AutomationStep::TYPE_ADD_TAG,
                        'config' => ['tag_name' => 'broadcast_nudged'],
                    ],
                ],
            ],
            [
                'id' => 'sunset_reputation_shield',
                'name' => 'Sunset Deliverability & Reputation Shield',
                'category' => 'deliverability',
                'category_label' => 'ISP Deliverability',
                'icon' => '🛡️',
                'badge' => 'Inbox Protection',
                'trigger_type' => Automation::TRIGGER_SUBSCRIBED,
                'trigger_config' => [],
                'description' => 'Guards domain sender score by identifying 90-day dormant subscribers, re-confirming explicit consent, and tagging inactive contacts before ISP penalties.',
                'steps' => [
                    [
                        'type' => AutomationStep::TYPE_WAIT,
                        'config' => ['amount' => 90, 'unit' => 'days'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_SEND_EMAIL,
                        'config' => ['campaign_id' => ''],
                    ],
                    [
                        'type' => AutomationStep::TYPE_WAIT,
                        'config' => ['amount' => 7, 'unit' => 'days'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_CONDITION,
                        'config' => ['subject' => 'tag', 'value' => 'engaged'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_ADD_TAG,
                        'config' => ['tag_name' => 'sunset_candidate'],
                    ],
                ],
            ],
            [
                'id' => 'vip_customer_milestone',
                'name' => 'VIP Customer Milestone & NPS Review Engine',
                'category' => 'retention',
                'category_label' => 'Retention & Reviews',
                'icon' => '⭐',
                'badge' => 'Social Proof',
                'trigger_type' => Automation::TRIGGER_SUBSCRIBED,
                'trigger_config' => [],
                'description' => 'Celebrates a 30-day subscriber milestone, gathers 1-click NPS sentiment feedback, and rewards top promoters with VIP advocate tags.',
                'steps' => [
                    [
                        'type' => AutomationStep::TYPE_WAIT,
                        'config' => ['amount' => 30, 'unit' => 'days'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_SEND_EMAIL,
                        'config' => ['campaign_id' => ''],
                    ],
                    [
                        'type' => AutomationStep::TYPE_WAIT,
                        'config' => ['amount' => 3, 'unit' => 'days'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_ADD_TAG,
                        'config' => ['tag_name' => 'vip_advocate'],
                    ],
                ],
            ],
            [
                'id' => 'high_intent_recovery',
                'name' => 'High-Intent Abandoned Lead Recovery',
                'category' => 'sales',
                'category_label' => 'Sales Pipeline',
                'icon' => '⚡',
                'badge' => 'Revenue Recovery',
                'trigger_type' => Automation::TRIGGER_TAG_ADDED,
                'trigger_config' => ['tag' => 'high_intent'],
                'description' => 'Instantly springs into action when a high-intent tag is applied, waits 2 hours for natural completion, and sends personal guidance before leads go cold.',
                'steps' => [
                    [
                        'type' => AutomationStep::TYPE_WAIT,
                        'config' => ['amount' => 2, 'unit' => 'hours'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_SEND_EMAIL,
                        'config' => ['campaign_id' => ''],
                    ],
                    [
                        'type' => AutomationStep::TYPE_WAIT,
                        'config' => ['amount' => 1, 'unit' => 'days'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_WEBHOOK,
                        'config' => ['url' => 'https://api.example.com/crm/lead-alert'],
                    ],
                    [
                        'type' => AutomationStep::TYPE_ADD_TAG,
                        'config' => ['tag_name' => 'lead_recovered'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     name: string,
     *     category: string,
     *     category_label: string,
     *     icon: string,
     *     badge: string,
     *     trigger_type: string,
     *     trigger_config: array<string, string>,
     *     description: string,
     *     steps: array<int, array{
     *         type: string,
     *         config: array<string, mixed>
     *     }>
     * }|null
     */
    public static function find(string $id): ?array
    {
        foreach (self::all() as $template) {
            if ($template['id'] === $id) {
                return $template;
            }
        }

        return null;
    }
}
