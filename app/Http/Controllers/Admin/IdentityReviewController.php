<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Verification\IdentityReviewFilterRequest;
use App\Http\Requests\Verification\ReviewIdentityVerificationRequest;
use App\Models\IdentityVerification;
use App\Services\IdentityReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class IdentityReviewController extends Controller
{
    public function index(IdentityReviewFilterRequest $request, IdentityReviewService $service): View
    {
        return view('admin.identity.index', $service->queue($request->user(), $request->validated()));
    }

    public function show(Request $request, IdentityVerification $identityVerification, IdentityReviewService $service): View
    {
        return view('admin.identity.show', $service->details($request->user(), $identityVerification));
    }

    public function decide(ReviewIdentityVerificationRequest $request, IdentityVerification $identityVerification, IdentityReviewService $service): RedirectResponse
    {
        try {
            $reviewed = $service->decide($request->user(), $identityVerification, $request->validated('decision'), $request->validated('rejection_reason'));
        } catch (ValidationException $exception) {
            return redirect()->route('admin.identity.show', $identityVerification)->withErrors($exception->errors())
                ->withInput($request->only('rejection_reason'));
        }

        return redirect()->route('admin.identity.show', $reviewed)->with('status', $reviewed->isApproved()
            ? 'Identity approved. The applicant’s verification status has been updated.'
            : 'Submission rejected. The applicant can see your reason and submit corrected images.');
    }
}
