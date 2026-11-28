@extends('layouts.app')

@section('title', 'Data Absensi - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Data Absensi Siswa</h1>
        <p class="page-subtitle">Filter kehadiran harian atau seluruh tanggal, ekspor CSV, dan jalankan tandai alpa.</p>
    </div>

    <div class="action-group">
        <a href="{{ route('admin.attendances.export', request()->query()) }}" class="btn btn-primary">Export CSV</a>
    </div>
</div>

<div class="card">
    <div class="card-header">Filter Data Absensi</div>
    <div class="card-body">
        <form action="{{ route('admin.attendances.index') }}" method="GET">
            <div class="info-grid">
                <div class="info-item">
                    <label for="tanggal" class="form-label">Tanggal (kosong = semua)</label>
                    <input type="date" id="tanggal" name="tanggal" class="form-control" value="{{ $tanggal }}">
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
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">-- Semua Status --</option>
                        <option value="hadir" {{ $status === 'hadir' ? 'selected' : '' }}>Hadir</option>
                        <option value="terlambat" {{ $status === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                        <option value="izin" {{ $status === 'izin' ? 'selected' : '' }}>Izin</option>
                        <option value="sakit" {{ $status === 'sakit' ? 'selected' : '' }}>Sakit</option>
                        <option value="alpa" {{ $status === 'alpa' ? 'selected' : '' }}>Alpa</option>
                    </select>
                </div>

                <div class="info-item">
                    <label for="q" class="form-label">Cari Nama / NIS</label>
                    <input type="text" id="q" name="q" class="form-control" value="{{ $search }}" placeholder="Ketik nama atau NIS">
                </div>
            </div>

            <div class="action-group" style="margin-top:14px;">
                <button type="submit" class="btn btn-primary btn-sm">Terapkan Filter</button>
                <a href="{{ route('admin.attendances.index', ['tanggal' => $todayYmd]) }}" class="btn btn-sm">Hari Ini ({{ $todayYmd }})</a>
                <a href="{{ route('admin.attendances.index', ['tanggal' => '']) }}" class="btn btn-sm">Semua Tanggal</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Tindakan Alpa Manual</div>
    <div class="card-body">
        <form action="{{ route('admin.attendances.tandai-alpa') }}" method="POST" class="action-group" onsubmit="return confirm('Tandai siswa yang belum absen pada tanggal {{ $targetAlpaDate }} sebagai ALPA?');">
            @csrf
            <input type="hidden" name="tanggal" value="{{ $targetAlpaDate }}">
            <span>Tanggal target: <b>{{ $targetAlpaDate }}</b></span>
            <button type="submit" class="btn btn-sm">Tandai Alpa ({{ $targetAlpaDate }})</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>Daftar Absensi</span>
        <span>Total: <b>{{ $attendances->total() }}</b></span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:55px;">No</th>
                    <th style="width:110px;">Tanggal</th>
                    <th style="width:90px;">Waktu</th>
                    <th style="width:95px;">NIS</th>
                    <th>Nama Siswa</th>
                    <th style="width:120px;">Kelas</th>
                    <th style="width:150px;">Status</th>
                    <th>Keterangan</th>
                    <th style="width:185px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $idx => $att)
                    <tr>
                        <td>{{ $attendances->firstItem() + $idx }}</td>
                        <td>{{ $att->tanggal?->format('Y-m-d') }}</td>
                        <td>{{ $att->waktu_absen?->setTimezone(config('app.timezone', 'Asia/Jakarta'))->format('H:i:s') ?? '-' }}</td>
                        <td>{{ $att->student?->nis ?? '-' }}</td>
                        <td>{{ $att->student?->nama ?? '-' }}</td>
                        <td>{{ $att->student?->kelas ?? '-' }}</td>
                        <td><x-status-badge :status="$att->status" :terlambat="(bool) $att->terlambat" /></td>
                        <td>{{ $att->keterangan ?? '-' }}</td>
                        <td>
                            <div class="action-group">
                                <a href="{{ route('admin.attendances.show', $att) }}" class="btn btn-sm">Detail</a>
                                <a href="{{ route('admin.attendances.edit', $att) }}" class="btn btn-sm">Edit</a>
                                <form action="{{ route('admin.attendances.destroy', $att) }}" method="POST" onsubmit="return confirm('Hapus data absensi ini beserta file lampirannya?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align:center; padding:20px;">Tidak ada data absensi sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $attendances])
</div>
@endsection