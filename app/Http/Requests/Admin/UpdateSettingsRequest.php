<?php

namespace App\Http\Requests\Admin;

use App\Support\AbsensiRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'jam_buka' => ['required', 'date_format:H:i'],
            'jam_terlambat' => ['required', 'date_format:H:i'],
            'jam_tutup' => ['required', 'date_format:H:i'],
            'hari_aktif' => ['required', 'array', 'min:1'],
            'hari_aktif.*' => ['string', Rule::in(AbsensiRules::HARI_DAFTAR)],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $buka = (string) $this->input('jam_buka');
            $terlambat = (string) $this->input('jam_terlambat');
            $tutup = (string) $this->input('jam_tutup');

            if ($buka !== '' && $terlambat !== '' && $buka > $terlambat) {
                $validator->errors()->add('jam_terlambat', 'Batas tepat waktu tidak boleh lebih awal dari jam buka.');
            }
            if ($terlambat !== '' && $tutup !== '' && $terlambat > $tutup) {
                $validator->errors()->add('jam_tutup', 'Jam tutup tidak boleh lebih awal dari batas tepat waktu.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'jam_buka.required' => 'Jam buka wajib diisi.',
            'jam_buka.date_format' => 'Format jam buka harus HH:MM (contoh 06:30).',
            'jam_terlambat.required' => 'Batas tepat waktu wajib diisi.',
            'jam_terlambat.date_format' => 'Format batas tepat waktu harus HH:MM (contoh 07:15).',
            'jam_tutup.required' => 'Jam tutup wajib diisi.',
            'jam_tutup.date_format' => 'Format jam tutup harus HH:MM (contoh 09:00).',
            'hari_aktif.required' => 'Pilih minimal satu hari absensi aktif.',
            'hari_aktif.min' => 'Pilih minimal satu hari absensi aktif.',
            'hari_aktif.*.in' => 'Nama hari tidak valid.',
        ];
    }
}