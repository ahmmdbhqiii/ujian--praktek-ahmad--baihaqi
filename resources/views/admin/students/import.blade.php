@extends('layouts.app')

@section('title', 'Import Siswa CSV - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Import Data Siswa dari CSV</h1>
        <p class="page-subtitle">Unggah file CSV (maksimal {{ $maxRows }} baris) untuk menambah siswa &amp; akun sekaligus.</p>
    </div>

    <div class="action-group">
        <a href="{{ route('admin.students.import.template') }}" class="btn">Unduh Template CSV</a>
        <a href="{{ route('admin.students.index') }}" class="btn">&laquo; Kembali ke Data Siswa</a>
    </div>
</div>

<div class="card">
    <div class="card-header">Ketentuan &amp; Validasi Import</div>
    <div class="card-body">
        <ul style="margin:0; padding-left:18px;">
            <li>Pemisah kolom otomatis dideteksi (koma <code>,</code>, titik koma <code>;</code>, atau tab) dan UTF-8 BOM diabaikan.</li>
            <li>Header kolom: <code>nis, nama, kelas, jenis_kelamin, no_hp, alamat, username, password</code>.</li>
            <li>Jika <b>username</b> atau <b>password</b> dikosongkan, sistem otomatis mengisi menggunakan nilai <b>NIS</b>.</li>
            <li>Jika ada satu baris bermasalah atau duplikat (di database maupun di dalam file), seluruh import dibatalkan dan daftar error per baris ditampilkan.</li>
        </ul>
    </div>
</div>

@if(session('import_errors') && is_array(session('import_errors')))
    <div class="card">
        <div class="card-header">Kesalahan per Baris CSV (Import Dibatalkan)</div>
        <div class="card-body">
            <ul style="margin:0; padding-left:18px;">
                @foreach(session('import_errors') as $errLine)
                    <li>{{ $errLine }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header">Unggah File CSV</div>
    <div class="card-body">
        <form action="{{ route('admin.students.import.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="form-row">
                <label for="csv_file" class="form-label">Pilih File CSV *</label>
                <input type="file" id="csv_file" name="csv_file" class="form-control" accept=".csv,.txt,text/csv" required>
            </div>

            <button type="submit" class="btn btn-primary">Proses Import CSV</button>
        </form>
    </div>
</div>
@endsection