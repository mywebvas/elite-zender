<?php

namespace App\Models;

use App\Tenancy\HasUuid7;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An individual milestone, bonus quota or commission reward.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string|null $source_tenant_id
 * @property string $type
 * @property string $currency
 * @property int $amount
 * @property string $status
 * @property string $reason
 * @property array<string, mixed>|null $metadata
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class AffiliateReward extends Model
{
    /** @use HasFactory<\Database\Factories\AffiliateRewardFactory> */
    use HasFactory, HasUuid7;

    public const TYPE_INVOICE_CREDIT = 'invoice_credit';

    public const TYPE_BONUS_SENDS = 'bonus_sends';

    public const TYPE_BONUS_AI = 'bonus_ai';

    public const TYPE_CASH_COMMISSION = 'cash_commission';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPLIED = 'applied';

    public const STATUS_PAID = 'paid';

    public const STATUS_REJECTED = 'rejected';

    /** @var list<string> */
    protected $fillable = [
        'tenant_id',
        'source_tenant_id',
        'type',
        'currency',
        'amount',
        'status',
        'reason',
        'metadata',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'amount' => 'integer',
        'metadata' => 'array',
    ];

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Tenant, $this> */
    public function sourceTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'source_tenant_id');
    }
}
