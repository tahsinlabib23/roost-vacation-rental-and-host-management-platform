<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class WishlistCollection extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'neighborhood',
        'description',
        'is_public',
        'share_token',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(WishlistItem::class)->orderBy('priority')->orderByDesc('created_at');
    }

    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'wishlist_items')
            ->withPivot(['note', 'priority'])
            ->withTimestamps();
    }

    public function ensureShareToken(): string
    {
        if (! $this->share_token) {
            $this->forceFill(['share_token' => Str::random(24)])->save();
        }

        return $this->share_token;
    }
}
