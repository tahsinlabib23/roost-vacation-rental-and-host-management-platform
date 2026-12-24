<?php

namespace App\Services;

use App\Mail\RegistrationVerificationMail;
use App\Models\RegistrationEmailVerification;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class RegistrationEmailVerificationService
{
    public const SESSION_KEY = 'registration_verified_email_id';
    public const EXPIRY_MINUTES = 30;

    public function send(string $email): void
    {
        $key = 'registration-email:'.hash('sha256', $email);
        $lock = Cache::lock($key.':lock', 60);
        if (! $lock->get()) {
            throw ValidationException::withMessages(['email' => 'A request is already in progress. Please try again shortly.']);
        }

        try {
            if (RateLimiter::tooManyAttempts($key, 1)) {
                throw ValidationException::withMessages(['email' => 'Please wait '.RateLimiter::availableIn($key).' seconds before requesting another link.']);
            }
            if (RateLimiter::tooManyAttempts($key.':hour', 5)) {
                throw ValidationException::withMessages(['email' => 'Too many links requested for this email. Please try again later.']);
            }
            RateLimiter::hit($key, 60);
            RateLimiter::hit($key.':hour', 3600);
            $token = Str::random(64);
            $proof = RegistrationEmailVerification::create([
                'email' => $email, 'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
            ]);
            $url = URL::temporarySignedRoute('register.email.verify', $proof->expires_at, [
                'verification' => $proof->id, 'token' => $token,
            ]);

            try {
                Mail::to($email)->send(new RegistrationVerificationMail($url, self::EXPIRY_MINUTES));
            } catch (Throwable $exception) {
                // Keep the exception and link out of browser responses and flash data.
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
        } finally {
            $lock->release();
        }
    }

    /** The signature is checked by the controller before this method is called. */
    public function verify(int $id, string $token): array
    {
        return DB::transaction(function () use ($id, $token): array {
            $proof = RegistrationEmailVerification::lockForUpdate()->find($id);
            if (! $proof || ! hash_equals($proof->token_hash, hash('sha256', $token)) || $proof->sent_at === null) {
                return ['status' => 'invalid'];
            }
            if (! $proof->expires_at->isFuture()) {
                return ['status' => 'expired'];
            }
            if ($proof->consumed_at !== null || $proof->verified_at !== null) {
                return ['status' => 'used'];
            }
            if (User::where('email', $proof->email)->exists()) {
                return ['status' => 'registered'];
            }

            $proof->forceFill(['verified_at' => now()])->save();

            return ['status' => 'verified', 'proof_id' => $proof->id];
        });
    }

    public function currentProof(mixed $id): ?RegistrationEmailVerification
    {
        if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
            return null;
        }
        $proof = RegistrationEmailVerification::find($id);

        return $proof?->canCompleteRegistration() ? $proof : null;
    }

    // The existing account endpoint must consume its proof atomically to prevent bypasses.
    public function register(int $proofId, array $details): User
    {
        return DB::transaction(function () use ($proofId, $details): User {
            $proof = RegistrationEmailVerification::lockForUpdate()->find($proofId);
            if (! $proof?->canCompleteRegistration() || User::where('email', $proof->email)->exists()) {
                throw ValidationException::withMessages(['email' => 'Please verify your email again before registering.']);
            }
            $user = new User([
                'name' => $details['name'], 'email' => $proof->email,
                'role' => $details['role'], 'password' => $details['password'],
            ]);
            $user->forceFill(['email_verified_at' => $proof->verified_at])->save();
            $proof->forceFill(['consumed_at' => now()])->save();

            return $user;
        });
    }
}
