<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        DashboardService $dashboardService
    ): View {
        $user = $request->user();

        $dashboard = match (true) {
            $user->isSuperadmin() => $dashboardService->forSuperadmin($user),

            $user->isAdmin() => $dashboardService->forAdmin($user),

            $user->isUser() => $dashboardService->forUser($user),

            default => null,
        };

        return view('dashboard.index', [
            'user' => $user,
            'dashboard' => $dashboard,
        ]);
    }
}
