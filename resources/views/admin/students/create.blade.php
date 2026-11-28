@extends('layouts.app')

@section('title', 'Tambah Siswa - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Tambah Siswa &amp; Akun Login</h1>
        <p class="page-subtitle">Buat profil siswa sekaligus akun login untuk akses area siswa.</p>
    </div>

    <div class="action-group">
        <a href="{{ route('admin.students.index') }}" class="btn">&laquo; Kembali ke Data Siswa</a>
    </div>
</div>

<div class="card">
    <div class="card-header">Form Tambah Siswa</div>
    <div class="card-body">
        <form action="{{ route('admin.students.store') }}" method="POST">
            @csrf

            <div class="info-grid">
                <div class="form-row">
                    <label for="nis" class="form-label">NIS *</label>
                    <input type="text" id="nis" name="nis" class="form-control" value="{{ old('nis') }}" required>
                </div>

                <div class="form-row">
                    <label for="nama" class="form-label">Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" class="form-control" value="{{ old('nama') }}" required>
                </div>

                <div class="form-row">
                    <label for="kelas" class="form-label">Kelas *</label>
                    <input type="text" id="kelas" name="kelas" class="form-control" value="{{ old('kelas') }}" required>
                </div>

                <div class="form-row">
                    <label for="jenis_kelamin" class="form-label">Jenis Kelamin *</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" class="form-select" required>
                        <option value="">-- Pilih --</option>
                        <option value="L" {{ old('jenis_kelamin') === 'L' ? 'selected' : '' }}>L (Laki-laki)</option>
                        <option value="P" {{ old('jenis_kelamin') === 'P' ? 'selected' : '' }}>P (Perempuan)</option>
                    </select>
                </div>

                <div class="form-row">
                    <label for="no_hp" class="form-label">No. HP</label>
                    <input type="text" id="no_hp" name="no_hp" class="form-control" value="{{ old('no_hp') }}">
                </div>

                <div class="form-row">
                    <label for="username" class="form-label">Username Login *</label>
                    <input type="text" id="username" name="username" class="form-control" value="{{ old('username') }}" required>
                </div>

                <div class="form-row">
                    <label for="password" class="form-label">Password Login *</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>
            </div>

            <div class="form-row">
                <label for="alamat" class="form-label">Alamat</label>
                <textarea id="alamat" name="alamat" rows="3" class="form-textarea">{{ old('alamat') }}</textarea>
            </div>

            <div class="action-group">
                <button type="submit" class="btn btn-primary">Simpan Siswa &amp; Akun</button>
                <a href="{{ route('admin.students.index') }}" class="btn">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection