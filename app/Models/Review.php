<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    public const ROLE_GUEST = 'guest';
    public const ROLE_HOST = 'host';

    // One submission: guests review the host and property; hosts review the guest.
    protected $fillable = [
        'booking_id', 'property_id', 'reviewer_id', 'reviewee_id', 'reviewer_role',
        'host_rating', 'host_review', 'property_rating', 'property_review',
        'guest_rating', 'guest_review',
    ];

    protected function casts(): array
    {
        return [
            'host_rating' => 'integer',
            'property_rating' => 'integer',
            'guest_rating' => 'integer',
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }
}
