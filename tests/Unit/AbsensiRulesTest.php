<?php

namespace Tests\Unit;

use App\Support\AbsensiRules;
use App\Support\CsvHelper;
use PHPUnit\Framework\TestCase;

class AbsensiRulesTest extends TestCase
{
    public function test_evaluasi_waktu_absen_sesuai_aturan_jam_dan_libur(): void
    {
        $hariAktif = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

        // Sebelum jam buka (06:29 < 06:30)
        $beforeOpen = AbsensiRules::evaluasiWaktuAbsen(
            '2026-11-26 06:29:00',
            '06:30',
            '07:15',
            '09:00',
            $hariAktif,
            [],
            'Asia/Jakarta'
        );
        $this->assertFalse($beforeOpen['allowed']);
        $this->assertSame('belum_buka', $beforeOpen['code']);

        // Tepat waktu (07:00 <= 07:15)
        $onTime = AbsensiRules::evaluasiWaktuAbsen(
            '2026-11-26 07:00:00',
            '06:30',
            '07:15',
            '09:00',
            $hariAktif,
            [],
            'Asia/Jakarta'
        );
        $this->assertTrue($onTime['allowed']);
        $this->assertFalse($onTime['terlambat']);

        // Terlambat (07:16 > 07:15 dan <= 09:00)
        $late = AbsensiRules::evaluasiWaktuAbsen(
            '2026-11-26 07:16:00',
            '06:30',
            '07:15',
            '09:00',
            $hariAktif,
            [],
            'Asia/Jakarta'
        );
        $this->assertTrue($late['allowed']);
        $this->assertTrue($late['terlambat']);

        // Sesudah jam tutup (09:01 > 09:00)
        $afterClose = AbsensiRules::evaluasiWaktuAbsen(
            '2026-11-26 09:01:00',
            '06:30',
            '07:15',
            '09:00',
            $hariAktif,
            [],
            'Asia/Jakarta'
        );
        $this->assertFalse($afterClose['allowed']);
        $this->assertSame('sudah_tutup', $afterClose['code']);

        // Hari libur
        $holiday = AbsensiRules::evaluasiWaktuAbsen(
            '2026-11-26 08:00:00',
            '06:30',
            '07:15',
            '09:00',
            $hariAktif,
            ['2026-11-26' => 'Rapat Guru'],
            'Asia/Jakarta'
        );
        $this->assertFalse($holiday['allowed']);
        $this->assertSame('libur', $holiday['code']);
        $this->assertStringContainsString('Rapat Guru', $holiday['message']);

        // Bukan hari aktif (Sabtu)
        $weekend = AbsensiRules::evaluasiWaktuAbsen(
            '2026-11-28 08:00:00',
            '06:30',
            '07:15',
            '09:00',
            $hariAktif,
            [],
            'Asia/Jakarta'
        );
        $this->assertFalse($weekend['allowed']);
        $this->assertSame('bukan_hari_aktif', $weekend['code']);
    }

    public function test_hitung_hari_efektif_dan_persentase_hadir(): void
    {
        $hariAktif = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        // Minggu pertama Nov 2026: Nov 2 (Sen), Nov 3 (Sel), Nov 4 (Rab), Nov 5 (Kam), Nov 6 (Jum)
        // Libur Nov 4 (Rab) -> sisa 4 hari efektif jika dilihat pada Nov 6 jam 10:00
        $hariEfektif = AbsensiRules::hitungHariAbsensiTerlalu(
            '2026-11',
            '2026-11-06 10:00:00',
            '09:00',
            $hariAktif,
            ['2026-11-04'],
            'Asia/Jakarta'
        );

        $this->assertContains('2026-11-02', $hariEfektif);
        $this->assertNotContains('2026-11-04', $hariEfektif);
        $this->assertContains('2026-11-06', $hariEfektif);

        // Jika dilihat pada Nov 6 jam 08:00 (sebelum jam tutup 09:00), Nov 6 belum dihitung
        $hariEfektifSebelumTutup = AbsensiRules::hitungHariAbsensiTerlalu(
            '2026-11',
            '2026-11-06 08:00:00',
            '09:00',
            $hariAktif,
            ['2026-11-04'],
            'Asia/Jakarta'
        );
        $this->assertNotContains('2026-11-06', $hariEfektifSebelumTutup);

        $this->assertSame(75.0, AbsensiRules::hitungPersentaseHadir(3, 4));
        $this->assertSame(0.0, AbsensiRules::hitungPersentaseHadir(2, 0));
    }

    public function test_csv_formula_injection_sanitization(): void
    {
        $this->assertSame("'=SUM(A1:A2)", CsvHelper::sanitizeFormulaCell('=SUM(A1:A2)'));
        $this->assertSame("'+cmd|'/C calc'!A0", CsvHelper::sanitizeFormulaCell("+cmd|'/C calc'!A0"));
        $this->assertSame('Budi Santoso', CsvHelper::sanitizeFormulaCell('Budi Santoso'));
    }
}