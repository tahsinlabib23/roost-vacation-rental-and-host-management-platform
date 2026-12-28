<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdminAccountRemovalService
{
    public function remove(User $user): void
    {
        try {
            $paths = DB::transaction(function () use ($user) {
                $account = User::query()->lockForUpdate()->findOrFail($user->id);
                $submissions = $account->identityVerifications()->lockForUpdate()->get();
                $paths = $submissions->flatMap(fn ($submission) => [
                    $submission->document_front_path, $submission->document_back_path,
                ])->filter()->all();
                // Explicit account removal handles F11's restrictive history link.
                $account->identityVerifications()->delete();
                $account->delete();

                return $paths;
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[1] ?? null) !== 1451) {
                throw $exception;
            }
            throw ValidationException::withMessages([
                'user' => 'This account has protected booking or conversation history. Suspend it instead.',
            ]);
        }

        if ($paths !== []) {
            Storage::disk('identity_documents')->delete($paths);
        }
    }
}
