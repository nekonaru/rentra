<?php

namespace App\Http\Requests;

use App\Support\NomorWa;
use Illuminate\Foundation\Http\FormRequest;

class SimpanPemesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('wa')) {
            $this->merge(['wa' => NomorWa::normalisasi($this->input('wa'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_penyewa' => ['required', 'string', 'max:120'],
            'wa' => ['required', 'regex:/^62[0-9]{8,14}$/'],
            'mulai' => ['required', 'date', 'after:now'],
            'selesai' => ['required', 'date', 'after:mulai'],
            'kode_promo' => ['nullable', 'string', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'wa.regex' => 'Nomor WhatsApp tidak valid. Isi dengan nomor HP Indonesia yang aktif.',
            'mulai.after' => 'Waktu mulai harus di masa depan.',
            'selesai.after' => 'Waktu selesai harus setelah waktu mulai.',
        ];
    }
}
