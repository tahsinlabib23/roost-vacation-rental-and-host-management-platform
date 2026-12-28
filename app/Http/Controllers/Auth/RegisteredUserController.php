<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CompleteRegistrationRequest;
use App\Services\AccountRegistrationService;
use App\Services\RegistrationEmailVerificationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(Request $request, RegistrationEmailVerificationService $service): View|RedirectResponse
    {
        $proof = $service->currentProof($request->session()->get($service::SESSION_KEY));
        if (! $proof) {
            return redirect()->route('register')->with('status', 'Verify your email before completing registration.');
        }

        return view('auth.register', ['verifiedEmail' => $proof->email]);
    }

    public function store(CompleteRegistrationRequest $request, AccountRegistrationService $service): RedirectResponse
    {
        $user = $service->register($request->registrationProof()->id, $request->validated());
        $request->session()->forget([RegistrationEmailVerificationService::SESSION_KEY, 'registration_pending_email']);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.index')->with('status', 'Your account has been created. Your email is verified; phone and identity verification are next.');
    }
}
