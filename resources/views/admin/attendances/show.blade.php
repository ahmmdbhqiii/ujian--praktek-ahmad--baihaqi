@extends('layouts.app')

@section('title', 'Detail Absensi - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Detail Absensi Siswa</h1>
        <p class="page-subtitle">{{ $attendance->student?->nama ?? '-' }} ({{ $attendance->student?->nis ?? '-' }}) &mdash; {{ $attendance->tanggal?->format('Y-m-d') }}</p>
    </div>

    <div class="action-group">
        <a href="{{ route('admin.attendances.edit', $attendance) }}" class="btn btn-primary">Edit Absensi</a>
        <a href="{{ route('admin.attendances.index') }}" class="btn">&laquo; Kembali</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>Rincian Kehadiran</span>
        <x-status-badge :status="$attendance->status" :terlambat="(bool) $attendance->terlambat" />
    </div>
    <div class="card-body">
        <div class="info-grid" style="margin-bottom:18px;">
            <div class="info-item">
                <div class="info-item-label">Siswa &amp; Kelas</div>
                <div class="info-item-value">{{ $attendance->student?->nis }} &mdash; {{ $attendance->student?->nama }} ({{ $attendance->student?->kelas }})</div>
            </div>
            <div class="info-item">
                <div class="info-item-label">Tanggal &amp; Waktu Absen</div>
                <div class="info-item-value">{{ $attendance->tanggal?->format('Y-m-d') }} / {{ $attendance->waktu_absen?->setTimezone(config('app.timezone', 'Asia/Jakarta'))->format('H:i:s') ?? '-' }}</div>
            </div>
            <div class="info-item">
                <div class="info-item-label">Keterangan</div>
                <div class="info-item-value">{{ $attendance->keterangan ?? '-' }}</div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-label">Foto Bukti Kamera</div>
            @if(! empty($attendance->foto_bukti))
                <a href="{{ asset('storage/' . $attendance->foto_bukti) }}" target="_blank" class="btn btn-sm" style="margin-bottom:10px;">Buka Foto di Tab Baru</a><br>
                <img src="{{ asset('storage/' . $attendance->foto_bukti) }}" alt="Foto Bukti Absensi" style="max-width:360px; border-radius:8px; border:1px solid #d1d5db;">
            @else
                <span class="page-subtitle">Tidak ada foto bukti.</span>
            @endif
        </div>

        <div class="form-row">
            <div class="form-label">File Surat (Izin / Sakit)</div>
            @if(! empty($attendance->file_surat))
                @php $ext = strtolower(pathinfo($attendance->file_surat, PATHINFO_EXTENSION)); @endphp
                <a href="{{ asset('storage/' . $attendance->file_surat) }}" target="_blank" class="btn btn-sm" style="margin-bottom:10px;">Buka / Unduh Surat</a>
                @if(in_array($ext, ['jpg', 'jpeg', 'png'], true))
                    <br>
                    <img src="{{ asset('storage/' . $attendance->file_surat) }}" alt="Surat Izin/Sakit" style="max-width:360px; border-radius:8px; border:1px solid #d1d5db;">
                @endif
            @else
                <span class="page-subtitle">Tidak ada file surat.</span>
            @endif
        </div>
    </div>
</div>
@endsection