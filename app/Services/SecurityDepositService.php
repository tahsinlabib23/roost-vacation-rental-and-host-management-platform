<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\SecurityDeposit;
use App\Models\SecurityDepositEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SecurityDepositService
{
    public function __construct(
        private readonly HostEarningsService $earningsService,
    ) {}

    public function placeHold(Booking $booking, User $actor, float $amount, ?string $notes = null): SecurityDeposit
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Security deposit hold amount must be greater than zero.');
        }

        if ($booking->securityDeposit()->exists()) {
            throw new InvalidArgumentException('A security deposit hold already exists for this booking.');
        }

        $booking->loadMissing('property');

        return DB::transaction(function () use ($booking, $actor, $amount, $notes) {
            $deposit = SecurityDeposit::create([
                'booking_id' => $booking->id,
                'property_id' => $booking->property_id,
                'guest_id' => $booking->guest_id,
                'host_id' => $booking->property->host_id,
                'hold_amount' => round($amount, 2),
                'claimed_amount' => 0,
                'released_amount' => 0,
                'status' => SecurityDeposit::STATUS_HELD,
                'held_at' => now(),
                'release_due_at' => $booking->check_out?->copy()->addDays(3) ?? now()->addDays(3),
            ]);

            $this->recordEvent($deposit, $actor, 'hold_placed', $amount, $notes ?? 'Security deposit hold authorized.');

            return $deposit;
        });
    }

    public function releaseFull(SecurityDeposit $deposit, User $actor, ?string $notes = null): SecurityDeposit
    {
        if (! in_array($deposit->status, [SecurityDeposit::STATUS_HELD, SecurityDeposit::STATUS_CLAIM_PENDING], true)) {
            throw new InvalidArgumentException('Only active or pending-claim deposits can be released in full.');
        }

        return DB::transaction(function () use ($deposit, $actor, $notes) {
            $deposit->update([
                'claimed_amount' => 0,
                'released_amount' => $deposit->hold_amount,
                'status' => SecurityDeposit::STATUS_RELEASED,
                'resolved_at' => now(),
                'resolution_notes' => $notes ?? 'Full security deposit released to guest.',
            ]);

            $this->recordEvent($deposit, $actor, 'released_full', (float) $deposit->hold_amount, $notes);

            return $deposit->fresh();
        });
    }

    public function submitClaim(
        SecurityDeposit $deposit,
        User $actor,
        float $claimedAmount,
        string $reason,
        ?string $evidenceNotes = null
    ): SecurityDeposit {
        if ($deposit->status !== SecurityDeposit::STATUS_HELD) {
            throw new InvalidArgumentException('Damage claims can only be filed on currently held deposits.');
        }

        if ($claimedAmount <= 0 || $claimedAmount > (float) $deposit->hold_amount) {
            throw new InvalidArgumentException('Claimed amount must be between 0.01 and the held deposit amount.');
        }

        return DB::transaction(function () use ($deposit, $actor, $claimedAmount, $reason, $evidenceNotes) {
            $deposit->update([
                'claimed_amount' => round($claimedAmount, 2),
                'status' => SecurityDeposit::STATUS_CLAIM_PENDING,
                'claim_reason' => $reason,
                'claim_evidence_notes' => $evidenceNotes,
                'claimed_at' => now(),
            ]);

            $this->recordEvent($deposit, $actor, 'claim_filed', $claimedAmount, $reason);

            return $deposit->fresh();
        });
    }

    public function disputeClaim(SecurityDeposit $deposit, User $guest, string $disputeNote): SecurityDeposit
    {
        if ($deposit->status !== SecurityDeposit::STATUS_CLAIM_PENDING) {
            throw new InvalidArgumentException('Only pending damage claims can be disputed.');
        }

        return DB::transaction(function () use ($deposit, $guest, $disputeNote) {
            $deposit->update([
                'status' => SecurityDeposit::STATUS_DISPUTED,
                'guest_dispute_note' => $disputeNote,
            ]);

            $this->recordEvent($deposit, $guest, 'claim_disputed', (float) $deposit->claimed_amount, $disputeNote);

            return $deposit->fresh();
        });
    }

    public function resolveDeposit(
        SecurityDeposit $deposit,
        User $actor,
        float $approvedCaptureAmount,
        string $resolutionNotes
    ): SecurityDeposit {
        if (! in_array($deposit->status, [SecurityDeposit::STATUS_CLAIM_PENDING, SecurityDeposit::STATUS_DISPUTED], true)) {
            throw new InvalidArgumentException('Only pending or disputed claims can be settled.');
        }

        if ($approvedCaptureAmount < 0 || $approvedCaptureAmount > (float) $deposit->hold_amount) {
            throw new InvalidArgumentException('Approved capture amount must be between 0 and the held deposit amount.');
        }

        return DB::transaction(function () use ($deposit, $actor, $approvedCaptureAmount, $resolutionNotes) {
            $captured = round($approvedCaptureAmount, 2);
            $released = round((float) $deposit->hold_amount - $captured, 2);

            $status = match (true) {
                $captured === 0.0 => SecurityDeposit::STATUS_RELEASED,
                $captured < (float) $deposit->hold_amount => SecurityDeposit::STATUS_PARTIALLY_CAPTURED,
                default => SecurityDeposit::STATUS_CAPTURED,
            };

            if ($deposit->status === SecurityDeposit::STATUS_DISPUTED && $actor->role === 'admin') {
                $status = SecurityDeposit::STATUS_RESOLVED;
            }

            $deposit->update([
                'claimed_amount' => $captured,
                'released_amount' => $released,
                'status' => $status,
                'resolution_notes' => $resolutionNotes,
                'resolved_at' => now(),
            ]);

            $this->recordEvent($deposit, $actor, 'claim_resolved', $captured, $resolutionNotes);

            if ($captured > 0) {
                $this->earningsService->recordDepositCapture($deposit, $captured);
            }

            return $deposit->fresh();
        });
    }

    private function recordEvent(
        SecurityDeposit $deposit,
        ?User $actor,
        string $action,
        ?float $amount,
        ?string $notes
    ): void {
        SecurityDepositEvent::create([
            'security_deposit_id' => $deposit->id,
            'actor_id' => $actor?->id,
            'action' => $action,
            'amount' => $amount,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }
}
