<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'tanggal',
        'status',
        'terlambat',
        'keterangan',
        'file_surat',
        'foto_bukti',
        'waktu_absen',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'terlambat' => 'boolean',
            'waktu_absen' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}