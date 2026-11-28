@extends('layouts.app')

@section('title', 'Riwayat Absensi Bulanan - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Riwayat Absensi Bulanan</h1>
        <p class="page-subtitle">{{ $student->nama }} (NIS {{ $student->nis }}) &mdash; {{ $student->kelas }}</p>
    </div>

    <div class="action-group">
        <a href="{{ route('siswa.absensi') }}" class="btn">&laquo; Absensi Hari Ini</a>
    </div>
</div>

<div class="card">
    <div class="card-header">Filter Bulan</div>
    <div class="card-body">
        <form action="{{ route('siswa.riwayat') }}" method="GET" class="action-group">
            <div style="min-width:220px;">
                <label for="bulan" class="form-label">Pilih Bulan</label>
                <input type="month" id="bulan" name="bulan" class="form-control" value="{{ $bulan }}" required>
            </div>
            <div style="align-self:flex-end;">
                <button type="submit" class="btn btn-primary">Tampilkan Riwayat</button>
            </div>
        </form>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Hadir</div>
        <div class="stat-value">{{ $ringkasan['hadir'] }}</div>
        <div class="stat-sub">Bulan {{ $bulan }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Terlambat</div>
        <div class="stat-value">{{ $ringkasan['terlambat'] }}</div>
        <div class="stat-sub">Lewat batas waktu</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Izin</div>
        <div class="stat-value">{{ $ringkasan['izin'] }}</div>
        <div class="stat-sub">Surat izin</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sakit</div>
        <div class="stat-value">{{ $ringkasan['sakit'] }}</div>
        <div class="stat-sub">Surat sakit</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Alpa</div>
        <div class="stat-value">{{ $ringkasan['alpa'] }}</div>
        <div class="stat-sub">Tanpa keterangan</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>Detail Riwayat Bulan {{ $bulan }}</span>
        <span>Total: <b>{{ $records->count() }}</b> data</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:60px;">No</th>
                    <th style="width:130px;">Tanggal</th>
                    <th style="width:110px;">Waktu Absen</th>
                    <th style="width:160px;">Status</th>
                    <th>Keterangan</th>
                    <th style="width:140px;">Lampiran</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><b>{{ $item->tanggal?->format('Y-m-d') }}</b></td>
                        <td>{{ $item->waktu_absen?->setTimezone(config('app.timezone', 'Asia/Jakarta'))->format('H:i:s') ?? '-' }}</td>
                        <td><x-status-badge :status="$item->status" :terlambat="(bool) $item->terlambat" /></td>
                        <td>{{ $item->keterangan ?? '-' }}</td>
                        <td>
                            @if(! empty($item->foto_bukti))
                                <a href="{{ asset('storage/' . $item->foto_bukti) }}" target="_blank" class="btn btn-sm">Foto Bukti</a>
                            @elseif(! empty($item->file_surat))
                                <a href="{{ asset('storage/' . $item->file_surat) }}" target="_blank" class="btn btn-sm">File Surat</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:20px;">Tidak ada data absensi pada bulan {{ $bulan }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection