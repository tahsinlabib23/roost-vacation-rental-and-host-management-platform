<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingCancellation extends Model
{
    protected $fillable = [
        'booking_id', 'cancelled_by', 'type', 'cancelled_at', 'reason',
        'policy_snapshot', 'original_amount', 'refund_percentage',
        'refund_amount', 'retained_amount',
    ];

    protected function casts(): array
    {
        return [
            'cancelled_at' => 'immutable_datetime',
            'policy_snapshot' => 'array',
            'original_amount' => 'decimal:2',
            'refund_percentage' => 'integer',
            'refund_amount' => 'decimal:2',
            'retained_amount' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
