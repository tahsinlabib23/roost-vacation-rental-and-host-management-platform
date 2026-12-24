<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Http\Request;

class AccountAccessController extends Controller
{
    public function account(Request $request): View
    {
        return view('account.show', ['account' => $request->user()]);
    }

    public function help(Request $request): View
    {
        return view('account.help', ['isStaff' => $request->user()->role === 'admin']);
    }
}
