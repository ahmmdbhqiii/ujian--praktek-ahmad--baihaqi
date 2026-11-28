<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportStudentCsvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'csv_file.required' => 'File CSV wajib dipilih.',
            'csv_file.file' => 'Input harus berupa file yang valid.',
            'csv_file.mimes' => 'Format file harus CSV (.csv atau .txt).',
            'csv_file.max' => 'Ukuran file CSV maksimal 5 MB.',
        ];
    }
}