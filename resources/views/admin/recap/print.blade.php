<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Rekap Absensi {{ $bulan }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="background:#ffffff; padding:24px;">
    <div class="action-group no-print" id="printControls" style="margin-bottom:20px;">
        <button type="button" class="btn btn-primary" onclick="jalankanCetak()">Cetak / Simpan PDF</button>
        <button type="button" class="btn" onclick="window.close()">Tutup</button>
    </div>

    <h1 class="page-title">Rekap Absensi Bulanan Siswa</h1>
    <p class="page-subtitle" style="margin-bottom:18px;">
        Bulan: <b>{{ $bulan }}</b> &bull;
        Kelas: <b>{{ $kelas !== '' ? $kelas : 'Semua Kelas' }}</b> &bull;
        Hari Absensi Efektif Lewat: <b>{{ $jumlahHariEfektif }}</b> hari
    </p>

    <div class="table-wrap">
        <table class="data-table" style="border:1px solid #e5e7eb;">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>Hadir</th>
                    <th>Terlambat</th>
                    <th>Izin</th>
                    <th>Sakit</th>
                    <th>Alpa</th>
                    <th>% Hadir</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recapRows as $idx => $r)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $r['student']->nis }}</td>
                        <td>{{ $r['student']->nama }}</td>
                        <td>{{ $r['student']->kelas }}</td>
                        <td>{{ $r['hadir'] }}</td>
                        <td>{{ $r['terlambat'] }}</td>
                        <td>{{ $r['izin'] }}</td>
                        <td>{{ $r['sakit'] }}</td>
                        <td>{{ $r['alpa'] }}</td>
                        <td><b>{{ number_format($r['persen_hadir'], 2) }}%</b></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align:center;">Tidak ada data siswa.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
    function setPrintHidden(state) {
        var ctrl = document.getElementById('printControls');
        if (ctrl) {
            ctrl.hidden = state;
        }
    }
    function jalankanCetak() {
        setPrintHidden(true);
        window.print();
    }
    window.addEventListener('beforeprint', function () {
        setPrintHidden(true);
    });
    window.addEventListener('afterprint', function () {
        setPrintHidden(false);
    });
    </script>
</body>
</html>