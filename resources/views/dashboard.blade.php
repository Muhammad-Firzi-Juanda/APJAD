@extends('layouts.app')

@section('title', 'APJAD - Dashboard ' . ($isSuperAdmin ? 'Super Admin' : 'Admin'))

@section('content')
<style>
    .adm-hero-banner {
        background: linear-gradient(135deg, #0860be 0%, #094793 100%);
        border-radius: 14px;
        padding: 22px 26px;
        color: #ffffff;
        margin-bottom: 22px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        box-shadow: 0 10px 24px -8px rgba(8, 96, 190, 0.32);
        border-bottom: 3px solid #f6c738;
    }
    .adm-dashboard-grid {
        display: grid;
        grid-template-columns: 1.55fr 1fr;
        gap: 20px;
        margin-bottom: 22px;
    }
    .adm-dashboard-grid-equal {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 22px;
    }
    @media (max-width: 960px) {
        .adm-dashboard-grid,
        .adm-dashboard-grid-equal {
            grid-template-columns: 1fr;
        }
    }
    .adm-panel-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px 22px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
    }
    .adm-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 16px;
    }
    .adm-panel-title {
        margin: 0;
        font-size: 15.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .adm-panel-subtitle {
        margin: 3px 0 0;
        font-size: 12.5px;
        color: #64748b;
    }
    .day-bar-chart {
        display: flex;
        align-items: flex-end;
        justify-content: space-around;
        gap: 14px;
        height: 205px;
        padding: 24px 10px 8px;
        background: linear-gradient(180deg, rgba(248, 250, 252, 0.9) 0%, #ffffff 100%);
        border: 1px solid #f1f5f9;
        border-radius: 10px;
    }
    .day-bar-col {
        flex: 1;
        max-width: 78px;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }
    .day-bar-count {
        font-size: 12px;
        font-weight: 700;
        color: #0f172a;
    }
    .day-bar-track {
        width: 100%;
        max-width: 44px;
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        background: #f1f5f9;
        border-radius: 8px;
        overflow: hidden;
    }
    .day-bar-seg-primary {
        background: linear-gradient(180deg, #2563eb 0%, #0860be 100%);
        transition: height 0.45s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .day-bar-seg-emerald {
        background: linear-gradient(180deg, #34d399 0%, #10b981 100%);
        transition: height 0.45s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .day-bar-seg-danger {
        background: linear-gradient(180deg, #f87171 0%, #ef4444 100%);
        transition: height 0.45s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .day-bar-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        text-align: center;
    }
    .donut-wrap {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 22px;
        flex-wrap: wrap;
        margin: 6px 0 12px;
    }
    .donut-svg-box {
        position: relative;
        width: 146px;
        height: 146px;
        flex-shrink: 0;
    }
    .donut-center-text {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
    }
</style>

<div class="admin-layout">
    @include('admin.sidebar', ['active' => 'dashboard'])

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

            {{-- Hero Banner Admin / Super Admin --}}
            <div class="adm-hero-banner">
                <div>
                    <h1 class="page-title" style="margin:0 0 4px; color:#ffffff;">Dashboard {{ $isSuperAdmin ? 'Super Admin' : 'Admin' }}</h1>
                    <p style="color:rgba(255,255,255,0.88); font-size:13.5px; margin:0;">
                        {{ $isSuperAdmin ? 'Ringkasan operasional akun pengguna dan statistik sistem APJAD.' : 'Pusat tata kelola Master Data Organisasi, penjadwalan global, dan statistik akun sistem APJAD.' }}
                    </p>
                </div>
            </div>

            @if(!$isSuperAdmin)
            <!-- Ringkasan Master Data Organisasi (Khusus Admin Akun) -->
            <div style="margin-bottom: 12px; font-size: 0.85rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">
                Ringkasan Master Data Organisasi
            </div>
            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 28px;">
                <a href="{{ route('master-data.fakultas.index') }}" class="stat-card" style="text-decoration: none; color: inherit;">
                    <div class="stat-icon fakultas-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 21h18M3 7v14M21 7v14M6 11h2M6 15h2M11 11h2M11 15h2M16 11h2M16 15h2M3 7l9-4 9 4"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Total Fakultas</p>
                        <p class="stat-value">{{ $stats['org_fakultas'] ?? 0 }}</p>
                    </div>
                </a>

                <a href="{{ route('master-data.jurusan.index') }}" class="stat-card" style="text-decoration: none; color: inherit;">
                    <div class="stat-icon jurusan-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Total Jurusan</p>
                        <p class="stat-value">{{ $stats['org_jurusan'] ?? 0 }}</p>
                    </div>
                </a>

                <a href="{{ route('master-data.prodi.index') }}" class="stat-card" style="text-decoration: none; color: inherit;">
                    <div class="stat-icon prodi-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Total Program Studi</p>
                        <p class="stat-value">{{ $stats['org_prodi'] ?? 0 }}</p>
                    </div>
                </a>
            </div>
            @endif

            @if(!$isSuperAdmin)
                @php
                    $canOpenEmergencyLinks = \App\Models\AppSetting::isAdminEmergencyAccessEnabled();
                @endphp
                <!-- Ringkasan Akademik & Penjadwalan (Khusus Admin) -->
                <div style="margin-bottom: 12px; font-size: 0.85rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">
                    Ringkasan Akademik &amp; Penjadwalan
                </div>
                <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 28px;">
                    @if($canOpenEmergencyLinks)
                    <a href="{{ route('fakultas.mkwu') }}" class="stat-card" style="text-decoration: none; color: inherit;">
                    @else
                    <div class="stat-card" title="Aktifkan Akses Role Darurat di menu Pengaturan untuk membuka modul ini" style="cursor: default;">
                    @endif
                        <div class="stat-icon mata-kuliah-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Total Mata Kuliah</p>
                            <p class="stat-value">{{ $stats['total_mata_kuliah'] ?? 0 }}</p>
                        </div>
                    @if($canOpenEmergencyLinks)</a>@else</div>@endif

                    @if($canOpenEmergencyLinks)
                    <a href="{{ route('admin.dosen.index') }}" class="stat-card" style="text-decoration: none; color: inherit;">
                    @else
                    <div class="stat-card" title="Aktifkan Akses Role Darurat di menu Pengaturan untuk membuka modul ini" style="cursor: default;">
                    @endif
                        <div class="stat-icon dosen-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Total Dosen Aktif</p>
                            <p class="stat-value">{{ $stats['total_dosen'] ?? 0 }}</p>
                        </div>
                    @if($canOpenEmergencyLinks)</a>@else</div>@endif

                    @if($canOpenEmergencyLinks)
                    <a href="{{ route('prodi.resources.index') }}" class="stat-card" style="text-decoration: none; color: inherit;">
                    @else
                    <div class="stat-card" title="Aktifkan Akses Role Darurat di menu Pengaturan untuk membuka modul ini" style="cursor: default;">
                    @endif
                        <div class="stat-icon ruangan-icon" style="background:#eff6ff; color:#2563eb;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                <polyline points="9 22 9 12 15 12 15 22"></polyline>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Total Ruangan</p>
                            <p class="stat-value">{{ $stats['total_ruangan'] ?? 0 }}</p>
                        </div>
                    @if($canOpenEmergencyLinks)</a>@else</div>@endif

                    @if($canOpenEmergencyLinks)
                    <a href="{{ route('fakultas.penjadwalan', ['tab' => 'jadwal']) }}" class="stat-card" style="text-decoration: none; color: inherit;">
                    @else
                    <div class="stat-card" title="Aktifkan Akses Role Darurat di menu Pengaturan untuk membuka modul ini" style="cursor: default;">
                    @endif
                        <div class="stat-icon jadwal-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Jadwal Kuliah Aktif</p>
                            <p class="stat-value">{{ $stats['total_jadwal'] ?? 0 }}</p>
                        </div>
                    @if($canOpenEmergencyLinks)</a>@else</div>@endif
                </div>
            @endif

            @if($isSuperAdmin)
            <div style="margin-bottom: 12px; font-size: 0.85rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">
                Ringkasan Akun Pengguna
            </div>

            <!-- KPI Cards Murni Akun -->
            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 28px;">
                <div class="stat-card">
                    <div class="stat-icon users-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Total Akun</p>
                        <p class="stat-value">{{ $stats['total_users'] }}</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon fakultas-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 21h18M3 7v14M21 7v14M6 11h2M6 15h2M11 11h2M11 15h2M16 11h2M16 15h2M3 7l9-4 9 4"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Akun Fakultas</p>
                        <p class="stat-value">{{ $stats['total_fakultas'] }}</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon jurusan-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Akun Jurusan</p>
                        <p class="stat-value">{{ $stats['total_jurusan'] }}</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon prodi-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Akun Prodi</p>
                        <p class="stat-value">{{ $stats['total_prodi'] }}</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon aktif-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Akun Aktif</p>
                        <p class="stat-value" style="color: #059669;">{{ $stats['total_aktif'] }}</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon nonaktif-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="15" y1="9" x2="9" y2="15"></line>
                            <line x1="9" y1="9" x2="15" y2="15"></line>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Akun Nonaktif</p>
                        <p class="stat-value" style="color: #dc2626;">{{ $stats['total_nonaktif'] }}</p>
                    </div>
                </div>
            </div>
            @endif


            {{-- Grafik Analitik Akun (Admin & Super Admin) --}}
            <div class="adm-dashboard-grid">
                {{-- Distribusi Akun per Role --}}
                <div class="adm-panel-card">
                    <div class="adm-panel-header">
                        <div>
                            <h3 class="adm-panel-title">Distribusi Akun per Role</h3>
                            <p class="adm-panel-subtitle">Komposisi akun {{ $isSuperAdmin ? 'operasional' : 'pengguna sistem' }} berdasarkan role dan status aktif.</p>
                        </div>
                        <div style="display:flex; gap:12px; align-items:center; font-size:12px; font-weight:600; color:#475569; flex-wrap:wrap;">
                            <span style="display:inline-flex; align-items:center; gap:5px;">
                                <span style="width:10px; height:10px; border-radius:3px; background:#0860be; display:inline-block;"></span> Aktif
                            </span>
                            <span style="display:inline-flex; align-items:center; gap:5px;">
                                <span style="width:10px; height:10px; border-radius:3px; background:#ef4444; display:inline-block;"></span> Nonaktif
                            </span>
                        </div>
                    </div>

                    <div class="day-bar-chart">
                        @foreach($chartByRole ?? [] as $rRow)
                            @php
                                $roleDenom = max(1, (int) ($maxRoleTotal ?? 1));
                                $aktifPct = round(($rRow['aktif'] / $roleDenom) * 100);
                                $nonAktifPct = round(($rRow['nonaktif'] / $roleDenom) * 100);
                            @endphp
                            <div class="day-bar-col" title="{{ $rRow['label'] }}: {{ $rRow['aktif'] }} Aktif, {{ $rRow['nonaktif'] }} Nonaktif (Total {{ $rRow['total'] }})">
                                <span class="day-bar-count">{{ $rRow['total'] }}</span>
                                <div class="day-bar-track">
                                    @if($rRow['nonaktif'] > 0)
                                        <div class="day-bar-seg-danger" style="height: {{ $nonAktifPct }}%;"></div>
                                    @endif
                                    @if($rRow['aktif'] > 0)
                                        <div class="day-bar-seg-primary" style="height: {{ $aktifPct }}%;"></div>
                                    @endif
                                </div>
                                <span class="day-bar-label">{{ $rRow['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Donut Chart Status Keaktifan Akun --}}
                @php
                    $actPct = (int) ($activePercent ?? 0);
                    $radius = 58;
                    $circumference = 2 * pi() * $radius;
                    $dashOffset = $circumference * (1 - ($actPct / 100));
                @endphp
                <div class="adm-panel-card">
                    <div class="adm-panel-header" style="margin-bottom:10px;">
                        <div>
                            <h3 class="adm-panel-title">Status Keaktifan Akun</h3>
                            <p class="adm-panel-subtitle">Rasio akun aktif terhadap total akun terdaftar.</p>
                        </div>
                    </div>

                    <div class="donut-wrap">
                        <div class="donut-svg-box">
                            <svg viewBox="0 0 146 146" width="146" height="146" style="transform:rotate(-90deg);">
                                <circle cx="73" cy="73" r="{{ $radius }}" fill="none" stroke="{{ ($stats['total_users'] ?? 0) > 0 ? '#fecaca' : '#e2e8f0' }}" stroke-width="14"></circle>
                                @if(($stats['total_users'] ?? 0) > 0)
                                    <circle cx="73" cy="73" r="{{ $radius }}" fill="none" stroke="#10b981" stroke-width="14" stroke-linecap="round"
                                            stroke-dasharray="{{ number_format($circumference, 2, '.', '') }}"
                                            stroke-dashoffset="{{ number_format($dashOffset, 2, '.', '') }}"></circle>
                                @endif
                            </svg>
                            <div class="donut-center-text">
                                <span style="font-size:25px; font-weight:800; color:#0f172a; line-height:1;">{{ $actPct }}%</span>
                                <span style="font-size:11px; font-weight:600; color:#64748b; margin-top:4px;">Aktif</span>
                            </div>
                        </div>

                        <div style="display:flex; flex-direction:column; gap:9px; flex:1; min-width:140px;">
                            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:8px 12px;">
                                <div style="font-size:11px; color:#64748b; font-weight:600;">Total Akun</div>
                                <div style="font-size:16px; font-weight:800; color:#0860be;">{{ $stats['total_users'] ?? 0 }} Akun</div>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                                <div style="background:#f0fdf4; border-radius:8px; padding:8px 10px;">
                                    <div style="font-size:10.5px; color:#15803d; font-weight:600;">Aktif</div>
                                    <div style="font-size:15px; font-weight:800; color:#0f172a;">{{ $stats['total_aktif'] ?? 0 }}</div>
                                </div>
                                <div style="background:#fef2f2; border-radius:8px; padding:8px 10px;">
                                    <div style="font-size:10.5px; color:#b91c1c; font-weight:600;">Nonaktif</div>
                                    <div style="font-size:15px; font-weight:800; color:#0f172a;">{{ $stats['total_nonaktif'] ?? 0 }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if(!$isSuperAdmin)
                {{-- Grafik Tambahan Khusus Admin: Kepadatan Jadwal Global & Sebaran Prodi per Jurusan --}}
                <div class="adm-dashboard-grid-equal">
                    <div class="adm-panel-card">
                        <div class="adm-panel-header">
                            <div>
                                <h3 class="adm-panel-title">Kepadatan Jadwal Global per Hari</h3>
                                <p class="adm-panel-subtitle">Sebaran seluruh jadwal kuliah aktif di sistem (Otomatis vs Input Manual).</p>
                            </div>
                            <div style="display:flex; gap:10px; align-items:center; font-size:12px; font-weight:600; color:#475569; flex-wrap:wrap;">
                                <span style="display:inline-flex; align-items:center; gap:5px;">
                                    <span style="width:10px; height:10px; border-radius:3px; background:#10b981; display:inline-block;"></span> Otomatis
                                </span>
                                <span style="display:inline-flex; align-items:center; gap:5px;">
                                    <span style="width:10px; height:10px; border-radius:3px; background:#0860be; display:inline-block;"></span> Manual
                                </span>
                            </div>
                        </div>

                        <div class="day-bar-chart">
                            @foreach($chartGlobalByDay ?? [] as $dRow)
                                @php
                                    $gDenom = max(1, (int) ($maxGlobalDayTotal ?? 1));
                                    $autoPct = round(($dRow['otomatis'] / $gDenom) * 100);
                                    $manualPct = round(($dRow['manual'] / $gDenom) * 100);
                                @endphp
                                <div class="day-bar-col" title="{{ $dRow['hari'] }}: {{ $dRow['otomatis'] }} Otomatis, {{ $dRow['manual'] }} Manual (Total {{ $dRow['total'] }})">
                                    <span class="day-bar-count">{{ $dRow['total'] }}</span>
                                    <div class="day-bar-track">
                                        @if($dRow['manual'] > 0)
                                            <div class="day-bar-seg-primary" style="height: {{ $manualPct }}%;"></div>
                                        @endif
                                        @if($dRow['otomatis'] > 0)
                                            <div class="day-bar-seg-emerald" style="height: {{ $autoPct }}%;"></div>
                                        @endif
                                    </div>
                                    <span class="day-bar-label">{{ $dRow['hari'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="adm-panel-card" style="gap:16px;">
                        <div>
                            <div class="adm-panel-header" style="margin-bottom:12px;">
                                <div>
                                    <h3 class="adm-panel-title">Sebaran Prodi per Jurusan</h3>
                                    <p class="adm-panel-subtitle">Jumlah Program Studi yang terdaftar pada tiap Jurusan.</p>
                                </div>
                                <a href="{{ route('master-data.jurusan.index') }}" style="font-size:12px; font-weight:600; color:#0860be; text-decoration:none;">Kelola &rarr;</a>
                            </div>

                            @if(($jurusanProdiDistribution ?? collect())->isNotEmpty())
                                <div style="display:flex; flex-direction:column; gap:10px;">
                                    @foreach($jurusanProdiDistribution as $jurRow)
                                        @php $jPct = round(($jurRow->prodi_count / max(1, (int) ($maxJurusanProdi ?? 1))) * 100); @endphp
                                        <div>
                                            <div style="display:flex; justify-content:space-between; font-size:12.5px; margin-bottom:4px;">
                                                <span style="font-weight:600; color:#1e293b;">{{ $jurRow->nama }} <span style="color:#64748b; font-weight:500;">({{ $jurRow->kode }})</span></span>
                                                <span style="font-weight:700; color:#0860be;">{{ $jurRow->prodi_count }} Prodi</span>
                                            </div>
                                            <div style="height:8px; background:#f1f5f9; border-radius:999px; overflow:hidden;">
                                                <div style="width:{{ $jPct }}%; height:100%; background:linear-gradient(90deg, #0860be 0%, #38bdf8 100%); border-radius:999px;"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div style="background:#f8fafc; border:1px dashed #cbd5e1; border-radius:8px; padding:14px; text-align:center; font-size:12.5px; color:#64748b;">
                                    Belum ada data Jurusan terdaftar.
                                </div>
                            @endif
                        </div>

                        <div style="border-top:1px solid #f1f5f9; padding-top:14px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                                <h4 style="margin:0; font-size:14px; font-weight:700; color:#0f172a;">Riwayat Generate Akun Excel</h4>
                                <a href="{{ route('manajemen-akun.riwayat-generate') }}" style="font-size:12px; font-weight:600; color:#0860be; text-decoration:none;">Semua ({{ $stats['total_generate_history'] ?? 0 }}) &rarr;</a>
                            </div>
                            @forelse($latestGenerateHistory ?? [] as $gh)
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:8px 10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:6px;">
                                    <div style="min-width:0;">
                                        <div style="font-size:12.5px; font-weight:700; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $gh->file_name ?? 'Import Excel Akun' }}</div>
                                        <div style="font-size:11px; color:#64748b;">{{ $gh->created_at?->format('d M Y, H:i') }} &bull; {{ $gh->total_created ?? 0 }} berhasil</div>
                                    </div>
                                    <span style="flex-shrink:0; font-size:11px; font-weight:700; padding:3px 8px; border-radius:6px; background:#dcfce7; color:#15803d;">Selesai</span>
                                </div>
                            @empty
                                <div style="font-size:12.5px; color:#94a3b8; font-style:italic;">Belum ada riwayat generate akun massal.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            @else
                {{-- Ringkasan Riwayat Generate Excel untuk Super Admin --}}
                <div class="adm-panel-card">
                    <div class="adm-panel-header" style="margin-bottom:12px;">
                        <div>
                            <h3 class="adm-panel-title">Riwayat Generate Akun Excel Terbaru</h3>
                            <p class="adm-panel-subtitle">Aktivitas import akun massal terakhir oleh Super Admin / Admin.</p>
                        </div>
                        <a href="{{ route('manajemen-akun.riwayat-generate') }}" style="font-size:12.5px; font-weight:600; color:#0860be; text-decoration:none;">Lihat Semua ({{ $stats['total_generate_history'] ?? 0 }}) &rarr;</a>
                    </div>
                    @forelse($latestGenerateHistory ?? [] as $gh)
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:8px;">
                            <div style="min-width:0;">
                                <div style="font-size:13px; font-weight:700; color:#0f172a;">{{ $gh->file_name ?? 'Import Excel Akun' }}</div>
                                <div style="font-size:11.5px; color:#64748b;">{{ $gh->created_at?->format('d M Y, H:i') }} &bull; Oleh {{ $gh->actor?->nama ?? $gh->actor_name ?? 'Sistem' }} &bull; {{ $gh->total_created ?? 0 }} akun berhasil dibuat</div>
                            </div>
                            <span style="flex-shrink:0; font-size:11.5px; font-weight:700; padding:3px 10px; border-radius:12px; background:#dcfce7; color:#15803d;">Selesai</span>
                        </div>
                    @empty
                        <div style="font-size:13px; color:#94a3b8; font-style:italic; padding:8px 0;">Belum ada riwayat generate akun massal via Excel.</div>
                    @endforelse
                </div>
            @endif

        </section>
    </main>
</div>

<!-- Modal Edit Profile -->
<div id="modalEditProfile" class="modal-backdrop">
    <div class="modal-window">
        <div class="modal-header-blue">
            <h3>Edit Profile</h3>
        </div>
        <div class="modal-body">
            <form action="{{ route('profile.update') }}" method="POST" class="modal-form">
                @csrf
                <div class="modal-form-row">
                    <label for="profile_nama">Nama</label>
                    <div class="modal-input-container">
                        <input type="text" id="profile_nama" name="nama" value="{{ Auth::user()->nama }}" required>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="profile_email">E-mail</label>
                    <div class="modal-input-container">
                        <input type="email" id="profile_email" name="email" value="{{ Auth::user()->email }}" required>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="profile_password_lama">Password lama</label>
                    <div class="modal-input-container">
                        <input type="password" id="profile_password_lama" name="password_lama" placeholder="Isi jika ingin ganti password">
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="profile_password_baru">Password Baru</label>
                    <div class="modal-input-container">
                        <input type="password" id="profile_password_baru" name="password_baru" placeholder="Kosongkan jika tidak diubah">
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="profile_password_baru_confirmation">Konfirmasi Password Baru</label>
                    <div class="modal-input-container">
                        <input type="password" id="profile_password_baru_confirmation" name="password_baru_confirmation" placeholder="Ulangi password baru">
                    </div>
                </div>

                <div class="profile-password-toggle-row">
                    <label class="profile-password-checkbox-label">
                        <input type="checkbox" class="chk-toggle-all-profile-passwords" onchange="toggleEditProfilePasswords(this)">
                        <span>Tampilkan Password</span>
                    </label>
                </div>

                <div class="modal-footer-buttons">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalEditProfile')">Batal</button>
                    <button type="submit" class="btn-modal-submit">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(modalId) {
    document.getElementById(modalId).classList.add('show');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
}
</script>
@endsection
