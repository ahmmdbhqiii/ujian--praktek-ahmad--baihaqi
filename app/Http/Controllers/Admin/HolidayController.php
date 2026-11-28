<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreHolidayRequest;
use App\Models\Attendance;
use App\Models\Holiday;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $todayYmd = CarbonImmutable::now($tz)->format('Y-m-d');

        $upcomingHolidays = Holiday::query()
            ->whereDate('tanggal', '>=', $todayYmd)
            ->orderBy('tanggal')
            ->get();

        $pastHolidays = Holiday::query()
            ->whereDate('tanggal', '<', $todayYmd)
            ->orderByDesc('tanggal')
            ->get();

        return view('admin.holidays.index', [
            'todayYmd' => $todayYmd,
            'upcomingHolidays' => $upcomingHolidays,
            'pastHolidays' => $pastHolidays,
        ]);
    }

    public function store(StoreHolidayRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tz = config('app.timezone', 'Asia/Jakarta');
        $keterangan = trim((string) $data['keterangan']);

        $datesYmd = [];

        if ($data['mode'] === 'single') {
            $datesYmd[] = CarbonImmutable::createFromFormat('Y-m-d', (string) $data['tanggal'], $tz)->format('Y-m-d');
        } else {
            $start = CarbonImmutable::createFromFormat('Y-m-d', (string) $data['tanggal_mulai'], $tz)->startOfDay();
            $end = CarbonImmutable::createFromFormat('Y-m-d', (string) $data['tanggal_selesai'], $tz)->startOfDay();

            $period = CarbonPeriod::create($start, '1 day', $end);
            foreach ($period as $dt) {
                $datesYmd[] = CarbonImmutable::instance($dt)->setTimezone($tz)->format('Y-m-d');
            }
        }

        $datesYmd = array_values(array_unique($datesYmd));

        DB::transaction(function () use ($datesYmd, $keterangan) {
            foreach ($datesYmd as $ymd) {
                Holiday::query()->updateOrCreate(
                    ['tanggal' => $ymd],
                    ['keterangan' => $keterangan]
                );

                // Pada tanggal libur, alpa tidak boleh ditandai
                Attendance::query()
                    ->whereDate('tanggal', $ymd)
                    ->where('status', 'alpa')
                    ->delete();
            }
        });

        $jumlahTanggal = count($datesYmd);
        $ringkasanTanggal = $jumlahTanggal === 1
            ? $datesYmd[0]
            : $datesYmd[0] . ' s/d ' . $datesYmd[$jumlahTanggal - 1] . ' (' . $jumlahTanggal . ' hari)';

        return redirect()
            ->route('admin.holidays.index')
            ->with('status', 'Hari libur berhasil disimpan/diperbarui untuk ' . $ringkasanTanggal . '.');
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $tgl = $holiday->tanggal?->format('Y-m-d') ?? '';
        $holiday->delete();

        return redirect()
            ->route('admin.holidays.index')
            ->with('status', 'Hari libur tanggal ' . $tgl . ' berhasil dihapus.');
    }
}