<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem Absensi Siswa')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@auth
<div class="app-shell">
    <aside class="sidebar">
        <div>
            <div class="sidebar-brand">
                <div class="sidebar-brand-title">ABSENSI SISWA</div>
                <div class="sidebar-brand-sub">Portal Akademik &amp; Kehadiran</div>
            </div>

            <nav class="sidebar-nav">
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">Dashboard</a>
                    <a href="{{ route('admin.students.index') }}" class="nav-link {{ request()->routeIs('admin.students.index', 'admin.students.create', 'admin.students.edit') ? 'is-active' : '' }}">Data Siswa</a>
                    <a href="{{ route('admin.students.import.form') }}" class="nav-link {{ request()->routeIs('admin.students.import.*') ? 'is-active' : '' }}">Import CSV</a>
                    <a href="{{ route('admin.attendances.index') }}" class="nav-link {{ request()->routeIs('admin.attendances.*') ? 'is-active' : '' }}">Data Absensi</a>
                    <a href="{{ route('admin.recap.index') }}" class="nav-link {{ request()->routeIs('admin.recap.*') ? 'is-active' : '' }}">Rekap Bulanan</a>
                    <a href="{{ route('admin.settings.edit') }}" class="nav-link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}">Pengaturan</a>
                    <a href="{{ route('admin.holidays.index') }}" class="nav-link {{ request()->routeIs('admin.holidays.*') ? 'is-active' : '' }}">Hari Libur</a>
                @else
                    <a href="{{ route('siswa.absensi') }}" class="nav-link {{ request()->routeIs('siswa.absensi') ? 'is-active' : '' }}">Absensi Hari Ini</a>
                    <a href="{{ route('siswa.riwayat') }}" class="nav-link {{ request()->routeIs('siswa.riwayat') ? 'is-active' : '' }}">Riwayat Bulanan</a>
                @endif
            </nav>
        </div>

        <div class="sidebar-footer">
            Zona Waktu: <b>Asia/Jakarta (WIB)</b>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-meta">
                <span><b>{{ auth()->user()->name }}</b></span>
                <span>({{ auth()->user()->username }})</span>
                <span class="role-pill">{{ auth()->user()->role }}</span>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-sm">Logout</button>
            </form>
        </header>

        <main class="content-container">
            @if(session('status'))
                <div class="alert">
                    <b>Info:</b> {{ session('status') }}
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-error">
                    <b>Peringatan:</b> {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-error">
                    <b>Terjadi kesalahan input:</b>
                    <ul>
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@else
    @yield('content')
@endauth

@stack('scripts')
</body>
</html>