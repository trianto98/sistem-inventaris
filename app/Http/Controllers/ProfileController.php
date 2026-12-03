<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\User;
use App\Services\ProfileService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', [
            'user' => $request->user(),
        ]);
    }

    public function update(
        UpdateProfileRequest $request,
        ProfileService $profileService
    ): RedirectResponse {
        $data = $request->validated();

        try {
            $account = $profileService->updateProfile(
                user: $request->user(),
                data: $data,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (UniqueConstraintViolationException $exception) {
            $emailExists = User::query()
                ->where('email', $data['email'])
                ->where(
                    'id',
                    '!=',
                    $request->user()->id
                )
                ->exists();

            if (! $emailExists) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'email' => 'Alamat email sudah digunakan.',
            ])->errorBag('profile');
        }

        Auth::guard('web')->setUser($account);

        return redirect()
            ->route('profile.show')
            ->with(
                'success',
                'Profil berhasil diperbarui.'
            );
    }

    public function updatePassword(
        UpdatePasswordRequest $request,
        ProfileService $profileService
    ): RedirectResponse {
        $account = $profileService->updatePassword(
            user: $request->user(),
            data: $request->validated(),
            currentSessionId: $request->session()->getId(),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        Auth::guard('web')->setUser($account);

        $request->session()->regenerate(true);

        return redirect()
            ->route('profile.show')
            ->with(
                'success',
                'Password berhasil diperbarui. Sesi login lain telah dihapus.'
            );
    }
}
