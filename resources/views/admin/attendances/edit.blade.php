@extends('layouts.app')

@section('title', 'Edit Absensi - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Edit Data Absensi</h1>
        <p class="page-subtitle">{{ $attendance->student?->nama }} ({{ $attendance->student?->nis }}) &mdash; {{ $attendance->tanggal?->format('Y-m-d') }}</p>
    </div>

    <div class="action-group">
        <a href="{{ route('admin.attendances.show', $attendance) }}" class="btn">&laquo; Kembali ke Detail</a>
    </div>
</div>

<div class="card">
    <div class="card-header">Ubah Status &amp; Keterangan</div>
    <div class="card-body">
        <form action="{{ route('admin.attendances.update', $attendance) }}" method="POST">
            @csrf
            @method('PUT')

            @php $currStatus = old('status', $attendance->status); @endphp

            <div class="form-row">
                <label for="status" class="form-label">Status *</label>
                <select id="status" name="status" class="form-select" required>
                    <option value="hadir" {{ $currStatus === 'hadir' ? 'selected' : '' }}>Hadir</option>
                    <option value="izin" {{ $currStatus === 'izin' ? 'selected' : '' }}>Izin</option>
                    <option value="sakit" {{ $currStatus === 'sakit' ? 'selected' : '' }}>Sakit</option>
                    <option value="alpa" {{ $currStatus === 'alpa' ? 'selected' : '' }}>Alpa</option>
                </select>
            </div>

            <div class="form-row">
                <label class="checkbox-label">
                    <input type="checkbox" id="terlambat" name="terlambat" value="1" {{ old('terlambat', $attendance->terlambat) ? 'checked' : '' }}>
                    <span>Tandai Terlambat (berlaku untuk status Hadir)</span>
                </label>
            </div>

            <div class="form-row">
                <label for="keterangan" class="form-label">Keterangan</label>
                <textarea id="keterangan" name="keterangan" rows="3" class="form-textarea">{{ old('keterangan', $attendance->keterangan) }}</textarea>
            </div>

            <div class="action-group">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('admin.attendances.show', $attendance) }}" class="btn">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection