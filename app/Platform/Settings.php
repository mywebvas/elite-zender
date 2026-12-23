<?php

namespace App\Platform;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Platform configuration an operator can change without a deploy.
 *
 * This is an *override layer*, not a replacement for config/env: anything not
 * set here falls through to `config()`. That ordering matters. A fresh install
 * with an empty settings table must behave exactly like it does today, and a
 * bad row in this table must never be able to take the platform down.
 *
 * Secrets (gateway keys) are encrypted at rest with the app key and are never
 * returned to a view — only a masked preview is.
 */
final class Settings
{
    private const CACHE_KEY = 'platform.settings';

    /** Keys whose value is a credential. */
    public const SECRET_KEYS = [
        'billing.gateways.paystack.secret_key',
        'billing.gateways.stripe.secret_key',
        'billing.gateways.stripe.webhook_secret',
        'ai.openrouter.api_key',
    ];

    /**
     * Every setting an operator may edit, with the config key it overrides.
     *
     * Declared rather than free-form so the UI cannot invent a key that
     * nothing reads, and so an operator cannot set `app.key` from a web form.
     *
     * @return array<string, array{group: string, label: string, help: string, type: string}>
     */
    public static function schema(): array
    {
        return [
            // ── Platform ────────────────────────────────────────────────────
            'platform.name' => ['group' => 'platform', 'label' => 'Product name', 'help' => 'Shown in the interface and in outgoing mail.', 'type' => 'string'],
            'platform.support_email' => ['group' => 'platform', 'label' => 'Support email', 'help' => 'Where customers are told to write when something goes wrong.', 'type' => 'string'],
            'platform.signups_open' => ['group' => 'platform', 'label' => 'Allow new signups', 'help' => 'Turn off to close public registration without taking the site down. Existing customers are unaffected.', 'type' => 'bool'],
            'platform.lifecycle.enabled' => ['group' => 'platform', 'label' => 'Send lifecycle emails', 'help' => 'Trial, renewal, payment and usage notices. Turn off only while testing — customers stop being warned before they are charged or suspended.', 'type' => 'bool'],

            // ── Billing ─────────────────────────────────────────────────────
            'billing.trial_days' => ['group' => 'billing', 'label' => 'Trial length (days)', 'help' => 'Applies to workspaces created from now on.', 'type' => 'int'],
            'billing.grace_days' => ['group' => 'billing', 'label' => 'Grace period (days)', 'help' => 'How long an unpaid workspace keeps sending before it is paused.', 'type' => 'int'],
            'billing.downgrade_hold_hours' => ['group' => 'billing', 'label' => 'In-Flight Downgrade Safe Hold (Hours)', 'help' => 'Safe completion buffer hours when downgrading with active in-flight campaigns, automations, or relay overages (e.g. 1 to 24).', 'type' => 'int'],
            'billing.default_currency' => ['group' => 'billing', 'label' => 'Default currency', 'help' => 'Used for every workspace outside the naira countries.', 'type' => 'string'],
            'billing.gateways.default' => ['group' => 'billing', 'label' => 'Preferred gateway', 'help' => 'Offered first at checkout when more than one can settle the currency.', 'type' => 'string'],

            // ── Paystack ────────────────────────────────────────────────────
            'billing.gateways.paystack.public_key' => ['group' => 'paystack', 'label' => 'Public key', 'help' => 'Safe to expose; used by the inline checkout.', 'type' => 'string'],
            'billing.gateways.paystack.secret_key' => ['group' => 'paystack', 'label' => 'Secret key', 'help' => 'Also signs incoming webhooks. Rotating it here takes effect immediately.', 'type' => 'secret'],
            'billing.gateways.paystack.currencies' => ['group' => 'paystack', 'label' => 'Currencies this account can charge', 'help' => 'Comma-separated, e.g. NGN. Most Nigerian accounts are NGN-only until USD is explicitly enabled — listing a currency the account cannot take produces invoices customers are unable to pay.', 'type' => 'list'],

            // ── Stripe ──────────────────────────────────────────────────────
            'billing.gateways.stripe.public_key' => ['group' => 'stripe', 'label' => 'Publishable key', 'help' => 'Safe to expose.', 'type' => 'string'],
            'billing.gateways.stripe.secret_key' => ['group' => 'stripe', 'label' => 'Secret key', 'help' => 'Setting this makes Stripe available at checkout straight away.', 'type' => 'secret'],
            'billing.gateways.stripe.webhook_secret' => ['group' => 'stripe', 'label' => 'Webhook signing secret', 'help' => 'From the Stripe dashboard endpoint for POST /webhooks/billing/stripe.', 'type' => 'secret'],
            'billing.gateways.stripe.currencies' => ['group' => 'stripe', 'label' => 'Currencies this account can charge', 'help' => 'Comma-separated, e.g. USD,EUR,GBP.', 'type' => 'list'],

            // ── Bank transfer ───────────────────────────────────────────────
            'billing.gateways.manual.enabled' => ['group' => 'bank', 'label' => 'Offer bank transfer', 'help' => 'Shown at checkout when account details exist for the currency.', 'type' => 'bool'],
            'billing.gateways.manual.accounts.NGN.bank_name' => ['group' => 'bank', 'label' => 'NGN — bank', 'help' => '', 'type' => 'string'],
            'billing.gateways.manual.accounts.NGN.account_name' => ['group' => 'bank', 'label' => 'NGN — account name', 'help' => '', 'type' => 'string'],
            'billing.gateways.manual.accounts.NGN.account_number' => ['group' => 'bank', 'label' => 'NGN — account number', 'help' => 'Leave blank to hide bank transfer for naira.', 'type' => 'string'],
            'billing.gateways.manual.accounts.USD.bank_name' => ['group' => 'bank', 'label' => 'USD — bank', 'help' => '', 'type' => 'string'],
            'billing.gateways.manual.accounts.USD.account_name' => ['group' => 'bank', 'label' => 'USD — account name', 'help' => '', 'type' => 'string'],
            'billing.gateways.manual.accounts.USD.account_number' => ['group' => 'bank', 'label' => 'USD — account number', 'help' => 'Leave blank to hide bank transfer for dollars.', 'type' => 'string'],
            'billing.gateways.manual.accounts.USD.swift' => ['group' => 'bank', 'label' => 'USD — SWIFT/BIC', 'help' => '', 'type' => 'string'],
            // ── AI Deliverability Copilot ──────────────────────────────────
            'ai.openrouter.api_key' => ['group' => 'ai', 'label' => 'OpenRouter API Key', 'help' => 'Required for AI deliverability rewrites. Encrypted at rest.', 'type' => 'secret'],
            'ai.openrouter.auto_select_free' => ['group' => 'ai', 'label' => 'Auto-select most powerful free models', 'help' => 'Automatically detects and routes completions to the highest-performing free OpenRouter models (:free) with zero API billing costs.', 'type' => 'bool'],
            'ai.openrouter.model' => ['group' => 'ai', 'label' => 'Default / Fallback Model', 'help' => 'e.g. google/gemini-2.0-flash-exp:free, anthropic/claude-3.5-sonnet, deepseek/deepseek-chat, meta-llama/llama-3.3-70b-instruct:free', 'type' => 'string'],
            'ai.openrouter.models_list' => ['group' => 'ai', 'label' => 'Allowed Models List', 'help' => 'Comma-separated list of approved models. e.g. google/gemini-2.0-flash-exp:free,meta-llama/llama-3.3-70b-instruct:free,deepseek/deepseek-chat', 'type' => 'string'],
            'ai.addon.enabled' => ['group' => 'ai', 'label' => 'Enable AI Copilot as Paid Add-on', 'help' => 'Allow workspaces on plans without AI to purchase it as an extra recurring monthly add-on.', 'type' => 'bool'],
            'ai.addon.default_level' => ['group' => 'ai', 'label' => 'AI Copilot Add-on Quota Tier', 'help' => 'Quota level granted by the add-on (low, medium, high, extra_high).', 'type' => 'string'],
            'ai.addon.price_usd' => ['group' => 'ai', 'label' => 'AI Add-on Price (USD cents)', 'help' => 'Price in cents per month, e.g. 1900 for $19.00/month.', 'type' => 'int'],
            'ai.addon.price_ngn' => ['group' => 'ai', 'label' => 'AI Add-on Price (NGN kobo)', 'help' => 'Price in kobo per month, e.g. 1500000 for ₦15,000/month.', 'type' => 'int'],
            'ai.byok.enabled' => ['group' => 'ai', 'label' => 'Platform BYOK Master Switch', 'help' => 'Master switch for BYOK (Bring Your Own Key). When disabled, BYOK cannot be used on any plan.', 'type' => 'bool'],
            'ai.byok_addon.enabled' => ['group' => 'ai', 'label' => 'Offer BYOK as Paid Add-on', 'help' => 'Allow workspaces whose plan does not include BYOK to purchase BYOK access as a monthly add-on.', 'type' => 'bool'],
            'ai.byok_addon.price_usd' => ['group' => 'ai', 'label' => 'BYOK Add-on Price (USD cents)', 'help' => 'e.g. 500 for $5.00/month.', 'type' => 'int'],
            'ai.byok_addon.price_ngn' => ['group' => 'ai', 'label' => 'BYOK Add-on Price (NGN kobo)', 'help' => 'e.g. 400000 for ₦4,000/month.', 'type' => 'int'],

            // ── System Transactional Mail ──────────────────────────────────
            'system.mail.driver' => ['group' => 'system_mail', 'label' => 'System Mail Driver', 'help' => 'env (default fallback) or managed (configured below)', 'type' => 'string'],
            'system.mail.preset' => ['group' => 'system_mail', 'label' => 'Provider Preset', 'help' => 'amazon_ses, postmark, resend, brevo, custom_smtp', 'type' => 'string'],
            'system.mail.host' => ['group' => 'system_mail', 'label' => 'SMTP Host', 'help' => 'e.g. smtp.postmarkapp.com or email-smtp.us-east-1.amazonaws.com', 'type' => 'string'],
            'system.mail.port' => ['group' => 'system_mail', 'label' => 'SMTP Port', 'help' => '587, 465, or 25', 'type' => 'int'],
            'system.mail.encryption' => ['group' => 'system_mail', 'label' => 'Encryption', 'help' => 'tls, ssl, or none', 'type' => 'string'],
            'system.mail.username' => ['group' => 'system_mail', 'label' => 'SMTP Username', 'help' => 'Username or access key ID', 'type' => 'string'],
            'system.mail.password' => ['group' => 'system_mail', 'label' => 'SMTP Password', 'help' => 'SMTP password or secret access key. Encrypted at rest.', 'type' => 'secret'],
            'system.mail.from_address' => ['group' => 'system_mail', 'label' => 'System From Address', 'help' => 'e.g. notifications@elitesender.app', 'type' => 'string'],
            'system.mail.from_name' => ['group' => 'system_mail', 'label' => 'System From Name', 'help' => 'e.g. EliteSender System', 'type' => 'string'],

            // ── Advanced SEO, AEO & AI Visibility ──────────────────────────
            'seo.meta_title' => ['group' => 'seo', 'label' => 'Default Meta Title', 'help' => 'Headline for browser tabs and search engine cards', 'type' => 'string'],
            'seo.meta_description' => ['group' => 'seo', 'label' => 'Default Meta Description', 'help' => 'Truthful 150-160 character overview for SERPs and social crawlers', 'type' => 'string'],
            'seo.keywords' => ['group' => 'seo', 'label' => 'Target SEO & Competitor Keywords', 'help' => 'Comma-separated keywords (e.g. BYO-SMTP, Amazon SES newsletter, Mailchimp alternative, Klaviyo alternative)', 'type' => 'string'],
            'seo.og_image' => ['group' => 'seo', 'label' => 'Open Graph Social Card Image URL', 'help' => 'Public 1200x630px image URL for Twitter/X, LinkedIn, Slack embeds', 'type' => 'string'],
            'seo.twitter_handle' => ['group' => 'seo', 'label' => 'Twitter / X Handle', 'help' => 'e.g. @EliteSenderApp', 'type' => 'string'],
            'seo.indexing_enabled' => ['group' => 'seo', 'label' => 'Allow Search Engine Indexing', 'help' => 'Master switch. When off, renders noindex, nofollow on all public pages.', 'type' => 'bool'],
            'seo.llm_indexing_enabled' => ['group' => 'seo', 'label' => 'Enable LLM AI Crawlers (/llms.txt)', 'help' => 'Allows Perplexity, ChatGPT, Claude, and Gemini to index markdown specs.', 'type' => 'bool'],
            'seo.canonical_domain' => ['group' => 'seo', 'label' => 'Canonical Website URL', 'help' => 'e.g. https://elitesender.app', 'type' => 'string'],

            // ── Ambassador & Referral Rewards ──────────────────────────────
            'affiliate.enabled' => ['group' => 'affiliate', 'label' => 'Enable Ambassador & Referral Program', 'help' => 'Master switch for customer referral links, gamification and commissions.', 'type' => 'bool'],
            'affiliate.commission_rate' => ['group' => 'affiliate', 'label' => 'Recurring Commission Rate (%)', 'help' => 'Default recurring share (e.g. 20 for 20%). Admin editable.', 'type' => 'int'],
            'affiliate.cookie_days' => ['group' => 'affiliate', 'label' => 'Attribution Cookie Window (Days)', 'help' => 'How long visitor referral tracking cookie persists (default: 60).', 'type' => 'int'],
            'affiliate.min_payout_amount' => ['group' => 'affiliate', 'label' => 'Minimum Cash Payout Ceiling (USD)', 'help' => 'Minimum accumulated commission required before cash payout request (default: 50 for $50).', 'type' => 'int'],
            'affiliate.signup_bonus_sends' => ['group' => 'affiliate', 'label' => 'Referred Signup Bonus Sends', 'help' => 'Free monthly send allowance added when referred friend signs up (default: 1000).', 'type' => 'int'],
            'affiliate.signup_bonus_ai' => ['group' => 'affiliate', 'label' => 'Referred Signup Bonus AI Checks', 'help' => 'Free AI deliverability optimizations added upon signup (default: 5).', 'type' => 'int'],
            'affiliate.milestone_relay_sends' => ['group' => 'affiliate', 'label' => 'Relay Verification Milestone Bonus Sends', 'help' => 'Awarded when workspace passes SPF/DKIM/DMARC on 1st relay (default: 500).', 'type' => 'int'],
            'affiliate.milestone_first_campaign_ai' => ['group' => 'affiliate', 'label' => 'First Campaign Milestone Bonus AI Checks', 'help' => 'Awarded when 1st campaign delivers successfully (default: 10).', 'type' => 'int'],
        ];
    }

    /** @return array<string, string> */
    public static function groups(): array
    {
        return [
            'platform' => 'Platform',
            'system_mail' => 'System Transactional Email',
            'seo' => 'SEO, AEO & AI Visibility',
            'affiliate' => 'Ambassador & Referral Rewards',
            'billing' => 'Billing rules',
            'paystack' => 'Paystack',
            'stripe' => 'Stripe',
            'bank' => 'Bank transfer',
            'ai' => 'AI Deliverability Copilot',
        ];
    }

    /**
     * Read an override, falling back to the compiled config.
     *
     * Never throws: a malformed row returns the config value instead of
     * bringing down every request that touches it.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $overrides = $this->all();

        if (! array_key_exists($key, $overrides)) {
            return config($key, $default);
        }

        return $overrides[$key] ?? config($key, $default);
    }

    /**
     * Static accessor for platform settings.
     */
    public static function value(string $key, mixed $default = null): mixed
    {
        return app(self::class)->get($key, $default);
    }

    /** @param array<string, mixed> $values */
    public function put(array $values): void
    {
        $schema = self::schema();

        foreach ($values as $key => $value) {
            if (! isset($schema[$key])) {
                continue; // never persist a key nothing reads
            }

            $type = $schema[$key]['type'];

            // An empty secret means "leave it alone", never "erase it" —
            // masked fields always post blank.
            if ($type === 'secret' && ($value === null || $value === '')) {
                continue;
            }

            // Same for a list. The settings form posts every field it
            // renders, so a blank currencies box would otherwise store an
            // empty array and silently stop the gateway supporting anything
            // at all. Clearing one is what the reset action is for.
            if ($type === 'list' && self::parseList($value) === []) {
                continue;
            }

            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $this->encode($value, $type),
                    'type' => $type,
                    'group' => $schema[$key]['group'],
                    'is_secret' => $type === 'secret',
                ],
            );
        }

        $this->flush();
    }

    public function forget(string $key): void
    {
        Setting::whereKey($key)->delete();
        $this->flush();
    }

    /**
     * All overrides, decoded.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function (): array {
            $decoded = [];

            try {
                foreach (Setting::all() as $setting) {
                    $decoded[$setting->key] = $this->decode($setting->getRawOriginal('value'), $setting->type);
                }
            } catch (Throwable) {
                return [];
            }

            return $decoded;
        });
    }

    /**
     * Values for the settings form: secrets become a masked preview so an
     * operator can confirm *which* key is installed without it being readable
     * over someone's shoulder or in a screenshot.
     *
     * @return array<string, mixed>
     */
    public function forDisplay(): array
    {
        $display = [];

        foreach (self::schema() as $key => $meta) {
            $value = $this->get($key);

            $display[$key] = match ($meta['type']) {
                'secret' => ['set' => filled($value), 'preview' => $this->mask((string) $value)],
                'list' => implode(', ', (array) ($value ?? [])),
                default => $value,
            };
        }

        return $display;
    }

    /** Push every override into the live config for this request. */
    public function apply(): void
    {
        $overrides = $this->all();

        if ($overrides === []) {
            return;
        }

        config($overrides);
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function encode(mixed $value, string $type): ?string
    {
        return match ($type) {
            'bool' => $value ? '1' : '0',
            'int' => (string) (int) $value,
            // Stored as JSON so `config()` receives a real array: a
            // comma-separated string would silently fail every
            // `in_array()` check that reads it.
            'list' => json_encode(self::parseList($value)),
            'json' => json_encode($value),
            'secret' => Crypt::encryptString((string) $value),
            default => $value === null ? null : (string) $value,
        };
    }

    private function decode(?string $raw, string $type): mixed
    {
        if ($raw === null) {
            return null;
        }

        try {
            return match ($type) {
                'bool' => $raw === '1',
                'int' => (int) $raw,
                'list' => is_array($decoded = json_decode($raw, true)) ? $decoded : [],
                'json' => json_decode($raw, true),
                'secret' => Crypt::decryptString($raw),
                default => $raw,
            };
        } catch (Throwable) {
            // A secret encrypted under a rotated APP_KEY is unreadable. Falling
            // back to config beats a fatal on every request.
            return null;
        }
    }

    /**
     * Split operator input into a clean, upper-cased list.
     *
     * @return list<string>
     */
    public static function parseList(mixed $value): array
    {
        if (is_array($value)) {
            $parts = $value;
        } else {
            $parts = explode(',', (string) $value);
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($part) => strtoupper(trim((string) $part)),
            $parts,
        ), static fn (string $part) => $part !== '')));
    }

    private function mask(string $value): string
    {
        if ($value === '') {
            return '';
        }

        return mb_strlen($value) <= 8
            ? str_repeat('•', mb_strlen($value))
            : mb_substr($value, 0, 4).str_repeat('•', 12).mb_substr($value, -4);
    }
}
