<?php

namespace App\Models;

use App\Tenancy\HasUuid7;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Enterprise & high-volume prospective customer inquiry.
 *
 * @property string $id
 * @property string|null $tenant_id
 * @property string $name
 * @property string $email
 * @property string|null $company
 * @property string|null $phone
 * @property string $estimated_volume
 * @property string|null $primary_need
 * @property string|null $message
 * @property string $status
 * @property string|null $ip_address
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class EnterpriseInquiry extends Model
{
    /** @use HasFactory<\Database\Factories\EnterpriseInquiryFactory> */
    use HasFactory, HasUuid7;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_CLOSED = 'closed';

    /** @var list<string> */
    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'company',
        'phone',
        'estimated_volume',
        'primary_need',
        'message',
        'status',
        'ip_address',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
