<?php

namespace App\Services;

use App\Mail\RegistrationVerificationMail;
use App\Models\RegistrationEmailVerification;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class RegistrationEmailVerificationService
{
    public const SESSION_KEY = 'registration_verified_email_id';
    public const EXPIRY_MINUTES = 5;

    public function send(string $email): int
    {
        $key = 'registration-email:'.hash('sha256', $email);
        $lock = Cache::lock($key.':lock', 60);
        if (! $lock->get()) {
            throw ValidationException::withMessages(['email' => 'A request is already in progress. Please try again shortly.']);
        }

        try {
            if (RateLimiter::tooManyAttempts($key, 1)) {
                throw ValidationException::withMessages(['email' => 'Please wait '.RateLimiter::availableIn($key).' seconds before requesting another code.']);
            }
            if (RateLimiter::tooManyAttempts($key.':hour', 5)) {
                throw ValidationException::withMessages(['email' => 'Too many codes requested for this email. Please try again later.']);
            }
            RateLimiter::hit($key, 60);
            RateLimiter::hit($key.':hour', 3600);
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $token = Str::random(64);
            $proof = RegistrationEmailVerification::create([
                'email' => $email, 'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
            ]);
            $proof->forceFill(['token_hash' => $this->codeHash($proof, $code)])->save();

            try {
                Mail::to($email)->send(new RegistrationVerificationMail($code, self::EXPIRY_MINUTES));
            } catch (Throwable $exception) {
                // Keep the exception and code out of browser responses and flash data.
                $proof->delete();
                RateLimiter::clear($key);
                throw ValidationException::withMessages(['email' => 'We could not send your verification email. Please try again. If this continues, contact support.']);
            }

            DB::transaction(function () use ($proof): void {
                $proof->forceFill(['sent_at' => now()])->save();
                RegistrationEmailVerification::where('email', $proof->email)
                    ->where('id', '<>', $proof->id)->whereNull('consumed_at')
                    ->update(['consumed_at' => now()]);
            });

            return $proof->id;
        } finally {
            $lock->release();
        }
    }

    public function verify(int $id, string $code): array
    {
        if (! preg_match('/\A[0-9]{6}\z/', $code)) {
            return ['status' => 'invalid'];
        }
        return DB::transaction(function () use ($id, $code): array {
            $proof = RegistrationEmailVerification::lockForUpdate()->find($id);
            if (! $proof || $proof->sent_at === null) {
                return ['status' => 'invalid'];
            }
            if ($proof->consumed_at !== null || $proof->verified_at !== null || $proof->attempts >= 5) {
                return ['status' => 'used'];
            }
            if (! $proof->expires_at->isFuture()) {
                return ['status' => 'expired'];
            }
            $proof->attempts++;
            if (! hash_equals($proof->token_hash, $this->codeHash($proof, $code))) {
                if ($proof->attempts >= 5) {
                    $proof->consumed_at = now();
                }
                $proof->save();
                return ['status' => $proof->consumed_at ? 'used' : 'invalid'];
            }
            if (User::where('email', $proof->email)->exists()) {
                return ['status' => 'registered'];
            }
            // Allow time to finish the full signup after successful OTP verification.
            $proof->forceFill(['verified_at' => now(), 'expires_at' => now()->addMinutes(30)])->save();
            return ['status' => 'verified', 'proof_id' => $proof->id];
        });
    }

    private function codeHash(RegistrationEmailVerification $proof, string $code): string
    {
        return hash_hmac('sha256', $proof->id.'|'.$proof->email.'|'.$code, config('app.key'));
    }

    public function currentProof(mixed $id): ?RegistrationEmailVerification
    {
        if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
            return null;
        }
        $proof = RegistrationEmailVerification::find($id);

        return $proof?->canCompleteRegistration() ? $proof : null;
    }

}
