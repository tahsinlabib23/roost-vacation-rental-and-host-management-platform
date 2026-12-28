<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\HostLedgerEntry;
use App\Models\PayoutAccount;
use App\Models\PayoutBatch;
use App\Models\SecurityDeposit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class HostEarningsService
{
    public const PLATFORM_FEE_RATE = 0.10;

    public function syncBookingEarningsForHost(User $host): void
    {
        $bookings = Booking::query()
            ->whereHas('property', fn ($q) => $q->where('host_id', $host->id))
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereDoesntHave('ledgerEntries', fn ($q) => $q->where('entry_type', HostLedgerEntry::TYPE_BOOKING_GROSS))
            ->with('property')
            ->get();

        foreach ($bookings as $booking) {
            $this->recordBookingEarnings($booking);
        }
    }

    public function recordBookingEarnings(Booking $booking): void
    {
        $booking->loadMissing('property');
        if (! $booking->property) {
            return;
        }

        $alreadyRecorded = HostLedgerEntry::query()
            ->where('booking_id', $booking->id)
            ->where('entry_type', HostLedgerEntry::TYPE_BOOKING_GROSS)
            ->exists();

        if ($alreadyRecorded) {
            return;
        }

        $gross = round((float) $booking->total_amount, 2);
        $fee = round($gross * self::PLATFORM_FEE_RATE, 2);

        DB::transaction(function () use ($booking, $gross, $fee) {
            HostLedgerEntry::create([
                'host_id' => $booking->property->host_id,
                'property_id' => $booking->property_id,
                'booking_id' => $booking->id,
                'entry_type' => HostLedgerEntry::TYPE_BOOKING_GROSS,
                'direction' => 'credit',
                'amount' => $gross,
                'net_effect' => $gross,
                'description' => "Booking #{$booking->id} gross stay revenue ({$booking->property->title})",
                'occurred_at' => $booking->created_at ?? now(),
            ]);

            HostLedgerEntry::create([
                'host_id' => $booking->property->host_id,
                'property_id' => $booking->property_id,
                'booking_id' => $booking->id,
                'entry_type' => HostLedgerEntry::TYPE_PLATFORM_FEE,
                'direction' => 'debit',
                'amount' => $fee,
                'net_effect' => -$fee,
                'description' => 'Platform service fee (10%) for Booking #' . $booking->id,
                'occurred_at' => $booking->created_at ?? now(),
            ]);
        });
    }

    public function recordDepositCapture(SecurityDeposit $deposit, float $capturedAmount): void
    {
        if ($capturedAmount <= 0) {
            return;
        }

        HostLedgerEntry::create([
            'host_id' => $deposit->host_id,
            'property_id' => $deposit->property_id,
            'booking_id' => $deposit->booking_id,
            'entry_type' => HostLedgerEntry::TYPE_DEPOSIT_CAPTURE,
            'direction' => 'credit',
            'amount' => round($capturedAmount, 2),
            'net_effect' => round($capturedAmount, 2),
            'description' => "Damage claim capture from Security Deposit #{$deposit->id}",
            'occurred_at' => now(),
        ]);
    }

    public function getSummaryForHost(User $host): array
    {
        $entries = HostLedgerEntry::query()->where('host_id', $host->id);

        $grossRevenue = (float) (clone $entries)
            ->whereIn('entry_type', [HostLedgerEntry::TYPE_BOOKING_GROSS, HostLedgerEntry::TYPE_DEPOSIT_CAPTURE])
            ->sum('amount');

        $platformFees = (float) (clone $entries)
            ->where('entry_type', HostLedgerEntry::TYPE_PLATFORM_FEE)
            ->sum('amount');

        $refunds = (float) (clone $entries)
            ->where('entry_type', HostLedgerEntry::TYPE_REFUND_ADJUSTMENT)
            ->sum('amount');

        $paidOut = (float) PayoutBatch::query()
            ->where('host_id', $host->id)
            ->where('status', PayoutBatch::STATUS_PAID)
            ->sum('amount');

        $pendingPayouts = (float) PayoutBatch::query()
            ->where('host_id', $host->id)
            ->whereIn('status', [PayoutBatch::STATUS_PENDING, PayoutBatch::STATUS_PROCESSING])
            ->sum('amount');

        $netEarnings = round($grossRevenue - $platformFees - $refunds, 2);
        $availableBalance = round(max(0, (float) (clone $entries)->sum('net_effect')), 2);

        return [
            'gross_revenue' => round($grossRevenue, 2),
            'platform_fees' => round($platformFees, 2),
            'net_earnings' => $netEarnings,
            'paid_out' => round($paidOut, 2),
            'pending_payouts' => round($pendingPayouts, 2),
            'available_balance' => $availableBalance,
        ];
    }

    public function requestPayout(
        User $host,
        PayoutAccount $account,
        float $amount,
        ?string $notes = null
    ): PayoutBatch {
        if ((int) $account->host_id !== (int) $host->id) {
            throw new InvalidArgumentException('Selected payout account does not belong to you.');
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException('Payout amount must be greater than zero.');
        }

        return DB::transaction(function () use ($host, $account, $amount, $notes) {
            $available = round((float) HostLedgerEntry::query()
                ->where('host_id', $host->id)
                ->lockForUpdate()
                ->sum('net_effect'), 2);

            if ($amount > $available) {
                throw new InvalidArgumentException('Requested payout exceeds your available balance.');
            }

            $reference = 'PO-' . strtoupper(Str::random(8));

            $batch = PayoutBatch::create([
                'host_id' => $host->id,
                'payout_account_id' => $account->id,
                'reference_code' => $reference,
                'amount' => round($amount, 2),
                'status' => PayoutBatch::STATUS_PENDING,
                'requested_at' => now(),
                'notes' => $notes,
            ]);

            HostLedgerEntry::create([
                'host_id' => $host->id,
                'payout_batch_id' => $batch->id,
                'entry_type' => HostLedgerEntry::TYPE_PAYOUT_DISBURSEMENT,
                'direction' => 'debit',
                'amount' => round($amount, 2),
                'net_effect' => -round($amount, 2),
                'description' => "Payout request {$reference} ({$account->account_label})",
                'occurred_at' => now(),
            ]);

            return $batch;
        });
    }
}
