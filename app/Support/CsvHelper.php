<?php

namespace App\Support;

use App\Models\Student;
use App\Models\User;

class CsvHelper
{
    public const MAX_ROWS = 300;

    /**
     * Mendeteksi pemisah (, ; atau \t) berdasarkan baris pertama non-kosong.
     */
    public static function detectDelimiter(string $rawContent): string
    {
        $clean = static::stripUtf8Bom($rawContent);
        $lines = preg_split('/\r\n|\r|\n/', $clean) ?: [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            $counts = [
                ',' => substr_count($trimmed, ','),
                ';' => substr_count($trimmed, ';'),
                "\t" => substr_count($trimmed, "\t"),
            ];

            arsort($counts);
            $bestDelimiter = (string) array_key_first($counts);
            if ($counts[$bestDelimiter] > 0) {
                return $bestDelimiter;
            }
        }

        return ',';
    }

    /**
     * Menghapus UTF-8 BOM jika ada.
     */
    public static function stripUtf8Bom(string $content): string
    {
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            return substr($content, 3);
        }

        return $content;
    }

    /**
     * Memparsing dan memvalidasi CSV siswa murni PHP.
     * Header didukung: nis, nama, kelas, jenis_kelamin, no_hp, alamat, username, password
     * (alias umum seperti jk/gender/telepon/hp juga didukung).
     *
     * Return:
     * - rows: array<int, array<string, mixed>>
     * - errors: array<int, string>
     * - total_rows: int
     */
    public static function parseAndValidateStudents(string $rawContent): array
    {
        $clean = static::stripUtf8Bom($rawContent);
        if (trim($clean) === '') {
            return [
                'rows' => [],
                'errors' => ['Baris 1: File CSV kosong.'],
                'total_rows' => 0,
            ];
        }

        $delimiter = static::detectDelimiter($clean);
        $lines = preg_split('/\r\n|\r|\n/', $clean) ?: [];

        $parsedLines = [];
        foreach ($lines as $lineIndex => $line) {
            if (trim($line) === '') {
                continue;
            }
            $fields = str_getcsv($line, $delimiter, '"', '\\');
            $fields = array_map(static fn ($v) => trim(static::stripUtf8Bom((string) $v)), $fields);
            $parsedLines[] = [
                'line_no' => $lineIndex + 1,
                'fields' => $fields,
            ];
        }

        if (count($parsedLines) < 2) {
            return [
                'rows' => [],
                'errors' => ['File CSV harus memiliki baris header dan minimal 1 baris data siswa.'],
                'total_rows' => 0,
            ];
        }

        $headerRaw = $parsedLines[0]['fields'];
        $headerMap = static::mapHeaders($headerRaw);

        foreach (['nis', 'nama', 'kelas', 'jenis_kelamin'] as $requiredCol) {
            if (! array_key_exists($requiredCol, $headerMap)) {
                return [
                    'rows' => [],
                    'errors' => ['Header wajib "' . $requiredCol . '" tidak ditemukan pada baris pertama.'],
                    'total_rows' => 0,
                ];
            }
        }

        $dataLines = array_slice($parsedLines, 1);
        $totalDataRows = count($dataLines);

        if ($totalDataRows > static::MAX_ROWS) {
            return [
                'rows' => [],
                'errors' => ['Jumlah baris data (' . $totalDataRows . ') melebihi batas maksimal ' . static::MAX_ROWS . ' baris.'],
                'total_rows' => $totalDataRows,
            ];
        }

        $existingNis = Student::query()->pluck('nis')->map(static fn ($v) => (string) $v)->flip()->all();
        $existingUsernames = User::query()->pluck('username')->map(static fn ($v) => (string) $v)->flip()->all();

        $seenNisInFile = [];
        $seenUsernameInFile = [];
        $errors = [];
        $validRows = [];

        foreach ($dataLines as $item) {
            $lineNo = $item['line_no'];
            $fields = $item['fields'];

            $nis = static::extractField($fields, $headerMap, 'nis');
            $nama = static::extractField($fields, $headerMap, 'nama');
            $kelas = static::extractField($fields, $headerMap, 'kelas');
            $jkRaw = strtoupper(static::extractField($fields, $headerMap, 'jenis_kelamin'));
            $noHp = static::extractField($fields, $headerMap, 'no_hp');
            $alamat = static::extractField($fields, $headerMap, 'alamat');
            $usernameRaw = static::extractField($fields, $headerMap, 'username');
            $passwordRaw = static::extractField($fields, $headerMap, 'password');

            $jk = match ($jkRaw) {
                'L', 'LAKI-LAKI', 'LAKI', 'M' => 'L',
                'P', 'PEREMPUAN', 'WANITA', 'F' => 'P',
                default => $jkRaw,
            };

            $username = $usernameRaw !== '' ? $usernameRaw : $nis;
            $password = $passwordRaw !== '' ? $passwordRaw : $nis;

            $rowErrors = [];

            if ($nis === '') {
                $rowErrors[] = 'NIS wajib diisi.';
            } elseif (mb_strlen($nis) > 30) {
                $rowErrors[] = 'NIS maksimal 30 karakter.';
            } else {
                if (isset($existingNis[$nis])) {
                    $rowErrors[] = 'NIS "' . $nis . '" sudah terdaftar di database.';
                }
                if (isset($seenNisInFile[$nis])) {
                    $rowErrors[] = 'NIS "' . $nis . '" ganda di dalam file (sudah muncul di baris ' . $seenNisInFile[$nis] . ').';
                }
                $seenNisInFile[$nis] = $lineNo;
            }

            if ($nama === '') {
                $rowErrors[] = 'Nama wajib diisi.';
            } elseif (mb_strlen($nama) > 120) {
                $rowErrors[] = 'Nama maksimal 120 karakter.';
            }

            if ($kelas === '') {
                $rowErrors[] = 'Kelas wajib diisi.';
            } elseif (mb_strlen($kelas) > 50) {
                $rowErrors[] = 'Kelas maksimal 50 karakter.';
            }

            if (! in_array($jk, ['L', 'P'], true)) {
                $rowErrors[] = 'Jenis kelamin harus L atau P (diterima: "' . $jkRaw . '").';
            }

            if ($username === '') {
                $rowErrors[] = 'Username wajib diisi atau NIS harus tersedia.';
            } elseif (mb_strlen($username) > 100) {
                $rowErrors[] = 'Username maksimal 100 karakter.';
            } else {
                if (isset($existingUsernames[$username])) {
                    $rowErrors[] = 'Username "' . $username . '" sudah digunakan akun lain.';
                }
                if (isset($seenUsernameInFile[$username])) {
                    $rowErrors[] = 'Username "' . $username . '" ganda di dalam file (sudah muncul di baris ' . $seenUsernameInFile[$username] . ').';
                }
                $seenUsernameInFile[$username] = $lineNo;
            }

            if ($password === '') {
                $rowErrors[] = 'Password wajib diisi atau NIS harus tersedia.';
            } elseif (mb_strlen($password) < 4) {
                $rowErrors[] = 'Password minimal 4 karakter.';
            }

            if (mb_strlen($noHp) > 30) {
                $rowErrors[] = 'No HP maksimal 30 karakter.';
            }

            if ($rowErrors !== []) {
                $errors[] = 'Baris ' . $lineNo . ': ' . implode(' ', $rowErrors);
                continue;
            }

            $validRows[] = [
                'line_no' => $lineNo,
                'nis' => $nis,
                'nama' => $nama,
                'kelas' => $kelas,
                'jenis_kelamin' => $jk,
                'no_hp' => $noHp !== '' ? $noHp : null,
                'alamat' => $alamat !== '' ? $alamat : null,
                'username' => $username,
                'password' => $password,
            ];
        }

        if ($errors !== []) {
            return [
                'rows' => [],
                'errors' => $errors,
                'total_rows' => $totalDataRows,
            ];
        }

        return [
            'rows' => $validRows,
            'errors' => [],
            'total_rows' => $totalDataRows,
        ];
    }

    /**
     * Memetakan nama kolom header ke indeks kolom.
     *
     * @param  array<int, string>  $headers
     * @return array<string, int>
     */
    private static function mapHeaders(array $headers): array
    {
        $aliases = [
            'nis' => ['nis', 'nomor_induk', 'no_induk'],
            'nama' => ['nama', 'nama_siswa', 'nama_lengkap', 'name'],
            'kelas' => ['kelas', 'rombel', 'tingkat'],
            'jenis_kelamin' => ['jenis_kelamin', 'jk', 'gender', 'l_p'],
            'no_hp' => ['no_hp', 'hp', 'telepon', 'no_telepon', 'wa', 'whatsapp'],
            'alamat' => ['alamat', 'address'],
            'username' => ['username', 'user', 'akun'],
            'password' => ['password', 'pass', 'sandi', 'kata_sandi'],
        ];

        $map = [];
        foreach ($headers as $idx => $colName) {
            $normalized = strtolower(trim($colName));
            $normalized = str_replace([' ', '-'], '_', $normalized);

            foreach ($aliases as $canonical => $list) {
                if (in_array($normalized, $list, true) && ! array_key_exists($canonical, $map)) {
                    $map[$canonical] = $idx;
                }
            }
        }

        return $map;
    }

    /**
     * @param  array<int, string>  $fields
     * @param  array<string, int>  $headerMap
     */
    private static function extractField(array $fields, array $headerMap, string $key): string
    {
        if (! array_key_exists($key, $headerMap)) {
            return '';
        }

        $idx = $headerMap[$key];

        return isset($fields[$idx]) ? trim((string) $fields[$idx]) : '';
    }

    /**
     * Mencegah CSV formula injection di Excel dengan memberi awalan tanda kutip tunggal jika diawali karakter berbahaya.
     */
    public static function sanitizeFormulaCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        $trimmedLeft = ltrim($str);
        if ($trimmedLeft !== '' && in_array($trimmedLeft[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Mengubah array baris menjadi string CSV berpemisah titik koma (;).
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    public static function toSemicolonCsv(array $headers, array $rows, bool $withBom = true): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }

        if ($withBom) {
            fwrite($handle, "\xEF\xBB\xBF");
        }

        $safeHeaders = array_map(static fn ($h) => static::sanitizeFormulaCell($h), $headers);
        fputcsv($handle, $safeHeaders, ';', '"', '\\');

        foreach ($rows as $row) {
            $safeRow = array_map(static fn ($cell) => static::sanitizeFormulaCell($cell), $row);
            fputcsv($handle, $safeRow, ';', '"', '\\');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}