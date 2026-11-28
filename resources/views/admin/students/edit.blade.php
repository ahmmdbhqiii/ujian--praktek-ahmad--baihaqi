@extends('layouts.app')

@section('title', 'Edit Siswa - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Edit Siswa &amp; Akun Login</h1>
        <p class="page-subtitle">Perbarui data siswa {{ $student->nama }} (NIS {{ $student->nis }}).</p>
    </div>

    <div class="action-group">
        <a href="{{ route('admin.students.index') }}" class="btn">&laquo; Kembali ke Data Siswa</a>
    </div>
</div>

<div class="card">
    <div class="card-header">Form Edit Siswa</div>
    <div class="card-body">
        <form action="{{ route('admin.students.update', $student) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="info-grid">
                <div class="form-row">
                    <label for="nis" class="form-label">NIS *</label>
                    <input type="text" id="nis" name="nis" class="form-control" value="{{ old('nis', $student->nis) }}" required>
                </div>

                <div class="form-row">
                    <label for="nama" class="form-label">Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" class="form-control" value="{{ old('nama', $student->nama) }}" required>
                </div>

                <div class="form-row">
                    <label for="kelas" class="form-label">Kelas *</label>
                    <input type="text" id="kelas" name="kelas" class="form-control" value="{{ old('kelas', $student->kelas) }}" required>
                </div>

                <div class="form-row">
                    <label for="jenis_kelamin" class="form-label">Jenis Kelamin *</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" class="form-select" required>
                        <option value="L" {{ old('jenis_kelamin', $student->jenis_kelamin) === 'L' ? 'selected' : '' }}>L (Laki-laki)</option>
                        <option value="P" {{ old('jenis_kelamin', $student->jenis_kelamin) === 'P' ? 'selected' : '' }}>P (Perempuan)</option>
                    </select>
                </div>

                <div class="form-row">
                    <label for="no_hp" class="form-label">No. HP</label>
                    <input type="text" id="no_hp" name="no_hp" class="form-control" value="{{ old('no_hp', $student->no_hp) }}">
                </div>

                <div class="form-row">
                    <label for="username" class="form-label">Username Login *</label>
                    <input type="text" id="username" name="username" class="form-control" value="{{ old('username', $student->user?->username) }}" required>
                </div>

                <div class="form-row">
                    <label for="password" class="form-label">Password Baru (opsional)</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah">
                </div>
            </div>

            <div class="form-row">
                <label for="alamat" class="form-label">Alamat</label>
                <textarea id="alamat" name="alamat" rows="3" class="form-textarea">{{ old('alamat', $student->alamat) }}</textarea>
            </div>

            <div class="action-group">
                <button type="submit" class="btn btn-primary">Perbarui Data Siswa</button>
                <a href="{{ route('admin.students.index') }}" class="btn">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection