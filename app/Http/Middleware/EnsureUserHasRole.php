<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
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

        $userRole = $user->role?->name;

        if (
            $userRole === null
            || ! in_array($userRole, $roles, true)
        ) {
            abort(
                403,
                'Kamu tidak memiliki izin untuk mengakses fitur ini.'
            );
        }

        return $next($request);
    }
}
