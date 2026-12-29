<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyCalendarDay extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_id',
        'calendar_date',
        'is_available',
        'nightly_rate',
        'minimum_nights',
        'block_reason',
    ];

    protected function casts(): array
    {
        return [
            'calendar_date' => 'immutable_date',
            'is_available' => 'boolean',
            'nightly_rate' => 'decimal:2',
            'minimum_nights' => 'integer',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
