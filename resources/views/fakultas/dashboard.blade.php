@extends('layouts.app')

@section('title', 'APJAD - Dashboard Fakultas')

@section('content')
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

            <div style="margin-bottom:24px;">
                <h1 class="page-title" style="margin-bottom:4px;">Dashboard Fakultas</h1>
                <p style="color:#64748b; font-size:14px; margin:0;">
                    {{ $faculty->nama ?? 'Fakultas Teknik dan Teknologi Kemaritiman' }} ({{ $faculty->kode ?? 'FTTK' }}) — Pengelolaan MKWU, MKWF, Auditorium, Data Dosen, dan Penjadwalan Kuliah Bebas Bentrok
                </p>
            </div>

            {{-- 4 KPI Cards Fokus Fakultas --}}
            <div class="stats-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap:16px; margin-bottom:28px;">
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
                    </div>
                </a>
            </div>

            {{-- Sinkronisasi Jadwal Terjadwal (Hidden agar UI minimalis & seragam sesuai instruksi) --}}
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


