<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    use HasFactory;

    protected $fillable = [
        'host_id',
        'title',
        'description',
        'location',
        'nightly_rate',
        'status',
        'cover_image_url',
        'guest_capacity',
    ];
    protected function casts(): array
    {
        return [
            'nightly_rate' => 'decimal:2',
            'guest_capacity' => 'integer',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function calendarDays(): HasMany
    {
        return $this->hasMany(PropertyCalendarDay::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'amenity_property')->withTimestamps();
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(PropertyRoom::class)->orderBy('sort_order');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PropertyPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function coHosts(): HasMany
    {
        return $this->hasMany(PropertyCoHost::class);
    }

    public function activeCoHosts(): HasMany
    {
        return $this->hasMany(PropertyCoHost::class)->where('status', PropertyCoHost::STATUS_ACTIVE);
    }

    public function securityDeposits(): HasMany
    {
        return $this->hasMany(SecurityDeposit::class);
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }
}
