<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHolidayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $mode = (string) $this->input('mode', 'single');

        return [
            'mode' => ['required', Rule::in(['single', 'range'])],
            'tanggal' => [
                Rule::requiredIf(fn () => $mode === 'single'),
                'nullable',
                'date_format:Y-m-d',
            ],
            'tanggal_mulai' => [
                Rule::requiredIf(fn () => $mode === 'range'),
                'nullable',
                'date_format:Y-m-d',
            ],
            'tanggal_selesai' => [
                Rule::requiredIf(fn () => $mode === 'range'),
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:tanggal_mulai',
            ],
            'keterangan' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'mode.required' => 'Mode input hari libur wajib dipilih.',
            'mode.in' => 'Mode input hari libur tidak valid.',
            'tanggal.required' => 'Tanggal libur wajib diisi.',
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'tanggal_mulai.required' => 'Tanggal mulai libur wajib diisi.',
            'tanggal_mulai.date_format' => 'Format tanggal mulai harus YYYY-MM-DD.',
            'tanggal_selesai.required' => 'Tanggal selesai libur wajib diisi.',
            'tanggal_selesai.date_format' => 'Format tanggal selesai harus YYYY-MM-DD.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'keterangan.required' => 'Keterangan hari libur wajib diisi.',
            'keterangan.max' => 'Keterangan hari libur maksimal 100 karakter.',
        ];
    }
}