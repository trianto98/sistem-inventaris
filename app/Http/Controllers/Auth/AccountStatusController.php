<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AccountStatusController extends Controller
{
    public function show(
        Request $request
    ): Response|RedirectResponse {
        $user = $request->user();

        if ($user->isActive()) {
            return redirect()->route('dashboard');
        }

        return response(
            'Status akun: '.$user->status
        );
    }
}
