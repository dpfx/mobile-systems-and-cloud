<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tells a signed-in person whether their registration is still waiting for
 * approval or was declined.
 */
class AccountStatusController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('account.status', ['user' => $request->user()]);
    }
}
