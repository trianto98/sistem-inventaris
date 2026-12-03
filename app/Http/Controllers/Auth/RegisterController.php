<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function create(): Response
    {
        return response('Halaman Registrasi');
    }

    public function store(
        RegisterRequest $request
    ): RedirectResponse {
        $data = $request->validated();

        try {
            $user = DB::transaction(
                function () use ($data, $request) {
                    $role = Role::where('name', 'user')
                        ->firstOrFail();

                    $user = new User([
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'phone' => $data['phone'] ?? null,
                        'department' => $data['department'] ?? null,
                        'password' => $data['password'],
                    ]);

                    $user->role_id = $role->id;
                    $user->status = 'pending';

                    $user->save();

                    $log = $user->activityLogs()->make([
                        'module' => 'authentication',
                        'action' => 'registered',
                        'description' => 'Pengguna melakukan registrasi akun.',
                        'new_values' => [
                            'role' => 'user',
                            'status' => 'pending',
                        ],
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'occurred_at' => now(),
                    ]);

                    $log->subject()->associate($user);

                    $log->save();

                    $administrators = User::query()
                        ->where('status', 'active')
                        ->whereHas('role', function ($query) {
                            $query->whereIn('name', [
                                'admin',
                                'superadmin',
                            ]);
                        })
                        ->get();

                    Notification::send(
                        $administrators,
                        new SystemNotification(
                            event: 'account.registered',
                            title: 'Registrasi Akun Baru',
                            message: $user->name
                                .' telah mendaftar dan menunggu persetujuan.',
                            subjectType: 'user',
                            subjectId: $user->id,
                        )
                    );

                    return $user;
                }
            );
        } catch (UniqueConstraintViolationException $exception) {
            if (
                User::where('email', $data['email'])
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'email' => 'Email sudah terdaftar.',
                ]);
            }

            throw $exception;
        }

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()
            ->route('account.status')
            ->with(
                'success',
                'Registrasi berhasil. Silakan menunggu persetujuan Administrator.'
            );
    }
}
