<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    protected $errorBag = 'profile';

    public function authorize(): bool
    {
        return $this->user()?->isActive() === true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => mb_strtolower(
                    trim($this->input('email'))
                ),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',

                Rule::unique('users', 'email')
                    ->ignore($this->user()->id),
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'department' => [
                'nullable',
                'string',
                'max:100',
            ],

            'current_password' => [
                'bail',
                'required',
                'string',

                function ($attribute, $value, $fail) {
                    if (strlen($value) > 72) {
                        $fail(
                            'Password saat ini tidak valid.'
                        );
                    }
                },

                'current_password:web',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',

            'name.string' => 'Nama lengkap harus berupa teks.',

            'name.max' => 'Nama lengkap maksimal 255 karakter.',

            'email.required' => 'Alamat email wajib diisi.',

            'email.email' => 'Format alamat email tidak valid.',

            'email.max' => 'Alamat email maksimal 255 karakter.',

            'email.unique' => 'Alamat email sudah digunakan.',

            'phone.max' => 'Nomor telepon maksimal 30 karakter.',

            'department.max' => 'Departemen maksimal 100 karakter.',

            'current_password.required' => 'Password saat ini wajib diisi.',

            'current_password.current_password' => 'Password saat ini tidak sesuai.',
        ];
    }
}
