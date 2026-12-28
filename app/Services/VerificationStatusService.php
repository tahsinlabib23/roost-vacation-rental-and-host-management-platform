<?php

namespace App\Services;

use App\Models\IdentityVerification;
use App\Models\User;

class VerificationStatusService
{
    public function forUser(User $user): array
    {
        $user->load('latestIdentityVerification');
        $identity = $user->latestIdentityVerification;
        $emailVerified = $user->email_verified_at !== null;
        $phoneVerified = filled($user->phone_number) && $user->phone_verified_at !== null;
        $identityVerified = $identity?->isApproved() ?? false;
        $legacyExempt = $user->hasLegacyVerificationExemption();
        $completed = $legacyExempt ? 3 : (int) $emailVerified + (int) $phoneVerified + (int) $identityVerified;
        $identityLabel = match (true) {
            $identityVerified => 'Approved',
            $identity?->status === IdentityVerification::STATUS_REJECTED => 'Rejected',
            $identity !== null => 'Pending review',
            default => 'Not submitted',
        };

        return [
            'completed' => $completed,
            'percentage' => (int) round($completed / 3 * 100),
            'fullyVerified' => $user->isFullyVerified(),
            'legacyExempt' => $legacyExempt,
            'checks' => [
                ['key' => 'email', 'label' => 'Email address', 'status' => $legacyExempt && ! $emailVerified ? 'Waived for local testing' : ($emailVerified ? 'Verified' : 'Not verified'), 'complete' => $legacyExempt || $emailVerified, 'detail' => $user->email],
                ['key' => 'phone', 'label' => 'Phone number', 'status' => $legacyExempt && ! $phoneVerified ? 'Waived for local testing' : ($phoneVerified ? 'Verified' : 'Not verified'), 'complete' => $legacyExempt || $phoneVerified, 'detail' => 'Confirm your number using a code sent by SMS.'],
                ['key' => 'identity', 'label' => 'Government-issued ID', 'status' => $legacyExempt && ! $identityVerified ? 'Waived for local testing' : $identityLabel, 'complete' => $legacyExempt || $identityVerified, 'detail' => 'Your ID submission is reviewed by an administrator.'],
            ],
            'rejectionReason' => $identity?->status === IdentityVerification::STATUS_REJECTED ? $identity->rejection_reason : null,
        ];
    }
}
