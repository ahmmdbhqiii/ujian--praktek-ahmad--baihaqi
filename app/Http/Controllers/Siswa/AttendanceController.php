<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\StoreAttendanceRequest;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Setting;
use App\Models\Student;
use App\Support\AbsensiRules;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $student = $this->resolveStudent($request);
        if ($student === null) {
            return redirect()->route('login')->with('error', 'Profil data siswa tidak ditemukan.');
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $todayYmd = $now->format('Y-m-d');

        $config = $this->loadAttendanceConfig($todayYmd);
        $statusWaktu = AbsensiRules::evaluasiWaktuAbsen(
            $now,
            $config['jam_buka'],
            $config['jam_terlambat'],
            $config['jam_tutup'],
            $config['hari_aktif'],
            $config['holiday_map'],
            $tz
        );

        $absenHariIni = Attendance::query()
            ->where('student_id', $student->id)
            ->whereDate('tanggal', $todayYmd)
            ->first();

        $riwayatLimaTerakhir = Attendance::query()
            ->where('student_id', $student->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('siswa.absensi', [
            'student' => $student,
            'now' => $now,
            'todayYmd' => $todayYmd,
            'jamBuka' => $config['jam_buka'],
            'jamTerlambat' => $config['jam_terlambat'],
            'jamTutup' => $config['jam_tutup'],
            'hariAktif' => $config['hari_aktif'],
            'statusWaktu' => $statusWaktu,
            'absenHariIni' => $absenHariIni,
            'riwayatLimaTerakhir' => $riwayatLimaTerakhir,
        ]);
    }

    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $student = $this->resolveStudent($request);
        if ($student === null) {
            return redirect()->route('login')->with('error', 'Profil data siswa tidak ditemukan.');
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $todayYmd = $now->format('Y-m-d');

        $config = $this->loadAttendanceConfig($todayYmd);
        $statusWaktu = AbsensiRules::evaluasiWaktuAbsen(
            $now,
            $config['jam_buka'],
            $config['jam_terlambat'],
            $config['jam_tutup'],
            $config['hari_aktif'],
            $config['holiday_map'],
            $tz
        );

        if (! $statusWaktu['allowed']) {
            return back()
                ->withInput($request->except(['foto_bukti', 'file_surat']))
                ->with('error', $statusWaktu['message']);
        }

        // Cek satu absen per hari sebelum proses upload
        $sudahAda = Attendance::query()
            ->where('student_id', $student->id)
            ->whereDate('tanggal', $todayYmd)
            ->exists();

        if ($sudahAda) {
            return back()
                ->withInput($request->except(['foto_bukti', 'file_surat']))
                ->with('error', 'Anda sudah melakukan absensi untuk tanggal ' . $todayYmd . '. Hanya satu absen diperbolehkan per hari.');
        }

        $validated = $request->validated();
        $status = (string) $validated['status'];
        $terlambat = $status === 'hadir' ? (bool) $statusWaktu['terlambat'] : false;
        $keterangan = filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null;

        $fotoPath = null;
        $suratPath = null;

        if ($status === 'hadir' && $request->hasFile('foto_bukti')) {
            $fotoPath = $request->file('foto_bukti')->store('attendances/foto/' . $todayYmd, 'public');
        }

        if (in_array($status, ['izin', 'sakit'], true) && $request->hasFile('file_surat')) {
            $suratPath = $request->file('file_surat')->store('attendances/surat/' . $todayYmd, 'public');
        }

        try {
            DB::transaction(function () use (
                $student,
                $todayYmd,
                $status,
                $terlambat,
                $keterangan,
                $fotoPath,
                $suratPath,
                $now
            ) {
                $lockedExists = Attendance::query()
                    ->where('student_id', $student->id)
                    ->whereDate('tanggal', $todayYmd)
                    ->lockForUpdate()
                    ->exists();

                if ($lockedExists) {
                    throw new \RuntimeException('DUPLICATE_ATTENDANCE');
                }

                Attendance::query()->create([
                    'student_id' => $student->id,
                    'tanggal' => $todayYmd,
                    'status' => $status,
                    'terlambat' => $terlambat,
                    'keterangan' => $keterangan,
                    'file_surat' => $suratPath,
                    'foto_bukti' => $fotoPath,
                    'waktu_absen' => $now,
                ]);
            });
        } catch (\RuntimeException $e) {
            $this->cleanupFiles([$fotoPath, $suratPath]);

            if ($e->getMessage() === 'DUPLICATE_ATTENDANCE') {
                return back()
                    ->withInput($request->except(['foto_bukti', 'file_surat']))
                    ->with('error', 'Absensi hari ini sudah tercatat sebelumnya.');
            }

            throw $e;
        } catch (QueryException $e) {
            $this->cleanupFiles([$fotoPath, $suratPath]);

            if ($this->isUniqueConstraintViolation($e)) {
                return back()
                    ->withInput($request->except(['foto_bukti', 'file_surat']))
                    ->with('error', 'Absensi hari ini sudah tercatat (duplikasi dicegah).');
            }

            throw $e;
        } catch (\Throwable $e) {
            $this->cleanupFiles([$fotoPath, $suratPath]);
            throw $e;
        }

        $pesanSukses = 'Absensi berhasil disimpan dengan status: ' . AbsensiRules::labelStatus($status, $terlambat) . '.';

        return redirect()
            ->route('siswa.absensi')
            ->with('status', $pesanSukses);
    }

    public function riwayat(Request $request): View|RedirectResponse
    {
        $student = $this->resolveStudent($request);
        if ($student === null) {
            return redirect()->route('login')->with('error', 'Profil data siswa tidak ditemukan.');
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $defaultBulan = $now->format('Y-m');

        $bulan = trim((string) $request->query('bulan', $defaultBulan));
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = $defaultBulan;
        }

        [$yearStr, $monthStr] = explode('-', $bulan);
        $startDate = CarbonImmutable::create((int) $yearStr, (int) $monthStr, 1, 0, 0, 0, $tz)->startOfMonth()->format('Y-m-d');
        $endDate = CarbonImmutable::create((int) $yearStr, (int) $monthStr, 1, 0, 0, 0, $tz)->endOfMonth()->format('Y-m-d');

        $records = Attendance::query()
            ->where('student_id', $student->id)
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $ringkasan = [
            'hadir' => $records->where('status', 'hadir')->count(),
            'terlambat' => $records->where('status', 'hadir')->where('terlambat', true)->count(),
            'izin' => $records->where('status', 'izin')->count(),
            'sakit' => $records->where('status', 'sakit')->count(),
            'alpa' => $records->where('status', 'alpa')->count(),
        ];

        return view('siswa.riwayat', [
            'student' => $student,
            'bulan' => $bulan,
            'records' => $records,
            'ringkasan' => $ringkasan,
        ]);
    }

    private function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();
        if ($user === null) {
            return null;
        }

        return Student::query()->where('user_id', $user->id)->first();
    }

    /**
     * @return array{jam_buka: string, jam_terlambat: string, jam_tutup: string, hari_aktif: array<int, string>, holiday_map: array<string, string>}
     */
    private function loadAttendanceConfig(string $todayYmd): array
    {
        $jamBuka = Setting::getNilai('jam_buka', '06:30') ?? '06:30';
        $jamTerlambat = Setting::getNilai('jam_terlambat', '07:15') ?? '07:15';
        $jamTutup = Setting::getNilai('jam_tutup', '09:00') ?? '09:00';
        $hariAktifRaw = Setting::getNilai('hari_aktif', '["Senin","Selasa","Rabu","Kamis","Jumat"]') ?? '[]';
        $hariAktif = json_decode($hariAktifRaw, true);
        if (! is_array($hariAktif)) {
            $hariAktif = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        }

        $holiday = Holiday::query()->whereDate('tanggal', $todayYmd)->first();
        $holidayMap = $holiday !== null ? [$todayYmd => (string) $holiday->keterangan] : [];

        return [
            'jam_buka' => $jamBuka,
            'jam_terlambat' => $jamTerlambat,
            'jam_tutup' => $jamTutup,
            'hari_aktif' => $hariAktif,
            'holiday_map' => $holidayMap,
        ];
    }

    /**
     * @param  array<int, string|null>  $paths
     */
    private function cleanupFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (! empty($path) && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? '');
        $driverCode = (string) ($e->errorInfo[1] ?? '');

        return $sqlState === '23000' || $driverCode === '1062';
    }
}