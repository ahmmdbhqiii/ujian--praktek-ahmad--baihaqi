<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Setting;
use App\Models\Student;
use App\Support\AbsensiRules;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $todayYmd = $now->format('Y-m-d');

        $jamBuka = Setting::getNilai('jam_buka', '06:30') ?? '06:30';
        $jamTerlambat = Setting::getNilai('jam_terlambat', '07:15') ?? '07:15';
        $jamTutup = Setting::getNilai('jam_tutup', '09:00') ?? '09:00';
        $hariAktifRaw = Setting::getNilai('hari_aktif', '["Senin","Selasa","Rabu","Kamis","Jumat"]') ?? '[]';
        $hariAktif = json_decode($hariAktifRaw, true);
        if (! is_array($hariAktif)) {
            $hariAktif = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        }

        $holiday = Holiday::query()->whereDate('tanggal', $todayYmd)->first();
        $holidayMap = $holiday !== null ? [$todayYmd => $holiday->keterangan] : [];

        $statusWaktu = AbsensiRules::evaluasiWaktuAbsen(
            $now,
            $jamBuka,
            $jamTerlambat,
            $jamTutup,
            $hariAktif,
            $holidayMap,
            $tz
        );

        $totalSiswa = Student::query()->count();

        $todayAttendances = Attendance::query()
            ->with('student')
            ->whereDate('tanggal', $todayYmd)
            ->get();

        $jumlahHadir = $todayAttendances->where('status', 'hadir')->count();
        $jumlahTerlambat = $todayAttendances->where('status', 'hadir')->where('terlambat', true)->count();
        $jumlahIzin = $todayAttendances->where('status', 'izin')->count();
        $jumlahSakit = $todayAttendances->where('status', 'sakit')->count();
        $jumlahAlpa = $todayAttendances->where('status', 'alpa')->count();

        $sudahAbsenIds = $todayAttendances->pluck('student_id')->all();

        $belumAbsenSiswa = Student::query()
            ->whereDate('created_at', '<=', $todayYmd)
            ->when($sudahAbsenIds !== [], fn ($q) => $q->whereNotIn('id', $sudahAbsenIds))
            ->orderBy('kelas')
            ->orderBy('nama')
            ->get();

        return view('admin.dashboard', [
            'now' => $now,
            'todayYmd' => $todayYmd,
            'jamBuka' => $jamBuka,
            'jamTerlambat' => $jamTerlambat,
            'jamTutup' => $jamTutup,
            'hariAktif' => $hariAktif,
            'statusWaktu' => $statusWaktu,
            'totalSiswa' => $totalSiswa,
            'jumlahHadir' => $jumlahHadir,
            'jumlahTerlambat' => $jumlahTerlambat,
            'jumlahIzin' => $jumlahIzin,
            'jumlahSakit' => $jumlahSakit,
            'jumlahAlpa' => $jumlahAlpa,
            'belumAbsenSiswa' => $belumAbsenSiswa,
        ]);
    }
}