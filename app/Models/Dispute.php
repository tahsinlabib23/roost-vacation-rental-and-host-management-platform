<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dispute extends Model
{
    use HasFactory;

    public const CATEGORY_DAMAGE_CLAIM = 'damage_claim';
    public const CATEGORY_GUEST_COMPLAINT = 'guest_complaint';
    public const CATEGORY_LISTING_MISREPRESENTATION = 'listing_misrepresentation';
    public const CATEGORY_CLEANLINESS_SAFETY = 'cleanliness_safety';
    public const CATEGORY_BILLING_REFUND = 'billing_refund';
    public const CATEGORY_HOUSE_RULES = 'house_rules';

    public const CATEGORIES = [
        self::CATEGORY_DAMAGE_CLAIM => 'Damage claim',
        self::CATEGORY_GUEST_COMPLAINT => 'Guest complaint',
        self::CATEGORY_LISTING_MISREPRESENTATION => 'Listing misrepresentation',
        self::CATEGORY_CLEANLINESS_SAFETY => 'Cleanliness or safety issue',
        self::CATEGORY_BILLING_REFUND => 'Billing or refund dispute',
        self::CATEGORY_HOUSE_RULES => 'House rules violation',
    ];

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_URGENT = 'urgent';

    public const PRIORITIES = [
        self::PRIORITY_LOW => 'Low',
        self::PRIORITY_NORMAL => 'Normal',
        self::PRIORITY_HIGH => 'High',
        self::PRIORITY_URGENT => 'Urgent',
    ];

    public const STATUS_OPEN = 'open';
    public const STATUS_AWAITING_RESPONSE = 'awaiting_response';
    public const STATUS_UNDER_MEDIATION = 'under_mediation';
    public const STATUS_RESOLVED_GUEST = 'resolved_guest';
    public const STATUS_RESOLVED_HOST = 'resolved_host';
    public const STATUS_RESOLVED_SPLIT = 'resolved_split';
    public const STATUS_DISMISSED = 'dismissed';

    public const OPEN_STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_AWAITING_RESPONSE,
        self::STATUS_UNDER_MEDIATION,
    ];

    public const RESOLVED_STATUSES = [
        self::STATUS_RESOLVED_GUEST,
        self::STATUS_RESOLVED_HOST,
        self::STATUS_RESOLVED_SPLIT,
        self::STATUS_DISMISSED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_OPEN => 'Open',
        self::STATUS_AWAITING_RESPONSE => 'Awaiting response',
        self::STATUS_UNDER_MEDIATION => 'Under mediation',
        self::STATUS_RESOLVED_GUEST => 'Resolved (guest favored)',
        self::STATUS_RESOLVED_HOST => 'Resolved (host favored)',
        self::STATUS_RESOLVED_SPLIT => 'Resolved (split settlement)',
        self::STATUS_DISMISSED => 'Dismissed',
    ];

    public const RESOLUTION_OUTCOMES = [
        self::STATUS_RESOLVED_GUEST => 'Resolve in favor of guest',
        self::STATUS_RESOLVED_HOST => 'Resolve in favor of host',
        self::STATUS_RESOLVED_SPLIT => 'Split settlement',
        self::STATUS_DISMISSED => 'Dismiss case',
    ];

    protected $fillable = [
        'reference_code',
        'booking_id',
        'property_id',
        'security_deposit_id',
        'opened_by_id',
        'against_user_id',
        'assigned_admin_id',
        'category',
        'priority',
        'status',
        'subject',
        'description',
        'requested_amount',
        'approved_amount',
        'resolution_summary',
        'escalated_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'escalated_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function securityDeposit(): BelongsTo
    {
        return $this->belongsTo(SecurityDeposit::class);
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by_id');
    }

    public function againstUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'against_user_id');
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_admin_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(DisputeMessage::class)->orderBy('created_at')->orderBy('id');
    }

    public function publicMessages(): HasMany
    {
        return $this->messages()->where('is_internal', false);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->whereIn('status', self::RESOLVED_STATUSES);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function isResolved(): bool
    {
        return in_array($this->status, self::RESOLVED_STATUSES, true);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucwords(str_replace('_', ' ', $this->status));
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucwords(str_replace('_', ' ', $this->category));
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? ucfirst($this->priority);
    }
}
