<?php

namespace App\Services;

use App\Models\IdentityVerification;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class IdentityVerificationService
{
    public function overview(User $user): array
    {
        Gate::forUser($user)->authorize('viewPortal', IdentityVerification::class);
        $user = $user->fresh();
        $latest = $user->identityVerifications()->latest('id')->first();
        $eligible = Gate::forUser($user)->allows('create', IdentityVerification::class);

        return [
            'latestSubmission' => $latest,
            'history' => $user->identityVerifications()->latest('id')->paginate(10),
            'documentTypes' => IdentityVerification::DOCUMENT_TYPES,
            'prerequisitesMet' => $eligible,
            'canSubmit' => $eligible && (! $latest || $latest->status === IdentityVerification::STATUS_REJECTED),
            'legacyExempt' => $user->hasLegacyVerificationExemption(),
            'emailVerified' => $user->email_verified_at !== null,
        ];
    }

    public function submit(User $user, array $data): IdentityVerification
    {
        $directory = null;
        try {
            return DB::transaction(function () use ($user, $data, &$directory): IdentityVerification {
                $freshUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                Gate::forUser($freshUser)->authorize('create', IdentityVerification::class);
                $latest = $freshUser->identityVerifications()->latest('id')->lockForUpdate()->first();
                if ($latest && $latest->status !== IdentityVerification::STATUS_REJECTED) {
                    throw ValidationException::withMessages(['identity' => 'You already have a pending or approved submission. A new submission is available only after rejection.']);
                }
                $directory = 'users/'.$user->id.'/'.Str::uuid();
                $disk = Storage::disk('identity_documents');
                $front = $disk->putFile($directory, $data['document_front']);
                $back = $data['document_type'] === IdentityVerification::DOCUMENT_NATIONAL_ID
                    ? $disk->putFile($directory, $data['document_back']) : null;
                if (! $front || ($data['document_type'] === IdentityVerification::DOCUMENT_NATIONAL_ID && ! $back)) {
                    throw new \RuntimeException('Document storage failed.');
                }

                return $freshUser->identityVerifications()->create([
                    'legal_name' => $data['legal_name'], 'document_type' => $data['document_type'],
                    'document_front_path' => $front, 'document_back_path' => $back, 'submitted_at' => now(),
                ])->refresh();
            });
        } catch (Throwable $exception) {
            if ($directory !== null) {
                try {
                    Storage::disk('identity_documents')->deleteDirectory($directory);
                } catch (Throwable $cleanupException) {
                    // Preserve the original failure; do not expose private paths or files.
                    logger()->warning('Identity upload cleanup failed. Private storage requires inspection.');
                }
            }
            if ($exception instanceof ValidationException || $exception instanceof AuthorizationException) {
                throw $exception;
            }
            throw ValidationException::withMessages(['identity' => 'We could not save your ID submission. Please select your images again and retry.']);
        }
    }

    public function document(IdentityVerification $submission, string $side): array
    {
        abort_unless(in_array($side, ['front', 'back'], true), 404);
        $path = $side === 'front' ? $submission->document_front_path : $submission->document_back_path;
        $extension = $path ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';
        $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$extension] ?? null;
        abort_unless($path && $mime && Storage::disk('identity_documents')->exists($path), 404);

        return ['path' => $path, 'name' => 'identity-'.$side.'.'.$extension, 'mime' => $mime];
    }
}
