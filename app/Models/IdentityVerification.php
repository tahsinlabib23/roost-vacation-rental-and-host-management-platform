<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdentityVerification extends Model
{
    public const STATUS_NOT_SUBMITTED = 'not_submitted';
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const DOCUMENT_NATIONAL_ID = 'national_id';
    public const DOCUMENT_PASSPORT = 'passport';

    protected $fillable = ['user_id', 'legal_name', 'document_type', 'document_front_path', 'document_back_path', 'submitted_at'];

    protected $hidden = ['document_front_path', 'document_back_path'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED && $this->reviewed_by !== null && $this->reviewed_at !== null;
    }
}
