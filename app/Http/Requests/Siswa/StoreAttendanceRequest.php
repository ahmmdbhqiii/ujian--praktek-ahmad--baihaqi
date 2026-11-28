<?php

namespace App\Http\Requests\Siswa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'siswa';
    }

    public function rules(): array
    {
        $status = (string) $this->input('status');

        return [
            'status' => ['required', 'string', Rule::in(['hadir', 'izin', 'sakit'])],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'foto_bukti' => [
                Rule::requiredIf(fn () => $status === 'hadir'),
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png',
                'max:6144',
            ],
            'file_surat' => [
                Rule::requiredIf(fn () => in_array($status, ['izin', 'sakit'], true)),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:4096',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Pilih salah satu status absensi (Hadir, Izin, atau Sakit).',
            'status.in' => 'Status absensi tidak valid.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
            'foto_bukti.required' => 'Untuk status Hadir, foto langsung lewat kamera wajib diambil.',
            'foto_bukti.image' => 'Foto bukti harus berupa file gambar.',
            'foto_bukti.mimes' => 'Foto bukti harus berformat JPG/JPEG/PNG.',
            'foto_bukti.max' => 'Ukuran foto bukti maksimal 6 MB.',
            'file_surat.required' => 'Untuk status Izin atau Sakit, file surat wajib diunggah (JPG/PNG/PDF, maks 4 MB).',
            'file_surat.mimes' => 'File surat harus berformat JPG, PNG, atau PDF.',
            'file_surat.max' => 'Ukuran file surat maksimal 4 MB.',
        ];
    }
}