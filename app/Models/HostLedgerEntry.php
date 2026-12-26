<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostLedgerEntry extends Model
{
    public const TYPE_BOOKING_GROSS = 'booking_gross';
    public const TYPE_PLATFORM_FEE = 'platform_fee';
    public const TYPE_DEPOSIT_CAPTURE = 'deposit_capture';
    public const TYPE_REFUND_ADJUSTMENT = 'refund_adjustment';
    public const TYPE_PAYOUT_DISBURSEMENT = 'payout_disbursement';

    protected $fillable = [
        'host_id',
        'property_id',
        'booking_id',
        'payout_batch_id',
        'entry_type',
        'direction',
        'amount',
        'net_effect',
        'description',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'net_effect' => 'decimal:2',
            'occurred_at' => 'datetime',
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

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function payoutBatch(): BelongsTo
    {
        return $this->belongsTo(PayoutBatch::class);
    }
}
