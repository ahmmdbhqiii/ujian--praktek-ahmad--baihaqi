<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'nis' => ['required', 'string', 'max:30', Rule::unique('students', 'nis')],
            'nama' => ['required', 'string', 'max:120'],
            'kelas' => ['required', 'string', 'max:50'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')],
            'password' => ['required', 'string', 'min:4', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS sudah terdaftar.',
            'nama.required' => 'Nama siswa wajib diisi.',
            'kelas.required' => 'Kelas wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
            'username.required' => 'Username akun siswa wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'password.required' => 'Password akun siswa wajib diisi.',
            'password.min' => 'Password minimal 4 karakter.',
        ];
    }
}