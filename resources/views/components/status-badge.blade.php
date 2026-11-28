@props(['status', 'terlambat' => false])

@php
    $label = \App\Support\AbsensiRules::labelStatus((string) $status, (bool) $terlambat);
    $variant = match ($status) {
        'hadir' => ((bool) $terlambat) ? 'status-badge--terlambat' : 'status-badge--hadir',
        'izin' => 'status-badge--izin',
        'sakit' => 'status-badge--sakit',
        'alpa' => 'status-badge--alpa',
        default => '',
    };
@endphp

<span class="status-badge {{ $variant }}">{{ $label }}</span>