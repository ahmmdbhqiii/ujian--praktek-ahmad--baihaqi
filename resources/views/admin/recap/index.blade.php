@extends('layouts.app')

@section('title', 'Rekap Bulanan - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Rekap Absensi Bulanan</h1>
        <p class="page-subtitle">Rekapitulasi kehadiran per siswa berdasarkan hari absensi yang sudah lewat.</p>
    </div>

    <div class="action-group">
        <a href="{{ route('admin.recap.export', ['bulan' => $bulan, 'kelas' => $kelas]) }}" class="btn">Export CSV</a>
        <a href="{{ route('admin.recap.print', ['bulan' => $bulan, 'kelas' => $kelas]) }}" target="_blank" class="btn btn-primary">Cetak / Simpan PDF</a>
    </div>
</div>

<div class="card">
    <div class="card-header">Filter Rekap Bulanan</div>
    <div class="card-body">
        <form action="{{ route('admin.recap.index') }}" method="GET">
            <div class="info-grid">
                <div class="info-item">
                    <label for="bulan" class="form-label">Pilih Bulan</label>
                    <input type="month" id="bulan" name="bulan" class="form-control" value="{{ $bulan }}" required>
                </div>

                <div class="info-item">
                    <label for="kelas" class="form-label">Kelas</label>
                    <select id="kelas" name="kelas" class="form-select">
                        <option value="">-- Semua Kelas --</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k }}" {{ $kelas === $k ? 'selected' : '' }}>{{ $k }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="info-item">
                    <label class="form-label">Hari Absensi Efektif Lewat</label>
                    <div class="info-item-value">{{ $jumlahHariEfektif }} hari (Bulan {{ $bulan }})</div>
                </div>
            </div>

            <div class="action-group" style="margin-top:14px;">
                <button type="submit" class="btn btn-primary btn-sm">Tampilkan Rekap</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>Tabel Rekap Bulan {{ $bulan }}</span>
        <span>{{ $kelas !== '' ? 'Kelas: ' . $kelas : 'Semua Kelas' }}</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:55px;">No</th>
                    <th style="width:105px;">NIS</th>
                    <th>Nama Siswa</th>
                    <th style="width:120px;">Kelas</th>
                    <th style="width:75px;">Hadir</th>
                    <th style="width:95px;">Terlambat</th>
                    <th style="width:70px;">Izin</th>
                    <th style="width:70px;">Sakit</th>
                    <th style="width:70px;">Alpa</th>
                    <th style="width:110px;">% Hadir</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recapRows as $idx => $r)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><b>{{ $r['student']->nis }}</b></td>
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
                        <td colspan="10" style="text-align:center; padding:20px;">Tidak ada data siswa untuk direkap.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection