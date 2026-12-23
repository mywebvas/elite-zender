<?php

namespace App\Models;

use App\Tenancy\Auditable;
use App\Tenancy\HasTenant;
use App\Tenancy\HasUuid7;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A tenant's outbound SMTP relay.
 *
 * The password column is encrypted by the `encrypted` cast — never encrypt it
 * again at the call site or the relay will be handed ciphertext.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $name
 * @property string $host
 * @property int $port
 * @property string|null $username
 * @property string|null $password
 * @property string $encryption
 * @property string $from_email
 * @property string $from_name
 * @property int $daily_limit
 * @property bool $is_warmup
 * @property int $warmup_day
 * @property int|null $max_rate_per_second
 * @property int $sent_today
 * @property int $health_score
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $last_checked_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static> sendable()
 */
class SmtpAccount extends Model
{
    /** @use HasFactory<\Database\Factories\SmtpAccountFactory> */
    use Auditable, HasFactory, HasTenant, HasUuid7, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_ERROR = 'error';

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'name', 'host', 'port', 'username', 'password',
        'encryption', 'from_email', 'from_name', 'daily_limit',
        'is_warmup', 'warmup_day', 'max_rate_per_second',
        'sent_today', 'health_score', 'status', 'last_checked_at',
    ];

    /** @var list<string> */
    protected $hidden = ['password'];

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Relays that may still send right now: active and under their daily cap.
     *
     * @param  Builder<SmtpAccount>  $query
     * @return Builder<SmtpAccount>
     */
    public function scopeSendable(Builder $query): Builder
    {
        $query->where('status', self::STATUS_ACTIVE);
        $query->whereColumn('sent_today', '<', 'daily_limit');

        return $query;
    }

    /**
     * Compute the daily sending limit.
     * When warm-up mode is enabled, follows an industry-standard sigmoid curve:
     * Day 1: 50 | Day 2: 100 | Day 3: 200 | Day 4: 400 | Day 5: 750
     * Day 6: 1,200 | Day 7: 2,000 | Day 8: 3,500 | Day 9: 5,000
     * Day 10+: 5,000 + (day - 9) * 1,000, capped at configured daily_limit.
     */
    public function effectiveDailyLimit(): int
    {
        if (! $this->is_warmup) {
            return $this->daily_limit;
        }

        $schedule = [
            1 => 50,
            2 => 100,
            3 => 200,
            4 => 400,
            5 => 750,
            6 => 1200,
            7 => 2000,
            8 => 3500,
            9 => 5000,
        ];

        $day = max(1, $this->warmup_day);
        $warmupCap = $schedule[$day] ?? (5000 + (($day - 9) * 1000));

        return $this->daily_limit > 0 ? min($this->daily_limit, $warmupCap) : $warmupCap;
    }

    /** Remaining sends before this relay hits its effective daily cap. */
    public function remainingQuotaToday(): int
    {
        return max(0, $this->effectiveDailyLimit() - $this->sent_today);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'daily_limit' => 'integer',
            'is_warmup' => 'boolean',
            'warmup_day' => 'integer',
            'max_rate_per_second' => 'integer',
            'sent_today' => 'integer',
            'health_score' => 'integer',
            'last_checked_at' => 'datetime',
            'password' => 'encrypted',
        ];
    }
}
