<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WishlistItem extends Model
{
    public const PRIORITIES = [
        1 => 'Top pick',
        2 => 'Shortlisted',
        3 => 'Backup',
    ];

    protected $fillable = [
        'wishlist_collection_id',
        'property_id',
        'note',
        'priority',
    ];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
        ];
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(WishlistCollection::class, 'wishlist_collection_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
