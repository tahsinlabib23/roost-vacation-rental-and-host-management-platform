<?php

namespace App\Services;

use App\Models\IdentityVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class IdentityReviewService
{
    public function queue(User $admin, array $filters): array
    {
        Gate::forUser($admin)->authorize('viewAny', IdentityVerification::class);
        $search = $filters['q'] ?? '';
        $status = $filters['status'] ?? IdentityVerification::STATUS_PENDING;
        $query = IdentityVerification::query()->with('user:id,name,email,role');
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $pattern = '%'.addcslashes($search, '\\%_').'%';
            $query->where(function ($query) use ($pattern): void {
                $query->where('legal_name', 'like', $pattern)->orWhereHas('user', function ($query) use ($pattern): void {
                    $query->where('name', 'like', $pattern)->orWhere('email', 'like', $pattern);
                });
            });
        }
        $counts = IdentityVerification::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'submissions' => $query->orderByDesc('submitted_at')->orderByDesc('id')->paginate(10)->withQueryString(),
            'search' => $search, 'selectedStatus' => $status,
            'counts' => ['pending' => (int) ($counts['pending'] ?? 0), 'approved' => (int) ($counts['approved'] ?? 0), 'rejected' => (int) ($counts['rejected'] ?? 0)],
        ];
    }

    public function details(User $admin, IdentityVerification $submission): array
    {
        Gate::forUser($admin)->authorize('review', $submission);
        $submission->load(['user', 'reviewer:id,name']);
        $latestId = $submission->user->identityVerifications()->latest('id')->value('id');
        $canReview = $this->isUndecided($submission) && (int) $latestId === (int) $submission->id;
        $documents = $this->documents($submission);
        $prerequisitesMet = Gate::forUser($submission->user)->allows('create', IdentityVerification::class);

        return [
            'submission' => $submission, 'applicant' => $submission->user,
            'documents' => $documents, 'latestSubmissionId' => $latestId,
            'canReview' => $canReview,
            'canApprove' => $canReview && $prerequisitesMet && $this->documentsAvailable($documents),
            'prerequisitesMet' => $prerequisitesMet,
            'legacyExempt' => $submission->user->hasLegacyVerificationExemption(),
            'previousSubmissions' => $submission->user->identityVerifications()->where('id', '<>', $submission->id)
                ->with('reviewer:id,name')->latest('id')->take(5)->get(),
        ];
    }

    public function decide(User $admin, IdentityVerification $submission, string $decision, ?string $reason): IdentityVerification
    {
        Gate::forUser($admin)->authorize('review', $submission);
        if (! in_array($decision, [IdentityVerification::STATUS_APPROVED, IdentityVerification::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages(['decision' => 'Choose Approve or Reject.']);
        }
        $reason = $reason === null ? null : trim($reason);
        if ($decision === IdentityVerification::STATUS_REJECTED && ($reason === null || $reason === '' || mb_strlen($reason) > 1000)) {
            throw ValidationException::withMessages(['rejection_reason' => 'Provide a rejection reason of up to 1,000 characters.']);
        }

        return DB::transaction(function () use ($admin, $submission, $decision, $reason): IdentityVerification {
            // Same lock order as submission: applicant first, then the submission.
            $applicant = User::whereKey($submission->user_id)->lockForUpdate()->firstOrFail();
            $fresh = IdentityVerification::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($admin->fresh())->authorize('review', $fresh);
            if (! $this->isUndecided($fresh)) {
                throw ValidationException::withMessages(['decision' => 'This submission has already been reviewed. Its decision cannot be changed.']);
            }
            if ((int) $applicant->identityVerifications()->latest('id')->value('id') !== (int) $fresh->id) {
                throw ValidationException::withMessages(['decision' => 'A newer submission exists. Review the latest submission instead.']);
            }
            if ($decision === IdentityVerification::STATUS_APPROVED) {
                if (! Gate::forUser($applicant)->allows('create', IdentityVerification::class)) {
                    throw ValidationException::withMessages(['decision' => 'The applicant must complete email and phone verification before approval.']);
                }
                if (! $this->documentsAvailable($this->documents($fresh))) {
                    throw ValidationException::withMessages(['decision' => 'A required document image is missing. Reject this submission with instructions to upload new images.']);
                }
            }
            $fresh->forceFill([
                'status' => $decision, 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
                'rejection_reason' => $decision === IdentityVerification::STATUS_REJECTED ? $reason : null,
            ])->save();

            return $fresh;
        });
    }

    private function isUndecided(IdentityVerification $submission): bool
    {
        return $submission->status === IdentityVerification::STATUS_PENDING
            && $submission->reviewed_at === null && $submission->reviewed_by === null;
    }

    private function documents(IdentityVerification $submission): array
    {
        $documents = [[
            'side' => 'front', 'label' => $submission->document_type === IdentityVerification::DOCUMENT_PASSPORT ? 'Passport photo page' : 'National ID front',
            'available' => filled($submission->document_front_path) && Storage::disk('identity_documents')->exists($submission->document_front_path),
        ]];
        if ($submission->document_type === IdentityVerification::DOCUMENT_NATIONAL_ID) {
            $documents[] = ['side' => 'back', 'label' => 'National ID back', 'available' => filled($submission->document_back_path) && Storage::disk('identity_documents')->exists($submission->document_back_path)];
        }
        if (! array_key_exists($submission->document_type, IdentityVerification::DOCUMENT_TYPES)) {
            $documents[0]['available'] = false;
        }

        return $documents;
    }

    private function documentsAvailable(array $documents): bool
    {
        return collect($documents)->every(fn ($document) => $document['available']);
    }
}
