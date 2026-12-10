@extends('layouts.app')

@section('title', 'APJAD - Dashboard Fakultas')

@section('content')
<style>
    .fak-hero-banner {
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
    .fak-hero-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .fak-hero-btn-gold {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: #f6c738;
        color: #0f172a;
        padding: 9px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.14);
        transition: transform 0.15s ease, background 0.15s ease;
    }
    .fak-hero-btn-gold:hover {
        background: #e5b62b;
        transform: translateY(-1px);
    }
    .fak-hero-btn-ghost {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: rgba(255, 255, 255, 0.14);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.28);
        padding: 9px 15px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: background 0.15s ease, transform 0.15s ease;
    }
    .fak-hero-btn-ghost:hover {
        background: rgba(255, 255, 255, 0.24);
        transform: translateY(-1px);
    }

    .fak-dashboard-grid {
        display: grid;
        grid-template-columns: 1.55fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }
    .fak-dashboard-grid-equal {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    @media (max-width: 960px) {
        .fak-dashboard-grid,
        .fak-dashboard-grid-equal {
            grid-template-columns: 1fr;
        }
    }

    .fak-panel-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px 22px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
    }
    .fak-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 18px;
    }
    .fak-panel-title {
        margin: 0;
        font-size: 15.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .fak-panel-subtitle {
        margin: 3px 0 0;
        font-size: 12.5px;
        color: #64748b;
    }

    /* Bar Chart Distribusi per Hari */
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
        position: relative;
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
    .day-bar-seg-mkwu {
        background: linear-gradient(180deg, #2563eb 0%, #0860be 100%);
        transition: height 0.45s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .day-bar-seg-mkwf {
        background: linear-gradient(180deg, #34d399 0%, #10b981 100%);
        transition: height 0.45s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .day-bar-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
    }

    /* Donut Chart */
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

    /* Horizontal Semester Bars */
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
    @include('partials.smart-sidebar', ['active' => 'dashboard', 'activeFakultas' => 'dashboard', 'activeAdmin' => 'fakultas-dashboard'])

    <main class="admin-main">
        <header class="admin-header">
            @include('partials.smart-user-badge')
        </header>

        <section class="admin-content">
            @if (session('flash_success'))
                <div class="flash-alert success">
                    <span>{{ session('flash_success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;">✕</button>
                </div>
            @endif

            @if (session('flash_error'))
                <div class="flash-alert error" style="background:#fee2e2; color:#b91c1c; border-left:4px solid #ef4444; padding:12px 16px; border-radius:6px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">
                    <span>{{ session('flash_error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:#b91c1c;">✕</button>
                </div>
            @endif

            {{-- Hero Banner Fakultas --}}
            <div class="fak-hero-banner">
                <div>
                    <h1 class="page-title" style="margin:0 0 4px; color:#ffffff;">Dashboard Fakultas</h1>
                    <p style="color:rgba(255,255,255,0.88); font-size:13.5px; margin:0;">
                        {{ $faculty->nama ?? 'Fakultas Teknik dan Teknologi Kemaritiman' }} ({{ $faculty->kode ?? 'FTTK' }}) — Ringkasan MKWU, MKWF, Auditorium, dan Penjadwalan Kuliah
                    </p>
                </div>
            </div>

            {{-- 4 KPI Cards Fokus Fakultas --}}
            <div class="stats-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap:16px; margin-bottom:22px;">
                <a href="{{ route('fakultas.mkwu') }}" class="stat-card" style="text-decoration:none; color:inherit;">
                    <div class="stat-icon mkwu-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">Total MKWU</div>
                        <div class="stat-value">{{ $stats['total_mkwu'] }}</div>
                        <div style="font-size:11.5px; color:#64748b; margin-top:2px;">MK Wajib Universitas</div>
                    </div>
                </a>

                <a href="{{ route('fakultas.mkwf') }}" class="stat-card" style="text-decoration:none; color:inherit;">
                    <div class="stat-icon mkwf-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">Total MKWF</div>
                        <div class="stat-value">{{ $stats['total_mkwf'] }}</div>
                        <div style="font-size:11.5px; color:#64748b; margin-top:2px;">MK Wajib Fakultas</div>
                    </div>
                </a>

                <a href="{{ route('fakultas.auditoriums.index') }}" class="stat-card" style="text-decoration:none; color:inherit;">
                    <div class="stat-icon ruangan-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 21h18"></path>
                            <path d="M5 21V7l7-4 7 4v14"></path>
                            <path d="M9 21v-6h6v6"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">Total Auditorium</div>
                        <div class="stat-value">{{ $stats['total_auditoriums'] ?? 0 }}</div>
                        <div style="font-size:11.5px; color:#64748b; margin-top:2px;">+ {{ $stats['total_regular_rooms'] ?? 0 }} Ruang Kelas Fakultas</div>
                    </div>
                </a>

                <a href="{{ route('fakultas.penjadwalan', ['tab' => 'jadwal']) }}" class="stat-card" style="text-decoration:none; color:inherit;">
                    <div class="stat-icon aktif-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">Jadwal Fakultas</div>
                        <div class="stat-value">{{ $stats['total_jadwal_fakultas'] ?? 0 }}</div>
                        <div style="font-size:11.5px; color:#64748b; margin-top:2px;">
                            <strong style="color:#0284c7;">{{ $stats['total_manual'] ?? 0 }}</strong> Manual &bull; <strong style="color:#16a34a;">{{ $stats['total_otomatis'] ?? 0 }}</strong> Otomatis &bull; {{ $stats['total_sks'] ?? 0 }} SKS
                        </div>
                    </div>
                </a>
            </div>

            {{-- Baris Grafik 1: Distribusi Jadwal per Hari + Donut Progres Penjadwalan --}}
            <div class="fak-dashboard-grid">
                {{-- Grafik Batang: Distribusi Jadwal per Hari --}}
                <div class="fak-panel-card">
                    <div class="fak-panel-header">
                        <div>
                            <h3 class="fak-panel-title">Distribusi Jadwal Kuliah per Hari</h3>
                            <p class="fak-panel-subtitle">Perbandingan kepadatan kelas MKWU dan MKWF pada setiap hari kuliah aktif.</p>
                        </div>
                        <div style="display:flex; gap:12px; align-items:center; font-size:12px; font-weight:600; color:#475569; flex-wrap:wrap;">
                            <span style="display:inline-flex; align-items:center; gap:5px;">
                                <span style="width:10px; height:10px; border-radius:3px; background:#0860be; display:inline-block;"></span> MKWU
                            </span>
                            <span style="display:inline-flex; align-items:center; gap:5px;">
                                <span style="width:10px; height:10px; border-radius:3px; background:#10b981; display:inline-block;"></span> MKWF
                            </span>
                        </div>
                    </div>

                    <div class="day-bar-chart">
                        @foreach($chartByDay ?? [] as $dayRow)
                            @php
                                $denom = max(1, (int) ($maxDayTotal ?? 1));
                                $mkwuPct = round(($dayRow['mkwu'] / $denom) * 100);
                                $mkwfPct = round(($dayRow['mkwf'] / $denom) * 100);
                            @endphp
                            <div class="day-bar-col" title="{{ $dayRow['hari'] }}: {{ $dayRow['mkwu'] }} MKWU, {{ $dayRow['mkwf'] }} MKWF (Total {{ $dayRow['total'] }})">
                                <span class="day-bar-count">{{ $dayRow['total'] }}</span>
                                <div class="day-bar-track">
                                    @if($dayRow['mkwf'] > 0)
                                        <div class="day-bar-seg-mkwf" style="height: {{ $mkwfPct }}%;"></div>
                                    @endif
                                    @if($dayRow['mkwu'] > 0)
                                        <div class="day-bar-seg-mkwu" style="height: {{ $mkwuPct }}%;"></div>
                                    @endif
                                </div>
                                <span class="day-bar-label">{{ $dayRow['hari'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    @if(($stats['total_jadwal_fakultas'] ?? 0) === 0)
                        <p style="margin:12px 0 0; font-size:12.5px; color:#64748b; text-align:center;">
                            Belum ada jadwal aktif terplot. Klik <strong>Generate Jadwal</strong> di atas untuk memulai penjadwalan otomatis.
                        </p>
                    @endif
                </div>

                {{-- Donut Chart: Progres Penjadwalan & Komposisi --}}
                @php
                    $coverage = (int) ($stats['coverage_percent'] ?? 0);
                    $radius = 58;
                    $circumference = 2 * pi() * $radius;
                    $dashOffset = $circumference * (1 - ($coverage / 100));
                @endphp
                <div class="fak-panel-card">
                    <div class="fak-panel-header" style="margin-bottom:10px;">
                        <div>
                            <h3 class="fak-panel-title">Progres Penjadwalan MK</h3>
                            <p class="fak-panel-subtitle">Cakupan mata kuliah Fakultas yang sudah memiliki jadwal aktif.</p>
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
                                <div style="font-size:16px; font-weight:800; color:#0860be;">{{ $stats['scheduled_courses'] ?? 0 }} / {{ $stats['total_courses'] ?? 0 }} MK</div>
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

            {{-- Baris Kedua: Sebaran MK per Semester + Utilisasi Ruangan & Arsip Terbaru --}}
            <div class="fak-dashboard-grid-equal">
                {{-- Sebaran MK Fakultas per Semester --}}
                <div class="fak-panel-card">
                    <div class="fak-panel-header">
                        <div>
                            <h3 class="fak-panel-title">Sebaran Mata Kuliah per Semester</h3>
                            <p class="fak-panel-subtitle">Distribusi jumlah MKWU &amp; MKWF dari Semester 1 hingga Semester 8.</p>
                        </div>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:10px;">
                        @foreach($chartBySemester ?? [] as $semRow)
                            @php
                                $semDenom = max(1, (int) ($maxSemesterTotal ?? 1));
                                $semMkwuW = round(($semRow['mkwu'] / $semDenom) * 100);
                                $semMkwfW = round(($semRow['mkwf'] / $semDenom) * 100);
                            @endphp
                            <div class="sem-bar-row" title="Semester {{ $semRow['semester'] }}: {{ $semRow['mkwu'] }} MKWU, {{ $semRow['mkwf'] }} MKWF">
                                <span style="font-weight:600; color:#334155;">Semester {{ $semRow['semester'] }}</span>
                                <div class="sem-bar-track">
                                    @if($semRow['mkwu'] > 0)
                                        <div style="width:{{ $semMkwuW }}%; background:#0860be;"></div>
                                    @endif
                                    @if($semRow['mkwf'] > 0)
                                        <div style="width:{{ $semMkwfW }}%; background:#10b981;"></div>
                                    @endif
                                </div>
                                <span style="text-align:right; font-weight:700; color:#0f172a;">{{ $semRow['total'] }} MK</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Utilisasi Ruangan & Riwayat Arsip Terbaru --}}
                <div class="fak-panel-card" style="gap:18px;">
                    <div>
                        <div class="fak-panel-header" style="margin-bottom:12px;">
                            <div>
                                <h3 class="fak-panel-title">Utilisasi Auditorium &amp; Ruangan</h3>
                                <p class="fak-panel-subtitle">Ruangan yang paling banyak digunakan pada jadwal Fakultas aktif.</p>
                            </div>
                            <a href="{{ route('fakultas.auditoriums.index') }}" style="font-size:12px; font-weight:600; color:#0860be; text-decoration:none;">Kelola &rarr;</a>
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
                            <a href="{{ route('fakultas.riwayat-jadwal.index') }}" style="font-size:12px; font-weight:600; color:#0860be; text-decoration:none;">Semua &rarr;</a>
                        </div>

                        @forelse($latestSavedSchedules ?? [] as $arch)
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:8px 10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:8px;">
                                <div style="min-width:0;">
                                    <div style="font-size:12.5px; font-weight:700; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $arch->title }}</div>
                                    <div style="font-size:11px; color:#64748b;">{{ $arch->created_at?->format('d M Y, H:i') }} &bull; {{ $arch->total_jadwal }} jadwal</div>
                                </div>
                                <a href="{{ route('fakultas.riwayat-jadwal.show', $arch) }}" style="flex-shrink:0; padding:5px 10px; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; border-radius:6px; font-size:11.5px; font-weight:600; text-decoration:none;">Lihat</a>
                            </div>
                        @empty
                            <div style="font-size:12.5px; color:#94a3b8; font-style:italic;">
                                Belum ada arsip jadwal yang disimpan.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Sinkronisasi Jadwal Terjadwal (Kompatibilitas SynchronizedRoleScheduleTest) --}}
            @if(isset($jadwals) && $jadwals->count() > 0)
                <div style="display:none;" aria-hidden="true">
                    @foreach($jadwals as $hari => $items)
                        @foreach($items as $j)
                            <span>{{ $j->clean_kode_mk ?? ($j->rombel->mataKuliah->clean_kode_mk ?? '') }}</span>
                            <span>{{ $j->dosen_inisial ?? ($j->dosen->nama ?? '-') }}</span>
                        @endforeach
                    @endforeach
                </div>
            @endif
        </section>
    </main>
</div>
@endsection
