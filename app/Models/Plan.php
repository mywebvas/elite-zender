<?php

namespace App\Models;

use App\Tenancy\HasUuid7;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A billable tier. Not tenant-scoped — plans are platform-wide.
 *
 * @property string $id
 * @property string $code
 * @property string $name
 * @property int|null $price_ngn minor units (kobo)
 * @property int|null $price_usd minor units (cents)
 * @property array<string, int|null>|null $limits
 * @property bool $is_active
 * @property bool $is_public
 *
 * @method static Builder<static> active()
 * @method static Builder<static> public()
 * @method static Builder<static> query()
 */
class Plan extends Model
{
    /** @use HasFactory<\Database\Factories\PlanFactory> */
    use HasFactory, HasUuid7;

    /** @var list<string> */
    protected $fillable = [
        'code', 'name', 'description', 'price_ngn', 'price_usd', 'interval',
        'limits', 'features', 'is_active', 'is_public', 'sort_order',
    ];

    /** A quoted plan has no self-service price. */
    public function isQuoteOnly(): bool
    {
        return $this->price_ngn === null && $this->price_usd === null;
    }

    public function isFree(): bool
    {
        return $this->price_ngn === 0 && $this->price_usd === 0;
    }

    /** Price in minor units for a currency, or null when quote-only. */
    public function priceFor(string $currency): ?int
    {
        return match (strtoupper($currency)) {
            'NGN' => $this->price_ngn,
            default => $this->price_usd,
        };
    }

    /**
     * Annual discount percentage configured for this plan (default: 20%).
     */
    public function annualDiscountPercent(): int
    {
        return (int) (($this->features ?? [])['annual_discount_percent'] ?? 20);
    }

    /**
     * Price in minor units for an annual subscription (12 months with discount applied or explicit rate).
     */
    public function annualPriceFor(string $currency): ?int
    {
        $currencyKey = 'annual_price_'.strtolower($currency);
        $explicit = ($this->features ?? [])[$currencyKey] ?? null;

        if ($explicit !== null && $explicit !== '') {
            return (int) $explicit;
        }

        $monthly = $this->priceFor($currency);

        if ($monthly === null) {
            return null;
        }

        if ($monthly === 0) {
            return 0;
        }

        $discount = $this->annualDiscountPercent();

        return (int) round($monthly * 12 * (1 - ($discount / 100)));
    }

    /**
     * Monthly equivalent price in minor units when billed annually or monthly.
     */
    public function monthlyEquivalentFor(string $currency, string $interval = 'monthly'): ?int
    {
        if (in_array(strtolower($interval), ['yearly', 'annual', 'annually'], true)) {
            $annual = $this->annualPriceFor($currency);

            return $annual === null ? null : (int) round($annual / 12);
        }

        return $this->priceFor($currency);
    }

    /**
     * A limit value. `null` means unlimited — callers must distinguish that
     * from 0, which means "none allowed".
     */
    public function limit(string $key): ?int
    {
        $value = ($this->limits ?? [])[$key] ?? null;

        return $value === null ? null : (int) $value;
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @param  Builder<Plan>  $query
     * @return Builder<Plan>
     */
    public function scopeActive(Builder $query): Builder
    {
        $query->where('is_active', true);

        return $query;
    }

    /**
     * Plans a customer may self-serve: listed publicly *and* still sold.
     *
     * @param  Builder<Plan>  $query
     * @return Builder<Plan>
     */
    public function scopePublic(Builder $query): Builder
    {
        $query->where('is_public', true)->where('is_active', true);

        return $query;
    }

    /**
     * Check if a feature is enabled for this plan.
     */
    public function hasFeature(string $feature): bool
    {
        return (bool) ($this->features[$feature] ?? false);
    }

    /**
     * AI tier level configured for this plan ('none', 'low', 'medium', 'high', 'extra_high', 'unlimited').
     */
    public function aiLevel(): string
    {
        if (! $this->hasFeature('ai_deliverability')) {
            return 'none';
        }

        return (string) (($this->features ?? [])['ai_level'] ?? 'medium');
    }

    /**
     * Whether this plan allows BYOK (Bring Your Own Key).
     */
    public function allowsByok(): bool
    {
        return (bool) (($this->features ?? [])['ai_byok'] ?? false);
    }

    public function automationsMax(): ?int
    {
        return $this->limit('automations_max');
    }

    public function automationStepsMax(): ?int
    {
        return $this->limit('automation_steps_max');
    }

    public function webhooksMax(): ?int
    {
        return $this->limit('webhooks_max');
    }

    public function apiTokensMax(): ?int
    {
        return $this->limit('api_tokens_max');
    }

    public function leadFormsMax(): ?int
    {
        return $this->limit('lead_forms_max');
    }

    public function csvMaxRows(): ?int
    {
        return $this->limit('csv_max_rows');
    }

    public function trackingDomainsMax(): ?int
    {
        return $this->limit('tracking_domains_max');
    }

    public function allowsAutomationWebhooks(): bool
    {
        return $this->hasFeature('automation_webhooks');
    }

    public function allowsWhiteLabel(): bool
    {
        return $this->hasFeature('white_label_forms');
    }

    public function allowsSmtpSmartRouting(): bool
    {
        return $this->hasFeature('smtp_smart_routing');
    }

    public function allowsSmtpWarmup(): bool
    {
        return $this->hasFeature('smtp_warmup_schedules');
    }

    public function allowsImapBounceListener(): bool
    {
        return $this->hasFeature('imap_bounce_listener');
    }

    public function allowsMppFiltering(): bool
    {
        return $this->hasFeature('mpp_filtering');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price_ngn' => 'integer',
            'price_usd' => 'integer',
            'limits' => 'array',
            'features' => 'array',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
