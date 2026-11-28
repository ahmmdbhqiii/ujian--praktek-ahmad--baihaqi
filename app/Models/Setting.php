<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'nilai',
    ];

    public static function getNilai(string $nama, ?string $default = null): ?string
    {
        $record = static::query()->where('nama', $nama)->first();

        return $record !== null ? $record->nilai : $default;
    }

    public static function setNilai(string $nama, ?string $nilai): void
    {
        static::query()->updateOrInsert(
            ['nama' => $nama],
            [
                'nilai' => $nilai,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }
}