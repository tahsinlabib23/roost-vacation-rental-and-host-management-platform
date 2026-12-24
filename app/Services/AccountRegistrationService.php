<?php

namespace App\Services;

use App\Models\RegistrationEmailVerification;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountRegistrationService
{
    public function register(int $proofId, array $details): User
    {
        try {
            return DB::transaction(function () use ($proofId, $details): User {
                $proof = RegistrationEmailVerification::lockForUpdate()->find($proofId);
                if (! $proof?->canCompleteRegistration() || User::where('email', $proof->email)->exists()) {
                    throw ValidationException::withMessages(['email' => 'Please verify your email again before registering.']);
                }
                if (! in_array($details['role'], ['host', 'guest'], true)) {
                    throw ValidationException::withMessages(['role' => 'Choose either Host a place or Plan a stay.']);
                }
                $user = new User([
                    'name' => $details['name'], 'email' => $proof->email,
                    'role' => $details['role'], 'password' => $details['password'],
                ]);
                $user->forceFill(['email_verified_at' => $proof->verified_at])->save();
                $proof->forceFill(['consumed_at' => now()])->save();

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => 'This email already has an account. Please sign in.']);
        }
    }
}
