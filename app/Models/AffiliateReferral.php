<?php

namespace App\Models;

use App\Tenancy\HasUuid7;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A referral relationship between two workspaces.
 *
 * @property string $id
 * @property string $referrer_tenant_id
 * @property string $referred_tenant_id
 * @property string $referral_code
 * @property string $status
 * @property int $total_commission_usd
 * @property int $total_commission_ngn
 * @property \Illuminate\Support\Carbon|null $last_converted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class AffiliateReferral extends Model
{
    /** @use HasFactory<\Database\Factories\AffiliateReferralFactory> */
    use HasFactory, HasUuid7;

    public const STATUS_LEAD = 'lead';

    public const STATUS_ACTIVE_FREE = 'active_free';

    public const STATUS_SUBSCRIBED_PAID = 'subscribed_paid';

    public const STATUS_CHURNED = 'churned';

    /** @var list<string> */
    protected $fillable = [
        'referrer_tenant_id',
        'referred_tenant_id',
        'referral_code',
        'status',
        'total_commission_usd',
        'total_commission_ngn',
        'last_converted_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'total_commission_usd' => 'integer',
        'total_commission_ngn' => 'integer',
        'last_converted_at' => 'datetime',
    ];

    /** @return BelongsTo<Tenant, $this> */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'referrer_tenant_id');
    }

    /** @return BelongsTo<Tenant, $this> */
    public function referred(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'referred_tenant_id');
    }
}
