<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessCode extends Model
{
    /** Stored statuses. */
    public const STATUS_ACTIVE = 'active';
    public const STATUS_REVOKED = 'revoked';

    /** What an active code means at this moment; see getStateAttribute(). */
    public const STATE_SCHEDULED = 'scheduled';
    public const STATE_ACTIVE = 'active';
    public const STATE_EXPIRED = 'expired';
    public const STATE_REVOKED = 'revoked';

    protected $fillable = [
        'code',
        'code_last_two',
        'valid_from',
        'valid_until',
        'status',
        'revoked_at',
        'issued_by',
    ];

    protected $hidden = ['code'];

    protected function casts(): array
    {
        return [
            'code' => 'encrypted',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** Codes that open the door now or will later. */
    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)->where('valid_until', '>', now());
    }

    public function getStateAttribute(): string
    {
        return match (true) {
            $this->status === self::STATUS_REVOKED => self::STATE_REVOKED,
            $this->valid_until->lte(now()) => self::STATE_EXPIRED,
            $this->valid_from->gt(now()) => self::STATE_SCHEDULED,
            default => self::STATE_ACTIVE,
        };
    }

    public function getIsUsableAttribute(): bool
    {
        return in_array($this->state, [self::STATE_SCHEDULED, self::STATE_ACTIVE], true);
    }

    public function getMaskedCodeAttribute(): string
    {
        return '••••'.$this->code_last_two;
    }
}
