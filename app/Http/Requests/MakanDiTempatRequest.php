<?php

namespace App\Http\Requests;

use App\Support\NomorWa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class MakanDiTempatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $items = [];
        foreach ((array) $this->input('items', []) as $menuId => $qty) {
            if (is_numeric($menuId) && (int) $menuId > 0) {
                $items[(int) $menuId] = (int) $qty;
            }
        }

        $this->merge([
            'nama' => trim(preg_replace('/\s+/', ' ', (string) $this->input('nama'))),
            'no_wa' => NomorWa::rapikan($this->input('no_wa')),
            'items' => $items,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'min:3', 'max:60', "regex:/^[\pL .'\-]+$/u"],
            'no_wa' => ['required', 'regex:/^08\d{8,11}$/'],
            'jumlah_tamu' => ['required', 'integer', 'min:1', 'max:50'],
            'items' => ['required', 'array'],
            'items.*' => ['integer', 'min:0', 'max:'.config('resto.maks_qty')],
            'catatan' => ['nullable', 'string', 'max:255'],
            'setuju' => ['accepted'],
            'token' => ['required', 'string'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $jam = now()->format('H:i');
            $buka = config('resto.jam_buka');
            $tutup = config('resto.jam_tutup');

            if ($jam < $buka || $jam >= $tutup) {
                $validator->errors()->add('items', "Resto hanya melayani pukul {$buka} sampai {$tutup}.");

                return;
            }

            if ($this->itemTerpilih() === []) {
                $validator->errors()->add('items', 'Pilih minimal 1 menu terlebih dahulu.');
            }
        }];
    }

    /** @return array<int, int> */
    public function itemTerpilih(): array
    {
        return array_filter(
            $this->validated('items', []),
            fn (int $qty) => $qty > 0
        );
    }

    public function messages(): array
    {
        return [
            'no_wa.regex' => 'Nomor WhatsApp harus diawali 08 dan berisi 10 sampai 13 angka.',
            'nama.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, atau tanda petik.',
            'items.required' => 'Pilih minimal 1 menu terlebih dahulu.',
            'setuju.accepted' => 'Centang persetujuan aturan resto terlebih dahulu.',
        ];
    }
}
