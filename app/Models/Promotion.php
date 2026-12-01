<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    use HasFactory;

    public const TYPE_GENERAL = 'general';
    public const TYPE_WEEKLY = 'weekly';
    public const TYPE_MONTHLY = 'monthly';
    public const TYPE_EARLY_BIRD = 'early_bird';
    public const TYPE_SEASONAL = 'seasonal';

    public const WEEKLY_MINIMUM_NIGHTS = 7;

    public const MONTHLY_MINIMUM_NIGHTS = 28;

    public const TYPES = [
        self::TYPE_GENERAL,
        self::TYPE_WEEKLY,
        self::TYPE_MONTHLY,
        self::TYPE_EARLY_BIRD,
        self::TYPE_SEASONAL,
    ];

    public const COUPON_TYPES = [
        self::TYPE_GENERAL,
        self::TYPE_WEEKLY,
        self::TYPE_MONTHLY,
        self::TYPE_EARLY_BIRD,
    ];

    public const METHOD_CODE = 'code';
    public const METHOD_AUTOMATIC = 'automatic';

    public const APPLICATION_METHODS = [
        self::METHOD_CODE,
        self::METHOD_AUTOMATIC,
    ];

    public const DISCOUNT_PERCENTAGE = 'percentage';
    public const DISCOUNT_FIXED = 'fixed';

    public const DISCOUNT_TYPES = [
        self::DISCOUNT_PERCENTAGE,
        self::DISCOUNT_FIXED,
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAUSED = 'paused';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_ACTIVE,
        self::STATUS_PAUSED,
    ];

    protected $fillable = [
        'host_id',
        'property_id',
        'name',
        'code',
        'promotion_type',
        'season',
        'application_method',
        'discount_type',
        'discount_value',
        'minimum_nights',
        'minimum_subtotal',
        'minimum_advance_days',
        'starts_at',
        'ends_at',
        'usage_limit',
        'per_guest_limit',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'minimum_nights' => 'integer',
            'minimum_subtotal' => 'decimal:2',
            'minimum_advance_days' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'usage_limit' => 'integer',
            'per_guest_limit' => 'integer',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(PromotionRedemption::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeForProperty(Builder $query, int $propertyId): Builder
    {
        return $query->where('property_id', $propertyId);
    }

    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_ACTIVE)
            ->where(function (Builder $query): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_ACTIVE)
            ->where('starts_at', '>', now());
    }

    public function getDerivedStatusAttribute(): string
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return $this->status;
        }

        if ($this->ends_at?->isPast()) {
            return 'expired';
        }

        if ($this->starts_at?->isFuture()) {
            return 'scheduled';
        }

        return self::STATUS_ACTIVE;
    }
}
