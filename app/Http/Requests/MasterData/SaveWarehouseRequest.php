<?php

namespace App\Http\Requests\MasterData;

use App\Models\Warehouse;
use App\Services\MasterData\MasterDataAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveWarehouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && app(MasterDataAccess::class)->allows($this->user());
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $unique = Rule::unique('warehouses', 'code');
        if ($this->route('warehouse') instanceof Warehouse) {
            $unique->ignore($this->route('warehouse'));
        }

        return [
            'code' => ['bail', 'required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/D', $unique],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'location' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['code.unique' => 'Kode sudah digunakan.', 'code.regex' => 'Kode hanya boleh berisi huruf, angka, tanda hubung, dan underscore.', 'photo.max' => 'Foto maksimal 2 MB.'];
    }
}
