@extends('layouts.app')

@section('title', 'Hari Libur - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Manajemen Hari Libur</h1>
        <p class="page-subtitle">Input tanggal merah atau rentang libur semester. Tanggal sama otomatis diperbarui.</p>
    </div>
</div>

<div class="card">
    <div class="card-header">Tambah / Perbarui Hari Libur</div>
    <div class="card-body">
        <form action="{{ route('admin.holidays.store') }}" method="POST">
            @csrf

            @php $currentMode = old('mode', 'single'); @endphp

            <div class="form-row">
                <label class="form-label">Jenis Input *</label>
                <div class="checkbox-inline-group">
                    <label class="checkbox-label">
                        <input type="radio" id="mode_single" name="mode" value="single" {{ $currentMode === 'single' ? 'checked' : '' }} onclick="toggleHolidayMode()">
                        <span>Satu Tanggal</span>
                    </label>
                    <label class="checkbox-label">
                        <input type="radio" id="mode_range" name="mode" value="range" {{ $currentMode === 'range' ? 'checked' : '' }} onclick="toggleHolidayMode()">
                        <span>Rentang Tanggal (Libur Semester)</span>
                    </label>
                </div>
            </div>

            <div id="row_single_date" class="form-row" {{ $currentMode === 'single' ? '' : 'hidden' }}>
                <label for="tanggal" class="form-label">Tanggal Libur *</label>
                <input type="date" id="tanggal" name="tanggal" class="form-control" value="{{ old('tanggal') }}">
            </div>

            <div id="row_range_dates" class="info-grid" style="margin-bottom:14px;" {{ $currentMode === 'range' ? '' : 'hidden' }}>
                <div class="form-row" style="margin-bottom:0;">
                    <label for="tanggal_mulai" class="form-label">Tanggal Mulai *</label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control" value="{{ old('tanggal_mulai') }}">
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <label for="tanggal_selesai" class="form-label">Tanggal Selesai *</label>
                    <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control" value="{{ old('tanggal_selesai') }}">
                </div>
            </div>

            <div class="form-row">
                <label for="keterangan" class="form-label">Keterangan *</label>
                <input type="text" id="keterangan" name="keterangan" class="form-control" value="{{ old('keterangan') }}" maxlength="100" placeholder="Contoh: Libur Semester Ganjil / Tanggal Merah" required>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Hari Libur</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>Hari Libur Yang Akan Datang</span>
        <span>Mulai {{ $todayYmd }}</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:60px;">No</th>
                    <th style="width:140px;">Tanggal</th>
                    <th>Keterangan</th>
                    <th style="width:120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($upcomingHolidays as $idx => $h)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><b>{{ $h->tanggal?->format('Y-m-d') }}</b></td>
                        <td>{{ $h->keterangan }}</td>
                        <td>
                            <form action="{{ route('admin.holidays.destroy', $h) }}" method="POST" onsubmit="return confirm('Hapus hari libur tanggal {{ $h->tanggal?->format('Y-m-d') }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center; padding:20px;">Belum ada jadwal hari libur yang akan datang.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>Hari Libur Yang Sudah Lewat</span>
        <span>Sebelum {{ $todayYmd }}</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:60px;">No</th>
                    <th style="width:140px;">Tanggal</th>
                    <th>Keterangan</th>
                    <th style="width:120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pastHolidays as $idx => $h)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><b>{{ $h->tanggal?->format('Y-m-d') }}</b></td>
                        <td>{{ $h->keterangan }}</td>
                        <td>
                            <form action="{{ route('admin.holidays.destroy', $h) }}" method="POST" onsubmit="return confirm('Hapus hari libur tanggal {{ $h->tanggal?->format('Y-m-d') }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center; padding:20px;">Belum ada riwayat hari libur yang sudah lewat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleHolidayMode() {
    var isRange = document.getElementById('mode_range') && document.getElementById('mode_range').checked;
    var rowSingle = document.getElementById('row_single_date');
    var rowRange = document.getElementById('row_range_dates');

    if (rowSingle) {
        rowSingle.hidden = isRange;
    }
    if (rowRange) {
        rowRange.hidden = !isRange;
    }
}
</script>
@endpush