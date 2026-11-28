<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use DateTimeInterface;

class AbsensiRules
{
    public const HARI_DAFTAR = [
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu',
        'Minggu',
    ];

    public const STATUS_DAFTAR = [
        'hadir',
        'izin',
        'sakit',
        'alpa',
    ];

    /**
     * Mengubah nama hari Carbon/DateTime ke nama hari Bahasa Indonesia.
     */
    public static function namaHariIndonesia(DateTimeInterface|string $tanggal, string $timezone = 'Asia/Jakarta'): string
    {
        $dt = $tanggal instanceof DateTimeInterface
            ? CarbonImmutable::instance($tanggal)->setTimezone($timezone)
            : CarbonImmutable::parse($tanggal, $timezone);

        return match ((int) $dt->format('N')) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
            default => 'Senin',
        };
    }

    /**
     * Mengecek apakah tanggal tertentu termasuk hari aktif absensi.
     *
     * @param  array<int, string>  $hariAktif
     */
    public static function adalahHariAktif(
        DateTimeInterface|string $tanggal,
        array $hariAktif,
        string $timezone = 'Asia/Jakarta'
    ): bool {
        $namaHari = static::namaHariIndonesia($tanggal, $timezone);
        $normalisasi = array_map(
            static fn (string $h): string => mb_strtolower(trim($h)),
            $hariAktif
        );

        return in_array(mb_strtolower($namaHari), $normalisasi, true);
    }

    /**
     * Mengecek apakah tanggal tertentu (Y-m-d) ada di daftar tanggal libur.
     *
     * @param  array<int, string>  $tanggalLiburYmd
     */
    public static function adalahHariLibur(string $tanggalYmd, array $tanggalLiburYmd): bool
    {
        $set = array_flip(array_map(
            static fn (string $tgl): string => substr(trim($tgl), 0, 10),
            $tanggalLiburYmd
        ));

        return isset($set[substr(trim($tanggalYmd), 0, 10)]);
    }

    /**
     * Menggabungkan tanggal Y-m-d dengan jam HH:MM atau HH:MM:SS.
     */
    public static function gabungTanggalJam(string $tanggalYmd, string $jam, string $timezone = 'Asia/Jakarta'): CarbonImmutable
    {
        $cleanJam = trim($jam);
        $format = substr_count($cleanJam, ':') === 2 ? 'Y-m-d H:i:s' : 'Y-m-d H:i';
        $ymd = substr(trim($tanggalYmd), 0, 10);

        return CarbonImmutable::createFromFormat($format, $ymd . ' ' . $cleanJam, $timezone);
    }

    /**
     * Menentukan status waktu absensi siswa untuk tanggal & jam saat ini.
     * Return array:
     * - allowed: bool
     * - terlambat: bool
     * - code: 'ok_tepat_waktu' | 'ok_terlambat' | 'libur' | 'bukan_hari_aktif' | 'belum_buka' | 'sudah_tutup'
     * - message: string
     *
     * @param  array<int, string>  $hariAktif
     * @param  array<string, string>  $holidayMap  [ 'Y-m-d' => 'Keterangan Libur' ]
     */
    public static function evaluasiWaktuAbsen(
        DateTimeInterface|string $waktuSekarang,
        string $jamBuka,
        string $jamTerlambat,
        string $jamTutup,
        array $hariAktif,
        array $holidayMap = [],
        string $timezone = 'Asia/Jakarta'
    ): array {
        $now = $waktuSekarang instanceof DateTimeInterface
            ? CarbonImmutable::instance($waktuSekarang)->setTimezone($timezone)
            : CarbonImmutable::parse($waktuSekarang, $timezone);

        $tanggalYmd = $now->format('Y-m-d');

        if (isset($holidayMap[$tanggalYmd])) {
            $ket = trim((string) $holidayMap[$tanggalYmd]);
            $suffix = $ket !== '' ? ': ' . $ket : '';

            return [
                'allowed' => false,
                'terlambat' => false,
                'code' => 'libur',
                'message' => 'Hari ini libur' . $suffix . '.',
            ];
        }

        if (! static::adalahHariAktif($now, $hariAktif, $timezone)) {
            $namaHari = static::namaHariIndonesia($now, $timezone);

            return [
                'allowed' => false,
                'terlambat' => false,
                'code' => 'bukan_hari_aktif',
                'message' => 'Hari ' . $namaHari . ' bukan jadwal hari absensi aktif.',
            ];
        }

        $bukaDt = static::gabungTanggalJam($tanggalYmd, $jamBuka, $timezone);
        $terlambatDt = static::gabungTanggalJam($tanggalYmd, $jamTerlambat, $timezone);
        $tutupDt = static::gabungTanggalJam($tanggalYmd, $jamTutup, $timezone);

        if ($now->lessThan($bukaDt)) {
            return [
                'allowed' => false,
                'terlambat' => false,
                'code' => 'belum_buka',
                'message' => 'Absensi belum dibuka. Jam buka dimulai pukul ' . $bukaDt->format('H:i') . ' WIB.',
            ];
        }

        if ($now->greaterThan($tutupDt)) {
            return [
                'allowed' => false,
                'terlambat' => false,
                'code' => 'sudah_tutup',
                'message' => 'Absensi sudah ditutup sejak pukul ' . $tutupDt->format('H:i') . ' WIB.',
            ];
        }

        $isTerlambat = $now->greaterThan($terlambatDt);

        return [
            'allowed' => true,
            'terlambat' => $isTerlambat,
            'code' => $isTerlambat ? 'ok_terlambat' : 'ok_tepat_waktu',
            'message' => $isTerlambat
                ? 'Absensi dibuka. Anda masuk setelah batas tepat waktu (' . $terlambatDt->format('H:i') . ' WIB) sehingga tercatat TERLAMBAT.'
                : 'Absensi dibuka. Anda berada dalam batas tepat waktu (hingga pukul ' . $terlambatDt->format('H:i') . ' WIB).',
        ];
    }

    /**
     * Mengecek apakah proses tandai-alpa boleh dijalankan untuk tanggal tertentu.
     * - Hanya di hari aktif
     * - Bukan hari libur
     * - Jika tanggal == hari ini, hanya setelah jam tutup
     * - Jika tanggal < hari ini, diizinkan (untuk rekap/susulan tanggal lalu)
     * - Jika tanggal > hari ini, ditolak
     *
     * @param  array<int, string>  $hariAktif
     * @param  array<string, string>  $holidayMap
     */
    public static function bolehTandaiAlpa(
        string $tanggalTargetYmd,
        DateTimeInterface|string $waktuSekarang,
        string $jamTutup,
        array $hariAktif,
        array $holidayMap = [],
        string $timezone = 'Asia/Jakarta'
    ): array {
        $now = $waktuSekarang instanceof DateTimeInterface
            ? CarbonImmutable::instance($waktuSekarang)->setTimezone($timezone)
            : CarbonImmutable::parse($waktuSekarang, $timezone);

        $target = CarbonImmutable::createFromFormat('Y-m-d', substr(trim($tanggalTargetYmd), 0, 10), $timezone)->startOfDay();
        $today = $now->startOfDay();

        if ($target->greaterThan($today)) {
            return [
                'allowed' => false,
                'reason' => 'Tanggal target berada di masa depan.',
            ];
        }

        $ymd = $target->format('Y-m-d');

        if (isset($holidayMap[$ymd])) {
            return [
                'allowed' => false,
                'reason' => 'Tanggal ' . $ymd . ' adalah hari libur (' . $holidayMap[$ymd] . ').',
            ];
        }

        if (! static::adalahHariAktif($target, $hariAktif, $timezone)) {
            return [
                'allowed' => false,
                'reason' => 'Tanggal ' . $ymd . ' (' . static::namaHariIndonesia($target, $timezone) . ') bukan hari absensi aktif.',
            ];
        }

        if ($target->equalTo($today)) {
            $tutupDt = static::gabungTanggalJam($ymd, $jamTutup, $timezone);
            if ($now->lessThanOrEqualTo($tutupDt)) {
                return [
                    'allowed' => false,
                    'reason' => 'Jam tutup hari ini (' . $tutupDt->format('H:i') . ' WIB) belum terlewati.',
                ];
            }
        }

        return [
            'allowed' => true,
            'reason' => 'Memenuhi syarat penandaan alpa.',
        ];
    }

    /**
     * Menghitung daftar tanggal (Y-m-d) hari absensi yang sudah lewat dalam suatu bulan (YYYY-MM).
     * - Hari aktif saja
     * - Bukan hari libur
     * - Tanggal sebelum hari ini selalu dihitung
     * - Hari ini hanya dihitung jika waktu sekarang sudah melewati jam tutup
     * - Tanggal setelah hari ini tidak dihitung
     *
     * @param  array<int, string>  $hariAktif
     * @param  array<int, string>  $tanggalLiburYmd
     * @return array<int, string>
     */
    public static function hitungHariAbsensiTerlalu(
        string $tahunBulanYm,
        DateTimeInterface|string $waktuSekarang,
        string $jamTutup,
        array $hariAktif,
        array $tanggalLiburYmd = [],
        string $timezone = 'Asia/Jakarta'
    ): array {
        $now = $waktuSekarang instanceof DateTimeInterface
            ? CarbonImmutable::instance($waktuSekarang)->setTimezone($timezone)
            : CarbonImmutable::parse($waktuSekarang, $timezone);

        $parts = explode('-', trim($tahunBulanYm));
        $year = (int) ($parts[0] ?? $now->format('Y'));
        $month = (int) ($parts[1] ?? $now->format('m'));

        $startOfMonth = CarbonImmutable::create($year, $month, 1, 0, 0, 0, $timezone)->startOfDay();
        $endOfMonth = $startOfMonth->endOfMonth()->startOfDay();
        $today = $now->startOfDay();

        $liburSet = array_flip(array_map(
            static fn (string $t): string => substr(trim($t), 0, 10),
            $tanggalLiburYmd
        ));

        $hasil = [];
        $cursor = $startOfMonth;

        while ($cursor->lessThanOrEqualTo($endOfMonth)) {
            if ($cursor->greaterThan($today)) {
                break;
            }

            $ymd = $cursor->format('Y-m-d');
            $isPastDay = $cursor->lessThan($today);
            $isTodayAfterClose = false;

            if ($cursor->equalTo($today)) {
                $tutupDt = static::gabungTanggalJam($ymd, $jamTutup, $timezone);
                $isTodayAfterClose = $now->greaterThan($tutupDt);
            }

            if (($isPastDay || $isTodayAfterClose)
                && static::adalahHariAktif($cursor, $hariAktif, $timezone)
                && ! isset($liburSet[$ymd])
            ) {
                $hasil[] = $ymd;
            }

            $cursor = $cursor->addDay();
        }

        return $hasil;
    }

    /**
     * Menghitung persentase kehadiran: hadir / jumlah hari absensi yang sudah lewat * 100.
     */
    public static function hitungPersentaseHadir(int $jumlahHadir, int $jumlahHariEfektif): float
    {
        if ($jumlahHariEfektif <= 0) {
            return 0.0;
        }

        $persen = ($jumlahHadir / $jumlahHariEfektif) * 100;

        return round(min(100.0, max(0.0, $persen)), 2);
    }

    /**
     * Label status yang tampil ke pengguna.
     */
    public static function labelStatus(string $status, bool $terlambat = false): string
    {
        return match ($status) {
            'hadir' => $terlambat ? 'Hadir (Terlambat)' : 'Hadir',
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'alpa' => 'Alpa',
            default => ucfirst($status),
        };
    }
}