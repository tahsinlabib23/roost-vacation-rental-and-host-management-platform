<?php

namespace App\Models;

use App\Services\CancellationPolicySnapshot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class Booking extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REJECTED = 'rejected';

    public const CANCELLATION_GUEST = 'guest_cancelled';
    public const CANCELLATION_WITHDRAWN = 'guest_withdrawn';
    public const CANCELLATION_EXPIRED = 'request_expired';
    public const CANCELLATION_LEGACY = 'legacy_cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_COMPLETED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'property_id',
        'guest_id',
        'check_in',
        'check_out',
        'guest_count',
        'subtotal',
        'discount_amount',
        'total_amount',
        'status',
        'guest_message',
        'confirmed_at',
        'decided_at',
        'decline_reason',
        'expires_at',
        'cancellation_type',
    ];

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'guest_count' => 'integer',
            'confirmed_at' => 'datetime',
            'decided_at' => 'datetime',
            'expires_at' => 'datetime',
            'cancellation_policy_snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            $property = $booking->property;
            $booking->cancellation_policy_snapshot = app(CancellationPolicySnapshot::class)
                ->forProperty($property, $booking->check_in);
        });

        static::updating(function (Booking $booking): void {
            if ($booking->isDirty('cancellation_policy_snapshot')) {
                throw new LogicException('A booked cancellation policy cannot be changed.');
            }
        });
    }

    public function cancellation(): HasOne
    {
        return $this->hasOne(BookingCancellation::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guest_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function promotionRedemption(): HasOne
    {
        return $this->hasOne(PromotionRedemption::class);
    }

    public function accessCodes(): HasMany
    {
        return $this->hasMany(AccessCode::class);
    }

    /** The newest code, whatever its state. Older ones are always revoked. */
    public function accessCode(): HasOne
    {
        return $this->hasOne(AccessCode::class)->latestOfMany();
    }

    /** The cleaning after this stay. */
    public function cleaningTask(): HasOne
    {
        return $this->hasOne(CleaningTask::class);
    }

    /** Automatic reminders already handled for this stay. */
    public function stayReminders(): HasMany
    {
        return $this->hasMany(StayReminder::class);
    }

    /** Search only within the caller's booking query, preserving ownership filters. */
    public function scopeSearchStay(Builder $query, string $search): Builder
    {
        if ($search === '') {
            return $query;
        }

        // Treat user-entered SQL wildcard characters as literal text.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        return $query->whereHas('property', fn (Builder $property) => $property
            ->where(fn (Builder $match) => $match
                ->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('host', fn (Builder $host) => $host
                    ->whereRaw("email LIKE ? ESCAPE '!'", [$pattern]))));
    }

    /** Requests and stays the guest still has ahead of them, or is in now. */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [self::STATUS_PENDING, self::STATUS_CONFIRMED])
            ->whereDate('check_out', '>=', today()->toDateString());
    }

    /** Everything that is not current. */
    public function scopePast(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->whereNotIn('status', [self::STATUS_PENDING, self::STATUS_CONFIRMED])
            ->orWhereDate('check_out', '<', today()->toDateString()));
    }

    /** Requests the host did not answer in time. */
    public function scopeOverdueRequests(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)->where('expires_at', '<=', now());
    }

    /** Confirmed stays and open requests: the bookings that keep nights unavailable. */
    public function scopeHoldingDates(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->where('status', self::STATUS_CONFIRMED)
            ->orWhere(fn (Builder $query) => $query
                ->where('status', self::STATUS_PENDING)
                ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))));
    }

    /** True while the host can still answer this request. */
    public function getAwaitsAnswerAttribute(): bool
    {
        return $this->status === self::STATUS_PENDING && ! $this->expires_at?->isPast();
    }

    /** Hosts can complete a confirmed stay from its check-out date. */
    public function getCanBeCompletedAttribute(): bool
    {
        return $this->status === self::STATUS_CONFIRMED && $this->check_out->lte(today());
    }

    public function getNightsAttribute(): int
    {
        return (int) $this->check_in->diffInDays($this->check_out);
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->status !== self::STATUS_CANCELLED) {
            return ucfirst($this->status);
        }

        return match ($this->cancellation_type) {
            self::CANCELLATION_GUEST => 'Cancelled by guest',
            self::CANCELLATION_WITHDRAWN => 'Request withdrawn',
            self::CANCELLATION_EXPIRED => 'Request expired',
            default => 'Cancelled',
        };
    }

    /** True when the request was cancelled because its answer deadline passed. */
    public function getRequestExpiredAttribute(): bool
    {
        if ($this->cancellation_type !== null) {
            return $this->status === self::STATUS_CANCELLED
                && $this->cancellation_type === self::CANCELLATION_EXPIRED;
        }

        return $this->status === self::STATUS_CANCELLED
            && $this->confirmed_at === null
            && $this->expires_at !== null
            && $this->updated_at->gte($this->expires_at);
    }

    public function securityDeposit(): HasOne
    {
        return $this->hasOne(SecurityDeposit::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(HostLedgerEntry::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class);
    }
}
