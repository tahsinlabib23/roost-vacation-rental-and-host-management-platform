<?php

namespace App\Services;

use App\Models\PhoneVerificationChallenge;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PhoneVerificationService
{
    public function __construct(private AndroidSmsGateway $gateway)
    {
    }

    public function overview(User $user): array
    {
        $this->assertEligible($user);
        $latest = $user->phoneVerificationChallenges()->whereNotNull('sent_at')->latest('id')->first();
        $cooldownKey = 'phone-verification:cooldown:'.$user->id;

        return [
            'gatewayAvailable' => $this->gateway->isConfigured(),
            'currentPhone' => $user->phone_number,
            'currentPhoneVerified' => filled($user->phone_number) && $user->phone_verified_at !== null,
            'pendingPhone' => $latest && $latest->consumed_at === null ? $latest->phone_number : null,
            'challengeId' => $latest && $latest->consumed_at === null && $latest->expires_at->isFuture() ? $latest->id : null,
            'expiresAt' => $latest && $latest->consumed_at === null ? $latest->expires_at : null,
            'attemptsLeft' => $latest ? max(0, config('verification.phone.max_attempts') - $latest->attempts) : 0,
            'resendAfterSeconds' => RateLimiter::tooManyAttempts($cooldownKey, 1) ? RateLimiter::availableIn($cooldownKey) : 0,
        ];
    }

    public function send(User $user, string $phoneNumber): void
    {
        $this->assertEligible($user);
        if (! preg_match('/\A\+8801[3-9][0-9]{8}\z/', $phoneNumber)) {
            throw ValidationException::withMessages(['phone_number' => 'Enter a valid Bangladesh mobile number.']);
        }
        if (! $this->gateway->isConfigured()) {
            throw ValidationException::withMessages(['phone_number' => 'SMS verification is temporarily unavailable. Please try again later.']);
        }
        $lock = $this->lock($user);
        $numberLock = Cache::lock('phone-verification:number:'.$this->digest($phoneNumber), 30);
        try {
            if (! $numberLock->get()) {
                throw ValidationException::withMessages(['phone_number' => 'A code request is already in progress. Please try again shortly.']);
            }
            $freshUser = $user->fresh();
            $this->assertEligible($freshUser);
            if ($freshUser->phone_number === $phoneNumber && $freshUser->phone_verified_at !== null) {
                throw ValidationException::withMessages(['phone_number' => 'This phone number is already verified.']);
            }
            $this->assertNumberAvailable($freshUser, $phoneNumber);
            $cooldownKey = 'phone-verification:cooldown:'.$user->id;
            $userKey = 'phone-verification:hour:user:'.$user->id;
            $phoneKey = 'phone-verification:hour:number:'.$this->digest($phoneNumber);
            if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
                throw ValidationException::withMessages(['phone_number' => 'Please wait '.RateLimiter::availableIn($cooldownKey).' seconds before requesting another code.']);
            }
            foreach ([$userKey, $phoneKey] as $key) {
                if (RateLimiter::tooManyAttempts($key, config('verification.phone.hourly_sends'))) {
                    throw ValidationException::withMessages(['phone_number' => 'Too many SMS requests. Please try again in an hour.']);
                }
            }
            RateLimiter::hit($cooldownKey, config('verification.phone.resend_seconds'));
            RateLimiter::hit($userKey, 3600);
            RateLimiter::hit($phoneKey, 3600);
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $challenge = $user->phoneVerificationChallenges()->create([
                'phone_number' => $phoneNumber,
                'code_hash' => Hash::make($this->digest($user->id.'|'.$phoneNumber.'|'.$code)),
                'expires_at' => now()->addMinutes(config('verification.phone.expiry_minutes')),
            ]);
            try {
                $messageId = $this->gateway->sendCode($phoneNumber, $code, (string) Str::uuid());
            } catch (RuntimeException $exception) {
                $challenge->delete();
                throw ValidationException::withMessages(['phone_number' => $exception->getMessage()]);
            }
            DB::transaction(function () use ($user, $challenge, $messageId): void {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $challenge->forceFill(['sent_at' => now(), 'gateway_message_id' => $messageId])->save();
                $user->phoneVerificationChallenges()->where('id', '<>', $challenge->id)->whereNull('consumed_at')
                    ->update(['consumed_at' => now()]);
            });
        } finally {
            $numberLock->release();
            $lock->release();
        }
    }

    public function confirm(User $user, int $challengeId, string $code): void
    {
        $this->assertEligible($user);
        if (! preg_match('/\A[0-9]{6}\z/', $code)) {
            throw ValidationException::withMessages(['phone_verification_code' => 'Enter the 6-digit code from your SMS.']);
        }
        $lock = $this->lock($user);
        try {
            $error = DB::transaction(function () use ($user, $challengeId, $code): ?string {
                $freshUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $this->assertEligible($freshUser);
                $challenge = $freshUser->phoneVerificationChallenges()->whereKey($challengeId)->lockForUpdate()->first();
                if (! $challenge || $challenge->sent_at === null || $challenge->consumed_at !== null) {
                    return 'This code request is no longer valid. Request a new code.';
                }
                if (! $challenge->expires_at->isFuture()) {
                    return 'This code has expired. Request a new code.';
                }
                if ($challenge->attempts >= config('verification.phone.max_attempts')) {
                    return 'Too many incorrect attempts. Request a new code.';
                }
                $challenge->attempts++;
                if (! Hash::check($this->digest($user->id.'|'.$challenge->phone_number.'|'.$code), $challenge->code_hash)) {
                    if ($challenge->attempts >= config('verification.phone.max_attempts')) {
                        $challenge->consumed_at = now();
                    }
                    $challenge->save();

                    return $challenge->consumed_at ? 'Too many incorrect attempts. Request a new code.' : 'The code is incorrect. Please try again.';
                }
                $this->assertNumberAvailable($freshUser, $challenge->phone_number);
                $freshUser->forceFill(['phone_number' => $challenge->phone_number, 'phone_verified_at' => now()])->save();
                $challenge->consumed_at = now();
                $challenge->save();
                $freshUser->phoneVerificationChallenges()->whereNull('consumed_at')->update(['consumed_at' => now()]);

                return null;
            });
            // Raise validation after commit so failed-attempt counters cannot roll back.
            if ($error !== null) {
                throw ValidationException::withMessages(['phone_verification_code' => $error]);
            }
            $user->refresh();
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['phone_verification_code' => 'This number was linked to another account. Please use a different number.']);
        } finally {
            $lock->release();
        }
    }

    private function assertEligible(User $user): void
    {
        if (! in_array($user->role, ['guest', 'host'], true)
            || ($user->email_verified_at === null && ! $user->hasLegacyVerificationExemption())) {
            throw new AuthorizationException('Verify your email before verifying your phone.');
        }
    }

    private function assertNumberAvailable(User $user, string $phoneNumber): void
    {
        if (User::where('phone_number', $phoneNumber)->where('id', '<>', $user->id)->exists()) {
            throw ValidationException::withMessages(['phone_number' => 'This phone number is already linked to another account.']);
        }
    }

    private function digest(string $value): string
    {
        return hash_hmac('sha256', $value, config('app.key'));
    }

    private function lock(User $user): \Illuminate\Contracts\Cache\Lock
    {
        $lock = Cache::lock('phone-verification:user:'.$user->id, 30);
        if (! $lock->get()) {
            throw ValidationException::withMessages(['phone_number' => 'A verification request is already in progress. Please try again shortly.']);
        }

        return $lock;
    }
}
