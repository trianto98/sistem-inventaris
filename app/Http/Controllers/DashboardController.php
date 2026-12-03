<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    public function index(
        Request $request
    ): Response|RedirectResponse {
        $user = $request->user();

        if (! $user->isActive()) {
            return redirect()->route('account.status');
        }

        return response('Halaman Dashboard');
    }
}
