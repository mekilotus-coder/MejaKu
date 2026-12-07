<?php

namespace App\Http\Requests;

use App\Support\NomorWa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => trim(preg_replace('/\s+/', ' ', (string) $this->input('nama'))),
            'no_wa' => NomorWa::rapikan($this->input('no_wa')),
        ]);
    }

    public function rules(): array
    {
        return [
            'tipe' => ['required', Rule::in(['reservasi', 'di_tempat'])],
            'nama' => ['required', 'string', 'min:3', 'max:60', "regex:/^[\pL .'\-]+$/u"],
            'no_wa' => ['required', 'regex:/^08\d{8,11}$/'],
            'tanggal' => ['exclude_unless:tipe,reservasi', 'required', 'date_format:Y-m-d'],
            'jam' => ['exclude_unless:tipe,reservasi', 'required', 'date_format:H:i'],
            'meja_id' => ['required', 'integer', 'exists:meja,id'],
            'jumlah_tamu' => ['required', 'integer', 'min:1', 'max:50'],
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

            $waktu = $this->waktu();
            $jam = $waktu->format('H:i');
            $buka = config('resto.jam_buka');
            $tutup = config('resto.jam_tutup');

            if ($jam < $buka || $jam >= $tutup) {
                $validator->errors()->add('jam', "Resto hanya melayani pukul {$buka} sampai {$tutup}.");

                return;
            }

            if ($this->input('tipe') !== 'reservasi') {
                return;
            }

            if ($waktu->lt(now()->addMinutes(config('resto.min_reservasi_menit')))) {
                $validator->errors()->add('jam', 'Reservasi minimal '.config('resto.min_reservasi_menit').' menit dari sekarang.');
            } elseif ($waktu->gt(now()->addDays(config('resto.maks_hari_reservasi'))->endOfDay())) {
                $validator->errors()->add('tanggal', 'Reservasi maksimal '.config('resto.maks_hari_reservasi').' hari ke depan.');
            }
        }];
    }

    public function waktu(): Carbon
    {
        return $this->input('tipe') === 'reservasi'
            ? Carbon::createFromFormat('Y-m-d H:i', $this->input('tanggal').' '.$this->input('jam'))->startOfMinute()
            : now()->startOfMinute();
    }

    public function messages(): array
    {
        return [
            'no_wa.regex' => 'Nomor WhatsApp harus diawali 08 dan berisi 10 sampai 13 angka.',
            'nama.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, atau tanda petik.',
            'meja_id.required' => 'Silakan pilih meja.',
            'setuju.accepted' => 'Centang persetujuan aturan resto terlebih dahulu.',
        ];
    }
}
