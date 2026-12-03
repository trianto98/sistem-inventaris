<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                abort(401, 'Authentication diperlukan.');
            }

            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            if ($request->expectsJson()) {
                abort(403, 'Akun kamu belum aktif.');
            }

            return redirect()->route('account.status');
        }

        return $next($request);
    }
}
