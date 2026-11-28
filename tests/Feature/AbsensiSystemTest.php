<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AbsensiSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_username_dan_pemisahan_role_admin_siswa(): void
    {
        $resAdmin = $this->post('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ]);
        $resAdmin->assertRedirect('/admin/dashboard');

        // Siswa tidak boleh mengakses /admin/dashboard
        $siswaUser = User::query()->where('username', 'siswa1')->firstOrFail();
        $this->actingAs($siswaUser)
            ->get('/admin/dashboard')
            ->assertRedirect('/siswa/absensi');
    }

    public function test_command_tandai_alpa_tidak_menandai_hari_libur_dan_tidak_menandai_siswa_baru(): void
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $targetDate = '2026-11-20'; // Jumat

        // Siswa baru dibuat setelah tanggal target
        $newUser = User::query()->create([
            'name' => 'Siswa Baru',
            'username' => 'siswa_baru',
            'password' => Hash::make('pass1234'),
            'role' => 'siswa',
        ]);
        $newStudent = Student::query()->create([
            'user_id' => $newUser->id,
            'nis' => '9999',
            'nama' => 'Siswa Baru',
            'kelas' => 'XII RPL 1',
            'jenis_kelamin' => 'L',
        ]);
        $newStudent->created_at = CarbonImmutable::parse('2026-11-25 10:00:00', $tz);
        $newStudent->save();

        // Jalankan tandai alpa pada tanggal aktif 2026-11-20
        $this->artisan('absensi:tandai-alpa', ['--tanggal' => $targetDate])
            ->assertExitCode(0);

        $siswaLama = Student::query()->where('nis', '1001')->firstOrFail();
        $this->assertDatabaseHas('attendances', [
            'student_id' => $siswaLama->id,
            'tanggal' => $targetDate . ' 00:00:00',
            'status' => 'alpa',
        ]);
        $this->assertDatabaseMissing('attendances', [
            'student_id' => $newStudent->id,
            'tanggal' => $targetDate . ' 00:00:00',
        ]);

        // Tetapkan tanggal tersebut sebagai hari libur -> catatan alpa dihapus & tidak ditandai lagi
        Holiday::query()->create([
            'tanggal' => $targetDate,
            'keterangan' => 'Libur Khusus',
        ]);
        Attendance::query()
            ->where('student_id', $siswaLama->id)
            ->whereDate('tanggal', $targetDate)
            ->where('status', 'alpa')
            ->delete();

        $this->artisan('absensi:tandai-alpa', ['--tanggal' => $targetDate])
            ->assertExitCode(0);

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $siswaLama->id,
            'tanggal' => $targetDate . ' 00:00:00',
            'status' => 'alpa',
        ]);
    }
}