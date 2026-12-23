<?php

namespace App\Models;

use App\Tenancy\Auditable;
use App\Tenancy\HasTenant;
use App\Tenancy\HasUuid7;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * An outbound webhook subscription endpoint.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $url
 * @property string $secret
 * @property list<string> $events
 * @property bool $is_active
 * @property int $failure_count
 * @property \Illuminate\Support\Carbon|null $last_called_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class WebhookEndpoint extends Model
{
    /** @use HasFactory<\Database\Factories\WebhookEndpointFactory> */
    use Auditable, HasFactory, HasTenant, HasUuid7;

    public const EVENT_CAMPAIGN_STARTED = 'campaign.started';

    public const EVENT_CAMPAIGN_COMPLETED = 'campaign.completed';

    public const EVENT_EMAIL_SENT = 'email.sent';

    public const EVENT_EMAIL_OPENED = 'email.opened';

    public const EVENT_EMAIL_CLICKED = 'email.clicked';

    public const EVENT_BOUNCE_HARD = 'bounce.hard';

    public const EVENT_BOUNCE_SOFT = 'bounce.soft';

    public const EVENT_COMPLAINT_SPAM = 'complaint.spam';

    public const EVENT_CONTACT_CREATED = 'contact.created';

    public const EVENT_CONTACT_UNSUBSCRIBED = 'contact.unsubscribed';

    public const EVENT_CONTACT_SUPPRESSED = 'contact.suppressed';

    public const EVENT_LEAD_CAPTURED = 'lead.captured';

    public const EVENT_PING = 'ping';

    /** @var array<string, string> */
    public const AVAILABLE_EVENTS = [
        self::EVENT_CAMPAIGN_STARTED => 'Campaign Dispatch Started',
        self::EVENT_CAMPAIGN_COMPLETED => 'Campaign Sending Completed',
        self::EVENT_EMAIL_SENT => 'Email Dispatched via Relay',
        self::EVENT_EMAIL_OPENED => 'Email Opened (Tracking Pixel)',
        self::EVENT_EMAIL_CLICKED => 'Email Link Clicked',
        self::EVENT_BOUNCE_HARD => 'Hard Bounce Recorded',
        self::EVENT_BOUNCE_SOFT => 'Soft Bounce Recorded',
        self::EVENT_COMPLAINT_SPAM => 'Spam / Abuse Complaint Registered',
        self::EVENT_CONTACT_CREATED => 'Contact Created',
        self::EVENT_CONTACT_UNSUBSCRIBED => 'Contact Unsubscribed',
        self::EVENT_CONTACT_SUPPRESSED => 'Contact Added to Suppression List',
        self::EVENT_LEAD_CAPTURED => 'Lead Captured (Form Submission)',
    ];

    /** @var list<string> */
    protected $fillable = [
        'tenant_id',
        'url',
        'secret',
        'events',
        'is_active',
        'failure_count',
        'last_called_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'events' => 'array',
        'is_active' => 'boolean',
        'failure_count' => 'integer',
        'last_called_at' => 'datetime',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_active' => true,
        'failure_count' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $endpoint): void {
            $endpoint->secret ??= 'whsec_'.Str::random(40);
        });
    }

    public function isSubscribedTo(string $event): bool
    {
        if ($event === self::EVENT_PING) {
            return true;
        }

        $events = (array) ($this->events ?? []);

        return in_array('*', $events, true) || in_array($event, $events, true);
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
