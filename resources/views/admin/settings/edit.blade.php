@extends('layouts.app')

@section('title', 'Pengaturan Absensi - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pengaturan Absensi</h1>
        <p class="page-subtitle">Atur jam buka, batas tepat waktu, jam tutup, dan hari aktif absensi (WIB).</p>
    </div>
</div>

<div class="card">
    <div class="card-header">Konfigurasi Waktu &amp; Hari Aktif</div>
    <div class="card-body">
        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="info-grid" style="margin-bottom:18px;">
                <div class="form-row">
                    <label for="jam_buka" class="form-label">Jam Buka Absensi *</label>
                    <input type="time" id="jam_buka" name="jam_buka" class="form-control" value="{{ old('jam_buka', $jamBuka) }}" required>
                </div>

                <div class="form-row">
                    <label for="jam_terlambat" class="form-label">Batas Tepat Waktu *</label>
                    <input type="time" id="jam_terlambat" name="jam_terlambat" class="form-control" value="{{ old('jam_terlambat', $jamTerlambat) }}" required>
                </div>

                <div class="form-row">
                    <label for="jam_tutup" class="form-label">Jam Tutup Absensi *</label>
                    <input type="time" id="jam_tutup" name="jam_tutup" class="form-control" value="{{ old('jam_tutup', $jamTutup) }}" required>
                </div>
            </div>

            <div class="form-row">
                <label class="form-label">Hari Absensi Aktif *</label>
                @php $checkedDays = old('hari_aktif', $hariAktif); @endphp
                <div class="checkbox-inline-group">
                    @foreach($hariDaftar as $hari)
                        <label class="checkbox-label">
                            <input type="checkbox" id="hari_{{ $hari }}" name="hari_aktif[]" value="{{ $hari }}" {{ in_array($hari, $checkedDays, true) ? 'checked' : '' }}>
                            <span>{{ $hari }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
        </form>
    </div>
</div>
@endsection