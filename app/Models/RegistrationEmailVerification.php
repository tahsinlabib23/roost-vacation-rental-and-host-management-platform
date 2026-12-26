<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationEmailVerification extends Model
{
    protected $fillable = ['email', 'token_hash', 'sent_at', 'expires_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['attempts' => 'integer', 'sent_at' => 'datetime', 'expires_at' => 'datetime', 'verified_at' => 'datetime', 'consumed_at' => 'datetime'];
    }

    public function canCompleteRegistration(): bool
    {
        return $this->verified_at !== null && $this->consumed_at === null && $this->expires_at->isFuture();
    }
}
