<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureVerifiedAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user()?->fresh();
        abort_unless($user, 401);
        // Read current approval data on every request, rather than a session verification flag.
        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        if ($request->routeIs('admin.*')) {
            abort_unless($user->role === 'admin', 403);
        } elseif ($user->role === 'admin' && $request->routeIs('deposits.*', 'disputes.*')) {
            // Deposit and dispute mediation routes have their own admin policy checks.
        } elseif (! $request->routeIs('dashboard', 'verification.*', 'account.show', 'help.index', 'logout')) {
            abort_unless(in_array($user->role, ['guest', 'host'], true), 403);
            if (! $user->isFullyVerified()) {
                $message = 'Complete email and phone verification and receive ID approval before using this feature.';
                $response = $request->expectsJson()
                    ? response()->json(['message' => $message, 'code' => 'verification_required', 'verification_url' => route('verification.index')], 403)
                    : redirect()->route('verification.index')->with('verification_required', $message);
                $response->headers->set('Cache-Control', 'private, no-store');

                return $response;
            }
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
