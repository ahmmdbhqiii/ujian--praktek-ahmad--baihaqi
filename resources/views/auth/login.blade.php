@extends('layouts.app')

@section('title', 'Login - Sistem Absensi Siswa')

@section('content')
<div class="login-page">
    <div class="login-card">
        <h2 class="page-title">Masuk ke Sistem Absensi</h2>
        <p class="page-subtitle">Gunakan username dan password akun Anda.</p>
    @if(session('status'))
        <div class="alert" style="margin-top:14px;">
            {{ session('status') }}
        </div>
    @endif
        @if(session('error'))
            <div class="alert alert-error" style="margin-top:14px;">
                <b>Peringatan:</b> {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-error" style="margin-top:14px;">
                <b>Periksa kembali input Anda:</b>
                <ul>
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" style="margin-top:16px;">
            @csrf

            <div class="form-row">
                <label for="username" class="form-label">Username</label>
                <input type="text" id="username" name="username" class="form-control" value="{{ old('username') }}" required autofocus>
            </div>

            <div class="form-row">
                <label for="password" class="form-label">Password</label>
                <div class="password-group">
                    <input type="password" id="password" name="password" class="form-control" required>
                    <button type="button" id="togglePasswordBtn" class="btn" onclick="togglePasswordVisibility()" aria-label="Tampilkan atau sembunyikan password" title="Tampilkan password">
                        <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="form-row">
                <label class="checkbox-label">
                    <input type="checkbox" id="remember" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Login</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
var EYE_OPEN_SVG = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
var EYE_OFF_SVG = '<path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.77 21.77 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a21.85 21.85 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line>';

function togglePasswordVisibility() {
    var input = document.getElementById('password');
    var btn = document.getElementById('togglePasswordBtn');
    var svg = document.getElementById('eyeIcon');
    if (!input || !btn || !svg) {
        return;
    }
    if (input.type === 'password') {
        input.type = 'text';
        svg.innerHTML = EYE_OFF_SVG;
        btn.title = 'Sembunyikan password';
    } else {
        input.type = 'password';
        svg.innerHTML = EYE_OPEN_SVG;
        btn.title = 'Tampilkan password';
    }
}
</script>
@endpush