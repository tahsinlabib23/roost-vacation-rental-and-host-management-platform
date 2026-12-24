<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendRegistrationVerificationRequest;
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
        $service->send($email);
        $request->session()->forget($service::SESSION_KEY);
        $request->session()->put('registration_pending_email', $email);

        return redirect()->route('register')->with('status', 'A verification link has been sent. It expires in 30 minutes.');
    }

    public function verify(Request $request, int $verification, string $token, RegistrationEmailVerificationService $service): View|RedirectResponse
    {
        $result = $request->hasValidSignature()
            ? $service->verify($verification, $token)
            : ['status' => is_numeric($request->query('expires')) && (int) $request->query('expires') < now()->timestamp ? 'expired' : 'invalid'];

        if ($result['status'] !== 'verified') {
            return view('auth.registration-email-result', ['result' => $result['status']]);
        }

        $request->session()->regenerate();
        $request->session()->put($service::SESSION_KEY, $result['proof_id']);
        $request->session()->forget('registration_pending_email');

        return redirect()->route('register.details')->with('status', 'Your email is verified. Complete your registration below.');
    }
}
