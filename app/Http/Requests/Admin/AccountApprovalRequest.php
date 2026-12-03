<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AccountApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user
            && $user->isActive()
            && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function rules(): array
    {
        return [
            'decision' => [
                'required',
                'string',
                'in:approved,rejected',
            ],

            'notes' => [
                'nullable',
                'required_if:decision,rejected',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan wajib dipilih.',

            'decision.in' => 'Keputusan persetujuan tidak valid.',

            'notes.required_if' => 'Alasan penolakan wajib diisi.',

            'notes.string' => 'Catatan harus berupa teks.',

            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
