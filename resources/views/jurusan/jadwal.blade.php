@extends('layouts.app')

@section('title', 'APJAD - Monitoring Jadwal Jurusan')

@section('content')
<div class="admin-layout">
    @include('partials.smart-sidebar', ['active' => 'jadwal', 'activeFakultas' => 'jadwal', 'activeAdmin' => 'jurusan-jadwal'])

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

            @php
                $prodiSemesterKeys = $jadwalsProdiPerSemester->keys()->values()->all();
                $fakultasSemesterKeys = $jadwalsFakultasPerSemester->keys()->values()->all();

                $initialProdiSem = (int) (
                    $activeTab === 'prodi' && request('sem') && in_array((int) request('sem'), $prodiSemesterKeys, true)
                        ? request('sem')
                        : ($prodiSemesterKeys[0] ?? 1)
                );
                $initialFakultasSem = (int) (
                    $activeTab === 'fakultas' && request('sem') && in_array((int) request('sem'), $fakultasSemesterKeys, true)
                        ? request('sem')
                        : ($fakultasSemesterKeys[0] ?? 1)
                );
            @endphp

            <style>
                .penjadwalan-tab-navbar {
                    display: flex;
                    gap: 6px;
                    border-bottom: 2px solid #e2e8f0;
                    margin-bottom: 22px;
                }
                .penjadwalan-tab-btn {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    padding: 12px 20px;
                    background: transparent;
                    border: none;
                    border-bottom: 3px solid transparent;
                    margin-bottom: -2px;
                    font-size: 14px;
                    font-weight: 700;
                    color: #64748b;
                    cursor: pointer;
                    border-radius: 8px 8px 0 0;
                    transition: color 0.15s ease, border-color 0.15s ease, background 0.15s ease;
                }
                .penjadwalan-tab-btn:hover {
                    color: #0f172a;
                    background: #f8fafc;
                }
                .penjadwalan-tab-btn.active {
                    color: #0860be;
                    border-bottom-color: #0860be;
                    background: #eff6ff;
                }
                .semester-pagination-bar {
                    padding: 14px 20px;
                    background: #f8fafc;
                    border-bottom: 1px solid #e2e8f0;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    flex-wrap: wrap;
                    gap: 12px;
                }
                .semester-page-pills {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 8px;
                    align-items: center;
                }
                .semester-page-btn {
                    padding: 7px 14px;
                    border-radius: 20px;
                    border: 1.5px solid #cbd5e1;
                    background: #ffffff;
                    color: #334155;
                    font-size: 12.5px;
                    font-weight: 700;
                    cursor: pointer;
                    transition: all 0.15s ease;
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                }
                .semester-page-btn:hover {
                    border-color: #93c5fd;
                    background: #eff6ff;
                    color: #1d4ed8;
                }
                .semester-page-btn.active {
                    background: #2563eb;
                    border-color: #2563eb;
                    color: #ffffff;
                    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
                }
                .schedule-board-wrapper {
                    background: #fff;
                    border: 1px solid #e2e8f0;
                    border-radius: 12px;
                    overflow: hidden;
                    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
                }
                .schedule-board-header {
                    padding: 18px 22px;
                    border-bottom: 1px solid #e2e8f0;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    flex-wrap: wrap;
                    gap: 10px;
                    background: #ffffff;
                }
                .schedule-board-grid {
                    background: #f8fafc;
                    padding: 20px;
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
                    gap: 18px;
                    align-items: start;
                }
                .schedule-day-col-title {
                    font-size: 14px;
                    font-weight: 700;
                    color: #334155;
                    margin: 0 0 10px 2px;
                }
                .schedule-day-cards {
                    display: flex;
                    flex-direction: column;
                    gap: 12px;
                }
                .schedule-empty-card {
                    background: #ffffff;
                    border: 1px solid #e2e8f0;
                    border-radius: 8px;
                    padding: 18px 16px;
                    color: #64748b;
                    font-size: 13px;
                }
                .schedule-item-card {
                    background: #ffffff;
                    border: 1px solid #e2e8f0;
                    border-radius: 8px;
                    padding: 16px;
                    cursor: pointer;
                    transition: background 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease, transform 0.12s ease;
                    text-align: left;
                }
                .schedule-item-card:hover {
                    background: #dbeafe;
                    border-color: #93c5fd;
                    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.12);
                    transform: translateY(-1px);
                }
                .schedule-item-title {
                    font-size: 14px;
                    font-weight: 700;
                    color: #0f172a;
                    margin: 0 0 4px 0;
                    line-height: 1.35;
                }
                .schedule-item-code {
                    font-size: 11.5px;
                    color: #64748b;
                    font-weight: 600;
                    margin-bottom: 12px;
                    display: flex;
                    align-items: center;
                    gap: 6px;
                    flex-wrap: wrap;
                }
                .schedule-item-meta {
                    display: flex;
                    flex-direction: column;
                    gap: 7px;
                    font-size: 12.5px;
                    color: #475569;
                }
                .schedule-item-meta-row {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                }
                .view-mode-switcher {
                    display: inline-flex;
                    align-items: center;
                    background: #f1f5f9;
                    border: 1px solid #cbd5e1;
                    border-radius: 8px;
                    padding: 3px;
                    gap: 3px;
                }
                .view-mode-btn {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    padding: 6px 12px;
                    border: none;
                    border-radius: 6px;
                    background: transparent;
                    color: #475569;
                    font-size: 12.5px;
                    font-weight: 600;
                    cursor: pointer;
                    transition: all 0.15s ease;
                }
                .view-mode-btn:hover {
                    color: #0f172a;
                }
                .view-mode-btn.active {
                    background: #2563eb;
                    color: #ffffff;
                    box-shadow: 0 1px 4px rgba(37, 99, 235, 0.25);
                }
                .schedule-day-table-card {
                    background: #ffffff;
                    border: 1px solid #e2e8f0;
                    border-radius: 10px;
                    overflow: hidden;
                    margin-bottom: 18px;
                    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
                }
                .schedule-day-table-card:last-child {
                    margin-bottom: 0;
                }
                .schedule-day-table-header {
                    padding: 11px 16px;
                    background: #f8fafc;
                    border-bottom: 1px solid #e2e8f0;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    gap: 10px;
                }
                .schedule-day-table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 12.5px;
                }
                .schedule-day-table th {
                    padding: 10px 12px;
                    background: #f8fafc;
                    color: #475569;
                    font-size: 11px;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.3px;
                    text-align: left;
                    border-bottom: 1px solid #e2e8f0;
                    white-space: nowrap;
                }
                .schedule-day-table td {
                    padding: 11px 12px;
                    border-bottom: 1px solid #f1f5f9;
                    color: #334155;
                    vertical-align: top;
                }
                .schedule-day-table tbody tr.schedule-table-row {
                    transition: background 0.15s ease;
                }
                .schedule-day-table tbody tr.schedule-table-row:hover {
                    background: #eff6ff;
                }
                .schedule-day-table tbody tr:last-child td {
                    border-bottom: none;
                }
                .jur-export-dropdown {
                    position: relative;
                    display: inline-block;
                }
                .jur-export-menu {
                    display: none;
                    position: absolute;
                    right: 0;
                    top: calc(100% + 6px);
                    min-width: 220px;
                    background: #ffffff;
                    border: 1px solid #e2e8f0;
                    border-radius: 10px;
                    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
                    padding: 6px;
                    z-index: 60;
                    flex-direction: column;
                    gap: 2px;
                }
                .jur-export-menu.show {
                    display: flex;
                }
                .jur-export-item {
                    display: flex;
                    align-items: center;
                    gap: 9px;
                    width: 100%;
                    padding: 9px 11px;
                    border: none;
                    background: transparent;
                    color: #1e293b;
                    font-size: 13px;
                    font-weight: 600;
                    text-align: left;
                    border-radius: 7px;
                    cursor: pointer;
                    text-decoration: none;
                    transition: background 0.14s ease, color 0.14s ease;
                }
                .jur-export-item:hover {
                    background: #eff6ff;
                    color: #0860be;
                }
                @media print {
                    .admin-sidebar,
                    .admin-header,
                    .jur-no-print,
                    .penjadwalan-tab-navbar,
                    .semester-pagination-bar,
                    .view-mode-switcher,
                    .modal-backdrop,
                    form.filter-form {
                        display: none !important;
                    }
                    .admin-main {
                        margin-left: 0 !important;
                        width: 100% !important;
                    }
                    .admin-content {
                        padding: 0 !important;
                    }
                }
            </style>

            @php
                $initialViewMode = request('view') === 'table' ? 'table' : 'card';
            @endphp

            <div style="margin-bottom: 18px; display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px;">
                <div>
                    <h1 class="page-title" style="margin-bottom: 4px;">Monitoring Jadwal Kuliah Jurusan</h1>
                    <p style="color: #64748b; font-size: 0.95rem; margin: 0;">
                        Pantau 2 hasil penjadwalan resmi — <strong>Jadwal Prodi</strong> di bawah {{ $jurusan->nama }} dan <strong>Jadwal Fakultas (MKWU &amp; MKWF)</strong> per semester.
                    </p>
                </div>

                {{-- Tombol Export Dropdown Terpadu --}}
                <div class="jur-export-dropdown jur-no-print">
                    <button type="button" id="btnJurusanExportToggle" onclick="toggleJurusanExportMenu(event)" style="display:inline-flex; align-items:center; gap:8px; background:#0860be; color:#ffffff; border:none; padding:9px 16px; border-radius:8px; font-weight:700; font-size:13px; cursor:pointer; box-shadow:0 2px 8px rgba(8,96,190,0.22);">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span>Export</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>

                    <div id="jurusanExportMenu" class="jur-export-menu">
                        <button type="button" class="jur-export-item" onclick="triggerJurusanExport('xlsx', 'active')">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                            <span>Excel — Tab Aktif (.xlsx)</span>
                        </button>
                        <button type="button" class="jur-export-item" onclick="triggerJurusanExport('csv', 'active')">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                            <span>CSV — Tab Aktif (.csv)</span>
                        </button>
                        <button type="button" class="jur-export-item" onclick="triggerJurusanExport('xlsx', 'semua')">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>
                            <span>Excel — Gabungan Prodi &amp; Fakultas</span>
                        </button>
                        <div style="height:1px; background:#f1f5f9; margin:3px 0;"></div>
                        <button type="button" class="jur-export-item" onclick="closeJurusanExportMenu(); window.print();">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#475569" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                            <span>Cetak / Simpan PDF</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Alert Bentrok Dosen jika ditemukan --}}
            @if (!empty($conflicts))
                <div style="background:#fffbeb; border:1px solid #fde68a; border-left:5px solid #f59e0b; padding:16px 20px; border-radius:8px; margin-bottom:20px;">
                    <div style="display:flex; align-items:flex-start; gap:12px;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                        <div style="width:100%;">
                            <h4 style="margin:0 0 6px; font-size:1rem; color:#92400e; font-weight:700;">
                                Terdeteksi {{ count($conflicts) }} Indikasi Jadwal Bentrok Dosen
                            </h4>
                            <ul style="margin:0; padding-left:18px; font-size:0.875rem; color:#b45309;">
                                @foreach($conflicts as $c)
                                    <li style="margin-bottom:5px;">
                                        {{ $c['pesan'] }}
                                        <button type="button"
                                            class="btn-beri-catatan"
                                            style="margin-left:8px; padding:2px 9px; font-size:0.75rem; font-weight:600; background:#f59e0b; color:#fff; border:none; border-radius:4px; cursor:pointer;"
                                            onclick="openCatatanModal({{ $c['jadwal_1']->id }}, {{ $c['prodi_1_id'] }}, '{{ addslashes($c['jadwal_1']->rombel->mataKuliah->nama_mk ?? 'MK') }} ({{ $c['jadwal_1']->kelas_label }})', '{{ addslashes($c['dosen']->nama ?? 'Dosen') }}', '{{ $c['jadwal_1']->hari }}', '{{ substr($c['jadwal_1']->jam_mulai, 0, 5) }} - {{ substr($c['jadwal_1']->jam_selesai, 0, 5) }}', 'Dugaan bentrok dosen', '{{ addslashes($c['pesan']) }}')">
                                            Beri Catatan ke Prodi
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Navbar 2 Halaman Jadwal: Jadwal Prodi | Jadwal Fakultas (MKWU & MKWF) --}}
            <div class="penjadwalan-tab-navbar">
                <button type="button" id="tabBtnProdi" class="penjadwalan-tab-btn {{ $activeTab === 'prodi' ? 'active' : '' }}" onclick="switchJurusanJadwalTab('prodi')">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <span>Jadwal Prodi</span>
                    <span style="background:#dbeafe; color:#1d4ed8; font-size:11px; font-weight:700; padding:1px 8px; border-radius:12px;">{{ $jadwalsProdi->count() }}</span>
                </button>

                <button type="button" id="tabBtnFakultas" class="penjadwalan-tab-btn {{ $activeTab === 'fakultas' ? 'active' : '' }}" onclick="switchJurusanJadwalTab('fakultas')">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                    </svg>
                    <span>Jadwal Fakultas (MKWU &amp; MKWF)</span>
                    <span style="background:#dbeafe; color:#1d4ed8; font-size:11px; font-weight:700; padding:1px 8px; border-radius:12px;">{{ $jadwalsFakultas->count() }}</span>
                </button>
            </div>

            {{-- ================================================================= --}}
            {{-- TAB 1: JADWAL PRODI (DI BAWAH JURUSAN)                            --}}
            {{-- ================================================================= --}}
            <div id="panel-jadwal-prodi" style="display:{{ $activeTab === 'prodi' ? 'block' : 'none' }};">
                <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:20px;">
                    <form action="{{ route('jurusan.jadwal') }}" method="GET" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
                        <input type="hidden" name="tab" value="prodi">
                        <input type="hidden" name="view" class="filter-view-mode-input" value="{{ $initialViewMode }}">

                        <select name="prodi_id" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="">Semua Program Studi</option>
                            @foreach($prodis as $p)
                                <option value="{{ $p->id }}" {{ (string) ($prodiFilters['prodi_id'] ?? '') === (string) $p->id ? 'selected' : '' }}>
                                    {{ $p->nama }}
                                </option>
                            @endforeach
                        </select>

                        <select name="hari" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="all">Semua Hari</option>
                            @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $h)
                                <option value="{{ $h }}" {{ ($prodiFilters['hari'] ?? '') === $h ? 'selected' : '' }}>{{ $h }}</option>
                            @endforeach
                        </select>

                        <select name="tipe_mk" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="">Semua Sifat MK</option>
                            <option value="Wajib" {{ ($prodiFilters['tipe_mk'] ?? '') === 'Wajib' ? 'selected' : '' }}>MK Wajib</option>
                            <option value="Pilihan" {{ ($prodiFilters['tipe_mk'] ?? '') === 'Pilihan' ? 'selected' : '' }}>MK Pilihan</option>
                        </select>

                        <select name="kelas" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="">Semua Kelas</option>
                            @foreach(($availableKelasProdi ?? collect()) as $kls)
                                <option value="{{ $kls }}" {{ strtoupper((string) ($prodiFilters['kelas'] ?? '')) === $kls ? 'selected' : '' }}>Kelas {{ $kls }}</option>
                            @endforeach
                        </select>

                        <select name="dosen_id" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; max-width:220px;">
                            <option value="all">Semua Dosen</option>
                            @foreach($dosens as $d)
                                <option value="{{ $d->id }}" {{ (string) ($prodiFilters['dosen_id'] ?? '') === (string) $d->id ? 'selected' : '' }}>
                                    {{ $d->nama }} ({{ $d->inisial ?? '-' }})
                                </option>
                            @endforeach
                        </select>

                        <input type="text" name="q" value="{{ $prodiFilters['q'] ?? '' }}" placeholder="Cari kode, MK, atau dosen..." style="flex:1; min-width:170px; padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">

                        <button type="submit" style="padding:8px 16px; background:#0f172a; color:#fff; border:none; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">Filter</button>
                        <a href="{{ route('jurusan.jadwal', ['tab' => 'prodi']) }}" style="padding:8px 14px; background:#f1f5f9; color:#475569; text-decoration:none; border-radius:6px; font-size:13px; font-weight:500;">Reset</a>
                    </form>
                </div>

                <div class="schedule-board-wrapper">
                    <div class="schedule-board-header">
                        <div>
                            <h2 style="margin:0; font-size:19px; font-weight:700; color:#1e293b;">
                                Jadwal Kuliah Program Studi — {{ $prodiMeta['judul'] ?? (date('Y').'/'.(date('Y')+1).' Ganjil') }}
                            </h2>
                            <span id="scheduleViewSubtitleProdi" style="font-size:12px; color:#64748b;">
                                @if($initialViewMode === 'table')
                                    Dipisahkan per semester dan per hari dalam bentuk tabel terurut jam untuk seluruh Prodi di bawah {{ $jurusan->nama }} (setiap kelas ditampilkan terpisah) — klik tombol Detail untuk melihat rincian atau memberi catatan evaluasi.
                                @else
                                    Dipisahkan per semester untuk seluruh Prodi di bawah {{ $jurusan->nama }}. MK dengan banyak kelas digabungkan — klik kartu untuk melihat perbandingan kelas, detail, atau memberi catatan evaluasi.
                                @endif
                            </span>
                        </div>
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <span style="font-size:12.5px; color:#64748b;">
                                Menampilkan <strong>{{ $jadwalsProdi->count() }}</strong> jadwal
                            </span>
                            <div class="view-mode-switcher" role="group" aria-label="Pilih mode tampilan jadwal prodi">
                                <button type="button" id="btnViewModeCardProdi" class="view-mode-btn {{ $initialViewMode === 'card' ? 'active' : '' }}" onclick="switchScheduleViewMode('card')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                                    <span>Mode Kartu</span>
                                </button>
                                <button type="button" id="btnViewModeTableProdi" class="view-mode-btn {{ $initialViewMode === 'table' ? 'active' : '' }}" onclick="switchScheduleViewMode('table')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                                    <span>Mode Tabel</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    @if($jadwalsProdiPerSemester->isNotEmpty())
                        <div class="semester-pagination-bar">
                            <div class="semester-page-pills">
                                <span style="font-size:12.5px; font-weight:700; color:#475569; margin-right:4px;">Halaman Semester:</span>
                                @foreach($jadwalsProdiPerSemester as $smtNum => $smtJadwals)
                                    <button type="button"
                                            class="semester-page-btn semester-page-btn-prodi {{ (int) $smtNum === $initialProdiSem ? 'active' : '' }}"
                                            data-sem-page="{{ $smtNum }}"
                                            onclick="showJurusanSemesterPage('prodi', {{ $smtNum }})">
                                        <span>Semester {{ $smtNum }}</span>
                                        <span style="background:rgba(15,23,42,0.12); padding:1px 7px; border-radius:10px; font-size:11px;">{{ $smtJadwals->count() }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        @foreach($jadwalsProdiPerSemester as $smtNum => $smtJadwals)
                            @php
                                $smtPerHari = $smtJadwals->groupBy('hari');
                                $smtTotalSks = $smtJadwals->sum(fn ($x) => $x->rombel->mataKuliah->sks ?? 0);
                                $isInitialSem = ((int) $smtNum === $initialProdiSem);

                                $buildProdiPayload = function ($j) use ($prodis) {
                                    $kodeMkRaw = $j->rombel->mataKuliah->kode_mk ?? '-';
                                    $kodeMkClean = preg_replace('/-[A-Z]$/', '', $kodeMkRaw);
                                    $namaMk = $j->rombel->mataKuliah->nama_mk ?? '-';
                                    $sks = $j->rombel->mataKuliah->sks ?? '-';
                                    $semesterMk = $j->rombel->mataKuliah->semester ?? '-';
                                    $kelas = $j->rombel->kelas ?? $j->rombel->nama ?? 'A';
                                    $kapasitas = $j->rombel->kapasitas ?? ($j->rombel->mataKuliah->kapasitas_per_kelas ?? 40);
                                    $dosenKetua = $j->dosen->nama ?? ($j->rombel->dosenPengampu->nama ?? 'Belum diatur');
                                    $anggota1 = $j->dosenAnggota1->nama ?? ($j->rombel->dosenAnggota1->nama ?? null);
                                    $anggota2 = $j->dosenAnggota2->nama ?? ($j->rombel->dosenAnggota2->nama ?? null);
                                    $anggota3 = $j->dosenAnggota3->nama ?? ($j->rombel->dosenAnggota3->nama ?? null);
                                    $ruangan = $j->ruangan->nama ?? ($j->ruangan->name ?? ($j->laboratory->name ?? '-'));
                                    $prodiName = $j->rombel->mataKuliah->prodi ?? 'Prodi';
                                    $prodiObj = $prodis->first(function ($p) use ($prodiName) {
                                        $clean = trim(preg_replace('/^(S1|D3|D4|S2)\s+/i', '', $p->nama));

                                        return str_contains(strtolower($p->nama), strtolower($prodiName))
                                            || str_contains(strtolower($prodiName), strtolower($clean));
                                    });
                                    $prodiId = $prodiObj->id ?? ($prodis->first()->id ?? 1);
                                    $waktuStr = substr($j->jam_mulai, 0, 5) . ' - ' . substr($j->jam_selesai, 0, 5);
                                    $catatanCount = $j->catatanEvaluasi->count();

                                    return [
                                        'id' => $j->id,
                                        'scope' => 'prodi',
                                        'prodi_id' => $prodiId,
                                        'prodi_nama' => $prodiName,
                                        'kode_mk' => $kodeMkClean,
                                        'nama_mk' => $namaMk,
                                        'sks' => $sks,
                                        'semester' => $semesterMk,
                                        'kelas' => $kelas,
                                        'kapasitas' => $kapasitas,
                                        'kategori' => $prodiName . ' (' . ($j->rombel->mataKuliah->tipe ?? 'Wajib') . ')',
                                        'hari' => $j->hari,
                                        'jam_mulai' => substr($j->jam_mulai, 0, 5),
                                        'jam_selesai' => substr($j->jam_selesai, 0, 5),
                                        'waktu' => $waktuStr,
                                        'ruangan' => $ruangan,
                                        'dosen_ketua' => $dosenKetua,
                                        'dosen_anggota_1' => $anggota1,
                                        'dosen_anggota_2' => $anggota2,
                                        'dosen_anggota_3' => $anggota3,
                                        'catatan_count' => $catatanCount,
                                        'is_manual' => (bool) $j->is_manual,
                                    ];
                                };

                                $resolveProdiGroupKey = function ($j) {
                                    $rawKode = trim((string) ($j->rombel->mataKuliah->kode_mk ?? ''));
                                    $cleanKode = preg_replace('/-[A-Z]$/', '', $rawKode);
                                    $nama = mb_strtolower(trim((string) ($j->rombel->mataKuliah->nama_mk ?? '-')));
                                    $prodiKey = mb_strtolower(trim((string) ($j->rombel->mataKuliah->prodi ?? 'prodi')));
                                    return ($cleanKode !== '' ? $cleanKode : $nama) . '|' . $nama . '|' . $prodiKey;
                                };

                                $allProdiMkInSemester = $smtJadwals->groupBy($resolveProdiGroupKey);
                            @endphp
                            <div class="semester-schedule-block semester-block-prodi" data-semester-block="{{ $smtNum }}" style="border-bottom:1px solid #e2e8f0; display:{{ $isInitialSem ? 'block' : 'none' }};">
                                <div style="padding:12px 20px; background:#eff6ff; border-bottom:1px solid #dbeafe; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <span style="background:#0860be; color:#fff; font-size:12px; font-weight:700; padding:3px 10px; border-radius:6px;">Semester {{ $smtNum }}</span>
                                        <span style="font-size:13px; font-weight:600; color:#1e3a8a;">Jadwal Prodi {{ $prodiMeta['judul'] ?? '' }}</span>
                                    </div>
                                    <span style="font-size:12px; font-weight:600; color:#475569;">
                                        {{ $smtJadwals->count() }} Jadwal &middot; {{ $smtTotalSks }} SKS
                                    </span>
                                </div>

                                <div class="schedule-board-grid schedule-view-card" style="display:{{ $initialViewMode === 'card' ? 'grid' : 'none' }};">
                                    @php
                                        $hariUrutanProdi = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6];
                                    @endphp
                                    @foreach($hariListProdi as $hariNama)
                                        @php
                                            $dayItems = $smtPerHari->get($hariNama, collect())
                                                ->sortBy(fn ($j) => [
                                                    substr((string) ($j->jam_mulai ?? '99:99'), 0, 5),
                                                    substr((string) ($j->jam_selesai ?? '99:99'), 0, 5),
                                                ])
                                                ->values();
                                            $groupedByMk = $dayItems->groupBy($resolveProdiGroupKey)
                                                ->sortBy(fn ($mkGroup) => [
                                                    substr((string) ($mkGroup->min('jam_mulai') ?? '99:99'), 0, 5),
                                                    substr((string) ($mkGroup->min('jam_selesai') ?? '99:99'), 0, 5),
                                                ]);
                                        @endphp
                                        <div>
                                            <h3 class="schedule-day-col-title">{{ $hariNama }}</h3>
                                            <div class="schedule-day-cards">
                                                @forelse($groupedByMk as $mkGroupKey => $mkGroup)
                                                    @php
                                                        $sortedGroup = $mkGroup->sortBy(fn ($j) => [
                                                            substr((string) ($j->jam_mulai ?? '99:99'), 0, 5),
                                                            substr((string) ($j->jam_selesai ?? '99:99'), 0, 5),
                                                            $j->rombel->kelas ?? $j->rombel->nama ?? 'A',
                                                        ])->values();
                                                        $groupPayloads = $sortedGroup->map($buildProdiPayload)->values()->all();
                                                        $firstPayload = $groupPayloads[0];
                                                        $classCount = count($groupPayloads);
                                                        $kelasList = array_column($groupPayloads, 'kelas');
                                                        $kelasLabel = implode(', ', $kelasList);
                                                        $totalCatatan = array_sum(array_column($groupPayloads, 'catatan_count'));

                                                        $otherDayClasses = $allProdiMkInSemester
                                                            ->get($mkGroupKey, collect())
                                                            ->filter(fn ($j) => $j->hari !== $hariNama)
                                                            ->sortBy(fn ($j) => [
                                                                $hariUrutanProdi[$j->hari] ?? 9,
                                                                substr((string) ($j->jam_mulai ?? '99:99'), 0, 5),
                                                                substr((string) ($j->jam_selesai ?? '99:99'), 0, 5),
                                                            ])
                                                            ->map($buildProdiPayload)
                                                            ->values()
                                                            ->all();
                                                    @endphp

                                                    @if($classCount > 1)
                                                        @php
                                                            $uniqueWaktu = array_values(array_unique(array_column($groupPayloads, 'waktu')));
                                                            $uniqueRuangan = array_values(array_unique(array_column($groupPayloads, 'ruangan')));
                                                            $uniqueDosen = array_values(array_unique(array_column($groupPayloads, 'dosen_ketua')));

                                                            $groupedPayload = [
                                                                'nama_mk' => $firstPayload['nama_mk'],
                                                                'kode_mk' => $firstPayload['kode_mk'],
                                                                'sks' => $firstPayload['sks'],
                                                                'semester' => $firstPayload['semester'],
                                                                'kategori' => $firstPayload['kategori'],
                                                                'hari' => $hariNama,
                                                                'total_kelas' => $classCount,
                                                                'classes' => $groupPayloads,
                                                                'other_day_classes' => $otherDayClasses,
                                                            ];
                                                        @endphp
                                                        <div class="schedule-item-card grouped-card"
                                                             data-group-payload="{{ json_encode($groupedPayload) }}"
                                                             onclick="openGroupedClassModalFromEl(this)"
                                                             title="Klik untuk melihat perbedaan detail {{ $classCount }} kelas ({{ $kelasLabel }})">
                                                            <div class="schedule-item-title">{{ $firstPayload['nama_mk'] }} - {{ $firstPayload['sks'] }} SKS</div>
                                                            <div class="schedule-item-code">
                                                                <span>{{ $firstPayload['kode_mk'] }}</span>
                                                                <span style="background:#eef2ff; color:#4f46e5; padding:1px 9px; border-radius:10px; font-size:10.5px; font-weight:700;">{{ $classCount }} Kelas ({{ $kelasLabel }})</span>
                                                                @if($totalCatatan > 0)
                                                                    <span style="background:#fef3c7; color:#b45309; padding:1px 7px; border-radius:10px; font-size:10.5px; font-weight:700;">{{ $totalCatatan }} Catatan</span>
                                                                @endif
                                                            </div>
                                                            <div class="schedule-item-meta">
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#f97316" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                                                    <span>{{ count($uniqueWaktu) === 1 ? $uniqueWaktu[0] : count($uniqueWaktu) . ' slot waktu berbeda' }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#a855f7" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
                                                                    <span>{{ $firstPayload['prodi_nama'] }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                                                    <span>{{ count($uniqueRuangan) === 1 ? $uniqueRuangan[0] : count($uniqueRuangan) . ' ruangan berbeda' }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row" style="color:#4f46e5; font-weight:600; font-size:11.5px; margin-top:2px;">
                                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                                                    <span>{{ count($uniqueDosen) === 1 ? $uniqueDosen[0] : count($uniqueDosen) . ' dosen berbeda — klik detail' }}</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <div class="schedule-item-card"
                                                             data-detail-payload="{{ json_encode($firstPayload) }}"
                                                             onclick="openDetailJadwalModalFromEl(this)"
                                                             title="Klik untuk melihat detail & evaluasi">
                                                            <div class="schedule-item-title">{{ $firstPayload['nama_mk'] }} - {{ $firstPayload['sks'] }} SKS</div>
                                                            <div class="schedule-item-code">
                                                                <span>{{ $firstPayload['kode_mk'] }}</span>
                                                                <span style="background:#eff6ff; color:#1d4ed8; padding:1px 7px; border-radius:10px; font-size:10.5px; font-weight:700;">Kelas {{ $firstPayload['kelas'] }}</span>
                                                                @if($firstPayload['catatan_count'] > 0)
                                                                    <span style="background:#fef3c7; color:#b45309; padding:1px 7px; border-radius:10px; font-size:10.5px; font-weight:700;">{{ $firstPayload['catatan_count'] }} Catatan</span>
                                                                @endif
                                                            </div>
                                                            <div class="schedule-item-meta">
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                                                    <span>{{ $firstPayload['hari'] }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#f97316" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                                                    <span>{{ $firstPayload['waktu'] }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#a855f7" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
                                                                    <span>{{ $firstPayload['prodi_nama'] }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                                                    <span>{{ $firstPayload['ruangan'] }}</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endif
                                                @empty
                                                    <div class="schedule-empty-card">
                                                        Tidak ada jadwal kuliah !
                                                    </div>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- MODE 2 (PRODI): TAMPILAN TABEL PER HARI (TERURUT JAM, TANPA PENGGABUNGAN MK) --}}
                                <div class="schedule-view-table" style="display:{{ $initialViewMode === 'table' ? 'block' : 'none' }}; padding:20px; background:#f8fafc;">
                                    @foreach($hariListProdi as $hariNama)
                                        @php
                                            $dayTableItems = $smtPerHari->get($hariNama, collect())
                                                ->sortBy(fn ($j) => [
                                                    substr((string) ($j->jam_mulai ?? '99:99'), 0, 5),
                                                    substr((string) ($j->jam_selesai ?? '99:99'), 0, 5),
                                                    $j->rombel->mataKuliah->kode_mk ?? '',
                                                    $j->rombel->kelas ?? $j->rombel->nama ?? 'A',
                                                ])
                                                ->values();
                                        @endphp
                                        <div class="schedule-day-table-card">
                                            <div class="schedule-day-table-header">
                                                <div style="display:flex; align-items:center; gap:8px;">
                                                    <span style="font-size:14px; font-weight:700; color:#0f172a;">{{ $hariNama }}</span>
                                                    <span style="background:#eff6ff; color:#1d4ed8; font-size:11px; font-weight:700; padding:2px 9px; border-radius:12px;">
                                                        {{ $dayTableItems->count() }} Jadwal
                                                    </span>
                                                </div>
                                                <span style="font-size:11.5px; color:#64748b;">Diurutkan berdasarkan jam mulai</span>
                                            </div>
                                            <div style="overflow-x:auto;">
                                                <table class="schedule-day-table">
                                                    <thead>
                                                        <tr>
                                                            <th style="width:42px; text-align:center;">No</th>
                                                            <th style="width:120px;">Jam</th>
                                                            <th>Kode &amp; Mata Kuliah</th>
                                                            <th style="width:115px;">Kelas &amp; Kursi</th>
                                                            <th style="width:140px;">SKS / Prodi</th>
                                                            <th style="width:155px;">Ruangan</th>
                                                            <th>Tim Dosen</th>
                                                            <th style="width:90px; text-align:center;">Tipe</th>
                                                            <th style="width:80px; text-align:center;">Aksi</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($dayTableItems as $rowIdx => $jRow)
                                                            @php
                                                                $rowPayload = $buildProdiPayload($jRow);
                                                                $rowAnggota = array_values(array_filter([
                                                                    $rowPayload['dosen_anggota_1'] ?? null,
                                                                    $rowPayload['dosen_anggota_2'] ?? null,
                                                                    $rowPayload['dosen_anggota_3'] ?? null,
                                                                ]));
                                                            @endphp
                                                            <tr class="schedule-table-row">
                                                                <td style="text-align:center; font-weight:600; color:#64748b;">{{ $rowIdx + 1 }}</td>
                                                                <td style="white-space:nowrap; font-weight:700; color:#0f172a;">{{ $rowPayload['waktu'] }}</td>
                                                                <td>
                                                                    <div style="font-weight:700; color:#0f172a;">{{ $rowPayload['nama_mk'] }}</div>
                                                                    <div style="font-size:11.5px; color:#64748b; margin-top:2px; display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                                                        <span style="font-weight:600;">{{ $rowPayload['kode_mk'] }}</span>
                                                                        @if(($rowPayload['catatan_count'] ?? 0) > 0)
                                                                            <span style="background:#fef3c7; color:#b45309; padding:1px 7px; border-radius:10px; font-size:10px; font-weight:700;">{{ $rowPayload['catatan_count'] }} Catatan</span>
                                                                        @endif
                                                                    </div>
                                                                </td>
                                                                <td style="white-space:nowrap;">
                                                                    <span style="display:inline-block; background:#eff6ff; color:#1d4ed8; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:700;">Kelas {{ $rowPayload['kelas'] }}</span>
                                                                    <div style="font-size:11px; color:#64748b; margin-top:3px;">{{ $rowPayload['kapasitas'] }} kursi</div>
                                                                </td>
                                                                <td>
                                                                    <div style="font-weight:700; color:#0f172a; white-space:nowrap;">{{ $rowPayload['sks'] }} SKS</div>
                                                                    <div style="font-size:11px; color:#7e22ce; font-weight:600; margin-top:2px;">{{ $rowPayload['prodi_nama'] }}</div>
                                                                </td>
                                                                <td style="font-weight:600; color:#15803d;">{{ $rowPayload['ruangan'] }}</td>
                                                                <td>
                                                                    <div style="font-weight:600; color:#0f172a;">{{ $rowPayload['dosen_ketua'] }}</div>
                                                                    @if(!empty($rowAnggota))
                                                                        <div style="font-size:11px; color:#64748b; margin-top:2px;">Anggota: {{ implode(', ', $rowAnggota) }}</div>
                                                                    @endif
                                                                </td>
                                                                <td style="text-align:center; white-space:nowrap;">
                                                                    @if($rowPayload['is_manual'])
                                                                        <span style="display:inline-block; background:#e0f2fe; color:#0369a1; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">Manual</span>
                                                                    @else
                                                                        <span style="display:inline-block; background:#dcfce7; color:#15803d; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">Otomatis</span>
                                                                    @endif
                                                                </td>
                                                                <td style="text-align:center; white-space:nowrap;">
                                                                    <button type="button"
                                                                            data-detail-payload="{{ json_encode($rowPayload) }}"
                                                                            onclick="openDetailJadwalModalFromEl(this);"
                                                                            style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; padding:4px 10px; border-radius:6px; font-size:11.5px; font-weight:600; cursor:pointer;">
                                                                        Detail
                                                                    </button>
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="9" style="text-align:center; padding:16px; color:#94a3b8; font-style:italic;">
                                                                    Tidak ada jadwal kuliah pada hari {{ $hariNama }}.
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="schedule-board-grid schedule-view-card" style="display:{{ $initialViewMode === 'card' ? 'grid' : 'none' }};">
                            @foreach($hariListProdi as $hariNama)
                                <div>
                                    <h3 class="schedule-day-col-title">{{ $hariNama }}</h3>
                                    <div class="schedule-empty-card">
                                        Tidak ada jadwal kuliah Prodi !
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="schedule-view-table" style="display:{{ $initialViewMode === 'table' ? 'block' : 'none' }}; padding:20px; background:#f8fafc;">
                            <div class="schedule-empty-card" style="text-align:center;">
                                Tidak ada jadwal kuliah Prodi untuk ditampilkan dalam bentuk tabel!
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- ================================================================= --}}
            {{-- TAB 2: JADWAL FAKULTAS (MKWU & MKWF)                              --}}
            {{-- ================================================================= --}}
            <div id="panel-jadwal-fakultas" style="display:{{ $activeTab === 'fakultas' ? 'block' : 'none' }};">
                <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:20px;">
                    <form action="{{ route('jurusan.jadwal') }}" method="GET" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
                        <input type="hidden" name="tab" value="fakultas">
                        <input type="hidden" name="view" class="filter-view-mode-input" value="{{ $initialViewMode }}">

                        <select name="kategori" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="all">Semua Kategori MK</option>
                            <option value="UNV" {{ ($fakultasFilters['kategori'] ?? '') === 'UNV' ? 'selected' : '' }}>MKWU (Universitas)</option>
                            <option value="FST" {{ ($fakultasFilters['kategori'] ?? '') === 'FST' ? 'selected' : '' }}>MKWF (Fakultas)</option>
                        </select>

                        <select name="hari" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="all">Semua Hari</option>
                            @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $h)
                                <option value="{{ $h }}" {{ ($fakultasFilters['hari'] ?? '') === $h ? 'selected' : '' }}>{{ $h }}</option>
                            @endforeach
                        </select>

                        <select name="kelas" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="">Semua Kelas</option>
                            @foreach(($availableKelasFakultas ?? collect()) as $kls)
                                <option value="{{ $kls }}" {{ strtoupper((string) ($fakultasFilters['kelas'] ?? '')) === $kls ? 'selected' : '' }}>Kelas {{ $kls }}</option>
                            @endforeach
                        </select>

                        <input type="text" name="q" value="{{ $fakultasFilters['q'] ?? '' }}" placeholder="Cari kode, MK, atau dosen..." style="flex:1; min-width:190px; padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">

                        <button type="submit" style="padding:8px 16px; background:#0f172a; color:#fff; border:none; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">Filter</button>
                        <a href="{{ route('jurusan.jadwal', ['tab' => 'fakultas']) }}" style="padding:8px 14px; background:#f1f5f9; color:#475569; text-decoration:none; border-radius:6px; font-size:13px; font-weight:500;">Reset</a>
                    </form>
                </div>

                <div class="schedule-board-wrapper">
                    <div class="schedule-board-header">
                        <div>
                            <h2 style="margin:0; font-size:19px; font-weight:700; color:#1e293b;">
                                Jadwal Kuliah Fakultas (MKWU &amp; MKWF) — {{ $fakultasMeta['judul'] ?? (date('Y').'/'.(date('Y')+1).' Ganjil') }}
                            </h2>
                            <span id="scheduleViewSubtitleFakultas" style="font-size:12px; color:#64748b;">
                                @if($initialViewMode === 'table')
                                    Hasil penjadwalan Fakultas per semester dan per hari dalam bentuk tabel terurut jam (setiap kelas ditampilkan terpisah) — klik tombol Detail untuk melihat rincian.
                                @else
                                    Hasil penjadwalan Fakultas yang diikuti oleh mahasiswa lintas Prodi. MK dengan banyak kelas digabungkan — klik kartu untuk melihat perbandingan kelas dan detail.
                                @endif
                            </span>
                        </div>
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <span style="font-size:12.5px; color:#64748b;">
                                Menampilkan <strong>{{ $jadwalsFakultas->count() }}</strong> jadwal
                            </span>
                            <div class="view-mode-switcher" role="group" aria-label="Pilih mode tampilan jadwal fakultas">
                                <button type="button" id="btnViewModeCardFakultas" class="view-mode-btn {{ $initialViewMode === 'card' ? 'active' : '' }}" onclick="switchScheduleViewMode('card')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                                    <span>Mode Kartu</span>
                                </button>
                                <button type="button" id="btnViewModeTableFakultas" class="view-mode-btn {{ $initialViewMode === 'table' ? 'active' : '' }}" onclick="switchScheduleViewMode('table')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                                    <span>Mode Tabel</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    @if($jadwalsFakultasPerSemester->isNotEmpty())
                        <div class="semester-pagination-bar">
                            <div class="semester-page-pills">
                                <span style="font-size:12.5px; font-weight:700; color:#475569; margin-right:4px;">Halaman Semester:</span>
                                @foreach($jadwalsFakultasPerSemester as $smtNum => $smtJadwals)
                                    <button type="button"
                                            class="semester-page-btn semester-page-btn-fakultas {{ (int) $smtNum === $initialFakultasSem ? 'active' : '' }}"
                                            data-sem-page="{{ $smtNum }}"
                                            onclick="showJurusanSemesterPage('fakultas', {{ $smtNum }})">
                                        <span>Semester {{ $smtNum }}</span>
                                        <span style="background:rgba(15,23,42,0.12); padding:1px 7px; border-radius:10px; font-size:11px;">{{ $smtJadwals->count() }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        @foreach($jadwalsFakultasPerSemester as $smtNum => $smtJadwals)
                            @php
                                $smtPerHari = $smtJadwals->groupBy('hari');
                                $smtTotalSks = $smtJadwals->sum(fn ($x) => $x->rombel->mataKuliah->sks ?? 0);
                                $isInitialSem = ((int) $smtNum === $initialFakultasSem);

                                $buildFakultasPayload = function ($j) {
                                    $kodeMkRaw = $j->rombel->mataKuliah->kode_mk ?? '-';
                                    $kodeMkClean = preg_replace('/-[A-Z]$/', '', $kodeMkRaw);
                                    $namaMk = $j->rombel->mataKuliah->nama_mk ?? '-';
                                    $sks = $j->rombel->mataKuliah->sks ?? '-';
                                    $semesterMk = $j->rombel->mataKuliah->semester ?? '-';
                                    $kelas = $j->rombel->kelas ?? $j->rombel->nama ?? 'A';
                                    $kapasitas = $j->rombel->kapasitas ?? ($j->rombel->mataKuliah->kapasitas_per_kelas ?? 40);
                                    $dosenKetua = $j->dosen->nama ?? ($j->rombel->dosenPengampu->nama ?? 'Belum diatur');
                                    $anggota1 = $j->dosenAnggota1->nama ?? ($j->rombel->dosenAnggota1->nama ?? null);
                                    $anggota2 = $j->dosenAnggota2->nama ?? ($j->rombel->dosenAnggota2->nama ?? null);
                                    $anggota3 = $j->dosenAnggota3->nama ?? ($j->rombel->dosenAnggota3->nama ?? null);
                                    $ruangan = $j->ruangan->nama ?? ($j->ruangan->name ?? ($j->laboratory->name ?? '-'));
                                    $isUniv = str_starts_with($kodeMkRaw, 'UNV') || ($j->rombel->mataKuliah->kategori ?? '') === 'MK Universitas';
                                    $kategoriLabel = $isUniv ? 'MKWU - Universitas' : 'MKWF - Fakultas';
                                    $waktuStr = substr($j->jam_mulai, 0, 5) . ' - ' . substr($j->jam_selesai, 0, 5);
                                    $prodiQuotaSummary = $j->rombel->mataKuliah->prodi_quota_summary ?? null;
                                    $isGabunganProdi = (bool) ($j->rombel->mataKuliah->is_gabungan_prodi ?? false);

                                    return [
                                        'id' => $j->id,
                                        'scope' => 'fakultas',
                                        'kode_mk' => $kodeMkClean,
                                        'nama_mk' => $namaMk,
                                        'sks' => $sks,
                                        'semester' => $semesterMk,
                                        'kelas' => $kelas,
                                        'kapasitas' => $kapasitas,
                                        'prodi_quota_summary' => $prodiQuotaSummary,
                                        'is_gabungan_prodi' => $isGabunganProdi,
                                        'kategori' => $kategoriLabel,
                                        'hari' => $j->hari,
                                        'jam_mulai' => substr($j->jam_mulai, 0, 5),
                                        'jam_selesai' => substr($j->jam_selesai, 0, 5),
                                        'waktu' => $waktuStr,
                                        'ruangan' => $ruangan,
                                        'dosen_ketua' => $dosenKetua,
                                        'dosen_anggota_1' => $anggota1,
                                        'dosen_anggota_2' => $anggota2,
                                        'dosen_anggota_3' => $anggota3,
                                        'is_manual' => (bool) $j->is_manual,
                                    ];
                                };

                                $resolveFakultasGroupKey = function ($j) {
                                    $rawKode = trim((string) ($j->rombel->mataKuliah->kode_mk ?? ''));
                                    $cleanKode = preg_replace('/-[A-Z]$/', '', $rawKode);
                                    $nama = mb_strtolower(trim((string) ($j->rombel->mataKuliah->nama_mk ?? '-')));
                                    return ($cleanKode !== '' ? $cleanKode : $nama) . '|' . $nama;
                                };

                                $allFakultasMkInSemester = $smtJadwals->groupBy($resolveFakultasGroupKey);
                            @endphp
                            <div class="semester-schedule-block semester-block-fakultas" data-semester-block="{{ $smtNum }}" style="border-bottom:1px solid #e2e8f0; display:{{ $isInitialSem ? 'block' : 'none' }};">
                                <div style="padding:12px 20px; background:#eff6ff; border-bottom:1px solid #dbeafe; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <span style="background:#0860be; color:#fff; font-size:12px; font-weight:700; padding:3px 10px; border-radius:6px;">Semester {{ $smtNum }}</span>
                                        <span style="font-size:13px; font-weight:600; color:#1e3a8a;">Jadwal Fakultas {{ $fakultasMeta['judul'] ?? '' }}</span>
                                    </div>
                                    <span style="font-size:12px; font-weight:600; color:#475569;">
                                        {{ $smtJadwals->count() }} Jadwal &middot; {{ $smtTotalSks }} SKS
                                    </span>
                                </div>

                                <div class="schedule-board-grid schedule-view-card" style="display:{{ $initialViewMode === 'card' ? 'grid' : 'none' }};">
                                    @php
                                        $hariUrutanFakultas = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6];
                                    @endphp
                                    @foreach($hariListFakultas as $hariNama)
                                        @php
                                            $dayItems = $smtPerHari->get($hariNama, collect())
                                                ->sortBy(fn ($j) => [
                                                    substr((string) ($j->jam_mulai ?? '99:99'), 0, 5),
                                                    substr((string) ($j->jam_selesai ?? '99:99'), 0, 5),
                                                ])
                                                ->values();
                                            $groupedByMk = $dayItems->groupBy($resolveFakultasGroupKey)
                                                ->sortBy(fn ($mkGroup) => [
                                                    substr((string) ($mkGroup->min('jam_mulai') ?? '99:99'), 0, 5),
                                                    substr((string) ($mkGroup->min('jam_selesai') ?? '99:99'), 0, 5),
                                                ]);
                                        @endphp
                                        <div>
                                            <h3 class="schedule-day-col-title">{{ $hariNama }}</h3>
                                            <div class="schedule-day-cards">
                                                @forelse($groupedByMk as $mkGroupKey => $mkGroup)
                                                    @php
                                                        $sortedGroup = $mkGroup->sortBy(fn ($j) => [
                                                            substr((string) ($j->jam_mulai ?? '99:99'), 0, 5),
                                                            substr((string) ($j->jam_selesai ?? '99:99'), 0, 5),
                                                            $j->rombel->kelas ?? $j->rombel->nama ?? 'A',
                                                        ])->values();
                                                        $groupPayloads = $sortedGroup->map($buildFakultasPayload)->values()->all();
                                                        $firstPayload = $groupPayloads[0];
                                                        $classCount = count($groupPayloads);
                                                        $kelasList = array_column($groupPayloads, 'kelas');
                                                        $kelasLabel = implode(', ', $kelasList);

                                                        $otherDayClasses = $allFakultasMkInSemester
                                                            ->get($mkGroupKey, collect())
                                                            ->filter(fn ($j) => $j->hari !== $hariNama)
                                                            ->sortBy(fn ($j) => [
                                                                $hariUrutanFakultas[$j->hari] ?? 9,
                                                                substr((string) ($j->jam_mulai ?? '99:99'), 0, 5),
                                                                substr((string) ($j->jam_selesai ?? '99:99'), 0, 5),
                                                            ])
                                                            ->map($buildFakultasPayload)
                                                            ->values()
                                                            ->all();
                                                    @endphp

                                                    @if($classCount > 1)
                                                        @php
                                                            $uniqueWaktu = array_values(array_unique(array_column($groupPayloads, 'waktu')));
                                                            $uniqueRuangan = array_values(array_unique(array_column($groupPayloads, 'ruangan')));
                                                            $uniqueDosen = array_values(array_unique(array_column($groupPayloads, 'dosen_ketua')));

                                                            $groupedPayload = [
                                                                'nama_mk' => $firstPayload['nama_mk'],
                                                                'kode_mk' => $firstPayload['kode_mk'],
                                                                'sks' => $firstPayload['sks'],
                                                                'semester' => $firstPayload['semester'],
                                                                'kategori' => $firstPayload['kategori'],
                                                                'hari' => $hariNama,
                                                                'total_kelas' => $classCount,
                                                                'classes' => $groupPayloads,
                                                                'other_day_classes' => $otherDayClasses,
                                                            ];
                                                        @endphp
                                                        <div class="schedule-item-card grouped-card"
                                                             data-group-payload="{{ json_encode($groupedPayload) }}"
                                                             onclick="openGroupedClassModalFromEl(this)"
                                                             title="Klik untuk melihat perbedaan detail {{ $classCount }} kelas ({{ $kelasLabel }})">
                                                            <div class="schedule-item-title">{{ $firstPayload['nama_mk'] }} - {{ $firstPayload['sks'] }} SKS</div>
                                                            <div class="schedule-item-code">
                                                                <span>{{ $firstPayload['kode_mk'] }}</span>
                                                                <span style="background:#eef2ff; color:#4f46e5; padding:1px 9px; border-radius:10px; font-size:10.5px; font-weight:700;">{{ $classCount }} Kelas ({{ $kelasLabel }})</span>
                                                            </div>
                                                            <div class="schedule-item-meta">
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#f97316" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                                                    <span>{{ count($uniqueWaktu) === 1 ? $uniqueWaktu[0] : count($uniqueWaktu) . ' slot waktu berbeda' }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#a855f7" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
                                                                    <span>{{ $firstPayload['kategori'] }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                                                    <span>{{ count($uniqueRuangan) === 1 ? $uniqueRuangan[0] : count($uniqueRuangan) . ' ruangan berbeda' }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row" style="color:#4f46e5; font-weight:600; font-size:11.5px; margin-top:2px;">
                                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                                                    <span>{{ count($uniqueDosen) === 1 ? $uniqueDosen[0] : count($uniqueDosen) . ' dosen berbeda — klik detail' }}</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <div class="schedule-item-card"
                                                             data-detail-payload="{{ json_encode($firstPayload) }}"
                                                             onclick="openDetailJadwalModalFromEl(this)"
                                                             title="Klik untuk melihat detail lengkap">
                                                            <div class="schedule-item-title">{{ $firstPayload['nama_mk'] }} - {{ $firstPayload['sks'] }} SKS</div>
                                                            <div class="schedule-item-code">
                                                                <span>{{ $firstPayload['kode_mk'] }}</span>
                                                                <span style="background:#eff6ff; color:#1d4ed8; padding:1px 7px; border-radius:10px; font-size:10.5px; font-weight:700;">Kelas {{ $firstPayload['kelas'] }}</span>
                                                                @if(!empty($firstPayload['is_gabungan_prodi']))
                                                                    <span style="background:#eef2ff; color:#4f46e5; border:1px solid #c7d2fe; padding:1px 7px; border-radius:10px; font-size:10px; font-weight:700;">Gabungan Prodi</span>
                                                                @endif
                                                            </div>
                                                            <div class="schedule-item-meta">
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                                                    <span>{{ $firstPayload['hari'] }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#f97316" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                                                    <span>{{ $firstPayload['waktu'] }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#a855f7" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
                                                                    <span>{{ $firstPayload['kategori'] }}</span>
                                                                </div>
                                                                <div class="schedule-item-meta-row">
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                                                    <span>{{ $firstPayload['ruangan'] }}</span>
                                                                </div>
                                                                @if(!empty($firstPayload['prodi_quota_summary']))
                                                                    <div class="schedule-item-meta-row" style="color:#4f46e5; font-size:11.5px; font-weight:600; align-items:flex-start;">
                                                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0; margin-top:2px;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                                                        <span>{{ $firstPayload['prodi_quota_summary'] }}</span>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endif
                                                @empty
                                                    <div class="schedule-empty-card">
                                                        Tidak ada jadwal kuliah !
                                                    </div>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- MODE 2 (FAKULTAS): TAMPILAN TABEL PER HARI (TERURUT JAM, TANPA PENGGABUNGAN MK) --}}
                                <div class="schedule-view-table" style="display:{{ $initialViewMode === 'table' ? 'block' : 'none' }}; padding:20px; background:#f8fafc;">
                                    @foreach($hariListFakultas as $hariNama)
                                        @php
                                            $dayTableItems = $smtPerHari->get($hariNama, collect())
                                                ->sortBy(fn ($j) => [
                                                    substr((string) ($j->jam_mulai ?? '99:99'), 0, 5),
                                                    substr((string) ($j->jam_selesai ?? '99:99'), 0, 5),
                                                    $j->rombel->mataKuliah->kode_mk ?? '',
                                                    $j->rombel->kelas ?? $j->rombel->nama ?? 'A',
                                                ])
                                                ->values();
                                        @endphp
                                        <div class="schedule-day-table-card">
                                            <div class="schedule-day-table-header">
                                                <div style="display:flex; align-items:center; gap:8px;">
                                                    <span style="font-size:14px; font-weight:700; color:#0f172a;">{{ $hariNama }}</span>
                                                    <span style="background:#eff6ff; color:#1d4ed8; font-size:11px; font-weight:700; padding:2px 9px; border-radius:12px;">
                                                        {{ $dayTableItems->count() }} Jadwal
                                                    </span>
                                                </div>
                                                <span style="font-size:11.5px; color:#64748b;">Diurutkan berdasarkan jam mulai</span>
                                            </div>
                                            <div style="overflow-x:auto;">
                                                <table class="schedule-day-table">
                                                    <thead>
                                                        <tr>
                                                            <th style="width:42px; text-align:center;">No</th>
                                                            <th style="width:120px;">Jam</th>
                                                            <th>Kode &amp; Mata Kuliah</th>
                                                            <th style="width:115px;">Kelas &amp; Kursi</th>
                                                            <th style="width:130px;">SKS / Kategori</th>
                                                            <th style="width:155px;">Ruangan</th>
                                                            <th>Tim Dosen</th>
                                                            <th style="width:90px; text-align:center;">Tipe</th>
                                                            <th style="width:80px; text-align:center;">Aksi</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($dayTableItems as $rowIdx => $jRow)
                                                            @php
                                                                $rowPayload = $buildFakultasPayload($jRow);
                                                                $rowAnggota = array_values(array_filter([
                                                                    $rowPayload['dosen_anggota_1'] ?? null,
                                                                    $rowPayload['dosen_anggota_2'] ?? null,
                                                                    $rowPayload['dosen_anggota_3'] ?? null,
                                                                ]));
                                                            @endphp
                                                            <tr class="schedule-table-row">
                                                                <td style="text-align:center; font-weight:600; color:#64748b;">{{ $rowIdx + 1 }}</td>
                                                                <td style="white-space:nowrap; font-weight:700; color:#0f172a;">{{ $rowPayload['waktu'] }}</td>
                                                                <td>
                                                                    <div style="font-weight:700; color:#0f172a;">{{ $rowPayload['nama_mk'] }}</div>
                                                                    <div style="font-size:11.5px; color:#64748b; margin-top:2px; display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                                                        <span style="font-weight:600;">{{ $rowPayload['kode_mk'] }}</span>
                                                                        @if(!empty($rowPayload['is_gabungan_prodi']))
                                                                            <span style="background:#eef2ff; color:#4f46e5; border:1px solid #c7d2fe; padding:1px 7px; border-radius:10px; font-size:10px; font-weight:700;">Gabungan Prodi</span>
                                                                        @endif
                                                                    </div>
                                                                    @if(!empty($rowPayload['prodi_quota_summary']))
                                                                        <div style="font-size:11px; color:#4f46e5; font-weight:600; margin-top:3px;">{{ $rowPayload['prodi_quota_summary'] }}</div>
                                                                    @endif
                                                                </td>
                                                                <td style="white-space:nowrap;">
                                                                    <span style="display:inline-block; background:#eff6ff; color:#1d4ed8; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:700;">Kelas {{ $rowPayload['kelas'] }}</span>
                                                                    <div style="font-size:11px; color:#64748b; margin-top:3px;">{{ $rowPayload['kapasitas'] }} kursi</div>
                                                                </td>
                                                                <td style="white-space:nowrap;">
                                                                    <div style="font-weight:700; color:#0f172a;">{{ $rowPayload['sks'] }} SKS</div>
                                                                    <div style="font-size:11px; color:#7e22ce; font-weight:600; margin-top:2px;">{{ $rowPayload['kategori'] }}</div>
                                                                </td>
                                                                <td style="font-weight:600; color:#15803d;">{{ $rowPayload['ruangan'] }}</td>
                                                                <td>
                                                                    <div style="font-weight:600; color:#0f172a;">{{ $rowPayload['dosen_ketua'] }}</div>
                                                                    @if(!empty($rowAnggota))
                                                                        <div style="font-size:11px; color:#64748b; margin-top:2px;">Anggota: {{ implode(', ', $rowAnggota) }}</div>
                                                                    @endif
                                                                </td>
                                                                <td style="text-align:center; white-space:nowrap;">
                                                                    @if($rowPayload['is_manual'])
                                                                        <span style="display:inline-block; background:#e0f2fe; color:#0369a1; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">Manual</span>
                                                                    @else
                                                                        <span style="display:inline-block; background:#dcfce7; color:#15803d; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">Otomatis</span>
                                                                    @endif
                                                                </td>
                                                                <td style="text-align:center; white-space:nowrap;">
                                                                    <button type="button"
                                                                            data-detail-payload="{{ json_encode($rowPayload) }}"
                                                                            onclick="openDetailJadwalModalFromEl(this);"
                                                                            style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; padding:4px 10px; border-radius:6px; font-size:11.5px; font-weight:600; cursor:pointer;">
                                                                        Detail
                                                                    </button>
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="9" style="text-align:center; padding:16px; color:#94a3b8; font-style:italic;">
                                                                    Tidak ada jadwal kuliah pada hari {{ $hariNama }}.
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="schedule-board-grid schedule-view-card" style="display:{{ $initialViewMode === 'card' ? 'grid' : 'none' }};">
                            @foreach($hariListFakultas as $hariNama)
                                <div>
                                    <h3 class="schedule-day-col-title">{{ $hariNama }}</h3>
                                    <div class="schedule-empty-card">
                                        Tidak ada jadwal kuliah Fakultas !
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="schedule-view-table" style="display:{{ $initialViewMode === 'table' ? 'block' : 'none' }}; padding:20px; background:#f8fafc;">
                            <div class="schedule-empty-card" style="text-align:center;">
                                Tidak ada jadwal kuliah Fakultas untuk ditampilkan dalam bentuk tabel!
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </main>
</div>

@include('partials.grouped-class-modal')

{{-- MODAL DETAIL JADWAL (READ-ONLY + TOMBOL EVALUASI UNTUK JADWAL PRODI) --}}
<div class="modal-backdrop" id="modalDetailJadwal">
    <div class="modal-window" style="max-width:540px;">
        <div class="modal-header-blue">
            <h3 id="detailJadwalTitle">Detail Jadwal Kuliah</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:14px;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <span id="detailKodeMk" style="background:#f1f5f9; color:#334155; font-size:12px; font-weight:700; padding:3px 10px; border-radius:6px;">-</span>
                    <span id="detailKelas" style="background:#eff6ff; color:#1d4ed8; font-size:12px; font-weight:700; padding:3px 10px; border-radius:6px;">Kelas A</span>
                    <span id="detailKategori" style="background:#f5f3ff; color:#6d28d9; font-size:12px; font-weight:700; padding:3px 10px; border-radius:6px;">-</span>
                </div>
                <span id="detailTipeBadge" style="font-size:11.5px; font-weight:700; padding:3px 10px; border-radius:20px;">-</span>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin-bottom:16px; font-size:13px;">
                <div>
                    <div style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase;">Hari &amp; Waktu</div>
                    <div id="detailHariWaktu" style="font-weight:700; color:#0f172a; margin-top:2px;">-</div>
                </div>
                <div>
                    <div style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase;">Ruangan / Lokasi</div>
                    <div id="detailRuangan" style="font-weight:700; color:#0f172a; margin-top:2px;">-</div>
                </div>
                <div>
                    <div style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase;">SKS &amp; Semester</div>
                    <div id="detailSksSem" style="font-weight:700; color:#0f172a; margin-top:2px;">-</div>
                </div>
                <div>
                    <div style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase;">Kapasitas Kelas</div>
                    <div id="detailKapasitas" style="font-weight:700; color:#0f172a; margin-top:2px;">-</div>
                </div>
                <div id="detailProdiQuotaRow" style="grid-column:span 2; display:none; padding-top:8px; border-top:1px dashed #cbd5e1;">
                    <div style="font-size:11px; color:#4f46e5; font-weight:700; text-transform:uppercase;">Prodi Peserta &amp; Pembagian Kuota</div>
                    <div id="detailProdiQuota" style="font-weight:600; color:#1e1b4b; margin-top:2px;">-</div>
                </div>
            </div>

            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin-bottom:18px; font-size:13px;">
                <div style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase; margin-bottom:6px;">Tim Dosen Pengampu</div>
                <div id="detailTimDosen" style="color:#1e293b; line-height:1.5;">-</div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; border-top:1px solid #e2e8f0; padding-top:14px;">
                <button type="button" id="btnEvaluasiFromDetail" style="display:none; background:#0860be; color:#fff; border:none; padding:8px 16px; border-radius:6px; font-weight:600; cursor:pointer; font-size:13px;">
                    Beri Catatan Evaluasi ke Prodi
                </button>
                <button type="button" class="btn-modal-cancel" onclick="closeModal('modalDetailJadwal')" style="margin-left:auto;">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL: BUAT CATATAN EVALUASI JADWAL KE ADMIN PRODI --}}
<div class="modal-backdrop" id="modalCatatanJadwal">
    <div class="modal-window" style="max-width:550px;">
        <div class="modal-header-blue">
            <h3>Beri Catatan Evaluasi Jadwal ke Admin Prodi</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('jurusan.evaluasi.store') }}" method="POST" class="modal-form">
                @csrf
                <input type="hidden" name="jadwal_id" id="modal_jadwal_id">
                <input type="hidden" name="prodi_id" id="modal_prodi_id">

                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px; margin-bottom:16px;">
                    <p style="margin:0 0 4px; font-size:0.8rem; font-weight:700; color:#64748b; text-transform:uppercase;">Jadwal yang Dievaluasi:</p>
                    <p style="margin:0; font-size:0.95rem; font-weight:700; color:#0f172a;" id="modal_mk_label"></p>
                    <p style="margin:2px 0 0; font-size:0.85rem; color:#475569;" id="modal_dosen_waktu"></p>
                </div>

                <div class="modal-form-row">
                    <label for="modal_kategori">Kategori Catatan <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <select name="kategori" id="modal_kategori" required style="width:100%; height:38px; border-radius:6px; border:1px solid #cbd5e1; padding:0 10px;">
                            @foreach($listKategori as $kat)
                                <option value="{{ $kat }}">{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="modal_judul">Judul Singkat Catatan <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="text" name="judul" id="modal_judul" placeholder="Contoh: Jam Bentrok dengan Prodi Lain" required style="width:100%; height:38px; border-radius:6px; border:1px solid #cbd5e1; padding:0 12px;">
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="modal_rekomendasi">Alasan Evaluasi &amp; Rekomendasi Perbaikan <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <textarea name="catatan_rekomendasi" id="modal_rekomendasi" rows="4" placeholder="Tuliskan temuan ketidaksesuaian dan rekomendasi perbaikan untuk Admin Prodi..." required style="width:100%; border-radius:6px; border:1px solid #cbd5e1; padding:10px; font-family:inherit; font-size:0.88rem;"></textarea>
                    </div>
                </div>

                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalCatatanJadwal')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">
                        Kirim Catatan ke Prodi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id)?.classList.add('show'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('show'); }

const PRODI_SEMESTER_PAGES = @json($prodiSemesterKeys);
const FAKULTAS_SEMESTER_PAGES = @json($fakultasSemesterKeys);
let currentProdiSem = {{ $initialProdiSem }};
let currentFakultasSem = {{ $initialFakultasSem }};
let currentScheduleViewMode = @json($initialViewMode);

function switchScheduleViewMode(mode, persist = true) {
    const normalized = mode === 'table' ? 'table' : 'card';
    currentScheduleViewMode = normalized;

    document.querySelectorAll('.schedule-view-card').forEach(el => {
        el.style.display = normalized === 'card' ? 'grid' : 'none';
    });
    document.querySelectorAll('.schedule-view-table').forEach(el => {
        el.style.display = normalized === 'table' ? 'block' : 'none';
    });

    ['Prodi', 'Fakultas'].forEach(suffix => {
        const btnCard = document.getElementById('btnViewModeCard' + suffix);
        const btnTable = document.getElementById('btnViewModeTable' + suffix);
        if (btnCard) btnCard.classList.toggle('active', normalized === 'card');
        if (btnTable) btnTable.classList.toggle('active', normalized === 'table');
    });

    const subProdi = document.getElementById('scheduleViewSubtitleProdi');
    if (subProdi) {
        subProdi.textContent = normalized === 'table'
            ? 'Dipisahkan per semester dan per hari dalam bentuk tabel terurut jam untuk seluruh Prodi di bawah {{ addslashes($jurusan->nama) }} (setiap kelas ditampilkan terpisah) — klik tombol Detail untuk melihat rincian atau memberi catatan evaluasi.'
            : 'Dipisahkan per semester untuk seluruh Prodi di bawah {{ addslashes($jurusan->nama) }}. MK dengan banyak kelas digabungkan — klik kartu untuk melihat perbandingan kelas, detail, atau memberi catatan evaluasi.';
    }
    const subFak = document.getElementById('scheduleViewSubtitleFakultas');
    if (subFak) {
        subFak.textContent = normalized === 'table'
            ? 'Hasil penjadwalan Fakultas per semester dan per hari dalam bentuk tabel terurut jam (setiap kelas ditampilkan terpisah) — klik tombol Detail untuk melihat rincian.'
            : 'Hasil penjadwalan Fakultas yang diikuti oleh mahasiswa lintas Prodi. MK dengan banyak kelas digabungkan — klik kartu untuk melihat perbandingan kelas dan detail.';
    }

    document.querySelectorAll('.filter-view-mode-input').forEach(inp => {
        inp.value = normalized;
    });

    if (persist) {
        try { localStorage.setItem('apjad_jurusan_jadwal_view', normalized); } catch (e) {}
        const url = new URL(window.location.href);
        url.searchParams.set('view', normalized);
        window.history.replaceState({}, '', url);
    }
}

function switchJurusanJadwalTab(tab) {
    const panels = {
        prodi: document.getElementById('panel-jadwal-prodi'),
        fakultas: document.getElementById('panel-jadwal-fakultas'),
    };
    const buttons = {
        prodi: document.getElementById('tabBtnProdi'),
        fakultas: document.getElementById('tabBtnFakultas'),
    };

    const activeKey = panels[tab] ? tab : 'prodi';
    Object.keys(panels).forEach(key => {
        if (panels[key]) panels[key].style.display = (key === activeKey) ? 'block' : 'none';
        if (buttons[key]) buttons[key].classList.toggle('active', key === activeKey);
    });

    const url = new URL(window.location.href);
    url.searchParams.set('tab', activeKey);
    window.history.replaceState({}, '', url);
}

function toggleJurusanExportMenu(e) {
    if (e) e.stopPropagation();
    const menu = document.getElementById('jurusanExportMenu');
    if (menu) menu.classList.toggle('show');
}

function closeJurusanExportMenu() {
    const menu = document.getElementById('jurusanExportMenu');
    if (menu) menu.classList.remove('show');
}

function triggerJurusanExport(format, scopeMode) {
    closeJurusanExportMenu();
    const currentUrl = new URL(window.location.href);
    const exportUrl = new URL(@js(route('jurusan.jadwal.export')), window.location.origin);

    currentUrl.searchParams.forEach((val, key) => {
        if (val !== '') exportUrl.searchParams.set(key, val);
    });

    if (scopeMode === 'semua') {
        exportUrl.searchParams.set('tab', 'semua');
    } else {
        const isFakActive = document.getElementById('tabBtnFakultas')?.classList.contains('active');
        exportUrl.searchParams.set('tab', isFakActive ? 'fakultas' : 'prodi');
    }

    exportUrl.searchParams.set('format', format);
    window.location.href = exportUrl.toString();
}

document.addEventListener('click', function (e) {
    const menu = document.getElementById('jurusanExportMenu');
    const btn = document.getElementById('btnJurusanExportToggle');
    if (menu && menu.classList.contains('show') && !menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
        menu.classList.remove('show');
    }
});

function showJurusanSemesterPage(scope, semNum) {
    const target = parseInt(semNum, 10);
    const pages = scope === 'fakultas' ? FAKULTAS_SEMESTER_PAGES : PRODI_SEMESTER_PAGES;
    if (!pages.length) return;

    if (scope === 'fakultas') {
        currentFakultasSem = target;
    } else {
        currentProdiSem = target;
    }

    document.querySelectorAll(`.semester-block-${scope}`).forEach(block => {
        const blockSem = parseInt(block.getAttribute('data-semester-block'), 10);
        block.style.display = (blockSem === target) ? 'block' : 'none';
    });

    document.querySelectorAll(`.semester-page-btn-${scope}`).forEach(btn => {
        const btnSem = parseInt(btn.getAttribute('data-sem-page'), 10);
        btn.classList.toggle('active', btnSem === target);
    });

    const url = new URL(window.location.href);
    url.searchParams.set('sem', String(target));
    window.history.replaceState({}, '', url);
}

function openDetailJadwalModal(data) {
    closeModal('modalGroupedClass');
    document.getElementById('detailJadwalTitle').textContent = `${data.nama_mk || '-'} (${data.sks || '-'} SKS)`;
    document.getElementById('detailKodeMk').textContent = data.kode_mk || '-';
    document.getElementById('detailKelas').textContent = `Kelas ${data.kelas || 'A'}`;
    document.getElementById('detailKategori').textContent = data.kategori || '-';

    const tipeBadge = document.getElementById('detailTipeBadge');
    if (tipeBadge) {
        if (data.is_manual) {
            tipeBadge.textContent = 'Input Manual';
            tipeBadge.style.background = '#e0f2fe';
            tipeBadge.style.color = '#0369a1';
        } else {
            tipeBadge.textContent = 'Generate Otomatis';
            tipeBadge.style.background = '#dcfce7';
            tipeBadge.style.color = '#15803d';
        }
    }

    document.getElementById('detailHariWaktu').textContent = `${data.hari || '-'}, ${data.waktu || '-'}`;
    document.getElementById('detailRuangan').textContent = data.ruangan || '-';
    document.getElementById('detailSksSem').textContent = `${data.sks || '-'} SKS • Semester ${data.semester || '-'}`;
    document.getElementById('detailKapasitas').textContent = `${data.kapasitas || 40} kursi`;

    const prodiQuotaRow = document.getElementById('detailProdiQuotaRow');
    const prodiQuotaEl = document.getElementById('detailProdiQuota');
    if (prodiQuotaRow && prodiQuotaEl) {
        if (data.prodi_quota_summary) {
            prodiQuotaRow.style.display = 'block';
            prodiQuotaEl.textContent = data.prodi_quota_summary;
        } else {
            prodiQuotaRow.style.display = 'none';
        }
    }

    const timEl = document.getElementById('detailTimDosen');
    if (timEl) {
        let html = `<div><strong>Ketua:</strong> ${data.dosen_ketua || 'Belum diatur'}</div>`;
        const anggota = [data.dosen_anggota_1, data.dosen_anggota_2, data.dosen_anggota_3].filter(Boolean);
        if (anggota.length > 0) {
            html += `<div style="margin-top:4px;"><strong>Anggota:</strong> ${anggota.join(', ')}</div>`;
        }
        timEl.innerHTML = html;
    }

    const evalBtn = document.getElementById('btnEvaluasiFromDetail');
    if (evalBtn) {
        if (data.scope === 'prodi' && data.prodi_id) {
            evalBtn.style.display = 'inline-block';
            evalBtn.onclick = function () {
                closeModal('modalDetailJadwal');
                openCatatanModal(
                    data.id,
                    data.prodi_id,
                    `${data.nama_mk || 'MK'} (${data.kelas || 'A'})`,
                    data.dosen_ketua || '-',
                    data.hari || '-',
                    data.waktu || '-'
                );
            };
        } else {
            evalBtn.style.display = 'none';
            evalBtn.onclick = null;
        }
    }

    openModal('modalDetailJadwal');
}

function openCatatanModal(jadwalId, prodiId, mkLabel, dosenLabel, hari, waktu, defaultKategori = '', defaultPesan = '') {
    document.getElementById('modal_jadwal_id').value = jadwalId;
    document.getElementById('modal_prodi_id').value = prodiId;
    document.getElementById('modal_mk_label').textContent = mkLabel;
    document.getElementById('modal_dosen_waktu').textContent = 'Dosen: ' + dosenLabel + ' | ' + hari + ', ' + waktu;

    if (defaultKategori) {
        document.getElementById('modal_kategori').value = defaultKategori;
    }
    if (defaultPesan) {
        document.getElementById('modal_judul').value = defaultKategori;
        document.getElementById('modal_rekomendasi').value = defaultPesan;
    } else {
        document.getElementById('modal_judul').value = '';
        document.getElementById('modal_rekomendasi').value = '';
    }

    openModal('modalCatatanJadwal');
}

document.addEventListener('DOMContentLoaded', function () {
    if (PRODI_SEMESTER_PAGES.length > 0) {
        showJurusanSemesterPage('prodi', currentProdiSem);
    }
    if (FAKULTAS_SEMESTER_PAGES.length > 0) {
        showJurusanSemesterPage('fakultas', currentFakultasSem);
    }
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('view')) {
        switchScheduleViewMode(urlParams.get('view'), false);
    } else {
        try {
            const savedView = localStorage.getItem('apjad_jurusan_jadwal_view');
            if (savedView === 'table' || savedView === 'card') {
                switchScheduleViewMode(savedView, false);
            }
        } catch (e) {}
    }
});

document.addEventListener('click', function (e) {
    if (e.target && e.target.classList.contains('modal-backdrop')) {
        closeModal(e.target.id);
    }
});
</script>
@endsection
