@extends('layouts.app')

@section('title', 'APJAD - Dashboard Prodi')

@section('content')
<style>
    .prodi-hero-banner {
        background: linear-gradient(135deg, #0860be 0%, #094793 100%);
        border-radius: 12px;
        padding: 16px 22px;
        color: #ffffff;
        margin-bottom: 18px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        box-shadow: 0 10px 24px -8px rgba(8, 96, 190, 0.32);
        border-bottom: 3px solid #f6c738;
    }
    .prodi-dashboard-grid {
        display: grid;
        grid-template-columns: 1.55fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }
    .prodi-dashboard-grid-equal {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    @media (max-width: 960px) {
        .prodi-dashboard-grid,
        .prodi-dashboard-grid-equal {
            grid-template-columns: 1fr;
        }
    }
    .prodi-panel-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px 22px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
    }
    .prodi-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 18px;
    }
    .prodi-panel-title {
        margin: 0;
        font-size: 15.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .prodi-panel-subtitle {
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
    .day-bar-seg-wajib {
        background: linear-gradient(180deg, #2563eb 0%, #0860be 100%);
        transition: height 0.45s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .day-bar-seg-pilihan {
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
        margin: 6px 0 14px;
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
    .sem-bar-row {
        display: grid;
        grid-template-columns: 78px 1fr 48px;
        align-items: center;
        gap: 10px;
        font-size: 12.5px;
    }
    .sem-bar-track {
        height: 12px;
        background: #f1f5f9;
        border-radius: 999px;
        overflow: hidden;
        display: flex;
    }
</style>

<div class="admin-layout">
    @include('partials.smart-sidebar', ['active' => 'dashboard', 'activeFakultas' => 'dashboard', 'activeAdmin' => 'prodi-dashboard'])

    <main class="admin-main">
        <header class="admin-header">
            @include('partials.smart-user-badge')
        </header>

        <section class="admin-content">
            @include('partials.admin-scope-switcher', ['type' => 'prodi', 'currentId' => $prodi->id ?? null])

            @if (session('flash_success'))
                <div class="flash-alert success">
                    <span>{{ session('flash_success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;">✕</button>
                </div>
            @endif

            @if (session('flash_error'))
                <div class="flash-alert error" style="background:#fee2e2; border:1px solid #fca5a5; color:#991b1b; padding:12px 16px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">
                    <span>{{ session('flash_error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:#991b1b;font-weight:700;">✕</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="flash-alert error" style="background:#fee2e2; border:1px solid #fca5a5; color:#991b1b; padding:12px 16px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
                    <ul style="margin:0; padding-left:18px; font-size:0.88rem;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:#991b1b;font-weight:700;">✕</button>
                </div>
            @endif

            {{-- ============ SECTION: DASHBOARD ============ --}}
            <div id="section-dashboard" class="content-section">
                {{-- Hero Banner Prodi --}}
                <div class="prodi-hero-banner">
                    <div>
                        <h1 class="page-title" style="margin:0 0 4px; color:#ffffff;">Dashboard Program Studi</h1>
                        <p style="color:rgba(255,255,255,0.88); font-size:13.5px; margin:0;">
                            Program Studi {{ $prodiName }} — Pusat pengelolaan data dosen, mata kuliah, rombel, dan pemantauan jadwal kuliah.
                        </p>
                    </div>
                </div>

                <div class="stats-grid" style="margin-bottom:22px;">
                    <div class="stat-card">
                        <div class="stat-icon dosen-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Total Dosen</p>
                            <p class="stat-value">{{ $stats['total_dosen'] }}</p>
                            <div style="font-size:11.5px; color:#64748b; margin-top:2px;">Dosen aktif pengampu Prodi</div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon mata-kuliah-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Total Mata Kuliah</p>
                            <p class="stat-value">{{ $stats['total_mata_kuliah'] }}</p>
                            <div style="font-size:11.5px; color:#64748b; margin-top:2px;">
                                <strong style="color:#0860be;">{{ $stats['total_wajib'] ?? 0 }}</strong> Wajib &bull; <strong style="color:#10b981;">{{ $stats['total_pilihan'] ?? 0 }}</strong> Pilihan
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon rombel-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Total Rombel</p>
                            <p class="stat-value">{{ $stats['total_rombel'] }}</p>
                            <div style="font-size:11.5px; color:#64748b; margin-top:2px;">Kelas rombongan belajar</div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon aktif-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Jadwal Aktif</p>
                            <p class="stat-value">{{ $stats['total_jadwal'] }}</p>
                            <div style="font-size:11.5px; color:#64748b; margin-top:2px;">
                                <strong style="color:#0284c7;">{{ $stats['total_manual'] ?? 0 }}</strong> Manual &bull; <strong style="color:#16a34a;">{{ $stats['total_otomatis'] ?? 0 }}</strong> Otomatis &bull; {{ $stats['total_sks'] ?? 0 }} SKS
                            </div>
                        </div>
                    </div>

                    <div class="stat-card" style="cursor:pointer;" onclick="showSection(event, 'section-catatan', document.querySelector('a[href*=\'section-catatan\']'))">
                        <div class="stat-icon" style="background:#fef3c7; color:#d97706;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <p class="stat-label">Catatan Jurusan</p>
                            <p class="stat-value" style="color:{{ ($stats['total_catatan_pending'] ?? 0) > 0 ? '#d97706' : '#10b981' }};">
                                {{ $stats['total_catatan_pending'] ?? 0 }} <span style="font-size:0.75rem; color:#64748b; font-weight:normal;">/ {{ $stats['total_catatan'] ?? 0 }}</span>
                            </p>
                            <div style="font-size:11.5px; color:#64748b; margin-top:2px;">Menunggu / Total catatan</div>
                        </div>
                    </div>
                </div>

                {{-- Baris Grafik 1: Distribusi Jadwal Prodi per Hari + Donut Progres Penjadwalan --}}
                <div class="prodi-dashboard-grid">
                    {{-- Grafik Batang: Distribusi Jadwal per Hari --}}
                    <div class="prodi-panel-card">
                        <div class="prodi-panel-header">
                            <div>
                                <h3 class="prodi-panel-title">Distribusi Jadwal Kuliah per Hari</h3>
                                <p class="prodi-panel-subtitle">Perbandingan kepadatan kelas MK Wajib dan MK Pilihan pada setiap hari kuliah aktif.</p>
                            </div>
                            <div style="display:flex; gap:12px; align-items:center; font-size:12px; font-weight:600; color:#475569; flex-wrap:wrap;">
                                <span style="display:inline-flex; align-items:center; gap:5px;">
                                    <span style="width:10px; height:10px; border-radius:3px; background:#0860be; display:inline-block;"></span> Wajib
                                </span>
                                <span style="display:inline-flex; align-items:center; gap:5px;">
                                    <span style="width:10px; height:10px; border-radius:3px; background:#10b981; display:inline-block;"></span> Pilihan
                                </span>
                            </div>
                        </div>

                        <div class="day-bar-chart">
                            @foreach($chartByDay ?? [] as $dayRow)
                                @php
                                    $denom = max(1, (int) ($maxDayTotal ?? 1));
                                    $wajibPct = round(($dayRow['wajib'] / $denom) * 100);
                                    $pilihanPct = round(($dayRow['pilihan'] / $denom) * 100);
                                @endphp
                                <div class="day-bar-col" title="{{ $dayRow['hari'] }}: {{ $dayRow['wajib'] }} Wajib, {{ $dayRow['pilihan'] }} Pilihan (Total {{ $dayRow['total'] }})">
                                    <span class="day-bar-count">{{ $dayRow['total'] }}</span>
                                    <div class="day-bar-track">
                                        @if($dayRow['pilihan'] > 0)
                                            <div class="day-bar-seg-pilihan" style="height: {{ $pilihanPct }}%;"></div>
                                        @endif
                                        @if($dayRow['wajib'] > 0)
                                            <div class="day-bar-seg-wajib" style="height: {{ $wajibPct }}%;"></div>
                                        @endif
                                    </div>
                                    <span class="day-bar-label">{{ $dayRow['hari'] }}</span>
                                </div>
                            @endforeach
                        </div>

                        @if(($stats['total_jadwal'] ?? 0) === 0)
                            <p style="margin:12px 0 0; font-size:12.5px; color:#64748b; text-align:center;">
                                Belum ada jadwal aktif terplot untuk Program Studi ini. Buka menu <strong>Penjadwalan</strong> untuk menyusun jadwal.
                            </p>
                        @endif
                    </div>

                    {{-- Donut Chart: Progres Penjadwalan MK Prodi --}}
                    @php
                        $coverage = (int) ($stats['coverage_percent'] ?? 0);
                        $radius = 58;
                        $circumference = 2 * pi() * $radius;
                        $dashOffset = $circumference * (1 - ($coverage / 100));
                    @endphp
                    <div class="prodi-panel-card">
                        <div class="prodi-panel-header" style="margin-bottom:10px;">
                            <div>
                                <h3 class="prodi-panel-title">Progres Penjadwalan MK</h3>
                                <p class="prodi-panel-subtitle">Cakupan mata kuliah Prodi yang sudah memiliki jadwal aktif.</p>
                            </div>
                        </div>

                        <div class="donut-wrap">
                            <div class="donut-svg-box">
                                <svg viewBox="0 0 146 146" width="146" height="146" style="transform:rotate(-90deg);">
                                    <circle cx="73" cy="73" r="{{ $radius }}" fill="none" stroke="#e2e8f0" stroke-width="14"></circle>
                                    <circle cx="73" cy="73" r="{{ $radius }}" fill="none" stroke="#0860be" stroke-width="14" stroke-linecap="round"
                                            stroke-dasharray="{{ number_format($circumference, 2, '.', '') }}"
                                            stroke-dashoffset="{{ number_format($dashOffset, 2, '.', '') }}"></circle>
                                </svg>
                                <div class="donut-center-text">
                                    <span style="font-size:26px; font-weight:800; color:#0f172a; line-height:1;">{{ $coverage }}%</span>
                                    <span style="font-size:11px; font-weight:600; color:#64748b; margin-top:4px;">Terjadwal</span>
                                </div>
                            </div>

                            <div style="display:flex; flex-direction:column; gap:10px; flex:1; min-width:140px;">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:9px 12px;">
                                    <div style="font-size:11px; color:#64748b; font-weight:600;">MK Terjadwal</div>
                                    <div style="font-size:16px; font-weight:800; color:#0860be;">{{ $stats['scheduled_courses'] ?? 0 }} / {{ $stats['total_mata_kuliah'] ?? 0 }} MK</div>
                                </div>
                                <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                                    <div style="background:#eff6ff; border-radius:8px; padding:8px 10px;">
                                        <div style="font-size:10.5px; color:#1d4ed8; font-weight:600;">Manual</div>
                                        <div style="font-size:15px; font-weight:800; color:#0f172a;">{{ $stats['total_manual'] ?? 0 }}</div>
                                    </div>
                                    <div style="background:#f0fdf4; border-radius:8px; padding:8px 10px;">
                                        <div style="font-size:10.5px; color:#15803d; font-weight:600;">Otomatis</div>
                                        <div style="font-size:15px; font-weight:800; color:#0f172a;">{{ $stats['total_otomatis'] ?? 0 }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Baris Grafik 2: Sebaran MK per Semester + Utilisasi Ruangan & Arsip Terbaru --}}
                <div class="prodi-dashboard-grid-equal">
                    {{-- Sebaran MK Prodi per Semester --}}
                    <div class="prodi-panel-card">
                        <div class="prodi-panel-header">
                            <div>
                                <h3 class="prodi-panel-title">Sebaran Mata Kuliah per Semester</h3>
                                <p class="prodi-panel-subtitle">Distribusi jumlah MK Wajib &amp; Pilihan dari Semester 1 hingga Semester 8.</p>
                            </div>
                        </div>

                        <div style="display:flex; flex-direction:column; gap:10px;">
                            @foreach($chartBySemester ?? [] as $semRow)
                                @php
                                    $semDenom = max(1, (int) ($maxSemesterTotal ?? 1));
                                    $semWajibW = round(($semRow['wajib'] / $semDenom) * 100);
                                    $semPilihanW = round(($semRow['pilihan'] / $semDenom) * 100);
                                @endphp
                                <div class="sem-bar-row" title="Semester {{ $semRow['semester'] }}: {{ $semRow['wajib'] }} Wajib, {{ $semRow['pilihan'] }} Pilihan">
                                    <span style="font-weight:600; color:#334155;">Semester {{ $semRow['semester'] }}</span>
                                    <div class="sem-bar-track">
                                        @if($semRow['wajib'] > 0)
                                            <div style="width:{{ $semWajibW }}%; background:#0860be;"></div>
                                        @endif
                                        @if($semRow['pilihan'] > 0)
                                            <div style="width:{{ $semPilihanW }}%; background:#10b981;"></div>
                                        @endif
                                    </div>
                                    <span style="text-align:right; font-weight:700; color:#0f172a;">{{ $semRow['total'] }} MK</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Utilisasi Ruangan/Lab & Arsip Riwayat Jadwal Terbaru --}}
                    <div class="prodi-panel-card" style="gap:18px;">
                        <div>
                            <div class="prodi-panel-header" style="margin-bottom:12px;">
                                <div>
                                    <h3 class="prodi-panel-title">Utilisasi Ruangan &amp; Laboratorium</h3>
                                    <p class="prodi-panel-subtitle">Ruangan yang paling banyak digunakan pada jadwal Prodi aktif.</p>
                                </div>
                                <a href="{{ route('prodi.resources.index') }}" style="font-size:12px; font-weight:600; color:#0860be; text-decoration:none;">Kelola &rarr;</a>
                            </div>

                            @if(($topRooms ?? collect())->isNotEmpty())
                                @php $maxRoomUse = max(1, (int) $topRooms->max('count')); @endphp
                                <div style="display:flex; flex-direction:column; gap:10px;">
                                    @foreach($topRooms as $rRow)
                                        @php $roomPct = round(($rRow['count'] / $maxRoomUse) * 100); @endphp
                                        <div>
                                            <div style="display:flex; justify-content:space-between; font-size:12.5px; margin-bottom:4px;">
                                                <span style="font-weight:600; color:#1e293b;">{{ $rRow['nama'] }} <span style="color:#64748b; font-weight:500;">({{ $rRow['tipe'] }})</span></span>
                                                <span style="font-weight:700; color:#0860be;">{{ $rRow['count'] }} kelas</span>
                                            </div>
                                            <div style="height:8px; background:#f1f5f9; border-radius:999px; overflow:hidden;">
                                                <div style="width:{{ $roomPct }}%; height:100%; background:linear-gradient(90deg, #0860be 0%, #38bdf8 100%); border-radius:999px;"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div style="background:#f8fafc; border:1px dashed #cbd5e1; border-radius:8px; padding:14px; text-align:center; font-size:12.5px; color:#64748b;">
                                    Belum ada pemakaian ruangan pada jadwal aktif.
                                </div>
                            @endif
                        </div>

                        <div style="border-top:1px solid #f1f5f9; padding-top:14px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                                <h4 style="margin:0; font-size:14px; font-weight:700; color:#0f172a;">Arsip Riwayat Jadwal Terbaru</h4>
                                <a href="{{ route('prodi.riwayat-jadwal.index') }}" style="font-size:12px; font-weight:600; color:#0860be; text-decoration:none;">Semua &rarr;</a>
                            </div>

                            @forelse($latestSavedSchedules ?? [] as $arch)
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:8px 10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:8px;">
                                    <div style="min-width:0;">
                                        <div style="font-size:12.5px; font-weight:700; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $arch->title }}</div>
                                        <div style="font-size:11px; color:#64748b;">{{ $arch->created_at?->format('d M Y, H:i') }} &bull; {{ $arch->total_jadwal }} jadwal</div>
                                    </div>
                                    <a href="{{ route('prodi.riwayat-jadwal.show', $arch) }}" style="flex-shrink:0; padding:5px 10px; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; border-radius:6px; font-size:11.5px; font-weight:600; text-decoration:none;">Lihat</a>
                                </div>
                            @empty
                                <div style="font-size:12.5px; color:#94a3b8; font-style:italic;">
                                    Belum ada arsip jadwal yang disimpan.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============ SECTION: CATATAN JURUSAN ============ --}}
            <div id="section-catatan" class="content-section" style="margin-top: 8px; display: none;">
                <div class="tab-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
                    <div>
                        <h2 style="margin:0; font-size:1.3rem; color:#0f172a;">Catatan &amp; Rekomendasi dari Admin Jurusan</h2>
                        <p style="margin:2px 0 0; font-size:0.88rem; color:#64748b;">
                            Daftar catatan evaluasi jadwal dari Admin Jurusan yang perlu ditindaklanjuti.
                        </p>
                    </div>
                    @if(!empty($catatanPendingCount) && $catatanPendingCount > 0)
                        <span style="display:inline-block; padding:5px 13px; background:#fef3c7; color:#b45309; border-radius:20px; font-weight:700; font-size:0.82rem; border:1px solid #fde68a;">
                            {{ $catatanPendingCount }} Catatan Menunggu Tindak Lanjut
                        </span>
                    @endif
                </div>

                @if($catatanList->isEmpty())
                    <div class="table-card" style="text-align:center; padding:40px 20px; border-style:dashed; border-color:#cbd5e1; background:#f8fafc; border-radius:10px;">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5" style="margin:0 auto 8px;">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <h4 style="margin:0 0 4px; color:#475569;">Belum Ada Catatan Evaluasi dari Jurusan</h4>
                        <p style="margin:0; font-size:0.86rem; color:#64748b;">
                            Jadwal Anda saat ini tidak memiliki catatan atau rekomendasi evaluasi dari Admin Jurusan.
                        </p>
                    </div>
                @else
                    <div class="table-card">
                        <div class="table-responsive">
                            <table class="data-table" style="table-layout: auto;">
                                <thead>
                                    <tr>
                                        <th style="width:44px; text-align:center;">No</th>
                                        <th style="width:190px;">Info &amp; Kategori</th>
                                        <th>Judul &amp; Rekomendasi Jurusan</th>
                                        <th style="width:270px;">Status &amp; Tanggapan Prodi</th>
                                        <th style="width:110px; text-align:right;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($catatanList as $i => $c)
                                        @php
                                            $stColor = match($c->status) {
                                                'Menunggu tanggapan' => 'background:#fef3c7; color:#b45309; border:1px solid #fde68a;',
                                                'Sedang ditinjau' => 'background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;',
                                                'Ditanggapi' => 'background:#f3e8ff; color:#7e22ce; border:1px solid #e9d5ff;',
                                                'Selesai' => 'background:#dcfce7; color:#15803d; border:1px solid #bbf7d0;',
                                                default => '',
                                            };
                                        @endphp
                                        <tr>
                                            <td style="text-align:center; vertical-align:top; color:#64748b; font-size:0.85rem;">{{ $i + 1 }}</td>
                                            <td style="vertical-align:top; font-size:0.82rem; color:#64748b;">
                                                <div style="font-weight:700; color:#0f172a;">{{ $c->created_at->format('d/m/Y') }} &middot; {{ $c->created_at->format('H:i') }}</div>
                                                <div style="font-size:0.76rem; color:#64748b; margin-bottom:6px;">{{ $c->pengirim->nama ?? 'Admin Jurusan' }}</div>
                                                <span style="display:inline-block; font-size:0.73rem; padding:3px 8px; border-radius:6px; background:#f8fafc; color:#1e293b; font-weight:700; border:1px solid #cbd5e1; line-height:1.3;">
                                                    {{ $c->kategori }}
                                                </span>
                                            </td>
                                            <td style="vertical-align:top; word-break:break-word; overflow-wrap:anywhere;">
                                                <div style="font-weight:700; color:#0f172a; font-size:0.94rem; margin-bottom:4px; line-height:1.35;">{{ $c->judul }}</div>
                                                <div style="font-size:0.86rem; color:#475569; line-height:1.5;">{{ Str::limit($c->catatan_rekomendasi, 180) }}</div>
                                                @if($c->jadwal)
                                                    <div style="margin-top:7px; font-size:0.78rem; color:#0369a1; background:#f0f9ff; border:1px solid #bae6fd; padding:4px 8px; border-radius:5px; display:inline-block; line-height:1.35;">
                                                        <strong>Jadwal:</strong> {{ $c->jadwal->rombel->mataKuliah->nama_mk ?? '-' }} ({{ $c->jadwal->kelas_label }}) &middot; {{ $c->jadwal->hari }}, {{ substr($c->jadwal->jam_mulai,0,5) }}-{{ substr($c->jadwal->jam_selesai,0,5) }} &middot; {{ $c->jadwal->dosen->nama ?? '-' }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td style="vertical-align:top; word-break:break-word; overflow-wrap:anywhere;">
                                                <div style="margin-bottom:6px;">
                                                    <span style="display:inline-block; font-size:0.74rem; padding:3px 10px; border-radius:12px; font-weight:700; white-space:nowrap; {{ $stColor }}">
                                                        {{ $c->status }}
                                                    </span>
                                                </div>
                                                @if($c->tanggapan_prodi)
                                                    <div style="background:#f0fdf4; border:1px solid #bbf7d0; padding:7px 10px; border-radius:6px; font-size:0.82rem; color:#166534;">
                                                        <p style="margin:0 0 3px; font-weight:600; line-height:1.4;">{{ Str::limit($c->tanggapan_prodi, 120) }}</p>
                                                        <span style="font-size:0.72rem; color:#15803d;">
                                                            {{ $c->penanggap->nama ?? 'Admin Prodi' }} ({{ $c->ditanggapi_pada ? $c->ditanggapi_pada->format('d/m/Y H:i') : '-' }})
                                                        </span>
                                                    </div>
                                                @else
                                                    <span style="color:#94a3b8; font-style:italic; font-size:0.82rem;">Belum ada tanggapan</span>
                                                @endif
                                            </td>
                                            <td style="vertical-align:top; text-align:right; white-space:nowrap;">
                                                <button type="button"
                                                        class="btn-primary"
                                                        style="padding:7px 13px; font-size:0.8rem; font-weight:600; border-radius:6px;"
                                                        data-action="{{ route('prodi.evaluasi.tanggapi', ['catatan' => $c->id]) }}"
                                                        data-judul="{{ $c->judul }}"
                                                        data-rekomendasi="{{ $c->catatan_rekomendasi }}"
                                                        data-tanggapan="{{ $c->tanggapan_prodi ?? '' }}"
                                                        data-status="{{ $c->status }}"
                                                        onclick="openTanggapanModal(this)">
                                                    {{ $c->tanggapan_prodi ? 'Perbarui' : 'Tanggapi' }}
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </main>
</div>

{{-- MODAL: TANGGAPI CATATAN JURUSAN --}}
<div class="modal-backdrop" id="modalTanggapanCatatan">
    <div class="modal-window" style="max-width:600px;">
        <div class="modal-header-blue">
            <h3 id="modalTanggapanTitle">Tanggapi Catatan Jurusan</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <div style="background:#f8fafc; border-left:4px solid #0860be; padding:12px 14px; border-radius:0 6px 6px 0; margin-bottom:16px; max-height:200px; overflow-y:auto;">
                <div id="modalCatatanJudul" style="font-weight:700; color:#0f172a; font-size:0.95rem; margin-bottom:4px; word-break:break-word;"></div>
                <div id="modalCatatanRekomendasi" style="font-size:0.86rem; color:#475569; line-height:1.5; white-space:pre-line; word-break:break-word;"></div>
            </div>
            <form id="formTanggapanCatatan" method="POST" class="modal-form">
                @csrf
                <div class="modal-form-row">
                    <label for="modal_tanggapan_prodi">Tanggapan / Tindak Lanjut <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <textarea id="modal_tanggapan_prodi" name="tanggapan_prodi" rows="3" placeholder="Tuliskan tindak lanjut perbaikan atau penjelasan klarifikasi..." required style="width:100%; border-radius:6px; border:1px solid #cbd5e1; padding:8px 10px; font-family:inherit; font-size:0.9rem;"></textarea>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label for="modal_status_catatan">Status Catatan</label>
                    <div class="modal-input-container">
                        <select id="modal_status_catatan" name="status" style="width:100%; height:38px; border-radius:6px; border:1px solid #cbd5e1; padding:0 10px; font-size:0.9rem; background:#fff;">
                            <option value="Sedang ditinjau">Sedang ditinjau</option>
                            <option value="Ditanggapi">Ditanggapi</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer-buttons">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalTanggapanCatatan')">Batal</button>
                    <button type="submit" class="btn-modal-submit">Simpan Tanggapan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL: EDIT PROFILE --}}
<div class="modal-backdrop" id="modalEditProfile">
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
function openTanggapanModal(btn) {
    const form = document.getElementById('formTanggapanCatatan');
    const judulEl = document.getElementById('modalCatatanJudul');
    const rekomEl = document.getElementById('modalCatatanRekomendasi');
    const textareaEl = document.getElementById('modal_tanggapan_prodi');
    const statusEl = document.getElementById('modal_status_catatan');
    const titleEl = document.getElementById('modalTanggapanTitle');

    if (form) form.action = btn.dataset.action || '';
    if (judulEl) judulEl.textContent = btn.dataset.judul || '';
    if (rekomEl) rekomEl.textContent = btn.dataset.rekomendasi || '';
    if (textareaEl) textareaEl.value = btn.dataset.tanggapan || '';
    if (titleEl) titleEl.textContent = btn.dataset.tanggapan ? 'Perbarui Tanggapan Catatan' : 'Tanggapi Catatan Jurusan';
    if (statusEl) {
        const currentStatus = btn.dataset.status || 'Ditanggapi';
        statusEl.value = ['Sedang ditinjau', 'Ditanggapi', 'Selesai'].includes(currentStatus) ? currentStatus : 'Ditanggapi';
    }
    openModal('modalTanggapanCatatan');
}

function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('show');
}
function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('show');
}
function showSection(event, id, element) {
    if (event) event.preventDefault();
    document.querySelectorAll('.content-section').forEach(function (sec) {
        sec.style.display = 'none';
    });
    const target = document.getElementById(id);
    if (target) target.style.display = 'block';
    if (element) {
        document.querySelectorAll('.sidebar-nav a.sidebar-link').forEach(function (link) {
            link.classList.remove('active');
        });
        element.classList.add('active');
    }
    if (id) {
        history.replaceState(null, null, '#' + id);
    }
}

function applyHashSection() {
    const hash = window.location.hash.replace('#', '');
    if (hash && document.getElementById(hash)) {
        const targetLink = document.querySelector(`.sidebar-nav a[href*="#${hash}"]`);
        showSection(null, hash, targetLink);
    } else {
        const defaultLink = document.querySelector('.sidebar-nav a[href="{{ route('prodi.dashboard') }}"]');
        showSection(null, 'section-dashboard', defaultLink);
    }
}

window.addEventListener('DOMContentLoaded', applyHashSection);
window.addEventListener('hashchange', applyHashSection);
</script>
@endsection