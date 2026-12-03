<?php

namespace App\Http\Requests\MasterData;

use App\Models\Item;
use App\Services\MasterData\MasterDataAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveItemRequest extends FormRequest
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
        $unique = Rule::unique('items', 'code');
        if ($this->route('item') instanceof Item) {
            $unique->ignore($this->route('item'));
        }

        return [
            'code' => ['bail', 'required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/D', $unique],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:30'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['code.unique' => 'Kode sudah digunakan.', 'code.regex' => 'Kode hanya boleh berisi huruf, angka, tanda hubung, dan underscore.', 'photo.max' => 'Foto maksimal 2 MB.'];
    }
}
