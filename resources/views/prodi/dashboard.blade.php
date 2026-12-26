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
            <div id="section-catatan" class="content-section" style="margin-top: 32px; display: none;">
                <div class="tab-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <div>
                        <h2>Catatan & Rekomendasi dari Admin Jurusan</h2>
                        <p style="margin:2px 0 0; font-size:0.88rem; color:#64748b;">
                            Daftar catatan evaluasi dan rekomendasi perbaikan jadwal dari Admin Jurusan yang perlu ditindaklanjuti.
                        </p>
                    </div>
                    @if(!empty($catatanPendingCount) && $catatanPendingCount > 0)
                        <span style="display:inline-block; padding:4px 12px; background:#fef3c7; color:#b45309; border-radius:20px; font-weight:700; font-size:0.82rem; border:1px solid #fde68a;">
                            {{ $catatanPendingCount }} Catatan Menunggu Tindak Lanjut
                        </span>
                    @endif
                </div>

                @if($catatanList->isNotEmpty())
                    @php
                        $catatanTotalCount = $catatanList->count();
                        $catatanSelesaiCount = $catatanList->where('status', 'Selesai')->count();
                        $catatanAktifCount = $catatanTotalCount - $catatanSelesaiCount;
                    @endphp
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px; background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:10px 14px;">
                        <div style="display:flex; align-items:center; flex-wrap:wrap; gap:8px;">
                            <button type="button" class="catatan-filter-btn active" data-filter="all" onclick="setCatatanFilter('all', this)"
                                    style="padding:6px 13px; border-radius:7px; font-size:0.82rem; font-weight:700; cursor:pointer; border:1px solid #0860be; background:#0860be; color:#ffffff;">
                                Semua ({{ $catatanTotalCount }})
                            </button>
                            <button type="button" class="catatan-filter-btn" data-filter="aktif" onclick="setCatatanFilter('aktif', this)"
                                    style="padding:6px 13px; border-radius:7px; font-size:0.82rem; font-weight:700; cursor:pointer; border:1px solid #cbd5e1; background:#ffffff; color:#475569;">
                                Perlu Tindak Lanjut ({{ $catatanAktifCount }})
                            </button>
                            <button type="button" class="catatan-filter-btn" data-filter="selesai" onclick="setCatatanFilter('selesai', this)"
                                    style="padding:6px 13px; border-radius:7px; font-size:0.82rem; font-weight:700; cursor:pointer; border:1px solid #cbd5e1; background:#ffffff; color:#475569;">
                                Selesai ({{ $catatanSelesaiCount }})
                            </button>
                        </div>
                        <span id="catatanPageSummary" style="font-size:0.82rem; color:#64748b; font-weight:600;"></span>
                    </div>
                @endif

                @forelse($catatanList as $c)
                    <div class="table-card prodi-catatan-item" data-catatan-group="{{ $c->status === 'Selesai' ? 'selesai' : 'aktif' }}" style="margin-bottom:20px; padding:20px; border-radius:10px; border:1px solid #e2e8f0; background:#ffffff;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:8px; margin-bottom:12px; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
                            <div>
                                <span style="display:inline-block; font-size:0.75rem; font-weight:700; padding:2px 8px; border-radius:4px; background:#f1f5f9; color:#334155; border:1px solid #cbd5e1; margin-bottom:6px;">
                                    {{ $c->kategori }}
                                </span>
                                <h3 style="margin:0; font-size:1.05rem; color:#0f172a; font-weight:700;">{{ $c->judul }}</h3>
                                <p style="margin:2px 0 0; font-size:0.8rem; color:#64748b;">
                                    Dikirim oleh: <strong>{{ $c->pengirim->nama ?? 'Admin Jurusan' }}</strong> pada {{ $c->created_at->format('d/m/Y H:i') }} WIB
                                </p>
                            </div>
                            <div>
                                @php
                                    $stColor = match($c->status) {
                                        'Menunggu tanggapan' => 'background:#fef3c7; color:#b45309; border:1px solid #fde68a;',
                                        'Sedang ditinjau' => 'background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;',
                                        'Ditanggapi' => 'background:#f3e8ff; color:#7e22ce; border:1px solid #e9d5ff;',
                                        'Selesai' => 'background:#dcfce7; color:#15803d; border:1px solid #bbf7d0;',
                                        default => '',
                                    };
                                @endphp
                                <span style="display:inline-block; font-size:0.8rem; padding:4px 10px; border-radius:12px; font-weight:700; {{ $stColor }}">
                                    {{ $c->status }}
                                </span>
                            </div>
                        </div>

                        {{-- Isi Rekomendasi Jurusan --}}
                        <div style="background:#f8fafc; border-left:4px solid #0860be; padding:12px 14px; border-radius:0 6px 6px 0; margin-bottom:14px;">
                            <strong style="display:block; font-size:0.82rem; color:#0860be; margin-bottom:4px; text-transform:uppercase;">Catatan & Rekomendasi Jurusan:</strong>
                            <p style="margin:0; font-size:0.9rem; color:#1e293b; line-height:1.5;">{{ $c->catatan_rekomendasi }}</p>
                            @if($c->jadwal)
                                <div style="margin-top:8px; font-size:0.8rem; color:#475569;">
                                    <strong>Jadwal Terkait:</strong> {{ $c->jadwal->rombel->mataKuliah->nama_mk ?? '-' }} ({{ $c->jadwal->kelas_label }}) &middot; {{ $c->jadwal->hari }}, {{ substr($c->jadwal->jam_mulai,0,5) }}-{{ substr($c->jadwal->jam_selesai,0,5) }} &middot; Dosen: {{ $c->jadwal->dosen->nama ?? '-' }}
                                </div>
                            @endif
                        </div>

                        {{-- Form Tanggapan Admin Prodi --}}
                        <div class="catatan-form-box">
                            <h4 class="catatan-form-title">
                                {{ $c->tanggapan_prodi ? 'Perbarui Tanggapan / Status Catatan:' : 'Beri Tanggapan / Tindak Lanjut:' }}
                            </h4>
                            <form action="{{ route('prodi.evaluasi.tanggapi', ['catatan' => $c->id]) }}" method="POST" style="margin:0;">
                                @csrf
                                <textarea name="tanggapan_prodi" class="catatan-textarea" rows="3" placeholder="Tuliskan tindak lanjut perbaikan atau penjelasan klarifikasi..." required>{{ $c->tanggapan_prodi }}</textarea>
                                <div class="catatan-form-footer">
                                    <div class="catatan-status-group">
                                        <label class="catatan-status-label">Ubah Status:</label>
                                        <select name="status" class="catatan-select">
                                            <option value="Sedang ditinjau" {{ $c->status === 'Sedang ditinjau' ? 'selected' : '' }}>Sedang ditinjau</option>
                                            <option value="Ditanggapi" {{ $c->status === 'Ditanggapi' ? 'selected' : '' }}>Ditanggapi</option>
                                            <option value="Selesai" {{ $c->status === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn-primary" style="display:inline-flex; align-items:center; justify-content:center; height:38px; font-size:0.86rem; font-weight:600; padding:0 18px; border-radius:8px; cursor:pointer;">
                                        {{ $c->tanggapan_prodi ? 'Perbarui Tanggapan' : 'Kirim Tanggapan' }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="table-card" style="text-align:center; padding:40px 20px; border-style:dashed; border-color:#cbd5e1; background:#f8fafc; border-radius:10px;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5" style="margin:0 auto 10px;">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <h4 style="margin:0 0 4px; color:#475569;">Belum Ada Catatan Evaluasi dari Jurusan</h4>
                        <p style="margin:0; font-size:0.88rem; color:#64748b;">
                            Jadwal Anda saat ini tidak memiliki catatan atau rekomendasi evaluasi dari Admin Jurusan.
                        </p>
                    </div>
                @endforelse

                @if($catatanList->isNotEmpty())
                    <div id="catatanFilterEmpty" class="table-card" style="display:none; text-align:center; padding:32px 20px; border-style:dashed; border-color:#cbd5e1; background:#f8fafc; border-radius:10px; margin-bottom:20px;">
                        <h4 style="margin:0 0 4px; color:#475569;">Tidak Ada Catatan pada Filter Ini</h4>
                        <p style="margin:0; font-size:0.86rem; color:#64748b;">Pilih filter lain di atas untuk melihat daftar catatan.</p>
                    </div>
                    <div id="catatanPaginationBar" style="display:none; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-top:4px; padding:12px 16px; background:#ffffff; border:1px solid #e2e8f0; border-radius:10px;">
                        <span id="catatanPaginationInfo" style="font-size:0.83rem; color:#64748b; font-weight:600;"></span>
                        <div id="catatanPaginationButtons" style="display:flex; align-items:center; flex-wrap:wrap; gap:6px;"></div>
                    </div>
                @endif
            </div>
        </section>
    </main>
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

// Pagination & Filter Status Catatan Jurusan (3 catatan per halaman)
const CATATAN_PER_PAGE = 3;
let currentCatatanFilter = 'all';
let currentCatatanPage = 1;

function setCatatanFilter(filter, btnEl) {
    currentCatatanFilter = filter;
    currentCatatanPage = 1;

    document.querySelectorAll('.catatan-filter-btn').forEach(function (btn) {
        const isActive = btn === btnEl || btn.dataset.filter === filter;
        btn.classList.toggle('active', isActive);
        btn.style.background = isActive ? '#0860be' : '#ffffff';
        btn.style.color = isActive ? '#ffffff' : '#475569';
        btn.style.borderColor = isActive ? '#0860be' : '#cbd5e1';
    });

    renderCatatanPagination();
}

function goToCatatanPage(page) {
    currentCatatanPage = page;
    renderCatatanPagination();
    const section = document.getElementById('section-catatan');
    if (section) {
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function renderCatatanPagination() {
    const items = Array.from(document.querySelectorAll('.prodi-catatan-item'));
    if (items.length === 0) return;

    const matching = items.filter(function (el) {
        if (currentCatatanFilter === 'all') return true;
        return el.dataset.catatanGroup === currentCatatanFilter;
    });

    const totalMatching = matching.length;
    const totalPages = Math.max(1, Math.ceil(totalMatching / CATATAN_PER_PAGE));
    if (currentCatatanPage > totalPages) currentCatatanPage = totalPages;

    const startIdx = (currentCatatanPage - 1) * CATATAN_PER_PAGE;
    const endIdx = startIdx + CATATAN_PER_PAGE;

    items.forEach(function (el) {
        el.style.display = 'none';
    });

    matching.forEach(function (el, idx) {
        if (idx >= startIdx && idx < endIdx) {
            el.style.display = 'block';
        }
    });

    const emptyBox = document.getElementById('catatanFilterEmpty');
    if (emptyBox) {
        emptyBox.style.display = totalMatching === 0 ? 'block' : 'none';
    }

    const summaryEl = document.getElementById('catatanPageSummary');
    if (summaryEl) {
        if (totalMatching === 0) {
            summaryEl.textContent = '0 catatan';
        } else {
            const shownEnd = Math.min(endIdx, totalMatching);
            summaryEl.textContent = `Menampilkan ${startIdx + 1}-${shownEnd} dari ${totalMatching} catatan`;
        }
    }

    const barEl = document.getElementById('catatanPaginationBar');
    const infoEl = document.getElementById('catatanPaginationInfo');
    const btnsEl = document.getElementById('catatanPaginationButtons');
    if (!barEl || !infoEl || !btnsEl) return;

    if (totalMatching <= CATATAN_PER_PAGE) {
        barEl.style.display = 'none';
        return;
    }

    barEl.style.display = 'flex';
    infoEl.textContent = `Halaman ${currentCatatanPage} dari ${totalPages}`;
    btnsEl.innerHTML = '';

    const makeBtn = function (label, targetPage, disabled, active) {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = label;
        b.disabled = disabled;
        b.style.cssText = 'padding:6px 12px; border-radius:7px; font-size:0.82rem; font-weight:600; border:1px solid '
            + (active ? '#0860be' : '#cbd5e1') + '; background:'
            + (active ? '#0860be' : (disabled ? '#f8fafc' : '#ffffff')) + '; color:'
            + (active ? '#ffffff' : (disabled ? '#94a3b8' : '#334155')) + '; cursor:'
            + (disabled ? 'not-allowed' : 'pointer') + ';';
        if (!disabled && !active) {
            b.addEventListener('click', function () {
                goToCatatanPage(targetPage);
            });
        }
        return b;
    };

    btnsEl.appendChild(makeBtn('‹ Sebelumnya', currentCatatanPage - 1, currentCatatanPage === 1, false));
    for (let p = 1; p <= totalPages; p++) {
        btnsEl.appendChild(makeBtn(String(p), p, false, p === currentCatatanPage));
    }
    btnsEl.appendChild(makeBtn('Berikutnya ›', currentCatatanPage + 1, currentCatatanPage === totalPages, false));
}

window.addEventListener('DOMContentLoaded', renderCatatanPagination);
</script>
@endsection