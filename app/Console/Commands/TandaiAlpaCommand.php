<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Setting;
use App\Models\Student;
use App\Support\AbsensiRules;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class TandaiAlpaCommand extends Command
{
    protected $signature = 'absensi:tandai-alpa {--tanggal= : Tanggal target format YYYY-MM-DD (default hari ini)}';

    protected $description = 'Menandai siswa yang belum absen sebagai alpa setelah jam tutup pada hari absensi aktif non-libur';

    public function handle(): int
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);

        $opsiTanggal = trim((string) ($this->option('tanggal') ?? ''));
        $targetYmd = $opsiTanggal !== '' ? $opsiTanggal : $now->format('Y-m-d');

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $targetYmd)) {
            $this->error('Format opsi --tanggal harus YYYY-MM-DD. Diterima: ' . $targetYmd);

            return self::FAILURE;
        }

        try {
            CarbonImmutable::createFromFormat('Y-m-d', $targetYmd, $tz);
        } catch (\Throwable) {
            $this->error('Tanggal target tidak valid: ' . $targetYmd);

            return self::FAILURE;
        }

        $jamTutup = Setting::getNilai('jam_tutup', '09:00') ?? '09:00';
        $hariAktifRaw = Setting::getNilai('hari_aktif', '["Senin","Selasa","Rabu","Kamis","Jumat"]') ?? '[]';
        $hariAktif = json_decode($hariAktifRaw, true);
        if (! is_array($hariAktif)) {
            $hariAktif = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        }

        $holidayMap = Holiday::query()
            ->pluck('keterangan', 'tanggal')
            ->mapWithKeys(static fn ($ket, $tgl) => [substr((string) $tgl, 0, 10) => (string) $ket])
            ->all();

        $check = AbsensiRules::bolehTandaiAlpa($targetYmd, $now, $jamTutup, $hariAktif, $holidayMap, $tz);
        if (! $check['allowed']) {
            $this->info('Lewati tandai alpa (' . $targetYmd . '): ' . $check['reason']);

            return self::SUCCESS;
        }

        $endOfTargetDay = CarbonImmutable::createFromFormat('Y-m-d', $targetYmd, $tz)->endOfDay();

        // Hanya siswa yang sudah terdaftar pada atau sebelum akhir tanggal target
        $students = Student::query()
            ->where('created_at', '<=', $endOfTargetDay)
            ->get();

        $existingStudentIds = Attendance::query()
            ->whereDate('tanggal', $targetYmd)
            ->pluck('student_id')
            ->flip()
            ->all();

        $inserted = 0;
        foreach ($students as $student) {
            if (isset($existingStudentIds[$student->id])) {
                continue;
            }

            Attendance::query()->create([
                'student_id' => $student->id,
                'tanggal' => $targetYmd,
                'status' => 'alpa',
                'terlambat' => false,
                'keterangan' => 'Alpa otomatis setelah jam tutup.',
                'file_surat' => null,
                'foto_bukti' => null,
                'waktu_absen' => null,
            ]);
            $inserted++;
        }

        $this->info('Selesai tandai alpa untuk tanggal ' . $targetYmd . '. Jumlah siswa ditandai alpa: ' . $inserted . '.');

        return self::SUCCESS;
    }
}