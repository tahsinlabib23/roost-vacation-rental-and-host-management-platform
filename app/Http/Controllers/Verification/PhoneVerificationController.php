<?php

namespace App\Http\Controllers\Verification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Verification\ConfirmPhoneVerificationRequest;
use App\Http\Requests\Verification\SendPhoneVerificationRequest;
use App\Services\PhoneVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhoneVerificationController extends Controller
{
    public function show(Request $request, PhoneVerificationService $service): View
    {
        return view('verification.phone', ['phone' => $service->overview($request->user())]);
    }

    public function send(SendPhoneVerificationRequest $request, PhoneVerificationService $service): RedirectResponse
    {
        $service->send($request->user(), $request->validated('phone_number'));

        return redirect()->route('verification.phone.show')->with('status', 'Your SMS code has been requested. It may take a moment to arrive. Use the latest code within 5 minutes.');
    }

    public function confirm(ConfirmPhoneVerificationRequest $request, PhoneVerificationService $service): RedirectResponse
    {
        $service->confirm($request->user(), (int) $request->validated('challenge_id'), $request->validated('phone_verification_code'));

        return redirect()->route('verification.index')->with('status', 'Your phone number is verified. Your verification progress has been updated.');
    }
}
