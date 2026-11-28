@extends('layouts.app')

@section('title', 'Dashboard Admin - Sistem Absensi Siswa')

@section('content')
@php
    $sudahTercatat = $jumlahHadir + $jumlahIzin + $jumlahSakit + $jumlahAlpa;
    $belumTercatat = $belumAbsenSiswa->count();
    $persenHadir = $totalSiswa > 0 ? round(($jumlahHadir / $totalSiswa) * 100, 1) : 0;
@endphp

<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard Admin</h1>
        <p class="page-subtitle">Pantauan kehadiran harian, jam operasional, dan daftar siswa yang belum absen.</p>
    </div>

    <div class="action-group">
        <a href="{{ route('admin.attendances.index') }}" class="btn">Data Absensi</a>
        <a href="{{ route('admin.recap.index') }}" class="btn">Rekap Bulanan</a>
        <a href="{{ route('admin.students.create') }}" class="btn btn-primary">+ Tambah Siswa</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>Status Absensi Saat Ini</span>
        <span>{{ $now->format('d-m-Y H:i:s') }} WIB</span>
    </div>
    <div class="card-body">
        <div class="info-grid">
            <div class="info-item">
                <div class="info-item-label">Status Waktu</div>
                <div class="info-item-value">{{ $statusWaktu['message'] }}</div>
            </div>
            <div class="info-item">
                <div class="info-item-label">Jam Buka &ndash; Tutup</div>
                <div class="info-item-value">{{ $jamBuka }} &ndash; {{ $jamTutup }} WIB</div>
            </div>
            <div class="info-item">
                <div class="info-item-label">Batas Tepat Waktu</div>
                <div class="info-item-value">{{ $jamTerlambat }} WIB</div>
            </div>
            <div class="info-item">
                <div class="info-item-label">Hari Absensi Aktif</div>
                <div class="info-item-value">{{ implode(', ', $hariAktif) }}</div>
            </div>
        </div>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Siswa</div>
        <div class="stat-value">{{ $totalSiswa }}</div>
        <div class="stat-sub">Terdaftar aktif</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Hadir Hari Ini</div>
        <div class="stat-value">{{ $jumlahHadir }}</div>
        <div class="stat-sub">{{ $persenHadir }}% dari total siswa</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Terlambat</div>
        <div class="stat-value">{{ $jumlahTerlambat }}</div>
        <div class="stat-sub">Lewat batas waktu</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Izin / Sakit</div>
        <div class="stat-value">{{ $jumlahIzin + $jumlahSakit }}</div>
        <div class="stat-sub">Izin: {{ $jumlahIzin }} &bull; Sakit: {{ $jumlahSakit }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Alpa</div>
        <div class="stat-value">{{ $jumlahAlpa }}</div>
        <div class="stat-sub">Tercatat alpa</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Belum Absen</div>
        <div class="stat-value">{{ $belumTercatat }}</div>
        <div class="stat-sub">Tercatat {{ $sudahTercatat }}/{{ $totalSiswa }}</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>Siswa yang Belum Absen Hari Ini ({{ $todayYmd }})</span>
        <span>{{ $belumTercatat }} siswa</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:60px;">No</th>
                    <th style="width:120px;">NIS</th>
                    <th>Nama Siswa</th>
                    <th style="width:150px;">Kelas</th>
                    <th style="width:80px;">JK</th>
                </tr>
            </thead>
            <tbody>
                @forelse($belumAbsenSiswa as $idx => $s)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><b>{{ $s->nis }}</b></td>
                        <td>{{ $s->nama }}</td>
                        <td>{{ $s->kelas }}</td>
                        <td>{{ $s->jenis_kelamin }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center; padding:20px;">
                            Semua siswa sudah tercatat absensinya pada tanggal {{ $todayYmd }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection