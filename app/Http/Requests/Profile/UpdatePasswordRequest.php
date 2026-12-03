<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    protected $errorBag = 'password';

    public function authorize(): bool
    {
        return $this->user()?->isActive() === true;
    }

    public function rules(): array
    {
        $minimum = config(
            'password-policy.min_length',
            8
        );

        $maximumBytes = config(
            'password-policy.max_bytes',
            72
        );

        return [
            'current_password' => [
                'bail',
                'required',
                'string',

                function ($attribute, $value, $fail) use (
                    $maximumBytes
                ) {
                    if (strlen($value) > $maximumBytes) {
                        $fail(
                            'Password saat ini tidak valid.'
                        );
                    }
                },

                'current_password:web',
            ],

            'password' => [
                'bail',
                'required',
                'string',
                'min:'.$minimum,
                'confirmed',
                'different:current_password',

                function ($attribute, $value, $fail) use (
                    $maximumBytes
                ) {
                    if (strlen($value) > $maximumBytes) {
                        $fail(
                            'Password maksimal '
                            .$maximumBytes
                            .' byte.'
                        );
                    }

                    if (str_contains($value, "\0")) {
                        $fail(
                            'Password mengandung karakter yang tidak valid.'
                        );
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Password saat ini wajib diisi.',

            'current_password.current_password' => 'Password saat ini tidak sesuai.',

            'password.required' => 'Password baru wajib diisi.',

            'password.string' => 'Password baru harus berupa teks.',

            'password.min' => 'Password baru minimal :min karakter.',

            'password.confirmed' => 'Konfirmasi password baru tidak sesuai.',

            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ];
    }
}
