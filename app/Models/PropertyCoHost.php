<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyCoHost extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_REVOKED = 'revoked';
    public const STATUS_DECLINED = 'declined';

    public const PERMISSION_FIELDS = [
        'can_manage_listing' => 'Edit listing & photos',
        'can_manage_bookings' => 'Manage bookings & stays',
        'can_manage_messages' => 'Reply to guest messages',
        'can_manage_promotions' => 'Manage discounts & promos',
        'can_manage_deposits' => 'Handle security deposits',
        'can_view_earnings' => 'View property earnings',
    ];

    protected $fillable = [
        'property_id',
        'owner_id',
        'co_host_id',
        'invited_email',
        'status',
        'can_manage_listing',
        'can_manage_bookings',
        'can_manage_messages',
        'can_manage_promotions',
        'can_manage_deposits',
        'can_view_earnings',
        'invited_at',
        'accepted_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'can_manage_listing' => 'boolean',
            'can_manage_bookings' => 'boolean',
            'can_manage_messages' => 'boolean',
            'can_manage_promotions' => 'boolean',
            'can_manage_deposits' => 'boolean',
            'can_view_earnings' => 'boolean',
            'invited_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function coHost(): BelongsTo
    {
        return $this->belongsTo(User::class, 'co_host_id');
    }

    public function grantedPermissionLabels(): array
    {
        $labels = [];
        foreach (self::PERMISSION_FIELDS as $field => $label) {
            if ($this->{$field}) {
                $labels[] = $label;
            }
        }

        return $labels;
    }
}
