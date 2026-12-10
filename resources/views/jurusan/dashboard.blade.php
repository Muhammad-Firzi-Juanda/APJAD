@extends('layouts.app')

@section('title', 'APJAD - Dashboard Jurusan')

@section('content')
<style>
    .jur-hero-banner {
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
    .jur-dashboard-grid {
        display: grid;
        grid-template-columns: 1.55fr 1fr;
        gap: 20px;
        margin-bottom: 24px;
    }
    @media (max-width: 960px) {
        .jur-dashboard-grid {
            grid-template-columns: 1fr;
        }
    }
    .jur-panel-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px 22px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
    }
    .jur-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 18px;
    }
    .jur-panel-title {
        margin: 0;
        font-size: 15.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .jur-panel-subtitle {
        margin: 3px 0 0;
        font-size: 12.5px;
        color: #64748b;
    }
    .day-bar-chart {
        display: flex;
        align-items: flex-end;
        justify-content: space-around;
        gap: 14px;
        height: 210px;
        padding: 24px 10px 8px;
        background: linear-gradient(180deg, rgba(248, 250, 252, 0.9) 0%, #ffffff 100%);
        border: 1px solid #f1f5f9;
        border-radius: 10px;
    }
    .day-bar-col {
        flex: 1;
        max-width: 72px;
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
    .day-bar-seg-prodi {
        background: linear-gradient(180deg, #2563eb 0%, #0860be 100%);
        transition: height 0.45s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .day-bar-seg-fakultas {
        background: linear-gradient(180deg, #34d399 0%, #10b981 100%);
        transition: height 0.45s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .day-bar-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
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
    @include('partials.smart-sidebar', ['active' => 'dashboard', 'activeFakultas' => 'dashboard', 'activeAdmin' => 'jurusan-dashboard'])

    <main class="admin-main">
        <header class="admin-header">
            @include('partials.smart-user-badge')
        </header>

        <section class="admin-content">
            @include('partials.admin-scope-switcher', ['type' => 'jurusan', 'currentId' => $jurusan->id ?? null])

            @if (session('flash_success'))
                <div class="flash-alert success">
                    <span>{{ session('flash_success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;">✕</button>
                </div>
            @endif

            @if (session('flash_error'))
                <div class="flash-alert error" style="background:#fee2e2; border-color:#fca5a5; color:#991b1b; padding:12px 16px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">
                    <span>{{ session('flash_error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;">✕</button>
                </div>
            @endif

            {{-- Hero Banner Jurusan --}}
            <div class="jur-hero-banner">
                <div>
                    <h1 class="page-title" style="margin:0 0 4px; color:#ffffff;">Dashboard Jurusan</h1>
                    <p style="color:rgba(255,255,255,0.88); font-size:13.5px; margin:0;">
                        <strong>{{ $jurusan->nama }} ({{ $jurusan->kode }})</strong> &middot; {{ $jurusan->fakultas->nama ?? 'Fakultas Teknik dan Teknologi Kemaritiman' }}
                    </p>
                </div>
            </div>

            {{-- Alert Bentrok Dosen Lintas-Prodi / Fakultas jika ditemukan --}}
            @if (!empty($conflicts))
                <div style="background:#fffbeb; border:1px solid #fde68a; border-left:5px solid #f59e0b; padding:16px 20px; border-radius:8px; margin-bottom:24px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                                <line x1="12" y1="9" x2="12" y2="13"></line>
                                <line x1="12" y1="17" x2="12.01" y2="17"></line>
                            </svg>
                            <div>
                                <h4 style="margin:0; font-size:1rem; color:#92400e; font-weight:700;">Perhatian: Terdeteksi {{ count($conflicts) }} Potensi Jadwal Mengajar Dosen Tumpang-Tindih</h4>
                                <p style="margin:4px 0 0; font-size:0.875rem; color:#b45309;">
                                    Terdapat dosen yang terplot di lebih dari satu kelas/prodi/fakultas pada hari dan interval jam yang sama. Silakan tinjau dan beri catatan evaluasi.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('jurusan.jadwal') }}" style="padding:7px 14px; background:#f59e0b; color:#fff; border-radius:6px; font-weight:600; font-size:0.82rem; text-decoration:none; white-space:nowrap;">
                            Lihat Rincian Bentrok &rarr;
                        </a>
                    </div>
                </div>
            @endif

            {{-- 5 KPI Cards --}}
            <div class="stats-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap:18px; margin-bottom:24px;">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#eff6ff; color:#2563eb;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Program Studi</p>
                        <p class="stat-value">{{ $stats['total_prodi'] }}</p>
                        <div style="font-size:11.5px; color:#64748b; margin-top:2px;">Di bawah naungan {{ $jurusan->kode }}</div>
                    </div>
                </div>

                <a href="{{ route('jurusan.jadwal', ['tab' => 'prodi']) }}" class="stat-card" style="text-decoration:none; color:inherit;">
                    <div class="stat-icon aktif-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Jadwal Prodi Terplot</p>
                        <p class="stat-value">{{ $stats['total_jadwal'] }}</p>
                        <div style="font-size:11.5px; color:#64748b; margin-top:2px;">Seluruh kelas Prodi aktif</div>
                    </div>
                </a>

                <a href="{{ route('jurusan.jadwal', ['tab' => 'fakultas']) }}" class="stat-card" style="text-decoration:none; color:inherit;">
                    <div class="stat-icon mkwf-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Jadwal Fakultas (MKWU/MKWF)</p>
                        <p class="stat-value">{{ $stats['total_jadwal_fakultas'] ?? 0 }}</p>
                        <div style="font-size:11.5px; color:#64748b; margin-top:2px;">Terintegrasi tingkat Fakultas</div>
                    </div>
                </a>

                <a href="{{ route('jurusan.jadwal') }}" class="stat-card" style="text-decoration:none; color:inherit;">
                    <div class="stat-icon" style="background:{{ $stats['total_bentrok_potensial'] > 0 ? '#fee2e2' : '#dcfce7' }}; color:{{ $stats['total_bentrok_potensial'] > 0 ? '#dc2626' : '#16a34a' }};">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Potensi Bentrok</p>
                        <p class="stat-value" style="color:{{ $stats['total_bentrok_potensial'] > 0 ? '#dc2626' : '#16a34a' }};">{{ $stats['total_bentrok_potensial'] }}</p>
                        <div style="font-size:11.5px; color:#64748b; margin-top:2px;">{{ $stats['total_bentrok_potensial'] > 0 ? 'Perlu peninjauan segera' : 'Bebas bentrok lintas-prodi' }}</div>
                    </div>
                </a>

                <a href="{{ route('jurusan.evaluasi') }}" class="stat-card" style="text-decoration:none; color:inherit;">
                    <div class="stat-icon" style="background:#fef3c7; color:#d97706;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Catatan Menunggu</p>
                        <p class="stat-value" style="color:{{ $stats['total_catatan_pending'] > 0 ? '#d97706' : '#10b981' }};">
                            {{ $stats['total_catatan_pending'] }}
                        </p>
                        <div style="font-size:11.5px; color:#64748b; margin-top:2px;">Dari {{ $catatanStats['total'] ?? 0 }} total catatan</div>
                    </div>
                </a>
            </div>

            {{-- Baris Grafik Analitik Jurusan: Distribusi per Hari + Donut Komposisi & Kesehatan Jadwal --}}
            <div class="jur-dashboard-grid">
                {{-- Grafik Batang: Distribusi Jadwal per Hari --}}
                <div class="jur-panel-card">
                    <div class="jur-panel-header">
                        <div>
                            <h3 class="jur-panel-title">Distribusi Jadwal Terpadu per Hari</h3>
                            <p class="jur-panel-subtitle">Perbandingan kepadatan Jadwal Prodi dan Jadwal Fakultas (MKWU/MKWF) setiap hari kuliah.</p>
                        </div>
                        <div style="display:flex; gap:12px; align-items:center; font-size:12px; font-weight:600; color:#475569; flex-wrap:wrap;">
                            <span style="display:inline-flex; align-items:center; gap:5px;">
                                <span style="width:10px; height:10px; border-radius:3px; background:#0860be; display:inline-block;"></span> Prodi
                            </span>
                            <span style="display:inline-flex; align-items:center; gap:5px;">
                                <span style="width:10px; height:10px; border-radius:3px; background:#10b981; display:inline-block;"></span> Fakultas
                            </span>
                        </div>
                    </div>

                    <div class="day-bar-chart">
                        @foreach($chartByDay ?? [] as $dayRow)
                            @php
                                $denom = max(1, (int) ($maxDayTotal ?? 1));
                                $prodiPct = round(($dayRow['prodi'] / $denom) * 100);
                                $fakPct = round(($dayRow['fakultas'] / $denom) * 100);
                            @endphp
                            <div class="day-bar-col" title="{{ $dayRow['hari'] }}: {{ $dayRow['prodi'] }} Jadwal Prodi, {{ $dayRow['fakultas'] }} Jadwal Fakultas (Total {{ $dayRow['total'] }})">
                                <span class="day-bar-count">{{ $dayRow['total'] }}</span>
                                <div class="day-bar-track">
                                    @if($dayRow['fakultas'] > 0)
                                        <div class="day-bar-seg-fakultas" style="height: {{ $fakPct }}%;"></div>
                                    @endif
                                    @if($dayRow['prodi'] > 0)
                                        <div class="day-bar-seg-prodi" style="height: {{ $prodiPct }}%;"></div>
                                    @endif
                                </div>
                                <span class="day-bar-label">{{ $dayRow['hari'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    @if(($totalAllJadwal ?? 0) === 0)
                        <p style="margin:12px 0 0; font-size:12.5px; color:#64748b; text-align:center;">
                            Belum ada jadwal kuliah aktif yang terplot pada Jurusan ini.
                        </p>
                    @endif
                </div>

                {{-- Donut Chart: Komposisi Jadwal & Status Evaluasi --}}
                @php
                    $sharePct = (int) ($prodiSharePercent ?? 0);
                    $radius = 58;
                    $circumference = 2 * pi() * $radius;
                    $dashOffset = $circumference * (1 - ($sharePct / 100));
                    $hasConflicts = ($stats['total_bentrok_potensial'] ?? 0) > 0;
                @endphp
                <div class="jur-panel-card">
                    <div class="jur-panel-header" style="margin-bottom:10px;">
                        <div>
                            <h3 class="jur-panel-title">Komposisi Jadwal &amp; Evaluasi</h3>
                            <p class="jur-panel-subtitle">Proporsi jadwal Prodi vs Fakultas serta ringkasan evaluasi.</p>
                        </div>
                    </div>

                    <div class="donut-wrap">
                        <div class="donut-svg-box">
                            <svg viewBox="0 0 146 146" width="146" height="146" style="transform:rotate(-90deg);">
                                <circle cx="73" cy="73" r="{{ $radius }}" fill="none" stroke="{{ ($totalAllJadwal ?? 0) > 0 ? '#10b981' : '#e2e8f0' }}" stroke-width="14"></circle>
                                @if(($totalAllJadwal ?? 0) > 0)
                                    <circle cx="73" cy="73" r="{{ $radius }}" fill="none" stroke="#0860be" stroke-width="14" stroke-linecap="round"
                                            stroke-dasharray="{{ number_format($circumference, 2, '.', '') }}"
                                            stroke-dashoffset="{{ number_format($dashOffset, 2, '.', '') }}"></circle>
                                @endif
                            </svg>
                            <div class="donut-center-text">
                                <span style="font-size:24px; font-weight:800; color:#0f172a; line-height:1;">{{ $totalAllJadwal ?? 0 }}</span>
                                <span style="font-size:11px; font-weight:600; color:#64748b; margin-top:4px;">Total Jadwal</span>
                            </div>
                        </div>

                        <div style="display:flex; flex-direction:column; gap:9px; flex:1; min-width:145px;">
                            <div style="background:{{ $hasConflicts ? '#fef2f2' : '#f0fdf4' }}; border:1px solid {{ $hasConflicts ? '#fecaca' : '#bbf7d0' }}; border-radius:8px; padding:8px 12px;">
                                <div style="font-size:11px; color:{{ $hasConflicts ? '#b91c1c' : '#15803d' }}; font-weight:600;">Status Lintas-Prodi</div>
                                <div style="font-size:14px; font-weight:800; color:{{ $hasConflicts ? '#dc2626' : '#16a34a' }};">
                                    {{ $hasConflicts ? ($stats['total_bentrok_potensial'].' Potensi Bentrok') : 'Aman & Bebas Bentrok' }}
                                </div>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                                <div style="background:#eff6ff; border-radius:8px; padding:8px 10px;">
                                    <div style="font-size:10.5px; color:#1d4ed8; font-weight:600;">Prodi</div>
                                    <div style="font-size:15px; font-weight:800; color:#0f172a;">{{ $stats['total_jadwal'] ?? 0 }}</div>
                                </div>
                                <div style="background:#f0fdf4; border-radius:8px; padding:8px 10px;">
                                    <div style="font-size:10.5px; color:#15803d; font-weight:600;">Fakultas</div>
                                    <div style="font-size:15px; font-weight:800; color:#0f172a;">{{ $stats['total_jadwal_fakultas'] ?? 0 }}</div>
                                </div>
                            </div>
                            <div style="display:flex; justify-content:space-between; font-size:11.5px; color:#475569; padding:4px 2px 0;">
                                <span>Evaluasi Ditanggapi: <strong style="color:#15803d;">{{ $catatanStats['selesai'] ?? 0 }}</strong></span>
                                <span>Menunggu: <strong style="color:#d97706;">{{ $catatanStats['pending'] ?? 0 }}</strong></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kartu Ringkasan Program Studi di bawah Jurusan --}}
            <div style="margin-bottom: 32px;">
                <div class="tab-header" style="margin-bottom:16px;">
                    <h2>Program Studi di Bawah {{ $jurusan->kode }}</h2>
                </div>

                @if($prodis->isEmpty())
                    <div class="table-card" style="text-align:center; padding:48px 24px; border-style:dashed; border-color:#cbd5e1; background:#f8fafc; border-radius:12px;">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5" style="margin:0 auto 12px;">
                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <h3 style="font-size:1.1rem; color:#475569; margin:0 0 6px;">Belum Ada Program Studi Terdaftar</h3>
                        <p style="color:#64748b; font-size:0.92rem; margin:0 auto; max-width:500px;">
                            Jurusan {{ $jurusan->nama }} saat ini belum memiliki data Program Studi yang terhubung pada Master Data. Seluruh penghitungan metrik akademik ditampilkan 0 secara aman.
                        </p>
                    </div>
                @else
                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:20px;">
                        @foreach($stats['prodi_summaries'] as $sum)
                            <div class="table-card" style="padding:20px; border-radius:10px; border:1px solid #e2e8f0; background:#ffffff; box-shadow:0 2px 4px rgba(0,0,0,0.03);">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:14px;">
                                    <div>
                                        <span style="display:inline-block; font-size:0.75rem; font-weight:700; color:#0860be; background:#e0f2fe; padding:2px 8px; border-radius:4px; margin-bottom:6px;">
                                            KODE: {{ $sum['prodi']->kode ?? '-' }}
                                        </span>
                                        <h3 style="margin:0; font-size:1.1rem; color:#0f172a; font-weight:700;">{{ $sum['prodi']->nama }}</h3>
                                        <p style="margin:4px 0 0; font-size:0.85rem; color:#64748b;">
                                            Kaprodi: <strong>{{ $sum['prodi']->kaprodi ?? 'Belum Ditentukan' }}</strong>
                                        </p>
                                    </div>
                                    <span style="font-size:0.75rem; padding:3px 10px; border-radius:12px; font-weight:600; {{ $sum['prodi']->isActive() ? 'background:#dcfce7; color:#15803d;' : 'background:#fee2e2; color:#b91c1c;' }}">
                                        {{ $sum['prodi']->status }}
                                    </span>
                                </div>

                                <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:8px; padding:12px; background:#f8fafc; border-radius:8px; text-align:center; margin-bottom:12px;">
                                    <div>
                                        <span style="font-size:0.75rem; color:#64748b; display:block;">Dosen</span>
                                        <strong style="font-size:1.05rem; color:#1e293b;">{{ $sum['dosen_count'] }}</strong>
                                    </div>
                                    <div>
                                        <span style="font-size:0.75rem; color:#64748b; display:block;">MK</span>
                                        <strong style="font-size:1.05rem; color:#1e293b;">{{ $sum['mk_count'] }}</strong>
                                    </div>
                                    <div>
                                        <span style="font-size:0.75rem; color:#64748b; display:block;">Rombel</span>
                                        <strong style="font-size:1.05rem; color:#1e293b;">{{ $sum['rombel_count'] }}</strong>
                                    </div>
                                    <div>
                                        <span style="font-size:0.75rem; color:#64748b; display:block;">Jadwal</span>
                                        <strong style="font-size:1.05rem; color:#0860be;">{{ $sum['jadwal_count'] }}</strong>
                                    </div>
                                </div>

                                @php
                                    $prodiBarPct = round(($sum['jadwal_count'] / max(1, (int) ($maxProdiJadwal ?? 1))) * 100);
                                @endphp
                                <div style="margin-bottom:14px;">
                                    <div style="display:flex; justify-content:space-between; font-size:11.5px; color:#64748b; margin-bottom:4px;">
                                        <span>Beban Jadwal Relatif</span>
                                        <span style="font-weight:700; color:#0860be;">{{ $sum['jadwal_count'] }} kelas</span>
                                    </div>
                                    <div style="height:7px; background:#f1f5f9; border-radius:999px; overflow:hidden;">
                                        <div style="width:{{ $prodiBarPct }}%; height:100%; background:linear-gradient(90deg, #0860be 0%, #38bdf8 100%); border-radius:999px;"></div>
                                    </div>
                                </div>

                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <span style="font-size:0.82rem; color:{{ $sum['catatan_pending_count'] > 0 ? '#d97706' : '#64748b' }};">
                                        Catatan Menunggu: <strong>{{ $sum['catatan_pending_count'] }}</strong>
                                    </span>
                                    <a href="{{ route('jurusan.jadwal', ['tab' => 'prodi', 'prodi_id' => $sum['prodi']->id]) }}" style="font-size:0.85rem; font-weight:600; color:#0860be; text-decoration:none;">
                                        Lihat Jadwal Prodi &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Ringkasan Catatan Evaluasi Terakhir --}}
            @if($recentCatatan->isNotEmpty())
                <div style="margin-bottom:32px;">
                    <div class="tab-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                        <h2>Catatan &amp; Rekomendasi Evaluasi Terkini</h2>
                        <a href="{{ route('jurusan.evaluasi') }}" style="font-size:0.88rem; font-weight:600; color:#0860be; text-decoration:none;">
                            Kelola Semua Catatan &rarr;
                        </a>
                    </div>
                    <div class="table-card">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Target Prodi</th>
                                        <th>Kategori</th>
                                        <th>Judul &amp; Rekomendasi</th>
                                        <th style="text-align:center;">Status</th>
                                        <th>Tanggapan Admin Prodi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentCatatan as $c)
                                        <tr>
                                            <td style="font-size:0.82rem; color:#64748b; white-space:nowrap;">
                                                {{ $c->created_at->format('d/m/Y H:i') }}
                                            </td>
                                            <td style="font-weight:600; color:#0f172a;">
                                                {{ $c->prodi->nama ?? '-' }}
                                            </td>
                                            <td>
                                                <span style="display:inline-block; font-size:0.75rem; padding:2px 8px; border-radius:6px; background:#f1f5f9; color:#334155; font-weight:600; border:1px solid #cbd5e1;">
                                                    {{ $c->kategori }}
                                                </span>
                                            </td>
                                            <td>
                                                <strong style="color:#1e3a5f;">{{ $c->judul }}</strong>
                                                <p style="margin:2px 0 0; font-size:0.85rem; color:#475569;">{{ Str::limit($c->catatan_rekomendasi, 90) }}</p>
                                            </td>
                                            <td style="text-align:center;">
                                                @php
                                                    $statusColors = [
                                                        'Menunggu tanggapan' => 'background:#fef3c7; color:#b45309; border:1px solid #fde68a;',
                                                        'Sedang ditinjau' => 'background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;',
                                                        'Ditanggapi' => 'background:#f3e8ff; color:#7e22ce; border:1px solid #e9d5ff;',
                                                        'Selesai' => 'background:#dcfce7; color:#15803d; border:1px solid #bbf7d0;',
                                                    ];
                                                @endphp
                                                <span style="display:inline-block; font-size:0.75rem; padding:3px 8px; border-radius:12px; font-weight:700; {{ $statusColors[$c->status] ?? '' }}">
                                                    {{ $c->status }}
                                                </span>
                                            </td>
                                            <td style="font-size:0.85rem; color:#334155;">
                                                {{ $c->tanggapan_prodi ? Str::limit($c->tanggapan_prodi, 70) : '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    </main>
</div>
@endsection
