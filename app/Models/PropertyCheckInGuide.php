<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyCheckInGuide extends Model
{
    protected $fillable = [
        'check_in_time',
        'check_out_time',
        'arrival_instructions',
        'wifi_name',
        'wifi_password',
        'house_rules',
        'departure_instructions',
    ];

    protected $hidden = ['wifi_password'];

    protected function casts(): array
    {
        return ['wifi_password' => 'encrypted'];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
