@extends('layouts.app')

@section('title', 'Data Siswa - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Manajemen Data Siswa</h1>
        <p class="page-subtitle">Kelola profil siswa, akun login, pencarian, dan impor data CSV.</p>
    </div>

    <div class="action-group">
        <a href="{{ route('admin.students.import.form') }}" class="btn">Import CSV</a>
        <a href="{{ route('admin.students.create') }}" class="btn btn-primary">+ Tambah Siswa</a>
    </div>
</div>

<div class="card">
    <div class="card-header">Filter &amp; Pencarian Siswa</div>
    <div class="card-body">
        <form action="{{ route('admin.students.index') }}" method="GET">
            <div class="info-grid">
                <div class="info-item">
                    <label for="q" class="form-label">Cari Nama / NIS / Kelas</label>
                    <input type="text" id="q" name="q" class="form-control" value="{{ $search }}" placeholder="Contoh: 1001 atau Budi">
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
                    <label class="form-label">Aksi Filter</label>
                    <div class="action-group">
                        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
                        <a href="{{ route('admin.students.index') }}" class="btn btn-sm">Reset</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>Daftar Siswa</span>
        <span>Total: <b>{{ $students->total() }}</b></span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:60px;">No</th>
                    <th style="width:110px;">NIS</th>
                    <th>Nama</th>
                    <th style="width:130px;">Kelas</th>
                    <th style="width:65px;">JK</th>
                    <th style="width:140px;">Username</th>
                    <th style="width:140px;">No. HP</th>
                    <th style="width:170px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $i => $student)
                    <tr>
                        <td>{{ $students->firstItem() + $i }}</td>
                        <td><b>{{ $student->nis }}</b></td>
                        <td>{{ $student->nama }}</td>
                        <td>{{ $student->kelas }}</td>
                        <td>{{ $student->jenis_kelamin }}</td>
                        <td>{{ $student->user?->username ?? '-' }}</td>
                        <td>{{ $student->no_hp ?? '-' }}</td>
                        <td>
                            <div class="action-group">
                                <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-sm">Edit</a>
                                <form action="{{ route('admin.students.destroy', $student) }}" method="POST" onsubmit="return confirm('Hapus siswa ini beserta akun login, seluruh absensi, dan file terkait?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center; padding:20px;">Belum ada data siswa.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $students])
</div>
@endsection