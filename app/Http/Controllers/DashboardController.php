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

        $dashboard = null;

        if ($user->isSuperadmin()) {
            $dashboard = $dashboardService
                ->forSuperadmin($user);
        }

        return view('dashboard.index', [
            'user' => $user,
            'dashboard' => $dashboard,
        ]);
    }
}
