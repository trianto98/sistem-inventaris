<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(
        LoginRequest $request
    ): RedirectResponse {
        $credentials = $request->validated();

        $key = $this->throttleKey($request);

        if (
            RateLimiter::tooManyAttempts(
                $key,
                self::MAX_ATTEMPTS
            )
        ) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan login. '
                    ."Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit(
                $key,
                self::DECAY_SECONDS
            );

            $this->logFailedLogin($request);

            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();

        $user = $request->user();

        $log = $user->activityLogs()->make([
            'module' => 'authentication',
            'action' => 'login_success',
            'description' => 'Pengguna berhasil login.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'occurred_at' => now(),
        ]);

        $log->subject()->associate($user);

        $log->save();

        if (! $user->isActive()) {
            return redirect()->route('account.status');
        }

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($user) {
            try {
                ActivityLog::create([
                    'actor_id' => $user->id,
                    'module' => 'authentication',
                    'action' => 'logout',
                    'description' => 'Pengguna keluar dari sistem.',

                    'subject_type' => $user->getMorphClass(),
                    'subject_id' => $user->id,

                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),

                    'occurred_at' => now(),
                ]);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return redirect()
            ->route('login')
            ->with('success', 'Kamu telah berhasil keluar dari sistem.');
    }

    private function throttleKey(
        LoginRequest $request
    ): string {
        return 'login:'.hash(
            'sha256',
            $request->input('email').'|'.$request->ip()
        );
    }

    private function logFailedLogin(
        LoginRequest $request
    ): void {
        ActivityLog::create([
            'module' => 'authentication',
            'action' => 'login_failed',
            'description' => 'Percobaan login gagal.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'occurred_at' => now(),
        ]);
    }
}
