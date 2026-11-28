<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportStudentCsvRequest;
use App\Http\Requests\Admin\StoreStudentRequest;
use App\Http\Requests\Admin\UpdateStudentRequest;
use App\Models\Student;
use App\Models\User;
use App\Support\CsvHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kelas = trim((string) $request->query('kelas', ''));

        $kelasList = Student::query()
            ->select('kelas')
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas');

        $students = Student::query()
            ->with('user')
            ->when($kelas !== '', fn ($q) => $q->where('kelas', $kelas))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', '%' . $search . '%')
                        ->orWhere('nis', 'like', '%' . $search . '%')
                        ->orWhere('kelas', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('kelas')
            ->orderBy('nis')
            ->paginate(15)
            ->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
            'kelasList' => $kelasList,
            'search' => $search,
            'kelas' => $kelas,
        ]);
    }

    public function create(): View
    {
        return view('admin.students.create');
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $user = User::query()->create([
                'name' => $data['nama'],
                'username' => trim((string) $data['username']),
                'password' => Hash::make((string) $data['password']),
                'role' => 'siswa',
            ]);

            Student::query()->create([
                'user_id' => $user->id,
                'nis' => trim((string) $data['nis']),
                'nama' => trim((string) $data['nama']),
                'kelas' => trim((string) $data['kelas']),
                'jenis_kelamin' => $data['jenis_kelamin'],
                'no_hp' => filled($data['no_hp'] ?? null) ? trim((string) $data['no_hp']) : null,
                'alamat' => filled($data['alamat'] ?? null) ? trim((string) $data['alamat']) : null,
            ]);
        });

        return redirect()
            ->route('admin.students.index')
            ->with('status', 'Data siswa dan akun login berhasil ditambahkan.');
    }

    public function edit(Student $student): View
    {
        $student->load('user');

        return view('admin.students.edit', [
            'student' => $student,
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $data = $request->validated();
        $student->load('user');

        DB::transaction(function () use ($data, $student) {
            $userUpdates = [
                'name' => trim((string) $data['nama']),
                'username' => trim((string) $data['username']),
            ];

            if (filled($data['password'] ?? null)) {
                $userUpdates['password'] = Hash::make((string) $data['password']);
            }

            if ($student->user !== null) {
                $student->user->update($userUpdates);
            }

            $student->update([
                'nis' => trim((string) $data['nis']),
                'nama' => trim((string) $data['nama']),
                'kelas' => trim((string) $data['kelas']),
                'jenis_kelamin' => $data['jenis_kelamin'],
                'no_hp' => filled($data['no_hp'] ?? null) ? trim((string) $data['no_hp']) : null,
                'alamat' => filled($data['alamat'] ?? null) ? trim((string) $data['alamat']) : null,
            ]);
        });

        return redirect()
            ->route('admin.students.index')
            ->with('status', 'Data siswa dan akun login berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->load(['user', 'attendances']);

        foreach ($student->attendances as $attendance) {
            if (! empty($attendance->foto_bukti) && Storage::disk('public')->exists($attendance->foto_bukti)) {
                Storage::disk('public')->delete($attendance->foto_bukti);
            }
            if (! empty($attendance->file_surat) && Storage::disk('public')->exists($attendance->file_surat)) {
                Storage::disk('public')->delete($attendance->file_surat);
            }
        }

        DB::transaction(function () use ($student) {
            $user = $student->user;
            // Menghapus attendance & student; juga hapus user akun siswanya
            $student->attendances()->delete();
            $student->delete();
            if ($user !== null && $user->role === 'siswa') {
                $user->delete();
            }
        });

        return redirect()
            ->route('admin.students.index')
            ->with('status', 'Data siswa, akun login, seluruh riwayat absensi, dan file terkait berhasil dihapus.');
    }

    public function importForm(): View
    {
        return view('admin.students.import', [
            'maxRows' => CsvHelper::MAX_ROWS,
        ]);
    }

    public function downloadTemplate(): Response
    {
        $headers = ['nis', 'nama', 'kelas', 'jenis_kelamin', 'no_hp', 'alamat', 'username', 'password'];
        $sampleRows = [
            ['1002', 'Siti Aminah', 'XII RPL 1', 'P', '081298765432', 'Jl. Melati No. 5', 'siswa2', 'siswa123'],
            ['1003', 'Andi Pratama', 'XII RPL 2', 'L', '', 'Jl. Kenanga No. 12', '', ''],
        ];

        $csv = CsvHelper::toSemicolonCsv($headers, $sampleRows, true);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_siswa.csv"',
        ]);
    }

    public function importStore(ImportStudentCsvRequest $request): RedirectResponse
    {
        $rawContent = (string) file_get_contents($request->file('csv_file')->getRealPath());
        $result = CsvHelper::parseAndValidateStudents($rawContent);

        if ($result['errors'] !== []) {
            return back()
                ->with('import_errors', $result['errors'])
                ->with('error', 'Import dibatalkan karena ditemukan kesalahan pada file CSV.');
        }

        $rows = $result['rows'];

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $user = User::query()->create([
                    'name' => $row['nama'],
                    'username' => $row['username'],
                    'password' => Hash::make($row['password']),
                    'role' => 'siswa',
                ]);

                Student::query()->create([
                    'user_id' => $user->id,
                    'nis' => $row['nis'],
                    'nama' => $row['nama'],
                    'kelas' => $row['kelas'],
                    'jenis_kelamin' => $row['jenis_kelamin'],
                    'no_hp' => $row['no_hp'],
                    'alamat' => $row['alamat'],
                ]);
            }
        });

        return redirect()
            ->route('admin.students.index')
            ->with('status', 'Berhasil mengimpor ' . count($rows) . ' data siswa beserta akun login.');
    }
}