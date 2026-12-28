<?php

namespace App\Http\Controllers\Verification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Verification\SubmitIdentityVerificationRequest;
use App\Models\IdentityVerification;
use App\Services\IdentityVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IdentityVerificationController extends Controller
{
    public function show(Request $request, IdentityVerificationService $service): View
    {
        return view('verification.identity', $service->overview($request->user()));
    }

    public function store(SubmitIdentityVerificationRequest $request, IdentityVerificationService $service): RedirectResponse
    {
        $service->submit($request->user(), $request->validated());

        return redirect()->route('verification.identity.show')->with('status', 'Your ID has been submitted and is pending admin review. Uploading a document does not automatically verify your identity.');
    }

    public function document(IdentityVerification $identityVerification, string $side, IdentityVerificationService $service): StreamedResponse
    {
        Gate::authorize('view', $identityVerification);
        $file = $service->document($identityVerification, $side);

        return Storage::disk('identity_documents')->response($file['path'], $file['name'], [
            'Content-Type' => $file['mime'],
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
