<?php

use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\RecapController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Siswa\AttendanceController as SiswaAttendanceController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::aliasMiddleware('role', EnsureRole::class);

Route::get('/', function () {
    if (Auth::check()) {
        $role = Auth::user()?->role;

        return redirect()->route($role === 'admin' ? 'admin.dashboard' : 'siswa.absensi');
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // CRUD Siswa + Import CSV (urutan statis sebelum {student})
    Route::get('/siswa/import', [StudentController::class, 'importForm'])->name('students.import.form');
    Route::get('/siswa/import/template', [StudentController::class, 'downloadTemplate'])->name('students.import.template');
    Route::post('/siswa/import', [StudentController::class, 'importStore'])->name('students.import.store');

    Route::get('/siswa', [StudentController::class, 'index'])->name('students.index');
    Route::get('/siswa/tambah', [StudentController::class, 'create'])->name('students.create');
    Route::post('/siswa', [StudentController::class, 'store'])->name('students.store');
    Route::get('/siswa/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
    Route::put('/siswa/{student}', [StudentController::class, 'update'])->name('students.update');
    Route::delete('/siswa/{student}', [StudentController::class, 'destroy'])->name('students.destroy');

    // Data Absensi (urutan statis sebelum {attendance})
    Route::get('/absensi', [AdminAttendanceController::class, 'index'])->name('attendances.index');
    Route::get('/absensi/export', [AdminAttendanceController::class, 'export'])->name('attendances.export');
    Route::post('/absensi/tandai-alpa', [AdminAttendanceController::class, 'tandaiAlpa'])->name('attendances.tandai-alpa');
    Route::get('/absensi/{attendance}', [AdminAttendanceController::class, 'show'])->name('attendances.show');
    Route::get('/absensi/{attendance}/edit', [AdminAttendanceController::class, 'edit'])->name('attendances.edit');
    Route::put('/absensi/{attendance}', [AdminAttendanceController::class, 'update'])->name('attendances.update');
    Route::delete('/absensi/{attendance}', [AdminAttendanceController::class, 'destroy'])->name('attendances.destroy');

    // Rekap Bulanan
    Route::get('/rekap', [RecapController::class, 'index'])->name('recap.index');
    Route::get('/rekap/export', [RecapController::class, 'export'])->name('recap.export');
    Route::get('/rekap/cetak', [RecapController::class, 'print'])->name('recap.print');

    // Pengaturan
    Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');

    // Hari Libur
    Route::get('/hari-libur', [HolidayController::class, 'index'])->name('holidays.index');
    Route::post('/hari-libur', [HolidayController::class, 'store'])->name('holidays.store');
    Route::delete('/hari-libur/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');
});

Route::middleware(['auth', 'role:siswa'])->prefix('siswa')->name('siswa.')->group(function () {
    Route::get('/absensi', [SiswaAttendanceController::class, 'index'])->name('absensi');
    Route::post('/absensi', [SiswaAttendanceController::class, 'store'])->name('absensi.store');
    Route::get('/riwayat', [SiswaAttendanceController::class, 'riwayat'])->name('riwayat');
});