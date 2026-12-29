<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use App\Models\SecurityDeposit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class DisputeService
{
    private const ELIGIBLE_BOOKING_STATUSES = [
        Booking::STATUS_CONFIRMED,
        Booking::STATUS_COMPLETED,
        Booking::STATUS_CANCELLED,
    ];

    public function __construct(
        private readonly SecurityDepositService $depositService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function openDispute(User $opener, Booking $booking, array $data, ?UploadedFile $attachment = null): Dispute
    {
        if (! in_array($booking->status, self::ELIGIBLE_BOOKING_STATUSES, true)) {
            throw new InvalidArgumentException('Disputes can only be opened for confirmed, completed, or cancelled bookings.');
        }

        $booking->loadMissing(['property', 'securityDeposit']);
        $property = $booking->property;

        $isGuest = (int) $booking->guest_id === (int) $opener->id;
        $isHostSide = $property !== null && (
            (int) $property->host_id === (int) $opener->id
            || $opener->hasPropertyPermission($property, 'can_manage_bookings')
            || $opener->hasPropertyPermission($property, 'can_manage_deposits')
        );

        if (! $isGuest && ! $isHostSide) {
            throw new InvalidArgumentException('You are not a participant on this booking.');
        }

        $category = (string) $data['category'];

        $duplicateExists = Dispute::query()
            ->where('booking_id', $booking->id)
            ->where('category', $category)
            ->whereIn('status', Dispute::OPEN_STATUSES)
            ->exists();

        if ($duplicateExists) {
            throw new InvalidArgumentException('An open dispute in this category already exists for this booking.');
        }

        $againstUserId = $isGuest ? $property->host_id : $booking->guest_id;
        $linkedDepositId = ($category === Dispute::CATEGORY_DAMAGE_CLAIM && $booking->securityDeposit)
            ? $booking->securityDeposit->id
            : null;

        $storedPath = null;

        try {
            return DB::transaction(function () use (
                $opener,
                $booking,
                $property,
                $againstUserId,
                $linkedDepositId,
                $category,
                $data,
                $attachment,
                &$storedPath,
            ): Dispute {
                $dispute = Dispute::query()->create([
                    'reference_code' => $this->generateReferenceCode(),
                    'booking_id' => $booking->id,
                    'property_id' => $property->id,
                    'security_deposit_id' => $linkedDepositId,
                    'opened_by_id' => $opener->id,
                    'against_user_id' => $againstUserId,
                    'category' => $category,
                    'priority' => $data['priority'] ?? Dispute::PRIORITY_NORMAL,
                    'status' => Dispute::STATUS_OPEN,
                    'subject' => trim((string) $data['subject']),
                    'description' => trim((string) $data['description']),
                    'requested_amount' => round((float) ($data['requested_amount'] ?? 0), 2),
                    'approved_amount' => 0,
                ]);

                $attachmentName = null;
                if ($attachment !== null) {
                    $storedPath = $attachment->store((string) $dispute->id, 'dispute_evidence');
                    if (! is_string($storedPath)) {
                        throw new RuntimeException('The evidence file could not be stored.');
                    }
                    $attachmentName = Str::limit($attachment->getClientOriginalName(), 250, '');
                }

                $dispute->messages()->create([
                    'sender_id' => $opener->id,
                    'entry_type' => $storedPath !== null ? DisputeMessage::TYPE_EVIDENCE : DisputeMessage::TYPE_MESSAGE,
                    'body' => trim((string) $data['description']),
                    'attachment_path' => $storedPath,
                    'attachment_name' => $attachmentName,
                    'is_internal' => false,
                ]);

                return $dispute;
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('dispute_evidence')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function postMessage(
        Dispute $dispute,
        User $sender,
        string $body,
        ?UploadedFile $attachment = null,
        bool $isInternal = false
    ): DisputeMessage {
        if (! $dispute->isOpen()) {
            throw new InvalidArgumentException('Resolved or dismissed disputes cannot receive new messages.');
        }

        $isInternal = $isInternal && $sender->role === 'admin';
        $storedPath = null;

        try {
            return DB::transaction(function () use ($dispute, $sender, $body, $attachment, $isInternal, &$storedPath): DisputeMessage {
                $attachmentName = null;
                if ($attachment !== null) {
                    $storedPath = $attachment->store((string) $dispute->id, 'dispute_evidence');
                    if (! is_string($storedPath)) {
                        throw new RuntimeException('The evidence file could not be stored.');
                    }
                    $attachmentName = Str::limit($attachment->getClientOriginalName(), 250, '');
                }

                $entryType = match (true) {
                    $isInternal => DisputeMessage::TYPE_MEDIATION_NOTE,
                    $storedPath !== null => DisputeMessage::TYPE_EVIDENCE,
                    default => DisputeMessage::TYPE_MESSAGE,
                };

                $message = $dispute->messages()->create([
                    'sender_id' => $sender->id,
                    'entry_type' => $entryType,
                    'body' => trim($body),
                    'attachment_path' => $storedPath,
                    'attachment_name' => $attachmentName,
                    'is_internal' => $isInternal,
                ]);

                if (
                    ! $isInternal
                    && $dispute->status === Dispute::STATUS_OPEN
                    && (int) $sender->id !== (int) $dispute->opened_by_id
                    && $sender->role !== 'admin'
                ) {
                    $dispute->update(['status' => Dispute::STATUS_AWAITING_RESPONSE]);
                }

                return $message;
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('dispute_evidence')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function escalateToAdmin(Dispute $dispute, User $actor, ?string $reason = null): Dispute
    {
        if (! $dispute->isOpen()) {
            throw new InvalidArgumentException('Only open disputes can be escalated.');
        }

        if ($dispute->status === Dispute::STATUS_UNDER_MEDIATION) {
            throw new InvalidArgumentException('This dispute is already under administrator mediation.');
        }

        return DB::transaction(function () use ($dispute, $actor, $reason): Dispute {
            $dispute->update([
                'status' => Dispute::STATUS_UNDER_MEDIATION,
                'escalated_at' => now(),
            ]);

            $note = filled($reason)
                ? 'Case escalated to platform mediation: '.trim($reason)
                : 'Case escalated to platform administrator mediation.';

            $dispute->messages()->create([
                'sender_id' => $actor->id,
                'entry_type' => DisputeMessage::TYPE_STATUS_CHANGE,
                'body' => $note,
                'is_internal' => false,
            ]);

            return $dispute->fresh();
        });
    }

    public function assignMediator(Dispute $dispute, User $admin): Dispute
    {
        if (! $dispute->isOpen()) {
            throw new InvalidArgumentException('Only open disputes can be assigned for mediation.');
        }

        return DB::transaction(function () use ($dispute, $admin): Dispute {
            $updates = ['assigned_admin_id' => $admin->id];

            if ($dispute->status !== Dispute::STATUS_UNDER_MEDIATION) {
                $updates['status'] = Dispute::STATUS_UNDER_MEDIATION;
                $updates['escalated_at'] = $dispute->escalated_at ?? now();
            }

            $dispute->update($updates);

            $dispute->messages()->create([
                'sender_id' => $admin->id,
                'entry_type' => DisputeMessage::TYPE_STATUS_CHANGE,
                'body' => "Mediator {$admin->name} took ownership of this case.",
                'is_internal' => false,
            ]);

            return $dispute->fresh();
        });
    }

    public function resolveDispute(
        Dispute $dispute,
        User $admin,
        string $outcomeStatus,
        float $approvedAmount,
        string $summary,
        bool $syncDeposit = false
    ): Dispute {
        if (! $dispute->isOpen()) {
            throw new InvalidArgumentException('This dispute has already been closed.');
        }

        if (! in_array($outcomeStatus, Dispute::RESOLVED_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid dispute resolution outcome.');
        }

        if ($approvedAmount < 0) {
            throw new InvalidArgumentException('Approved settlement amount cannot be negative.');
        }

        return DB::transaction(function () use ($dispute, $admin, $outcomeStatus, $approvedAmount, $summary, $syncDeposit): Dispute {
            $approved = round($approvedAmount, 2);

            $dispute->update([
                'status' => $outcomeStatus,
                'approved_amount' => $approved,
                'resolution_summary' => trim($summary),
                'assigned_admin_id' => $admin->id,
                'resolved_at' => now(),
            ]);

            $outcomeLabel = Dispute::STATUS_LABELS[$outcomeStatus] ?? $outcomeStatus;
            $dispute->messages()->create([
                'sender_id' => $admin->id,
                'entry_type' => DisputeMessage::TYPE_DECISION,
                'body' => "Final decision — {$outcomeLabel} (Approved: ৳".number_format($approved, 2).").\n\n".trim($summary),
                'is_internal' => false,
            ]);

            if ($syncDeposit && $dispute->security_deposit_id !== null) {
                $deposit = $dispute->securityDeposit()->first();
                if (
                    $deposit !== null
                    && in_array($deposit->status, [SecurityDeposit::STATUS_CLAIM_PENDING, SecurityDeposit::STATUS_DISPUTED], true)
                    && $approved <= (float) $deposit->hold_amount
                ) {
                    $this->depositService->resolveDeposit(
                        $deposit,
                        $admin,
                        $approved,
                        "Settled via dispute {$dispute->reference_code}: ".trim($summary)
                    );
                }
            }

            return $dispute->fresh();
        });
    }

    public function reopenDispute(Dispute $dispute, User $admin, string $reason): Dispute
    {
        if (! $dispute->isResolved()) {
            throw new InvalidArgumentException('Only resolved or dismissed disputes can be reopened.');
        }

        return DB::transaction(function () use ($dispute, $admin, $reason): Dispute {
            $dispute->update([
                'status' => Dispute::STATUS_UNDER_MEDIATION,
                'resolved_at' => null,
                'assigned_admin_id' => $admin->id,
            ]);

            $dispute->messages()->create([
                'sender_id' => $admin->id,
                'entry_type' => DisputeMessage::TYPE_STATUS_CHANGE,
                'body' => 'Case reopened by administrator: '.trim($reason),
                'is_internal' => false,
            ]);

            return $dispute->fresh();
        });
    }

    private function generateReferenceCode(): string
    {
        $year = now()->format('Y');

        do {
            $candidate = 'DSP-'.$year.'-'.str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        } while (Dispute::query()->where('reference_code', $candidate)->exists());

        return $candidate;
    }
}
