@extends('layouts.app')

@section('title', 'APJAD - Pengaturan Akses Role Darurat')

@section('content')
<style>
    .settings-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        width: 58px;
        height: 32px;
        cursor: pointer;
        flex-shrink: 0;
    }
    .settings-switch input {
        opacity: 0;
        width: 0;
        height: 0;
        position: absolute;
    }
    .settings-switch-slider {
        position: absolute;
        inset: 0;
        background-color: #cbd5e1;
        border-radius: 999px;
        transition: background-color 0.22s ease, box-shadow 0.22s ease;
    }
    .settings-switch-slider::before {
        content: "";
        position: absolute;
        width: 26px;
        height: 26px;
        left: 3px;
        top: 3px;
        background-color: #ffffff;
        border-radius: 50%;
        box-shadow: 0 2px 5px rgba(15, 23, 42, 0.2);
        transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .settings-switch input:checked + .settings-switch-slider {
        background-color: #16a34a;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.16);
    }
    .settings-switch input:checked + .settings-switch-slider::before {
        transform: translateX(26px);
    }
    .settings-role-card-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 20px 22px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        transition: border-color 0.18s ease, background-color 0.18s ease;
    }
    .settings-role-card-row.is-active {
        border-color: #bbf7d0;
        background: #f0fdf4;
    }
    @media (max-width: 640px) {
        .settings-role-card-row {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<div class="admin-layout">
    @include('admin.sidebar', ['active' => 'admin-settings'])

    <main class="admin-main">
        <header class="admin-header">
            <div class="user-badge">
                <span>{{ Auth::user()->role }}, <span class="user-name">{{ Auth::user()->nama }}</span></span>
            </div>
        </header>

        <section class="admin-content">
            @if (session('flash_success'))
                <div class="flash-alert success">
                    <span>{{ session('flash_success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;">✕</button>
                </div>
            @endif

            @if (session('flash_error'))
                <div class="flash-alert error">
                    <span>{{ session('flash_error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;">✕</button>
                </div>
            @endif

            <div style="margin-bottom:20px;">
                <h1 class="page-title" style="margin-bottom:4px;">Pengaturan Admin Besar</h1>
                <p style="color:#64748b; font-size:0.95rem; margin:0;">
                    Aktifkan atau nonaktifkan akses fitur darurat (emergency) ke menu role lain pada sidebar Admin Besar.
                </p>
            </div>

            {{-- Info Banner Mode Emergency --}}
            <div style="background:#fffbeb; border:1px solid #fde68a; border-left:5px solid #f59e0b; border-radius:10px; padding:14px 18px; margin-bottom:20px; display:flex; align-items:flex-start; gap:12px;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
                <div style="font-size:13px; color:#92400e; line-height:1.5;">
                    <strong>Fitur Darurat (Emergency Mode):</strong> Secara default akses role lain pada akun <strong>Admin Besar</strong> berada dalam kondisi <strong>OFF</strong>.
                    Nyalakan switch di bawah untuk memunculkan dan mengakses menu role <strong>Fakultas</strong>, <strong>Jurusan</strong>, dan <strong>Prodi</strong> di sidebar.
                    Akun asli masing-masing role tetap berjalan normal tanpa terpengaruh switch ini.
                </div>
            </div>

            {{-- Card Switch Tunggal ON/OFF --}}
            <div class="card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; box-shadow:0 2px 8px rgba(15,23,42,0.04); padding:22px;">
                <div class="settings-role-card-row {{ $isEnabled ? 'is-active' : '' }}">
                    <div style="flex:1; min-width:0;">
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:6px;">
                            <h2 style="margin:0; font-size:16px; font-weight:700; color:#0f172a;">Akses Role Darurat (Fakultas, Jurusan &amp; Prodi)</h2>
                            @if($isEnabled)
                                <span style="background:#dcfce7; color:#15803d; font-size:11px; font-weight:700; padding:3px 10px; border-radius:12px;">
                                    AKTIF (ON)
                                </span>
                            @else
                                <span style="background:#f1f5f9; color:#64748b; font-size:11px; font-weight:700; padding:3px 10px; border-radius:12px;">
                                    NONAKTIF (OFF)
                                </span>
                            @endif
                        </div>
                        <p style="margin:0 0 10px; font-size:13px; color:#475569; line-height:1.5;">
                            Jika diaktifkan (<strong>ON</strong>), sidebar Admin Besar akan menampilkan bagian <strong>Akses Role</strong> untuk mengelola modul <strong>Fakultas</strong>, <strong>Jurusan</strong>, dan <strong>Prodi</strong> secara penuh. Jika <strong>OFF</strong>, menu tersebut disembunyikan dan rutenya dikunci.
                        </p>
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <span style="background:{{ $isEnabled ? '#dbeafe' : '#f1f5f9' }}; color:{{ $isEnabled ? '#1d4ed8' : '#64748b' }}; font-size:11px; font-weight:600; padding:2px 9px; border-radius:8px;">Role Fakultas</span>
                            <span style="background:{{ $isEnabled ? '#ede9fe' : '#f1f5f9' }}; color:{{ $isEnabled ? '#6d28d9' : '#64748b' }}; font-size:11px; font-weight:600; padding:2px 9px; border-radius:8px;">Role Jurusan</span>
                            <span style="background:{{ $isEnabled ? '#ccfbf1' : '#f1f5f9' }}; color:{{ $isEnabled ? '#0f766e' : '#64748b' }}; font-size:11px; font-weight:600; padding:2px 9px; border-radius:8px;">Role Prodi</span>
                        </div>
                        @if($settingMeta && $settingMeta->updated_at)
                            <div style="margin-top:10px; font-size:11.5px; color:#64748b;">
                                Terakhir diubah: {{ $settingMeta->updated_at->format('d M Y H:i') }}
                                @if($settingMeta->updater)
                                    oleh <strong>{{ $settingMeta->updater->nama }}</strong>
                                @endif
                            </div>
                        @endif
                    </div>

                    <form action="{{ route('admin.settings.role-access.update') }}" method="POST" style="display:flex; align-items:center; gap:12px; flex-shrink:0;">
                        @csrf
                        <input type="hidden" name="enabled" value="{{ $isEnabled ? '0' : '1' }}">
                        <span style="font-size:13px; font-weight:700; color:{{ $isEnabled ? '#15803d' : '#64748b' }}; min-width:30px; text-align:right;">
                            {{ $isEnabled ? 'ON' : 'OFF' }}
                        </span>
                        <label class="settings-switch" title="Klik untuk {{ $isEnabled ? 'menonaktifkan' : 'mengaktifkan' }} Akses Role Darurat">
                            <input type="checkbox"
                                   id="switch_emergency_role_access"
                                   {{ $isEnabled ? 'checked' : '' }}
                                   onchange="this.form.submit()">
                            <span class="settings-switch-slider"></span>
                        </label>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>
@endsection
