<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SecurityDeposit extends Model
{
    use HasFactory;

    public const STATUS_HELD = 'held';
    public const STATUS_RELEASED = 'released';
    public const STATUS_CLAIM_PENDING = 'claim_pending';
    public const STATUS_PARTIALLY_CAPTURED = 'partially_captured';
    public const STATUS_CAPTURED = 'captured';
    public const STATUS_DISPUTED = 'disputed';
    public const STATUS_RESOLVED = 'resolved';

    protected $fillable = [
        'booking_id',
        'property_id',
        'guest_id',
        'host_id',
        'hold_amount',
        'claimed_amount',
        'released_amount',
        'status',
        'claim_reason',
        'claim_evidence_notes',
        'guest_dispute_note',
        'resolution_notes',
        'held_at',
        'release_due_at',
        'claimed_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'hold_amount' => 'decimal:2',
            'claimed_amount' => 'decimal:2',
            'released_amount' => 'decimal:2',
            'held_at' => 'datetime',
            'release_due_at' => 'datetime',
            'claimed_at' => 'datetime',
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

    public function guest(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guest_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(SecurityDepositEvent::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function isSettled(): bool
    {
        return in_array($this->status, [
            self::STATUS_RELEASED,
            self::STATUS_PARTIALLY_CAPTURED,
            self::STATUS_CAPTURED,
            self::STATUS_RESOLVED,
        ], true);
    }
}
