<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendRegistrationVerificationRequest;
use App\Http\Requests\Auth\ConfirmRegistrationEmailRequest;
use App\Services\RegistrationEmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationEmailController extends Controller
{
    public function create(Request $request, RegistrationEmailVerificationService $service): View
    {
        return view('auth.verify-registration-email', [
            'verifiedEmail' => $service->currentProof($request->session()->get($service::SESSION_KEY))?->email,
            'pendingEmail' => $request->session()->get('registration_pending_email'),
            'localLogMailer' => app()->environment('local') && config('mail.default') === 'log',
        ]);
    }

    public function send(SendRegistrationVerificationRequest $request, RegistrationEmailVerificationService $service): RedirectResponse
    {
        $email = $request->validated('email');
        $proofId = $service->send($email);
        $request->session()->put('registration_pending_email_id', $proofId);
        $request->session()->forget($service::SESSION_KEY);
        $request->session()->put('registration_pending_email', $email);

        return redirect()->route('register')->with('status', 'A verification code has been sent. It expires in 5 minutes.');
    }

    public function verify(ConfirmRegistrationEmailRequest $request, RegistrationEmailVerificationService $service): RedirectResponse
    {
        $id = $request->session()->get('registration_pending_email_id');
        $result = is_int($id) || (is_string($id) && ctype_digit($id))
            ? $service->verify((int) $id, $request->validated('email_verification_code'))
            : ['status' => 'invalid'];
        if ($result['status'] !== 'verified') {
            $message = match ($result['status']) {
                'expired' => 'This code has expired. Request a new code.',
                'used' => 'This code is no longer valid. Request a new code.',
                'registered' => 'This email already has an account. Please sign in.',
                default => 'The code is incorrect or the request is invalid. Please try again.',
            };
            return redirect()->route('register')->withErrors(['email_verification_code' => $message]);
        }
        $request->session()->regenerate();
        $request->session()->put($service::SESSION_KEY, $result['proof_id']);
        $request->session()->forget(['registration_pending_email', 'registration_pending_email_id']);
        return redirect()->route('register.details')->with('status', 'Your email is verified. Complete your registration below.');
    }
}
