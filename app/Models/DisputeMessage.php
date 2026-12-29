<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisputeMessage extends Model
{
    use HasFactory;

    public const TYPE_MESSAGE = 'message';
    public const TYPE_EVIDENCE = 'evidence';
    public const TYPE_MEDIATION_NOTE = 'mediation_note';
    public const TYPE_STATUS_CHANGE = 'status_change';
    public const TYPE_DECISION = 'decision';

    protected $fillable = [
        'dispute_id',
        'sender_id',
        'entry_type',
        'body',
        'attachment_path',
        'attachment_name',
        'is_internal',
    ];

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
        ];
    }

    public function dispute(): BelongsTo
    {
        return $this->belongsTo(Dispute::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
