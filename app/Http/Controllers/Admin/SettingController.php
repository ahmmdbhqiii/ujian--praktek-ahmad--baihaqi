<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use App\Support\AbsensiRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $jamBuka = Setting::getNilai('jam_buka', '06:30') ?? '06:30';
        $jamTerlambat = Setting::getNilai('jam_terlambat', '07:15') ?? '07:15';
        $jamTutup = Setting::getNilai('jam_tutup', '09:00') ?? '09:00';
        $hariAktifRaw = Setting::getNilai('hari_aktif', '["Senin","Selasa","Rabu","Kamis","Jumat"]') ?? '[]';
        $hariAktif = json_decode($hariAktifRaw, true);
        if (! is_array($hariAktif)) {
            $hariAktif = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        }

        return view('admin.settings.edit', [
            'jamBuka' => $jamBuka,
            'jamTerlambat' => $jamTerlambat,
            'jamTutup' => $jamTutup,
            'hariAktif' => $hariAktif,
            'hariDaftar' => AbsensiRules::HARI_DAFTAR,
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $orderedHari = array_values(array_filter(
            AbsensiRules::HARI_DAFTAR,
            static fn (string $h) => in_array($h, $data['hari_aktif'], true)
        ));

        Setting::setNilai('jam_buka', $data['jam_buka']);
        Setting::setNilai('jam_terlambat', $data['jam_terlambat']);
        Setting::setNilai('jam_tutup', $data['jam_tutup']);
        Setting::setNilai('hari_aktif', json_encode($orderedHari));

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Pengaturan jam dan hari absensi berhasil disimpan.');
    }
}