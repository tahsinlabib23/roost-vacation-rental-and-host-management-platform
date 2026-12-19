<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The delivery record of one automatic reminder for one stay. */
class StayReminder extends Model
{
    public const TYPE_CHECK_IN = 'check_in_reminder';
    public const TYPE_GUIDEBOOK = 'house_guidebook';
    public const TYPE_DEPARTURE = 'departure_guidelines';

    public const TYPES = [
        self::TYPE_CHECK_IN => 'Check-in reminder',
        self::TYPE_GUIDEBOOK => 'House guidebook',
        self::TYPE_DEPARTURE => 'Departure guidelines',
    ];

    public const STATUS_SENT = 'sent';

    /** Also used while a delivery is running: the error message is empty until it is known to have failed. */
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'booking_id',
        'recipient_id',
        'reminder_type',
        'scheduled_for',
        'sent_at',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return ['scheduled_for' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    /**
     * Only a delivery that reported an error is tried again. One that was cut off may
     * have reached the guest, so repeating it could send the same reminder twice.
     */
    public function getCanRetryAttribute(): bool
    {
        return $this->status === self::STATUS_FAILED && $this->error_message !== null;
    }
}
