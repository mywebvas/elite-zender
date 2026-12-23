<?php

namespace App\Models;

use App\Tenancy\HasUuid7;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Tenant root entity. Row-scoped models belong to exactly one tenant.
 *
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property array<string, mixed>|null $settings
 * @property string $status
 * @property string|null $referral_code
 * @property string|null $referred_by_tenant_id
 * @property int $invoice_credit_usd
 * @property int $invoice_credit_ngn
 * @property int $bonus_emails_per_month
 * @property int $bonus_ai_checks
 */
class Tenant extends Model
{
    /** @use HasFactory<\Database\Factories\TenantFactory> */
    use HasFactory, HasUuid7, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'settings',
        'status',
        'referral_code',
        'referred_by_tenant_id',
        'invoice_credit_usd',
        'invoice_credit_ngn',
        'bonus_emails_per_month',
        'bonus_ai_checks',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $tenant): void {
            $tenant->referral_code ??= self::generateUniqueReferralCode();
        });
    }

    public static function generateUniqueReferralCode(): string
    {
        do {
            $code = 'ES-'.strtoupper(Str::random(6));
        } while (self::withoutGlobalScopes()->where('referral_code', $code)->exists());

        return $code;
    }

    public function generateReferralCode(): string
    {
        return self::generateUniqueReferralCode();
    }

    /** @return BelongsTo<Tenant, $this> */
    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by_tenant_id');
    }

    /** @return HasMany<AffiliateReferral, $this> */
    public function affiliateReferrals(): HasMany
    {
        return $this->hasMany(AffiliateReferral::class, 'referrer_tenant_id');
    }

    /** @return HasMany<AffiliateReferral, $this> */
    public function referrals(): HasMany
    {
        return $this->affiliateReferrals();
    }

    /** @return HasMany<AffiliateReward, $this> */
    public function affiliateRewards(): HasMany
    {
        return $this->hasMany(AffiliateReward::class);
    }

    /** @return HasMany<SmtpAccount, $this> */
    public function smtpAccounts(): HasMany
    {
        return $this->hasMany(SmtpAccount::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Campaign, $this> */
    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    /**
     * Short, stable cache/Redis namespace for this tenant.
     * See docs/README.md decision #6 (per-tenant key prefix).
     */
    public function keyPrefix(): string
    {
        return 't:'.substr(str_replace('-', '', (string) $this->getKey()), 0, 12).':';
    }

    /** Read a namespaced setting with a default. */
    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings ?? [], $key, $default);
    }

    /** The workspace's reporting timezone (used for daily quota resets). */
    public function timezone(): string
    {
        $tz = $this->setting('timezone');

        return is_string($tz) && $tz !== '' ? $tz : (string) config('app.timezone', 'UTC');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'invoice_credit_usd' => 'integer',
            'invoice_credit_ngn' => 'integer',
            'bonus_emails_per_month' => 'integer',
            'bonus_ai_checks' => 'integer',
        ];
    }
}
