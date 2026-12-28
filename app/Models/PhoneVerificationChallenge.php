<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhoneVerificationChallenge extends Model
{
    protected $fillable = ['user_id', 'phone_number', 'code_hash', 'gateway_message_id', 'sent_at', 'expires_at'];

    protected $hidden = ['code_hash', 'gateway_message_id'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'expires_at' => 'datetime', 'consumed_at' => 'datetime', 'attempts' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
