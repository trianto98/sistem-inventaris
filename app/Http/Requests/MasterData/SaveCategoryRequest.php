<?php

namespace App\Http\Requests\MasterData;

use App\Models\Category;
use App\Services\MasterData\MasterDataAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()
            && app(MasterDataAccess::class)
                ->allows($this->user());
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');
        $name = $this->input('name');

        $this->merge([
            'code' => is_string($code)
                ? strtoupper(trim($code))
                : $code,

            'name' => is_string($name)
                ? trim($name)
                : $name,
        ]);
    }

    public function rules(): array
    {
        $category = $this->route('category');

        $uniqueCode = Rule::unique('categories', 'code');

        $uniqueName = Rule::unique('categories', 'name');

        if ($category instanceof Category) {
            $uniqueCode->ignore($category);
            $uniqueName->ignore($category);
        }

        return [
            'code' => [
                'bail',
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9][A-Z0-9_-]*$/',
                $uniqueCode,
            ],

            'name' => [
                'bail',
                'required',
                'string',
                'max:100',
                $uniqueName,
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode kategori wajib diisi.',

            'code.string' => 'Kode kategori harus berupa teks.',

            'code.max' => 'Kode kategori maksimal 30 karakter.',

            'code.regex' => 'Kode kategori hanya boleh menggunakan huruf, angka, tanda hubung, dan underscore.',

            'code.unique' => 'Kode kategori sudah digunakan.',

            'name.required' => 'Nama kategori wajib diisi.',

            'name.string' => 'Nama kategori harus berupa teks.',

            'name.max' => 'Nama kategori maksimal 100 karakter.',

            'name.unique' => 'Nama kategori sudah digunakan.',

            'description.string' => 'Deskripsi harus berupa teks.',

            'description.max' => 'Deskripsi maksimal 2.000 karakter.',

            'is_active.required' => 'Status kategori wajib ditentukan.',

            'is_active.boolean' => 'Status kategori tidak valid.',
        ];
    }
}
