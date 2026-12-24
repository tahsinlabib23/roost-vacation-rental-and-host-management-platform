<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RegistrationEmailVerificationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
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

    public function store(Request $request, RegistrationEmailVerificationService $service): RedirectResponse
    {
        $proof = $service->currentProof($request->session()->get($service::SESSION_KEY));
        if (! $proof) {
            return redirect()->route('register')->withErrors(['email' => 'Verify your email before creating an account.']);
        }
        // A client-supplied email is never the source of the account email.
        $request->merge(['email' => $proof->email]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'role' => ['required', 'in:host,guest'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $service->register($proof->id, $validated);
        $request->session()->forget([$service::SESSION_KEY, 'registration_pending_email']);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
