<?php

namespace App\Http\Requests;

use App\Models\Menu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            // terima input "25.000" maupun "25000"
            'harga' => preg_replace('/[.\s]/', '', (string) $this->input('harga')),
            'tersedia' => $this->boolean('tersedia'),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100', Rule::unique('menus')->ignore($this->route('menu'))->withoutTrashed()],
            'kategori' => ['required', Rule::in(array_keys(Menu::KATEGORI))],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'harga' => ['required', 'integer', 'min:500', 'max:10000000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tersedia' => ['boolean'],
        ];
    }
}
