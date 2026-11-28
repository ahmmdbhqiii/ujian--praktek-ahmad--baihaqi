@extends('layouts.app')

@section('title', 'Absensi Siswa - Sistem Absensi Siswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Absensi Siswa Hari Ini ({{ $todayYmd }})</h1>
        <p class="page-subtitle">{{ $student->nis }} &mdash; {{ $student->nama }} ({{ $student->kelas }})</p>
    </div>
    <div class="action-group">
        <a href="{{ route('siswa.riwayat') }}" class="btn">Riwayat Bulanan</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>Informasi Jadwal &amp; Waktu Server</span>
        <span>{{ $now->format('d-m-Y H:i:s') }} WIB</span>
    </div>
    <div class="card-body">
        <div class="info-grid">
            <div class="info-item">
                <div class="info-item-label">Status Waktu Absensi</div>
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

@if($absenHariIni !== null)
    <div class="card">
        <div class="card-header">
            <span>Absensi Hari Ini Sudah Tercatat</span>
            <x-status-badge :status="$absenHariIni->status" :terlambat="(bool) $absenHariIni->terlambat" />
        </div>
        <div class="card-body">
            <p><b>Tanggal:</b> {{ $absenHariIni->tanggal?->format('Y-m-d') }}</p>
            <p><b>Waktu Absen:</b> {{ $absenHariIni->waktu_absen?->setTimezone(config('app.timezone', 'Asia/Jakarta'))->format('H:i:s') ?? '-' }}</p>
            <p><b>Keterangan:</b> {{ $absenHariIni->keterangan ?? '-' }}</p>

            @if(! empty($absenHariIni->foto_bukti))
                <p><b>Foto Bukti:</b></p>
                <img src="{{ asset('storage/' . $absenHariIni->foto_bukti) }}" alt="Foto Bukti" style="max-width:340px; border-radius:8px; border:1px solid #e5e7eb;">
            @endif

            @if(! empty($absenHariIni->file_surat))
                <p><a href="{{ asset('storage/' . $absenHariIni->file_surat) }}" target="_blank" class="btn btn-sm">Lihat / Unduh Surat</a></p>
            @endif
        </div>
    </div>
@elseif(! $statusWaktu['allowed'])
    <div class="card">
        <div class="card-header">Form Absensi Tidak Tersedia</div>
        <div class="card-body">{{ $statusWaktu['message'] }}</div>
    </div>
@else
    <div class="card">
        <div class="card-header">Form Absensi ({{ $todayYmd }})</div>
        <div class="card-body">
            <form id="formAbsensiSiswa" action="{{ route('siswa.absensi.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="form-row">
                    <label class="form-label">Pilih Status * (hanya satu yang bisa dipilih)</label>
                    @php $oldStatus = old('status', ''); @endphp
                    <div class="checkbox-inline-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="chk_hadir" name="status" value="hadir" {{ $oldStatus === 'hadir' ? 'checked' : '' }} onclick="onStatusCheckboxChange('hadir')">
                            <span>Hadir</span>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" id="chk_izin" name="status" value="izin" {{ $oldStatus === 'izin' ? 'checked' : '' }} onclick="onStatusCheckboxChange('izin')">
                            <span>Izin</span>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" id="chk_sakit" name="status" value="sakit" {{ $oldStatus === 'sakit' ? 'checked' : '' }} onclick="onStatusCheckboxChange('sakit')">
                            <span>Sakit</span>
                        </label>
                    </div>
                </div>

                <div id="barisKamera" class="form-row" {{ $oldStatus === 'hadir' ? '' : 'hidden' }}>
                    <label class="form-label">Foto Bukti Kamera *</label>
                    <div id="cameraContextInfo" class="page-subtitle" style="margin-bottom:10px;"></div>

                    <div class="action-group" style="margin-bottom:12px;">
                        <button type="button" id="btnNyalakanKamera" class="btn btn-sm" onclick="nyalakanKamera()">Nyalakan Kamera</button>
                        <button type="button" id="btnAmbilFoto" class="btn btn-sm btn-primary" onclick="ambilFoto()" hidden>Ambil Foto</button>
                        <button type="button" id="btnFotoUlang" class="btn btn-sm" onclick="fotoUlang()" hidden>Foto Ulang</button>
                    </div>

                    <video id="videoKamera" autoplay playsinline hidden style="width:100%; max-width:480px; border-radius:8px; border:1px solid #d1d5db;"></video>
                    <canvas id="canvasKamera" width="1280" height="720" hidden></canvas>
                    <img id="previewFoto" alt="Hasil Foto Kamera" hidden style="width:100%; max-width:360px; border-radius:8px; border:1px solid #d1d5db;">

                    <div id="statusKameraText" class="page-subtitle" style="margin-top:8px;">Belum ada foto yang diambil.</div>
                    <input type="file" id="foto_bukti" name="foto_bukti" accept="image/jpeg,image/png" hidden>
                </div>

                <div id="barisSurat" class="form-row" {{ in_array($oldStatus, ['izin', 'sakit'], true) ? '' : 'hidden' }}>
                    <label for="file_surat" class="form-label">File Surat Izin/Sakit * (JPG/PNG/PDF, maks 4 MB)</label>
                    <input type="file" id="file_surat" name="file_surat" class="form-control" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf">
                </div>

                <div class="form-row">
                    <label for="keterangan" class="form-label">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" rows="3" class="form-textarea" placeholder="Opsional untuk Hadir; catatan tambahan untuk Izin/Sakit">{{ old('keterangan') }}</textarea>
                </div>

                <button type="submit" id="btnSubmitAbsensi" class="btn btn-primary">Kirim Absensi</button>
            </form>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header">5 Riwayat Absensi Terakhir</div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:60px;">No</th>
                    <th style="width:130px;">Tanggal</th>
                    <th style="width:110px;">Waktu</th>
                    <th style="width:160px;">Status</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayatLimaTerakhir as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $item->tanggal?->format('Y-m-d') }}</td>
                        <td>{{ $item->waktu_absen?->setTimezone(config('app.timezone', 'Asia/Jakarta'))->format('H:i:s') ?? '-' }}</td>
                        <td><x-status-badge :status="$item->status" :terlambat="(bool) $item->terlambat" /></td>
                        <td>{{ $item->keterangan ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;">Belum ada riwayat absensi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
var kameraStream = null;
var sudahAmbilFoto = false;

function periksaSecureContext() {
    var infoEl = document.getElementById('cameraContextInfo');
    if (!infoEl) {
        return;
    }
    var isLocalhost = (location.hostname === '127.0.0.1' || location.hostname === 'localhost' || location.hostname === '::1');
    if (!window.isSecureContext && !isLocalhost) {
        infoEl.innerHTML = '<b>Peringatan:</b> Browser memblokir akses kamera karena halaman tidak berada di <i>secure context</i> (gunakan <code>http://127.0.0.1:8000</code>, <code>localhost</code>, atau HTTPS).';
    } else {
        infoEl.innerHTML = 'Kamera langsung wajib digunakan untuk status <b>Hadir</b> (upload file manual dinonaktifkan).';
    }
}

function onStatusCheckboxChange(selectedValue) {
    var ids = ['hadir', 'izin', 'sakit'];
    for (var i = 0; i < ids.length; i++) {
        var val = ids[i];
        var cb = document.getElementById('chk_' + val);
        if (!cb) continue;
        if (val !== selectedValue) {
            cb.checked = false;
        }
    }

    var activeCb = document.getElementById('chk_' + selectedValue);
    var currentStatus = (activeCb && activeCb.checked) ? selectedValue : '';

    var barisKamera = document.getElementById('barisKamera');
    var barisSurat = document.getElementById('barisSurat');
    var inputSurat = document.getElementById('file_surat');

    if (barisKamera) {
        barisKamera.hidden = (currentStatus !== 'hadir');
    }
    if (barisSurat) {
        var showSurat = (currentStatus === 'izin' || currentStatus === 'sakit');
        barisSurat.hidden = !showSurat;
        if (!showSurat && inputSurat) {
            inputSurat.value = '';
        }
    }

    if (currentStatus !== 'hadir') {
        matikanKamera();
    } else {
        periksaSecureContext();
    }
}

function matikanKamera() {
    if (kameraStream) {
        var tracks = kameraStream.getTracks();
        for (var i = 0; i < tracks.length; i++) {
            tracks[i].stop();
        }
        kameraStream = null;
    }
    var video = document.getElementById('videoKamera');
    var btnAmbil = document.getElementById('btnAmbilFoto');
    if (video) {
        video.srcObject = null;
        video.hidden = true;
    }
    if (btnAmbil) {
        btnAmbil.hidden = true;
    }
}

function nyalakanKamera() {
    var statusText = document.getElementById('statusKameraText');
    var video = document.getElementById('videoKamera');
    var btnAmbil = document.getElementById('btnAmbilFoto');
    var btnFotoUlang = document.getElementById('btnFotoUlang');
    var preview = document.getElementById('previewFoto');

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        if (statusText) {
            statusText.textContent = 'Browser tidak mendukung akses kamera (getUserMedia). Gunakan http://127.0.0.1:8000 atau HTTPS.';
        }
        return;
    }

    if (statusText) {
        statusText.textContent = 'Meminta izin akses kamera...';
    }

    navigator.mediaDevices.getUserMedia({
        video: {
            width: { ideal: 1280 },
            height: { ideal: 720 },
            facingMode: 'user'
        },
        audio: false
    }).then(function (stream) {
        kameraStream = stream;
        if (video) {
            video.srcObject = stream;
            video.hidden = false;
            video.play();
        }
        if (btnAmbil) {
            btnAmbil.hidden = false;
        }
        if (btnFotoUlang) {
            btnFotoUlang.hidden = true;
        }
        if (preview) {
            preview.hidden = true;
        }
        if (statusText) {
            statusText.textContent = 'Kamera aktif. Arahkan wajah lalu klik "Ambil Foto".';
        }
    }).catch(function (err) {
        var msg = 'Gagal menyalakan kamera: ' + (err && err.message ? err.message : 'izin ditolak atau perangkat tidak ditemukan.');
        if (!window.isSecureContext && location.hostname !== '127.0.0.1' && location.hostname !== 'localhost') {
            msg += ' (Pastikan memakai secure context: http://127.0.0.1:8000 atau HTTPS).';
        }
        if (statusText) {
            statusText.textContent = msg;
        }
    });
}

function ambilFoto() {
    var video = document.getElementById('videoKamera');
    var canvas = document.getElementById('canvasKamera');
    var preview = document.getElementById('previewFoto');
    var btnAmbil = document.getElementById('btnAmbilFoto');
    var btnFotoUlang = document.getElementById('btnFotoUlang');
    var statusText = document.getElementById('statusKameraText');
    var fileInput = document.getElementById('foto_bukti');

    if (!video || !canvas || !fileInput) {
        return;
    }

    var vw = video.videoWidth || 1280;
    var vh = video.videoHeight || 720;
    canvas.width = vw;
    canvas.height = vh;

    var ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }

    ctx.drawImage(video, 0, 0, vw, vh);

    canvas.toBlob(function (blob) {
        if (!blob) {
            if (statusText) {
                statusText.textContent = 'Gagal memproses hasil tangkapan kamera.';
            }
            return;
        }

        var file = new File([blob], 'bukti_absensi.jpg', {
            type: 'image/jpeg',
            lastModified: Date.now()
        });

        var dt = new DataTransfer();
        dt.items.add(file);
        fileInput.files = dt.files;

        sudahAmbilFoto = true;

        var url = URL.createObjectURL(blob);
        if (preview) {
            preview.src = url;
            preview.hidden = false;
        }
        if (video) {
            video.hidden = true;
        }
        if (btnAmbil) {
            btnAmbil.hidden = true;
        }
        if (btnFotoUlang) {
            btnFotoUlang.hidden = false;
        }
        if (statusText) {
            statusText.textContent = 'Foto berhasil diambil (' + vw + 'x' + vh + ', JPEG 0.92). Siap dikirim.';
        }

        matikanKamera();
    }, 'image/jpeg', 0.92);
}

function fotoUlang() {
    var fileInput = document.getElementById('foto_bukti');
    var preview = document.getElementById('previewFoto');
    var btnFotoUlang = document.getElementById('btnFotoUlang');
    var statusText = document.getElementById('statusKameraText');

    sudahAmbilFoto = false;
    if (fileInput) {
        fileInput.value = '';
    }
    if (preview) {
        preview.hidden = true;
        preview.removeAttribute('src');
    }
    if (btnFotoUlang) {
        btnFotoUlang.hidden = true;
    }
    if (statusText) {
        statusText.textContent = 'Silakan ambil foto ulang.';
    }
    nyalakanKamera();
}

(function initAbsensiForm() {
    periksaSecureContext();
    var form = document.getElementById('formAbsensiSiswa');
    if (form) {
        form.addEventListener('submit', function (e) {
            var chkHadir = document.getElementById('chk_hadir');
            var chkIzin = document.getElementById('chk_izin');
            var chkSakit = document.getElementById('chk_sakit');
            var statusText = document.getElementById('statusKameraText');
            var fileInput = document.getElementById('foto_bukti');

            var dipilih = (chkHadir && chkHadir.checked) || (chkIzin && chkIzin.checked) || (chkSakit && chkSakit.checked);
            if (!dipilih) {
                e.preventDefault();
                alert('Pilih salah satu status absensi: Hadir, Izin, atau Sakit.');
                return;
            }

            if (chkHadir && chkHadir.checked) {
                var hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
                if (!sudahAmbilFoto || !hasFile) {
                    e.preventDefault();
                    if (statusText) {
                        statusText.textContent = 'Wajib menyalakan kamera dan klik "Ambil Foto" sebelum mengirim absensi Hadir.';
                    }
                    alert('Untuk status Hadir, wajib mengambil foto langsung lewat kamera terlebih dahulu.');
                    return;
                }
            }

            var btnSubmit = document.getElementById('btnSubmitAbsensi');
            if (btnSubmit) {
                btnSubmit.disabled = true;
            }
        });
    }
})();
</script>
@endpush