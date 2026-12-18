<?php

namespace App\Services;

use App\Models\AccessCode;
use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Simulates a smart lock: codes are generated, stored and revoked here, but no
 * real lock is contacted (hardware is outside the scope of the SRS).
 */
class AccessCodeService
{
    /**
     * Give a newly confirmed booking its code. Calling it again returns the same code.
     */
    public function provisionForBooking(Booking $booking): AccessCode
    {
        return $this->withLockedBooking($booking, fn (Booking $booking): AccessCode => $booking->accessCodes()
            ->where('status', AccessCode::STATUS_ACTIVE)->latest('id')->first()
            ?? $this->issue($booking));
    }

    /**
     * Replace the booking's code. Also used to issue a new one after a revocation.
     */
    public function regenerateCode(Booking $booking, User $host): AccessCode
    {
        return $this->withLockedBooking($booking, function (Booking $booking) use ($host): AccessCode {
            Gate::forUser($host)->authorize('manageAccessCode', $booking);

            $this->ensureConfirmed($booking);

            if ($booking->property->checkOutAt($booking->check_out)->isPast()) {
                $this->fail('This stay has ended, so it no longer needs a code.');
            }

            $previous = $booking->accessCodes()->latest('id')->first();
            $this->markRevoked($booking);

            return $this->issue($booking, $host, $previous?->code);
        });
    }

    public function revokeCode(Booking $booking, User $host): void
    {
        $this->withLockedBooking($booking, function (Booking $booking) use ($host): void {
            Gate::forUser($host)->authorize('manageAccessCode', $booking);

            if (! $this->markRevoked($booking)) {
                $this->fail('This reservation has no working code to revoke.');
            }
        });
    }

    /**
     * Stop any code that would still work, for example when a stay ends early.
     */
    public function endAccess(Booking $booking): void
    {
        $this->withLockedBooking($booking, fn (Booking $booking): bool => $this->markRevoked($booking));
    }

    /**
     * Apply a property's changed check-in and check-out times to codes already issued.
     */
    public function refreshWindows(Property $property): void
    {
        AccessCode::query()->where('status', AccessCode::STATUS_ACTIVE)
            ->whereHas('booking', fn ($query) => $query
                ->where('property_id', $property->id)
                ->where('status', Booking::STATUS_CONFIRMED)
                ->whereDate('check_out', '>=', today()))
            ->with('booking')->get()
            ->each(fn (AccessCode $code) => $code->update($this->window($property, $code->booking)));
    }

    private function issue(Booking $booking, ?User $issuer = null, ?string $previousCode = null): AccessCode
    {
        $this->ensureConfirmed($booking);

        do {
            $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while ($pin === $previousCode);

        return $booking->accessCodes()->create([
            'code' => $pin,
            'code_last_two' => substr($pin, -2),
            'status' => AccessCode::STATUS_ACTIVE,
            'issued_by' => $issuer?->id,
            ...$this->window($booking->property, $booking),
        ]);
    }

    private function markRevoked(Booking $booking): bool
    {
        return $booking->accessCodes()->usable()
            ->update(['status' => AccessCode::STATUS_REVOKED, 'revoked_at' => now()]) > 0;
    }

    private function window(Property $property, Booking $booking): array
    {
        return [
            'valid_from' => $property->checkInAt($booking->check_in),
            'valid_until' => $property->checkOutAt($booking->check_out),
        ];
    }

    private function withLockedBooking(Booking $booking, Closure $action): mixed
    {
        return DB::transaction(function () use ($booking, $action): mixed {
            // Property first, then booking: the same order as booking and approval.
            $property = Property::query()->lockForUpdate()->findOrFail($booking->property_id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            return $action($booking->setRelation('property', $property));
        }, 3);
    }

    private function ensureConfirmed(Booking $booking): void
    {
        if ($booking->status !== Booking::STATUS_CONFIRMED) {
            $this->fail('Only a confirmed reservation can have an access code.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['access_code' => $message]);
    }
}
