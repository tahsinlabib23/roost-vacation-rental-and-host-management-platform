<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The cleaning after one stay, on its check-out date. */
class CleaningTask extends Model
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_SCHEDULED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    /** Work that still has to be done. */
    public const OPEN_STATUSES = [self::STATUS_SCHEDULED, self::STATUS_IN_PROGRESS];

    protected $fillable = [
        'booking_id',
        'property_id',
        'cleaner_id',
        'scheduled_date',
        'window_start',
        'window_end',
        'has_custom_window',
        'is_same_day_turnover',
        'next_booking_id',
        'status',
        'notes',
        'started_at',
        'completed_at',
    ];

    protected $attributes = [
        'status' => self::STATUS_SCHEDULED,
        'has_custom_window' => false,
        'is_same_day_turnover' => false,
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'window_start' => 'datetime',
            'window_end' => 'datetime',
            'has_custom_window' => 'boolean',
            'is_same_day_turnover' => 'boolean',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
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

    public function cleaner(): BelongsTo
    {
        return $this->belongsTo(Cleaner::class);
    }

    /** The stay that starts on the day this one ends. */
    public function nextBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'next_booking_id');
    }

    public function scopeForHost(Builder $query, User $host): Builder
    {
        return $query->whereHas('property', fn (Builder $query) => $query->where('host_id', $host->id));
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }

    public function getIsOpenAttribute(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function getStatusLabelAttribute(): string
    {
        return ucfirst(str_replace('_', ' ', $this->status));
    }

    public function getWindowLabelAttribute(): string
    {
        return $this->window_start->format('g:i A').' – '.$this->window_end->format('g:i A');
    }

    /** False when check-out and the next check-in are set to the same time. */
    public function getHasCleaningTimeAttribute(): bool
    {
        return $this->window_start->lt($this->window_end);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->is_open && $this->window_end->isPast();
    }

    /** Cleaning can begin on the check-out date, including after an early departure. */
    public function getCanStartAttribute(): bool
    {
        return $this->status === self::STATUS_SCHEDULED && $this->scheduled_date->lte(today());
    }
}
