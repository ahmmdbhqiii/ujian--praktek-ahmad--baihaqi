<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Admin
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator Sekolah',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]
        );

        // 2. Akun & Profil Contoh Siswa (NIS 1001, siswa1 / siswa123)
        $siswaUser = User::updateOrCreate(
            ['username' => 'siswa1'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('siswa123'),
                'role' => 'siswa',
            ]
        );

        DB::table('students')->updateOrInsert(
            ['user_id' => $siswaUser->id],
            [
                'nis' => '1001',
                'nama' => 'Budi Santoso',
                'kelas' => 'XII RPL 1',
                'jenis_kelamin' => 'L',
                'no_hp' => '081234567890',
                'alamat' => 'Jl. Merdeka No. 10, Jakarta',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        // 3. Pengaturan Default di tabel settings
        $defaultSettings = [
            'jam_buka' => '06:30',
            'jam_terlambat' => '07:15',
            'jam_tutup' => '09:00',
            'hari_aktif' => json_encode(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat']),
        ];

        foreach ($defaultSettings as $nama => $nilai) {
            DB::table('settings')->updateOrInsert(
                ['nama' => $nama],
                [
                    'nilai' => $nilai,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}