<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_suspended',
        'suspended_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'verification_exempted_at' => 'datetime',
            'password' => 'hashed',
            'is_suspended' => 'boolean',
        ];
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'host_id');
    }

    public function cleaners(): HasMany
    {
        return $this->hasMany(Cleaner::class, 'host_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'guest_id');
    }

    public function guestConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'guest_id');
    }

    public function hostConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'host_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function hostPromotions(): HasMany
    {
        return $this->hasMany(Promotion::class, 'host_id');
    }

    public function promotionRedemptions(): HasMany
    {
        return $this->hasMany(PromotionRedemption::class, 'guest_id');
    }

    public function writtenReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function receivedReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function phoneVerificationChallenges(): HasMany
    {
        return $this->hasMany(PhoneVerificationChallenge::class);
    }

    public function identityVerifications(): HasMany
    {
        return $this->hasMany(IdentityVerification::class);
    }

    public function latestIdentityVerification(): HasOne
    {
        return $this->hasOne(IdentityVerification::class)->latestOfMany();
    }

    public function reviewedIdentityVerifications(): HasMany
    {
        return $this->hasMany(IdentityVerification::class, 'reviewed_by');
    }

    public function hasLegacyVerificationExemption(): bool
    {
        return app()->environment('local') && $this->verification_exempted_at !== null;
    }

    public function isFullyVerified(): bool
    {
        return $this->hasLegacyVerificationExemption() || (
            $this->email_verified_at !== null
            && filled($this->phone_number)
            && $this->phone_verified_at !== null
            && ($this->latestIdentityVerification?->isApproved() ?? false)
        );
    }

    public function wishlistCollections(): HasMany
    {
        return $this->hasMany(WishlistCollection::class);
    }

    public function payoutAccounts(): HasMany
    {
        return $this->hasMany(PayoutAccount::class, 'host_id');
    }

    public function payoutBatches(): HasMany
    {
        return $this->hasMany(PayoutBatch::class, 'host_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(HostLedgerEntry::class, 'host_id');
    }

    public function coHostAssignments(): HasMany
    {
        return $this->hasMany(PropertyCoHost::class, 'co_host_id');
    }

    public function hostSecurityDeposits(): HasMany
    {
        return $this->hasMany(SecurityDeposit::class, 'host_id');
    }

    public function guestSecurityDeposits(): HasMany
    {
        return $this->hasMany(SecurityDeposit::class, 'guest_id');
    }

    public function openedDisputes(): HasMany
    {
        return $this->hasMany(Dispute::class, 'opened_by_id');
    }

    public function disputesAgainst(): HasMany
    {
        return $this->hasMany(Dispute::class, 'against_user_id');
    }

    public function hasPropertyPermission(Property $property, string $permission): bool
    {
        if ((int) $property->host_id === (int) $this->id) {
            return true;
        }

        if (! array_key_exists($permission, PropertyCoHost::PERMISSION_FIELDS)) {
            return false;
        }

        return PropertyCoHost::query()
            ->where('property_id', $property->id)
            ->where('co_host_id', $this->id)
            ->where('status', PropertyCoHost::STATUS_ACTIVE)
            ->where($permission, true)
            ->exists();
    }
}
