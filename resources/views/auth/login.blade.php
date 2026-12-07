@extends('layouts.app')

@section('title', 'APJAD - Login | Universitas Maritim Raja Ali Haji')

@section('content')
<div class="login-container">
    <!-- Left Side: UMRAH Branding -->
    <div class="login-left">
        <img src="{{ asset('assets/images/umrah_logo.png') }}" alt="Logo UMRAH" class="logo-img">
        <h1 class="brand-title">UMRAH</h1>
        <h2 class="brand-subtitle">Universitas Maritim<br>Raja Ali Haji</h2>
    </div>

    <!-- Right Side: Diagonal Blue Background -->
    <div class="login-right-bg"></div>

    <!-- Right Side: Content & Form -->
    <div class="login-right-content">
        <div class="login-form-wrapper">
            <h1 class="app-title">APJAD</h1>

            <form action="{{ route('login.submit') }}" method="POST" class="login-form">
                @csrf
                <div class="input-group">
                    <label for="email">Email</label>
                    <div class="input-field-box">
                        <span class="input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </span>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                    </div>
                </div>

                <div class="input-group">
                    <label for="password">Password</label>
                    <div class="input-field-box">
                        <span class="input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>
                        <input type="password" id="password" name="password" required autocomplete="current-password">
                        <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility()">
                            <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login">Login</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal Animasi Login Berhasil -->
<div class="auth-status-backdrop" id="loginSuccessModal" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="loginSuccessTitle">
    <div class="auth-status-card auth-status-card--success">
        <div class="auth-status-icon">
            <svg viewBox="0 0 64 64" aria-hidden="true">
                <circle class="auth-icon-circle" cx="32" cy="32" r="28"></circle>
                <path class="auth-icon-check" d="M21 33.5 L29 41.5 L44.5 23.5"></path>
            </svg>
        </div>
        <h3 class="auth-status-title" id="loginSuccessTitle">Login Berhasil!</h3>
        <div class="auth-status-divider"></div>
        <p class="auth-status-message" id="loginSuccessMessage">
            Autentikasi akun Anda berhasil.<br>Mengarahkan ke dashboard...
        </p>
        <button type="button" class="auth-status-btn auth-status-btn--success" id="btnLoginSuccessContinue">Lanjutkan</button>
        <div class="auth-status-waves" aria-hidden="true">
            <svg viewBox="0 0 360 72" preserveAspectRatio="none">
                <path d="M0,44 C55,22 115,58 180,36 C245,14 305,46 360,26 L360,72 L0,72 Z" fill="#e2ecf9" opacity="0.78"></path>
                <path d="M0,54 C75,30 140,64 215,44 C275,28 320,54 360,40 L360,72 L0,72 Z" fill="#d3e2f6" opacity="0.72"></path>
                <path d="M0,62 C90,42 165,68 255,50 C305,40 335,58 360,52 L360,72 L0,72 Z" fill="#c7dbf5" opacity="0.65"></path>
            </svg>
        </div>
    </div>
</div>

<!-- Modal Animasi Login Gagal -->
@php
    $hasInitialLoginError = session('show_error') || session('flash_error') || $errors->any();
    $initialErrorMsg = session('flash_error') ?: ($errors->first() ?: 'Email atau Password Anda Salah. Silakan coba lagi.');
@endphp
<div class="auth-status-backdrop error-popup-backdrop" id="loginErrorModal" style="display: {{ $hasInitialLoginError ? 'flex' : 'none' }};" role="alertdialog" aria-modal="true" aria-labelledby="loginErrorTitle">
    <div class="auth-status-card auth-status-card--error {{ $hasInitialLoginError ? 'is-shaking' : '' }}">
        <div class="auth-status-icon">
            <svg viewBox="0 0 64 64" aria-hidden="true">
                <circle class="auth-icon-circle" cx="32" cy="32" r="28"></circle>
                <path class="auth-icon-cross-1" d="M23 23 L41 41"></path>
                <path class="auth-icon-cross-2" d="M41 23 L23 41"></path>
            </svg>
        </div>
        <h3 class="auth-status-title" id="loginErrorTitle">Oooops!</h3>
        <div class="auth-status-divider"></div>
        <p class="auth-status-message error-message">{{ $initialErrorMsg }}</p>
        <button type="button" class="auth-status-btn auth-status-btn--error" onclick="closeErrorPopup()">Coba Lagi</button>
        <div class="auth-status-waves" aria-hidden="true">
            <svg viewBox="0 0 360 72" preserveAspectRatio="none">
                <path d="M0,44 C55,22 115,58 180,36 C245,14 305,46 360,26 L360,72 L0,72 Z" fill="#f3e3e1" opacity="0.8"></path>
                <path d="M0,54 C75,30 140,64 215,44 C275,28 320,54 360,40 L360,72 L0,72 Z" fill="#ebd4d1" opacity="0.72"></path>
                <path d="M0,62 C90,42 165,68 255,50 C305,40 335,58 360,52 L360,72 L0,72 Z" fill="#e2c6c2" opacity="0.65"></path>
            </svg>
        </div>
    </div>
</div>

<script>
function togglePasswordVisibility() {
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        eyeIcon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
    } else {
        passwordInput.type = 'password';
        eyeIcon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
    }
}
</script>

@endsection
