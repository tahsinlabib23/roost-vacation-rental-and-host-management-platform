<?php

namespace App\Http\Controllers\Verification;

use App\Http\Controllers\Controller;
use App\Services\VerificationStatusService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function __invoke(Request $request, VerificationStatusService $service): View
    {
        abort_unless(in_array($request->user()->role, ['guest', 'host'], true), 403);

        return view('verification.index', ['verification' => $service->forUser($request->user()), 'account' => $request->user()]);
    }
}
