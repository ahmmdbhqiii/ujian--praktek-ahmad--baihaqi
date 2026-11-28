<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Setting;
use App\Models\Student;
use App\Support\AbsensiRules;
use App\Support\CsvHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class RecapController extends Controller
{
    public function index(Request $request): View
    {
        $data = $this->computeRecap($request);

        return view('admin.recap.index', $data);
    }

    public function print(Request $request): View
    {
        $data = $this->computeRecap($request);

        return view('admin.recap.print', $data);
    }

    public function export(Request $request): Response
    {
        $data = $this->computeRecap($request);

        $headers = [
            'Bulan',
            'NIS',
            'Nama Siswa',
            'Kelas',
            'Hadir',
            'Terlambat',
            'Izin',
            'Sakit',
            'Alpa',
            'Hari Efektif Lewat',
            'Persentase Hadir (%)',
        ];

        $csvRows = [];
        foreach ($data['recapRows'] as $row) {
            $csvRows[] = [
                $data['bulan'],
                $row['student']->nis,
                $row['student']->nama,
                $row['student']->kelas,
                $row['hadir'],
                $row['terlambat'],
                $row['izin'],
                $row['sakit'],
                $row['alpa'],
                $row['hari_efektif'],
                number_format($row['persen_hadir'], 2, '.', ''),
            ];
        }

        $filename = 'rekap_absensi_' . $data['bulan'] . ($data['kelas'] !== '' ? '_' . str_replace(' ', '_', $data['kelas']) : '') . '.csv';
        $csv = CsvHelper::toSemicolonCsv($headers, $csvRows, true);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function computeRecap(Request $request): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $defaultBulan = $now->format('Y-m');

        $bulan = trim((string) $request->query('bulan', $defaultBulan));
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = $defaultBulan;
        }

        $kelas = trim((string) $request->query('kelas', ''));

        $kelasList = Student::query()
            ->select('kelas')
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas');

        $jamTutup = Setting::getNilai('jam_tutup', '09:00') ?? '09:00';
        $hariAktifRaw = Setting::getNilai('hari_aktif', '["Senin","Selasa","Rabu","Kamis","Jumat"]') ?? '[]';
        $hariAktif = json_decode($hariAktifRaw, true);
        if (! is_array($hariAktif)) {
            $hariAktif = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        }

        $holidayDates = Holiday::query()
            ->pluck('tanggal')
            ->map(static fn ($t) => substr((string) $t, 0, 10))
            ->all();

        $hariEfektifList = AbsensiRules::hitungHariAbsensiTerlalu(
            $bulan,
            $now,
            $jamTutup,
            $hariAktif,
            $holidayDates,
            $tz
        );
        $jumlahHariEfektif = count($hariEfektifList);

        [$yearStr, $monthStr] = explode('-', $bulan);
        $startDate = CarbonImmutable::create((int) $yearStr, (int) $monthStr, 1, 0, 0, 0, $tz)->startOfMonth()->format('Y-m-d');
        $endDate = CarbonImmutable::create((int) $yearStr, (int) $monthStr, 1, 0, 0, 0, $tz)->endOfMonth()->format('Y-m-d');

        $students = Student::query()
            ->when($kelas !== '', fn ($q) => $q->where('kelas', $kelas))
            ->orderBy('kelas')
            ->orderBy('nis')
            ->get();

        $studentIds = $students->pluck('id')->all();

        $attendances = $studentIds === []
            ? collect()
            : Attendance::query()
                ->whereIn('student_id', $studentIds)
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->get();

        $groupedByStudent = $attendances->groupBy('student_id');

        $recapRows = [];
        foreach ($students as $student) {
            $attList = $groupedByStudent->get($student->id, collect());
            $hadir = $attList->where('status', 'hadir')->count();
            $terlambat = $attList->where('status', 'hadir')->where('terlambat', true)->count();
            $izin = $attList->where('status', 'izin')->count();
            $sakit = $attList->where('status', 'sakit')->count();
            $alpa = $attList->where('status', 'alpa')->count();

            $persenHadir = AbsensiRules::hitungPersentaseHadir($hadir, $jumlahHariEfektif);

            $recapRows[] = [
                'student' => $student,
                'hadir' => $hadir,
                'terlambat' => $terlambat,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpa' => $alpa,
                'hari_efektif' => $jumlahHariEfektif,
                'persen_hadir' => $persenHadir,
            ];
        }

        return [
            'bulan' => $bulan,
            'kelas' => $kelas,
            'kelasList' => $kelasList,
            'jumlahHariEfektif' => $jumlahHariEfektif,
            'hariEfektifList' => $hariEfektifList,
            'recapRows' => $recapRows,
        ];
    }
}