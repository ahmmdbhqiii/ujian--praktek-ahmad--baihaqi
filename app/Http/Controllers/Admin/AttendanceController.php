<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAttendanceRequest;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Setting;
use App\Models\Student;
use App\Support\AbsensiRules;
use App\Support\CsvHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $todayYmd = CarbonImmutable::now($tz)->format('Y-m-d');

        // Jika parameter 'tanggal' tidak ada di query string sama sekali -> default hari ini.
        // Jika parameter 'tanggal' ada dan bernilai '' -> semua tanggal.
        $tanggal = $request->has('tanggal')
            ? trim((string) $request->query('tanggal', ''))
            : $todayYmd;

        $kelas = trim((string) $request->query('kelas', ''));
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $kelasList = Student::query()
            ->select('kelas')
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas');

        $query = $this->buildFilteredQuery($tanggal, $kelas, $status, $search);

        $attendances = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('waktu_absen')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $targetAlpaDate = $tanggal !== '' ? $tanggal : $todayYmd;

        return view('admin.attendances.index', [
            'attendances' => $attendances,
            'kelasList' => $kelasList,
            'todayYmd' => $todayYmd,
            'tanggal' => $tanggal,
            'kelas' => $kelas,
            'status' => $status,
            'search' => $search,
            'targetAlpaDate' => $targetAlpaDate,
        ]);
    }

    public function export(Request $request): Response
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $todayYmd = CarbonImmutable::now($tz)->format('Y-m-d');

        $tanggal = $request->has('tanggal')
            ? trim((string) $request->query('tanggal', ''))
            : $todayYmd;

        $kelas = trim((string) $request->query('kelas', ''));
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $rowsData = $this->buildFilteredQuery($tanggal, $kelas, $status, $search)
            ->orderByDesc('tanggal')
            ->orderByDesc('waktu_absen')
            ->get();

        $headers = [
            'Tanggal',
            'Waktu Absen',
            'NIS',
            'Nama Siswa',
            'Kelas',
            'Status',
            'Terlambat',
            'Keterangan',
        ];

        $csvRows = [];
        foreach ($rowsData as $att) {
            $csvRows[] = [
                $att->tanggal?->format('Y-m-d') ?? '',
                $att->waktu_absen?->setTimezone($tz)->format('H:i:s') ?? '-',
                $att->student?->nis ?? '-',
                $att->student?->nama ?? '-',
                $att->student?->kelas ?? '-',
                AbsensiRules::labelStatus($att->status, (bool) $att->terlambat),
                $att->terlambat ? 'Ya' : 'Tidak',
                $att->keterangan ?? '',
            ];
        }

        $suffixTanggal = $tanggal !== '' ? $tanggal : 'semua_tanggal';
        $filename = 'data_absensi_' . $suffixTanggal . '.csv';
        $csv = CsvHelper::toSemicolonCsv($headers, $csvRows, true);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function show(Attendance $attendance): View
    {
        $attendance->load('student.user');

        return view('admin.attendances.show', [
            'attendance' => $attendance,
        ]);
    }

    public function edit(Attendance $attendance): View
    {
        $attendance->load('student');

        return view('admin.attendances.edit', [
            'attendance' => $attendance,
        ]);
    }

    public function update(UpdateAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        $data = $request->validated();
        $status = $data['status'];
        $terlambat = $status === 'hadir' ? $request->boolean('terlambat') : false;

        $attendance->update([
            'status' => $status,
            'terlambat' => $terlambat,
            'keterangan' => filled($data['keterangan'] ?? null) ? trim((string) $data['keterangan']) : null,
        ]);

        return redirect()
            ->route('admin.attendances.show', $attendance)
            ->with('status', 'Data absensi berhasil diperbarui.');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        if (! empty($attendance->foto_bukti) && Storage::disk('public')->exists($attendance->foto_bukti)) {
            Storage::disk('public')->delete($attendance->foto_bukti);
        }
        if (! empty($attendance->file_surat) && Storage::disk('public')->exists($attendance->file_surat)) {
            Storage::disk('public')->delete($attendance->file_surat);
        }

        $attendance->delete();

        return redirect()
            ->route('admin.attendances.index')
            ->with('status', 'Data absensi dan file lampiran berhasil dihapus. Siswa dapat melakukan absensi ulang.');
    }

    public function tandaiAlpa(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'tanggal' => ['required', 'date_format:Y-m-d'],
            ],
            [
                'tanggal.required' => 'Tanggal target wajib diisi.',
                'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            ]
        );

        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $targetYmd = $validated['tanggal'];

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
            return back()->with('error', 'Tandai Alpa dibatalkan: ' . $check['reason']);
        }

        $students = Student::query()
            ->whereDate('created_at', '<=', $targetYmd)
            ->get();

        $existingStudentIds = Attendance::query()
            ->whereDate('tanggal', $targetYmd)
            ->pluck('student_id')
            ->flip()
            ->all();

        $countInserted = 0;
        foreach ($students as $student) {
            if (isset($existingStudentIds[$student->id])) {
                continue;
            }

            Attendance::query()->create([
                'student_id' => $student->id,
                'tanggal' => $targetYmd,
                'status' => 'alpa',
                'terlambat' => false,
                'keterangan' => 'Ditandai alpa otomatis/manual oleh sistem.',
                'file_surat' => null,
                'foto_bukti' => null,
                'waktu_absen' => null,
            ]);
            $countInserted++;
        }

        return redirect()
            ->route('admin.attendances.index', ['tanggal' => $targetYmd])
            ->with('status', 'Proses Tandai Alpa untuk tanggal ' . $targetYmd . ' selesai. Siswa baru ditandai alpa: ' . $countInserted . '.');
    }

    private function buildFilteredQuery(string $tanggal, string $kelas, string $status, string $search)
    {
        return Attendance::query()
            ->with('student')
            ->when($tanggal !== '', fn ($q) => $q->whereDate('tanggal', $tanggal))
            ->when($kelas !== '', fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('kelas', $kelas)))
            ->when($status !== '', function ($q) use ($status) {
                if ($status === 'terlambat') {
                    $q->where('status', 'hadir')->where('terlambat', true);
                } else {
                    $q->where('status', $status);
                }
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('student', function ($sq) use ($search) {
                    $sq->where('nama', 'like', '%' . $search . '%')
                        ->orWhere('nis', 'like', '%' . $search . '%');
                });
            });
    }
}