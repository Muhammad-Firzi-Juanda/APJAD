@extends('layouts.app')

@section('title', 'APJAD - Penjadwalan Kuliah Fakultas')

@section('content')
<div class="admin-layout">
    @include('partials.smart-sidebar', ['active' => 'penjadwalan', 'activeFakultas' => 'penjadwalan'])

    <main class="admin-main">
        <header class="admin-header">
            @include('partials.smart-user-badge')
        </header>

        <section class="admin-content">
            {{-- Flash Messages --}}
            @if(session('flash_success'))
                <div style="background:#dcfce7; border:1px solid #86efac; color:#15803d; padding:12px 16px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">
                    <span>{{ session('flash_success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:#15803d;font-weight:700;">✕</button>
                </div>
            @endif

            @if(session('flash_error'))
                <div style="background:#fee2e2; border:1px solid #fca5a5; color:#b91c1c; padding:12px 16px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">
                    <span>{{ session('flash_error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:#b91c1c;font-weight:700;">✕</button>
                </div>
            @endif

            @if($errors->any())
                <div style="background:#fee2e2; border:1px solid #fca5a5; color:#b91c1c; padding:12px 16px; border-radius:8px; margin-bottom:20px;">
                    <ul style="margin:0; padding-left:20px;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $totalGagalLog = count($generateReport['kegagalan'] ?? []);
                if (request('tab') === 'log') {
                    $activePenjadwalanTab = 'log';
                } elseif (
                    request('tab') === 'jadwal'
                    || request()->hasAny(['tipe_jadwal', 'hari', 'ruangan_id', 'kategori', 'kelas', 'q', 'sem', 'view'])
                    || session()->has('flash_success')
                ) {
                    $activePenjadwalanTab = 'jadwal';
                } else {
                    $activePenjadwalanTab = 'generator';
                }
                $semesterKeys = $jadwalsPerSemester->keys()->values()->all();
                $initialSemester = (int) (request('sem') && in_array((int) request('sem'), $semesterKeys, true)
                    ? request('sem')
                    : ($semesterKeys[0] ?? 1));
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
            </style>

            {{-- Header Toolbar --}}
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:16px;">
                <div>
                    <h1 class="page-title" style="margin-bottom:4px;">Penjadwalan Kuliah Fakultas</h1>
                    <p style="color:#64748b; font-size:14px; margin:0;">
                        Generate jadwal kuliah otomatis bebas bentrok untuk MK Universitas (MKWU) dan MK Fakultas (MKWF).
                    </p>
                </div>
                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    {{-- Tombol Input Penjadwalan Manual --}}
                    <button type="button" onclick="openModal('modalInputManualJadwal')" style="display:inline-flex; align-items:center; gap:6px; background:#0284c7; color:#fff; border:none; padding:9px 16px; border-radius:6px; font-weight:600; cursor:pointer; font-size:13px; box-shadow:0 2px 6px rgba(2,132,199,0.25);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Input Penjadwalan Manual</span>
                    </button>

                    @if($totalJadwal > 0)
                        {{-- Tombol Simpan Jadwal ke Riwayat --}}
                        <button type="button" onclick="openModal('modalSaveSchedule')" style="display:inline-flex; align-items:center; gap:6px; background:#16a34a; color:#fff; border:none; padding:9px 15px; border-radius:6px; font-weight:600; cursor:pointer; font-size:13px; box-shadow:0 2px 6px rgba(22,163,74,0.25);">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                            <span>Simpan Jadwal</span>
                        </button>

                        {{-- Tombol Reset Jadwal (Buka Modal Pilihan Manual/Otomatis/Keduanya + Verifikasi) --}}
                        <button type="button" onclick="openResetJadwalModal()" style="display:inline-flex; align-items:center; gap:6px; background:#fee2e2; color:#dc2626; border:1px solid #fecaca; padding:9px 14px; border-radius:6px; font-weight:600; cursor:pointer; font-size:13px;" title="Pilih reset jadwal otomatis, manual, atau keduanya">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            <span>Reset Jadwal</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Navbar 3 Halaman: Penjadwalan Kuliah (Generator) | Jadwal Kuliah (Hasil per Semester) | Log (Diagnosa) --}}
            <div class="penjadwalan-tab-navbar">
                <button type="button" id="tabBtnGenerator" class="penjadwalan-tab-btn {{ $activePenjadwalanTab === 'generator' ? 'active' : '' }}" onclick="switchPenjadwalanTab('generator')">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                    </svg>
                    <span>Penjadwalan Kuliah</span>
                </button>

                <button type="button" id="tabBtnJadwal" class="penjadwalan-tab-btn {{ $activePenjadwalanTab === 'jadwal' ? 'active' : '' }}" onclick="switchPenjadwalanTab('jadwal')">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <span>Jadwal Kuliah</span>
                    <span style="background:#dbeafe; color:#1d4ed8; font-size:11px; font-weight:700; padding:1px 8px; border-radius:12px;">{{ $totalJadwal }}</span>
                </button>

                <button type="button" id="tabBtnLog" class="penjadwalan-tab-btn {{ $activePenjadwalanTab === 'log' ? 'active' : '' }}" onclick="switchPenjadwalanTab('log')">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                    <span>Log</span>
                    @if($totalGagalLog > 0)
                        <span style="background:#fee2e2; color:#dc2626; font-size:11px; font-weight:700; padding:1px 8px; border-radius:12px;">{{ $totalGagalLog }}</span>
                    @endif
                </button>
            </div>

            <div id="panel-generator" style="display:{{ $activePenjadwalanTab === 'generator' ? 'block' : 'none' }};">
            {{-- 4 KPI Cards --}}
            <div class="stats-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap:16px; margin-bottom:24px;">
                <div class="stat-card">
                    <div class="stat-icon users-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">Total Jadwal Terplot</div>
                        <div class="stat-value">{{ $totalJadwal }}</div>
                        <div style="font-size:11.5px; color:#64748b; margin-top:3px; font-weight:500;">
                            <span style="color:#0284c7; font-weight:700;">{{ $totalManual }}</span> Manual • <span style="color:#16a34a; font-weight:700;">{{ $totalOtomatis }}</span> Otomatis
                        </div>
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
                        <div class="stat-label">Total SKS Terjadwal</div>
                        <div class="stat-value">{{ $totalSks }}</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon mkwu-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">Jadwal MKWU (Univ)</div>
                        <div class="stat-value">{{ $totalMkwu }} / {{ $mkwuCount }} MK</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon mkwf-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">Jadwal MKWF (Fakultas)</div>
                        <div class="stat-value">{{ $totalMkwf }} / {{ $mkwfCount }} MK</div>
                    </div>
                </div>
            </div>

            {{-- Generator Section Card --}}
            <div class="card" style="background:#fff; border:1px solid #cbd5e1; border-radius:12px; padding:22px; margin-bottom:28px; box-shadow:0 2px 8px rgba(0,0,0,0.04);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; border-bottom:1px solid #f1f5f9; padding-bottom:12px;">
                    <div>
                        <h3 style="margin:0 0 4px; font-size:16px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2.5"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                            Generator Jadwal Otomatis Bebas Bentrok
                        </h3>
                        <p style="margin:0; font-size:13px; color:#64748b;">
                            Engine penjadwalan cerdas mengoptimalkan ruangan Fakultas, menghindari tabrakan jam mengajar dosen, dan mendistribusikan kelas secara merata.
                        </p>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <span style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0; font-size:12px; font-weight:600; padding:4px 10px; border-radius:20px;">
                            Auditorium Siap: {{ ($auditoriumRooms ?? collect())->count() }}
                        </span>
                        <span style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:12px; font-weight:600; padding:4px 10px; border-radius:20px;">
                            Ruangan Diambil: {{ ($regularRooms ?? collect())->count() }}
                        </span>
                    </div>
                </div>

                <form action="{{ route('fakultas.penjadwalan.generate') }}" method="POST">
                    @csrf
                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:18px; margin-bottom:14px;">
                        {{-- Tahun Pelajaran --}}
                        <div>
                            <label for="inputTahunAjaran" style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">
                                Tahun Pelajaran <span style="color:#ef4444;">*</span>
                            </label>
                            <input type="text" id="inputTahunAjaran" name="tahun_ajaran" value="{{ old('tahun_ajaran', $jadwalMeta['tahun_ajaran'] ?? (date('Y').'/'.(date('Y')+1))) }}" placeholder="Contoh: 2025/2026" required oninput="updatePeriodePreview()" style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff; box-sizing:border-box;">
                        </div>

                        {{-- Periode Semester (Hanya 1,3,5,7 Ganjil atau 2,4,6,8 Genap) --}}
                        <div>
                            <label for="selectSemesterMode" style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">
                                Periode Semester <span style="color:#ef4444;">*</span>
                            </label>
                            <select id="selectSemesterMode" name="semester_mode" required onchange="updatePeriodePreview()" style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                                <option value="ganjil" {{ old('semester_mode', $jadwalMeta['semester_mode'] ?? 'ganjil') === 'ganjil' ? 'selected' : '' }}>Semester 1, 3, 5, 7 (Otomatis Ganjil)</option>
                                <option value="genap" {{ old('semester_mode', $jadwalMeta['semester_mode'] ?? 'ganjil') === 'genap' ? 'selected' : '' }}>Semester 2, 4, 6, 8 (Otomatis Genap)</option>
                            </select>
                        </div>

                        {{-- Target Mata Kuliah --}}
                        <div>
                            <label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">
                                Target Mata Kuliah <span style="color:#ef4444;">*</span>
                            </label>
                            <select name="target_mk" required style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                                <option value="all" selected>Semua (MKWU Universitas &amp; MKWF Fakultas)</option>
                                <option value="UNV">Khusus MKWU (Mata Kuliah Wajib Universitas)</option>
                                <option value="FST">Khusus MKWF (Mata Kuliah Wajib Fakultas)</option>
                            </select>
                        </div>
                    </div>

                    {{-- Preview Otomatis Tahun Pelajaran + Ganjil/Genap --}}
                    <div style="margin-bottom:18px; display:inline-flex; align-items:center; gap:8px; background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; padding:7px 14px; border-radius:8px; font-size:13px; font-weight:600;">
                        <span>Label Periode Otomatis:</span>
                        <strong id="previewPeriodeLabel" style="color:#0f172a;">{{ $jadwalMeta['judul'] ?? (date('Y').'/'.(date('Y')+1).' Ganjil') }}</strong>
                    </div>

                    {{-- Pilihan Hari Tersedia --}}
                    <div style="margin-bottom:18px;">
                        <label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:8px;">
                            Pilihan Hari Kuliah:
                        </label>
                        <div style="display:flex; flex-wrap:wrap; gap:16px;">
                            @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $hari)
                                <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; font-weight:500; color:#1e293b; cursor:pointer;">
                                    <input type="checkbox" name="hari[]" value="{{ $hari }}" checked style="width:16px; height:16px; accent-color:#2563eb;">
                                    {{ $hari }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Pilihan Jam Mulai --}}
                    <div style="margin-bottom:24px;">
                        <label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:8px;">
                            Slot Waktu Kuliah (Jam Mulai):
                        </label>
                        <div style="display:flex; flex-wrap:wrap; gap:14px;">
                            @foreach(['07:30', '10:00', '13:00', '14:50', '15:30'] as $jam)
                                <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; background:#f8fafc; border:1px solid #e2e8f0; padding:8px 14px; border-radius:6px; cursor:pointer;">
                                    <input type="checkbox" name="jam_mulai[]" value="{{ $jam }}" checked style="width:16px; height:16px; accent-color:#2563eb;">
                                    <span><strong>{{ $jam }}</strong></span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <button type="submit" style="background:#2563eb; color:#fff; border:none; padding:12px 24px; border-radius:8px; font-size:14px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:8px; box-shadow:0 2px 6px rgba(37,99,235,0.3);">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                        <span>Mulai Generate Jadwal Sekarang</span>
                    </button>
                </form>
            </div>
            </div>

            <div id="panel-jadwal" style="display:{{ $activePenjadwalanTab === 'jadwal' ? 'block' : 'none' }};">
            {{-- Filter Bar Tabel Jadwal --}}
            <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:20px;">
                <form action="{{ route('fakultas.penjadwalan') }}" method="GET" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
                    <input type="hidden" name="tab" value="jadwal">
                    <input type="hidden" name="view" id="filterViewModeInput" value="{{ request('view') === 'table' ? 'table' : 'card' }}">
                    <select name="tipe_jadwal" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <option value="">Semua Tipe (Manual & Otomatis)</option>
                        <option value="manual" {{ request('tipe_jadwal') === 'manual' ? 'selected' : '' }}>Khusus Jadwal Manual</option>
                        <option value="otomatis" {{ request('tipe_jadwal') === 'otomatis' ? 'selected' : '' }}>Khusus Jadwal Otomatis</option>
                    </select>

                    <select name="hari" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <option value="">Semua Hari</option>
                        @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $h)
                            <option value="{{ $h }}" {{ request('hari') === $h ? 'selected' : '' }}>{{ $h }}</option>
                        @endforeach
                    </select>

                    <select name="ruangan_id" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <option value="">Semua Ruangan / Auditorium</option>
                        @foreach($allRooms as $r)
                            <option value="{{ $r->id }}" {{ request('ruangan_id') == $r->id ? 'selected' : '' }}>{{ $r->nama ?? $r->kode }} ({{ $r->tipe }})</option>
                        @endforeach
                    </select>

                    <select name="kategori" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <option value="">Semua Kategori MK</option>
                        <option value="UNV" {{ request('kategori') === 'UNV' ? 'selected' : '' }}>MKWU (Universitas)</option>
                        <option value="FST" {{ request('kategori') === 'FST' ? 'selected' : '' }}>MKWF (Fakultas)</option>
                    </select>

                    <select name="kelas" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <option value="">Semua Kelas</option>
                        @foreach(($availableKelas ?? collect()) as $kls)
                            <option value="{{ $kls }}" {{ strtoupper((string) request('kelas')) === $kls ? 'selected' : '' }}>Kelas {{ $kls }}</option>
                        @endforeach
                    </select>

                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama MK, kode MK, nama/kode dosen..." style="flex:1; min-width:210px; padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">

                    <button type="submit" style="padding:8px 16px; background:#0f172a; color:#fff; border:none; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">Filter</button>
                    <a href="{{ route('fakultas.penjadwalan', ['tab' => 'jadwal']) }}" style="padding:8px 14px; background:#f1f5f9; color:#475569; text-decoration:none; border-radius:6px; font-size:13px; font-weight:500;">Reset</a>
                </form>
            </div>

            {{-- Tampilan Hasil Jadwal Kuliah Per Hari (Card View, Grouped by MK) --}}
            <style>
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
                    font-size: 12px;
                    font-weight: 700;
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
            </style>

            @php
                $initialViewMode = request('view') === 'table' ? 'table' : 'card';
            @endphp

            <div class="schedule-board-wrapper">
                <div class="schedule-board-header">
                    <div>
                        <h2 style="margin:0; font-size:19px; font-weight:700; color:#1e293b;">
                            Jadwal Kuliah {{ $jadwalMeta['judul'] ?? (date('Y').'/'.(date('Y')+1).' Ganjil') }}
                        </h2>
                        <span id="scheduleViewSubtitle" style="font-size:12px; color:#64748b;">
                            @if($initialViewMode === 'table')
                                Dipisahkan per semester dan per hari dalam bentuk tabel terurut jam (setiap kelas ditampilkan terpisah) — klik tombol Detail untuk melihat rincian atau edit.
                            @else
                                Dipisahkan per semester. MK dengan banyak kelas digabungkan — klik kartu untuk melihat perbandingan detail antar kelas.
                            @endif
                        </span>
                    </div>
                    <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                        <span style="font-size:12.5px; color:#64748b;">
                            Menampilkan <strong>{{ $jadwals->count() }}</strong> jadwal (<strong>{{ $totalManual }}</strong> manual, <strong>{{ $totalOtomatis }}</strong> otomatis)
                        </span>
                        <div class="view-mode-switcher" role="group" aria-label="Pilih mode tampilan jadwal">
                            <button type="button" id="btnViewModeCard" class="view-mode-btn {{ $initialViewMode === 'card' ? 'active' : '' }}" onclick="switchScheduleViewMode('card')">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                                <span>Mode Kartu</span>
                            </button>
                            <button type="button" id="btnViewModeTable" class="view-mode-btn {{ $initialViewMode === 'table' ? 'active' : '' }}" onclick="switchScheduleViewMode('table')">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                                <span>Mode Tabel</span>
                            </button>
                        </div>
                    </div>
                </div>

                @if($jadwalsPerSemester->isNotEmpty())
                    <div class="semester-pagination-bar">
                        <div class="semester-page-pills">
                            <span style="font-size:12.5px; font-weight:700; color:#475569; margin-right:4px;">Halaman Semester:</span>
                            @foreach($jadwalsPerSemester as $smtNum => $smtJadwals)
                                <button type="button"
                                        class="semester-page-btn {{ (int) $smtNum === $initialSemester ? 'active' : '' }}"
                                        data-sem-page="{{ $smtNum }}"
                                        onclick="showSemesterPage({{ $smtNum }})">
                                    <span>Semester {{ $smtNum }}</span>
                                    <span style="background:rgba(15,23,42,0.12); padding:1px 7px; border-radius:10px; font-size:11px;">{{ $smtJadwals->count() }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @foreach($jadwalsPerSemester as $smtNum => $smtJadwals)
                        @php
                            $smtPerHari = $smtJadwals->groupBy('hari');
                            $smtTotalSks = $smtJadwals->sum(fn ($x) => $x->rombel->mataKuliah->sks ?? 0);
                            $isInitialSem = ((int) $smtNum === $initialSemester);

                            $buildJadwalPayload = function ($j) {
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
                                $ruangan = $j->ruangan->nama ?? ($j->ruangan->name ?? '-');
                                $isUniv = str_starts_with($kodeMkRaw, 'UNV') || ($j->rombel->mataKuliah->kategori ?? '') === 'MK Universitas';
                                $kategoriLabel = $isUniv ? 'MKWU - Universitas' : 'MKWF - Fakultas';
                                $waktuStr = substr($j->jam_mulai, 0, 5) . ' - ' . substr($j->jam_selesai, 0, 5);
                                $prodiQuotaSummary = $j->rombel->mataKuliah->prodi_quota_summary ?? null;
                                $isGabunganProdi = (bool) ($j->rombel->mataKuliah->is_gabungan_prodi ?? false);

                                return [
                                    'id' => $j->id,
                                    'update_url' => route('fakultas.penjadwalan.update', $j->id),
                                    'delete_url' => route('fakultas.penjadwalan.destroy-single', $j->id),
                                    'kode_mk' => $kodeMkClean,
                                    'nama_mk' => $namaMk,
                                    'sks' => $sks,
                                    'butuh_lab' => (bool) ($j->rombel->mataKuliah->butuh_lab ?? false),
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
                                    'ruangan_id' => $j->ruangan_id,
                                    'dosen_ketua' => $dosenKetua,
                                    'dosen_anggota_1' => $anggota1,
                                    'dosen_anggota_2' => $anggota2,
                                    'dosen_anggota_3' => $anggota3,
                                    'dosen_id' => $j->dosen_id ?: ($j->rombel?->dosen_pengampu_id),
                                    'dosen_anggota_1_id' => $j->dosen_anggota_1_id ?: ($j->rombel?->dosen_anggota_1_id),
                                    'dosen_anggota_2_id' => $j->dosen_anggota_2_id ?: ($j->rombel?->dosen_anggota_2_id),
                                    'dosen_anggota_3_id' => $j->dosen_anggota_3_id ?: ($j->rombel?->dosen_anggota_3_id),
                                    'is_manual' => (bool) $j->is_manual,
                                ];
                            };

                            $resolveMkGroupKey = function ($j) {
                                $rawKode = trim((string) ($j->rombel->mataKuliah->kode_mk ?? ''));
                                $cleanKode = preg_replace('/-[A-Z]$/', '', $rawKode);
                                $nama = mb_strtolower(trim((string) ($j->rombel->mataKuliah->nama_mk ?? '-')));
                                return ($cleanKode !== '' ? $cleanKode : $nama) . '|' . $nama;
                            };

                            // Kelompokkan seluruh jadwal MK pada semester ini untuk mendeteksi kelas di hari lain
                            $allMkInSemester = $smtJadwals->groupBy($resolveMkGroupKey);
                        @endphp
                        <div class="semester-schedule-block" data-semester-block="{{ $smtNum }}" style="border-bottom:1px solid #e2e8f0; display:{{ $isInitialSem ? 'block' : 'none' }};">
                            <div style="padding:12px 20px; background:#eff6ff; border-bottom:1px solid #dbeafe; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <span style="background:#0860be; color:#fff; font-size:12px; font-weight:700; padding:3px 10px; border-radius:6px;">Semester {{ $smtNum }}</span>
                                    <span style="font-size:13px; font-weight:600; color:#1e3a8a;">Jadwal Kuliah {{ $jadwalMeta['judul'] ?? '' }}</span>
                                </div>
                                <span style="font-size:12px; font-weight:600; color:#475569;">
                                    {{ $smtJadwals->count() }} Jadwal &middot; {{ $smtTotalSks }} SKS
                                </span>
                            </div>

                            {{-- MODE 1: TAMPILAN KARTU (CARD VIEW) --}}
                            <div class="schedule-board-grid schedule-view-card" style="display:{{ $initialViewMode === 'card' ? 'grid' : 'none' }};">
                                @php
                                    $hariUrutan = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6];
                                @endphp
                                @foreach($hariList as $hariNama)
                                    @php
                                        $dayItems = $smtPerHari->get($hariNama, collect())
                                            ->sortBy(fn ($j) => [
                                                substr((string) ($j->jam_mulai ?? '99:99'), 0, 5),
                                                substr((string) ($j->jam_selesai ?? '99:99'), 0, 5),
                                            ])
                                            ->values();
                                        $groupedByMk = $dayItems->groupBy($resolveMkGroupKey)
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
                                                    $groupPayloads = $sortedGroup->map($buildJadwalPayload)->values()->all();
                                                    $firstPayload = $groupPayloads[0];
                                                    $classCount = count($groupPayloads);
                                                    $kelasList = array_column($groupPayloads, 'kelas');
                                                    $kelasLabel = implode(', ', $kelasList);

                                                    $otherDayClasses = $allMkInSemester
                                                        ->get($mkGroupKey, collect())
                                                        ->filter(fn ($j) => $j->hari !== $hariNama)
                                                        ->sortBy(fn ($j) => [
                                                            $hariUrutan[$j->hari] ?? 9,
                                                            substr((string) ($j->jam_mulai ?? '99:99'), 0, 5),
                                                            substr((string) ($j->jam_selesai ?? '99:99'), 0, 5),
                                                        ])
                                                        ->map($buildJadwalPayload)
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

                            {{-- MODE 2: TAMPILAN TABEL PER HARI (TERURUT JAM, TANPA PENGGABUNGAN MK) --}}
                            <div class="schedule-view-table" style="display:{{ $initialViewMode === 'table' ? 'block' : 'none' }}; padding:20px; background:#f8fafc;">
                                @foreach($hariList as $hariNama)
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
                                                            $rowPayload = $buildJadwalPayload($jRow);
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
                        @foreach($hariList as $hariNama)
                            <div>
                                <h3 class="schedule-day-col-title">{{ $hariNama }}</h3>
                                <div class="schedule-empty-card">
                                    Tidak ada jadwal kuliah !
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="schedule-view-table" style="display:{{ $initialViewMode === 'table' ? 'block' : 'none' }}; padding:20px; background:#f8fafc;">
                        <div class="schedule-empty-card" style="text-align:center;">
                            Tidak ada jadwal kuliah untuk ditampilkan dalam bentuk tabel!
                        </div>
                    </div>
                @endif
            </div>
            </div>

            {{-- ================================================================= --}}
            {{-- HALAMAN 3: LOG & DIAGNOSA GENERATE JADWAL                        --}}
            {{-- ================================================================= --}}
            <div id="panel-log" style="display:{{ $activePenjadwalanTab === 'log' ? 'block' : 'none' }};">
                @include('partials.jadwal-gagal-report', ['generateReport' => $generateReport ?? null])
            </div>

            @include('partials.grouped-class-modal')

            @include('partials.schedule-save-and-reset-modals', [
                'saveAction' => route('fakultas.riwayat-jadwal.store'),
                'resetAction' => route('fakultas.penjadwalan.destroy-all'),
                'defaultTitle' => 'Jadwal Kuliah Fakultas ' . ($jadwalMeta['judul'] ?? (date('Y').'/'.(date('Y')+1).' Ganjil')),
                'scopeLabel' => 'Fakultas ' . ($faculty->kode ?? ''),
                'filterProdiId' => null,
            ])

            {{-- MODAL DETAIL JADWAL (MUNCUL SAAT SINGLE CARD DIKLIK) --}}
            <div class="modal-backdrop" id="modalDetailJadwal">
                <div class="modal-window" style="max-width:540px;">
                    <div class="modal-header-blue">
                        <h3 id="detailJadwalTitle">Detail Jadwal Kuliah</h3>
                    </div>
                    <div class="modal-body" style="padding:20px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:14px;">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <span id="detailKodeMk" style="background:#e0f2fe; color:#0369a1; font-weight:700; font-size:12px; padding:3px 10px; border-radius:6px;">-</span>
                                <span id="detailKelas" style="background:#eff6ff; color:#1d4ed8; font-weight:700; font-size:12px; padding:3px 10px; border-radius:6px;">Kelas -</span>
                                <span id="detailKategori" style="background:#f3e8ff; color:#7e22ce; font-weight:700; font-size:11.5px; padding:3px 10px; border-radius:6px;">-</span>
                            </div>
                            <span id="detailTipeBadge" style="font-size:11.5px; font-weight:700; padding:3px 10px; border-radius:12px; background:#f1f5f9; color:#475569;">-</span>
                        </div>

                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; display:grid; grid-template-columns:1fr 1fr; gap:12px; font-size:13px; margin-bottom:14px;">
                            <div>
                                <div style="font-size:11px; color:#64748b; font-weight:600;">HARI &amp; WAKTU</div>
                                <div id="detailHariWaktu" style="font-weight:700; color:#0f172a; margin-top:2px;">-</div>
                            </div>
                            <div>
                                <div style="font-size:11px; color:#64748b; font-weight:600;">RUANGAN</div>
                                <div id="detailRuangan" style="font-weight:700; color:#0f172a; margin-top:2px;">-</div>
                            </div>
                            <div>
                                <div style="font-size:11px; color:#64748b; font-weight:600;">BOBOT SKS / SEMESTER</div>
                                <div id="detailSksSem" style="font-weight:700; color:#0f172a; margin-top:2px;">-</div>
                            </div>
                            <div>
                                <div style="font-size:11px; color:#64748b; font-weight:600;">KAPASITAS KURSI</div>
                                <div id="detailKapasitas" style="font-weight:700; color:#0f172a; margin-top:2px;">-</div>
                            </div>
                            <div id="detailProdiQuotaRow" style="grid-column:span 2; display:none; padding-top:8px; border-top:1px dashed #cbd5e1;">
                                <div style="font-size:11px; color:#4f46e5; font-weight:700;">PRODI PESERTA &amp; PEMBAGIAN KUOTA</div>
                                <div id="detailProdiQuota" style="font-weight:600; color:#1e1b4b; margin-top:2px;">-</div>
                            </div>
                        </div>

                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; font-size:13px; margin-bottom:18px;">
                            <div style="font-size:11px; color:#64748b; font-weight:600; margin-bottom:6px;">TIM DOSEN PENGAMPU</div>
                            <div id="detailTimDosen" style="color:#0f172a; line-height:1.6;">-</div>
                        </div>

                        <div class="modal-footer-buttons" style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                            <form id="formDeleteFromDetail" method="POST" style="display:inline;" onsubmit="return apjadConfirmForm(event, this, { title: 'Hapus Jadwal Kuliah', message: 'Apakah Anda yakin ingin menghapus jadwal kuliah ini?', confirmText: 'Iya, Hapus' });">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background:#fee2e2; color:#dc2626; border:1px solid #fecaca; padding:8px 14px; border-radius:6px; font-weight:600; font-size:13px; cursor:pointer;">Hapus Jadwal</button>
                            </form>
                            <div style="display:flex; gap:8px;">
                                <button type="button" class="btn-modal-cancel" onclick="closeModal('modalDetailJadwal')">Tutup</button>
                                <button type="button" id="btnEditFromDetail" style="background:#0860be; color:#fff; border:none; padding:8px 16px; border-radius:6px; font-weight:600; font-size:13px; cursor:pointer;">Edit Jadwal</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

{{-- MODAL INPUT PENJADWALAN MANUAL FAKULTAS --}}
<div class="modal-backdrop" id="modalInputManualJadwal">
    <div class="modal-window" style="max-width: 600px;">
        <div class="modal-header-blue">
            <h3>Input Penjadwalan Manual (MKWU / MKWF)</h3>
        </div>
        <div class="modal-body">
            <div style="background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; padding:10px 14px; border-radius:8px; font-size:12.5px; margin-bottom:16px; display:flex; align-items:flex-start; gap:8px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0; margin-top:1px;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                <div>
                    <strong>Penjadwalan Manual:</strong> Cukup pilih Mata Kuliah lalu tentukan <strong>Hari, Jam, dan Ruangan</strong>. Kelas, kapasitas kursi, dan tim dosen diambil otomatis dari data Mata Kuliah. Jadwal manual <u>aman dan tidak tertimpa</u> saat generate otomatis.
                </div>
            </div>

            <form action="{{ route('fakultas.penjadwalan.manual.store') }}" method="POST" class="modal-form" id="formInputManualJadwal">
                @csrf
                <div class="modal-form-row">
                    <label for="manual_mk_id">Mata Kuliah <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <select name="mata_kuliah_detail_id" id="manual_mk_id" required onchange="onManualCourseChange(this)" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                            @if($availableCourses->isEmpty())
                                <option value="">-- Semua Mata Kuliah MKWU &amp; MKWF sudah terjadwal --</option>
                            @else
                                <option value="">-- Pilih Mata Kuliah yang Belum Terjadwal --</option>
                            @endif
                            @foreach($availableCourses as $mk)
                                @php
                                    $anggotaList = collect([
                                        $mk->dosenAnggota?->nama,
                                        $mk->dosenAnggota2?->nama,
                                        $mk->dosenAnggota3?->nama,
                                    ])->filter()->implode(', ');
                                @endphp
                                <option value="{{ $mk->id }}" 
                                    data-sks="{{ $mk->sks }}" 
                                    data-butuh-lab="{{ $mk->butuh_lab ? '1' : '0' }}"
                                    data-sem="{{ $mk->semester }}"
                                    data-kelas="{{ $mk->kelas ?? 'A' }}"
                                    data-kapasitas="{{ $mk->kapasitas_per_kelas ?? 40 }}"
                                    data-prodi-quota="{{ $mk->prodi_quota_summary ?? '' }}"
                                    data-ketua-nama="{{ $mk->dosenKetua?->nama ?? 'Belum diatur' }}"
                                    data-anggota-nama="{{ $anggotaList ?: '-' }}">
                                    [{{ preg_replace('/-[A-Z]$/', '', $mk->kode_mk) }}] {{ $mk->nama_mk }} — Kelas {{ $mk->kelas ?? 'A' }} ({{ $mk->sks }} SKS - Sem {{ $mk->semester }}){{ $mk->prodi_quota_summary ? ' • ' . $mk->prodi_quota_summary : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Pratinjau Info Mata Kuliah (Read-only) --}}
                <div id="manualCourseInfoBox" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px; margin-bottom:14px; font-size:12.5px; color:#334155;">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                        <div><span style="color:#64748b;">Kelas:</span> <strong id="manual_info_kelas">-</strong></div>
                        <div><span style="color:#64748b;">Kapasitas Kursi:</span> <strong id="manual_info_kapasitas">-</strong></div>
                        <div id="manual_info_prodi_row" style="grid-column:span 2; display:none;"><span style="color:#4f46e5; font-weight:600;">Prodi &amp; Kuota:</span> <strong id="manual_info_prodi" style="color:#1e1b4b;">-</strong></div>
                        <div style="grid-column:span 2;"><span style="color:#64748b;">Dosen Ketua:</span> <strong id="manual_info_ketua">-</strong></div>
                        <div style="grid-column:span 2;"><span style="color:#64748b;">Dosen Anggota:</span> <span id="manual_info_anggota">-</span></div>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1.4fr; gap:12px; margin-bottom:14px;">
                    <div>
                        <label for="manual_hari" style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Hari Kuliah <span style="color:#ef4444;">*</span></label>
                        <select name="hari" id="manual_hari" required onchange="onManualHariChange()" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                            <option value="Senin">Senin</option>
                            <option value="Selasa">Selasa</option>
                            <option value="Rabu">Rabu</option>
                            <option value="Kamis">Kamis</option>
                            <option value="Jumat">Jumat</option>
                            <option value="Sabtu">Sabtu</option>
                        </select>
                    </div>
                    <div>
                        <label for="manual_slot_waktu" style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Slot Waktu Tersisa (Sesuai SKS, Hari &amp; Ruangan) <span style="color:#ef4444;">*</span></label>
                        <select id="manual_slot_waktu" required onchange="onManualSlotChange(this)" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                            <option value="">-- Pilih Mata Kuliah dulu --</option>
                        </select>
                        <input type="hidden" name="jam_mulai" id="manual_jam_mulai" value="07:30">
                        <input type="hidden" name="jam_selesai" id="manual_jam_selesai" value="09:10">
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="manual_ruangan_id">Auditorium / Ruangan (Opsional)</label>
                    <div class="modal-input-container">
                        <select name="ruangan_id" id="manual_ruangan_id" onchange="onManualHariChange()" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                            <option value="">-- Tanpa Ruangan / Opsional --</option>
                            @if(($auditoriumRooms ?? collect())->isNotEmpty())
                                <optgroup label="Auditorium / Aula (Utama Fakultas)">
                                    @foreach($auditoriumRooms as $r)
                                        <option value="{{ $r->id }}">
                                            {{ $r->nama ?? $r->kode }} ({{ $r->tipe }}, Kapasitas: {{ $r->kapasitas }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if(($regularRooms ?? collect())->isNotEmpty())
                                <optgroup label="Ruangan Kelas (Diambil Fakultas)">
                                    @foreach($regularRooms as $r)
                                        <option value="{{ $r->id }}">
                                            {{ $r->nama ?? $r->kode }} ({{ $r->tipe }}, Kapasitas: {{ $r->kapasitas }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>
                </div>

                <div class="modal-footer-buttons" style="margin-top:24px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalInputManualJadwal')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0284c7;">Simpan Penjadwalan Manual</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL EDIT PENJADWALAN (MENGUBAH JADWAL OTOMATIS/MANUAL MENJADI MANUAL TERSIMPAN) --}}
<div class="modal-backdrop" id="modalEditJadwal">
    <div class="modal-window" style="max-width: 600px;">
        <div class="modal-header-blue">
            <h3>Edit Penjadwalan Kuliah (MKWU / MKWF)</h3>
        </div>
        <div class="modal-body">
            <div style="background:#fef3c7; border:1px solid #fde68a; color:#92400e; padding:10px 14px; border-radius:8px; font-size:12.5px; margin-bottom:16px; display:flex; align-items:flex-start; gap:8px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0; margin-top:1px;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                <div>
                    <strong>Perubahan Jadwal:</strong> Jadwal yang Anda edit akan otomatis <u>ditandai sebagai Jadwal Manual</u> sehingga aman saat generate otomatis di kemudian hari.
                </div>
            </div>

            <form id="formEditJadwal" method="POST" class="modal-form">
                @csrf
                @method('PUT')

                <div style="background:#f1f5f9; border-radius:8px; padding:10px 14px; margin-bottom:16px;">
                    <span style="font-size:11px; text-transform:uppercase; font-weight:700; color:#64748b; letter-spacing:0.5px;">Mata Kuliah Terpilih</span>
                    <div id="edit_mk_info" style="font-size:14px; font-weight:700; color:#0f172a; margin-top:2px;">-</div>
                    <div id="edit_kelas_info" style="font-size:12px; color:#475569; margin-top:3px;">-</div>
                </div>

                <input type="hidden" id="edit_jadwal_id" value="">
                <input type="hidden" id="edit_sks" value="2">
                <input type="hidden" id="edit_butuh_lab" value="0">

                <div style="display:grid; grid-template-columns: 1fr 1.4fr; gap:12px; margin-bottom:14px;">
                    <div>
                        <label for="edit_hari" style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Hari Kuliah <span style="color:#ef4444;">*</span></label>
                        <select name="hari" id="edit_hari" required onchange="populateEditTimeSlots()" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                            <option value="Senin">Senin</option>
                            <option value="Selasa">Selasa</option>
                            <option value="Rabu">Rabu</option>
                            <option value="Kamis">Kamis</option>
                            <option value="Jumat">Jumat</option>
                            <option value="Sabtu">Sabtu</option>
                        </select>
                    </div>
                    <div>
                        <label for="edit_slot_waktu" style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Slot Waktu Tersisa (Sesuai SKS, Hari &amp; Ruangan) <span style="color:#ef4444;">*</span></label>
                        <select id="edit_slot_waktu" required onchange="onEditSlotChange(this)" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                        </select>
                        <input type="hidden" name="jam_mulai" id="edit_jam_mulai" value="07:30">
                        <input type="hidden" name="jam_selesai" id="edit_jam_selesai" value="09:10">
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="edit_ruangan_id">Auditorium / Ruangan (Opsional)</label>
                    <div class="modal-input-container">
                        <select name="ruangan_id" id="edit_ruangan_id" onchange="populateEditTimeSlots()" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                            <option value="">-- Tanpa Ruangan / Opsional --</option>
                            @if(($auditoriumRooms ?? collect())->isNotEmpty())
                                <optgroup label="Auditorium / Aula (Utama Fakultas)">
                                    @foreach($auditoriumRooms as $r)
                                        <option value="{{ $r->id }}">
                                            {{ $r->nama ?? $r->kode }} ({{ $r->tipe }}, Kapasitas: {{ $r->kapasitas }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if(($regularRooms ?? collect())->isNotEmpty())
                                <optgroup label="Ruangan Kelas (Diambil Fakultas)">
                                    @foreach($regularRooms as $r)
                                        <option value="{{ $r->id }}">
                                            {{ $r->nama ?? $r->kode }} ({{ $r->tipe }}, Kapasitas: {{ $r->kapasitas }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>
                </div>

                <div class="modal-footer-buttons" style="margin-top:24px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalEditJadwal')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0284c7;">Simpan Perubahan Jadwal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const OCCUPIED_SCHEDULE_SLOTS = @json($occupiedScheduleSlots ?? []);

function isRoomSlotOccupied(hari, ruanganId, startMin, endMin, excludeJadwalId = null) {
    if (!ruanganId) return false;
    const toMinutes = (hhmm) => {
        const [h, m] = (hhmm || '00:00').split(':').map(Number);
        return h * 60 + m;
    };
    return OCCUPIED_SCHEDULE_SLOTS.some(slot => {
        if (excludeJadwalId && String(slot.id) === String(excludeJadwalId)) return false;
        if (slot.hari !== hari) return false;
        if (String(slot.ruangan_id || '') !== String(ruanganId)) return false;
        const usedStart = toMinutes(slot.jam_mulai);
        const usedEnd = toMinutes(slot.jam_selesai);
        return startMin < usedEnd && endMin > usedStart;
    });
}

function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('show');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) {
        el.classList.remove('show');
        el.style.display = '';
    }
}

function populateManualTimeSlots(sks, butuhLab = false) {
    const slotSelect = document.getElementById('manual_slot_waktu');
    const mulaiInput = document.getElementById('manual_jam_mulai');
    const selesaiInput = document.getElementById('manual_jam_selesai');
    if (!slotSelect) return;

    const sksNum = Math.max(1, parseInt(sks || '2', 10));
    const isPraktikum = Boolean(butuhLab);
    const durasiMenit = sksNum * (isPraktikum ? 150 : 50);
    const startSlots = ['07:30', '10:00', '13:00', '14:50', '15:30'];

    const toMinutes = (hhmm) => {
        const [h, m] = hhmm.split(':').map(Number);
        return h * 60 + m;
    };
    const toHHMM = (mins) => {
        const h = String(Math.floor(mins / 60)).padStart(2, '0');
        const m = String(mins % 60).padStart(2, '0');
        return `${h}:${m}`;
    };

    const hariEl = document.getElementById('manual_hari');
    const selectedHari = hariEl ? hariEl.value : 'Senin';
    const ruanganEl = document.getElementById('manual_ruangan_id');
    const selectedRuanganId = ruanganEl ? ruanganEl.value : '';

    slotSelect.innerHTML = '';
    const validOptions = [];

    startSlots.forEach(startStr => {
        const startMin = toMinutes(startStr);
        const endMin = startMin + durasiMenit;
        // Hindari melewati jam istirahat siang (12:30-13:00 = 750-780) atau lewat 18:30 (1110)
        if ((startMin < 750 && endMin > 750) || endMin > 1110) {
            return;
        }
        // Hindari waktu Sholat Jumat (11:50 - 12:50 = 710 - 770)
        if (selectedHari === 'Jumat' && startMin < 770 && endMin > 710) {
            return;
        }
        // Hilangkan slot waktu yang sudah terpakai pada hari & ruangan yang dipilih
        if (isRoomSlotOccupied(selectedHari, selectedRuanganId, startMin, endMin)) {
            return;
        }
        const endStr = toHHMM(endMin);
        validOptions.push({ start: startStr, end: endStr });
    });

    if (validOptions.length === 0) {
        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = '-- Semua slot waktu di ruangan & hari ini sudah terpakai --';
        slotSelect.appendChild(emptyOpt);
        if (mulaiInput) mulaiInput.value = '';
        if (selesaiInput) selesaiInput.value = '';
        return;
    }

    validOptions.forEach((opt, idx) => {
        const optionEl = document.createElement('option');
        optionEl.value = `${opt.start}|${opt.end}`;
        optionEl.textContent = `${opt.start} - ${opt.end} (${sksNum} SKS${isPraktikum ? ' Praktikum' : ''})`;
        if (idx === 0) optionEl.selected = true;
        slotSelect.appendChild(optionEl);
    });

    if (mulaiInput && selesaiInput && validOptions.length > 0) {
        mulaiInput.value = validOptions[0].start;
        selesaiInput.value = validOptions[0].end;
    }
}

function onManualSlotChange(select) {
    const val = select.value || '';
    const [mulai, selesai] = val.split('|');
    const mulaiInput = document.getElementById('manual_jam_mulai');
    const selesaiInput = document.getElementById('manual_jam_selesai');
    if (mulai && selesai && mulaiInput && selesaiInput) {
        mulaiInput.value = mulai;
        selesaiInput.value = selesai;
    }
}

function onManualHariChange() {
    const courseSelect = document.getElementById('manual_mk_id');
    if (!courseSelect) return;
    const opt = courseSelect.options[courseSelect.selectedIndex];
    if (opt && opt.value) {
        populateManualTimeSlots(
            opt.getAttribute('data-sks') || '2',
            opt.getAttribute('data-butuh-lab') === '1'
        );
    }
}

function onManualCourseChange(select) {
    const opt = select.options[select.selectedIndex];
    const infoBox = document.getElementById('manualCourseInfoBox');
    const slotSelect = document.getElementById('manual_slot_waktu');

    if (opt && opt.value) {
        if (infoBox) infoBox.style.display = 'block';
        const elKelas = document.getElementById('manual_info_kelas');
        const elKap = document.getElementById('manual_info_kapasitas');
        const elKetua = document.getElementById('manual_info_ketua');
        const elAnggota = document.getElementById('manual_info_anggota');
        if (elKelas) elKelas.textContent = 'Kelas ' + (opt.getAttribute('data-kelas') || 'A');
        if (elKap) elKap.textContent = (opt.getAttribute('data-kapasitas') || '40') + ' kursi';
        const prodiQuotaStr = (opt.getAttribute('data-prodi-quota') || '').trim();
        const elProdiRow = document.getElementById('manual_info_prodi_row');
        const elProdi = document.getElementById('manual_info_prodi');
        if (elProdiRow && elProdi) {
            if (prodiQuotaStr) {
                elProdiRow.style.display = 'block';
                elProdi.textContent = prodiQuotaStr;
            } else {
                elProdiRow.style.display = 'none';
            }
        }
        if (elKetua) elKetua.textContent = opt.getAttribute('data-ketua-nama') || 'Belum diatur';
        if (elAnggota) elAnggota.textContent = opt.getAttribute('data-anggota-nama') || '-';

        populateManualTimeSlots(
            opt.getAttribute('data-sks') || '2',
            opt.getAttribute('data-butuh-lab') === '1'
        );
    } else {
        if (infoBox) infoBox.style.display = 'none';
        if (slotSelect) {
            slotSelect.innerHTML = '<option value="">-- Pilih Mata Kuliah dulu --</option>';
        }
    }
}

function populateEditTimeSlots(preferredStart = null, preferredEnd = null) {
    const slotSelect = document.getElementById('edit_slot_waktu');
    const mulaiInput = document.getElementById('edit_jam_mulai');
    const selesaiInput = document.getElementById('edit_jam_selesai');
    const hariEl = document.getElementById('edit_hari');
    const ruanganEl = document.getElementById('edit_ruangan_id');
    const sksEl = document.getElementById('edit_sks');
    const butuhLabEl = document.getElementById('edit_butuh_lab');
    const jadwalIdEl = document.getElementById('edit_jadwal_id');
    if (!slotSelect) return;

    const selectedHari = hariEl ? hariEl.value : 'Senin';
    const selectedRuanganId = ruanganEl ? ruanganEl.value : '';
    const sksNum = Math.max(1, parseInt(sksEl ? sksEl.value : '2', 10));
    const isPraktikum = butuhLabEl ? butuhLabEl.value === '1' : false;
    const excludeId = jadwalIdEl ? jadwalIdEl.value : null;
    const durasiMenit = sksNum * (isPraktikum ? 150 : 50);
    const startSlots = ['07:30', '10:00', '13:00', '14:50', '15:30'];

    const toMinutes = (hhmm) => {
        const [h, m] = (hhmm || '00:00').split(':').map(Number);
        return h * 60 + m;
    };
    const toHHMM = (mins) => {
        const h = String(Math.floor(mins / 60)).padStart(2, '0');
        const m = String(mins % 60).padStart(2, '0');
        return `${h}:${m}`;
    };

    slotSelect.innerHTML = '';
    const validOptions = [];

    startSlots.forEach(startStr => {
        const startMin = toMinutes(startStr);
        const endMin = startMin + durasiMenit;
        if ((startMin < 750 && endMin > 750) || endMin > 1110) return;
        if (selectedHari === 'Jumat' && startMin < 770 && endMin > 710) return;
        if (isRoomSlotOccupied(selectedHari, selectedRuanganId, startMin, endMin, excludeId)) return;
        validOptions.push({ start: startStr, end: toHHMM(endMin) });
    });

    if (validOptions.length === 0) {
        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = '-- Semua slot waktu di ruangan & hari ini sudah terpakai --';
        slotSelect.appendChild(emptyOpt);
        if (mulaiInput) mulaiInput.value = '';
        if (selesaiInput) selesaiInput.value = '';
        return;
    }

    let selectedIndex = 0;
    if (preferredStart) {
        const foundIdx = validOptions.findIndex(o => o.start === preferredStart);
        if (foundIdx >= 0) selectedIndex = foundIdx;
    }

    validOptions.forEach((opt, idx) => {
        const optionEl = document.createElement('option');
        optionEl.value = `${opt.start}|${opt.end}`;
        optionEl.textContent = `${opt.start} - ${opt.end} (${sksNum} SKS${isPraktikum ? ' Praktikum' : ''})`;
        if (idx === selectedIndex) optionEl.selected = true;
        slotSelect.appendChild(optionEl);
    });

    if (mulaiInput && selesaiInput) {
        mulaiInput.value = validOptions[selectedIndex].start;
        selesaiInput.value = validOptions[selectedIndex].end;
    }
}

function onEditSlotChange(select) {
    const [mulai, selesai] = (select.value || '').split('|');
    const mulaiInput = document.getElementById('edit_jam_mulai');
    const selesaiInput = document.getElementById('edit_jam_selesai');
    if (mulai && selesai && mulaiInput && selesaiInput) {
        mulaiInput.value = mulai;
        selesaiInput.value = selesai;
    }
}

function openEditModal(data) {
    const form = document.getElementById('formEditJadwal');
    if (form) form.action = data.update_url;

    document.getElementById('edit_mk_info').textContent = `[${data.kode_mk}] ${data.nama_mk}`;
    const kelasInfo = document.getElementById('edit_kelas_info');
    if (kelasInfo) {
        kelasInfo.textContent = `Kelas ${data.kelas || 'A'} • ${data.sks || 2} SKS • Kapasitas ${data.kapasitas || 40} kursi`;
    }
    if (document.getElementById('edit_jadwal_id')) {
        document.getElementById('edit_jadwal_id').value = data.id || '';
    }
    if (document.getElementById('edit_sks')) {
        document.getElementById('edit_sks').value = data.sks || 2;
    }
    if (document.getElementById('edit_butuh_lab')) {
        document.getElementById('edit_butuh_lab').value = data.butuh_lab ? '1' : '0';
    }
    document.getElementById('edit_hari').value = data.hari || 'Senin';
    document.getElementById('edit_ruangan_id').value = data.ruangan_id || '';
    populateEditTimeSlots(data.jam_mulai || '07:30', data.jam_selesai || '09:10');

    openModal('modalEditJadwal');
}

function autoCalculateEndTime(prefix = 'manual') {
    const courseSelect = document.getElementById(prefix + '_mk_id');
    const jamMulaiInput = document.getElementById(prefix + '_jam_mulai');
    const jamSelesaiInput = document.getElementById(prefix + '_jam_selesai');

    if (!jamMulaiInput || !jamSelesaiInput) return;

    let sks = 2;
    let isPraktikum = false;
    if (courseSelect) {
        const selectedOption = courseSelect.options[courseSelect.selectedIndex];
        sks = parseInt(selectedOption?.getAttribute('data-sks') || '2', 10);
        isPraktikum = selectedOption?.getAttribute('data-butuh-lab') === '1';
    }
    const mulaiVal = jamMulaiInput.value.trim();

    if (!mulaiVal || !mulaiVal.includes(':')) return;

    const parts = mulaiVal.split(':');
    const jam = parseInt(parts[0], 10);
    const menit = parseInt(parts[1], 10);

    if (isNaN(jam) || isNaN(menit)) return;

    const totalMenitMulai = jam * 60 + menit;
    const durasiMenit = sks * (isPraktikum ? 150 : 50);
    const totalMenitSelesai = totalMenitMulai + durasiMenit;

    const jamSelesai = Math.floor(totalMenitSelesai / 60);
    const menitSelesai = totalMenitSelesai % 60;

    const formatDuaDigit = (num) => String(num).padStart(2, '0');
    jamSelesaiInput.value = `${formatDuaDigit(jamSelesai)}:${formatDuaDigit(menitSelesai)}`;
}

function updatePeriodePreview() {
    const tahunEl = document.getElementById('inputTahunAjaran');
    const modeEl = document.getElementById('selectSemesterMode');
    const previewEl = document.getElementById('previewPeriodeLabel');
    if (!previewEl) return;

    const tahun = tahunEl ? tahunEl.value.trim() : '';
    const mode = modeEl ? modeEl.value : 'ganjil';
    const label = mode === 'genap' ? 'Genap' : 'Ganjil';
    previewEl.textContent = (tahun ? tahun + ' ' : '') + label;
}

function openDetailJadwalModal(data) {
    // Close grouped modal if open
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

    const deleteForm = document.getElementById('formDeleteFromDetail');
    if (deleteForm && data.delete_url) {
        deleteForm.action = data.delete_url;
    }

    const editBtn = document.getElementById('btnEditFromDetail');
    if (editBtn) {
        editBtn.onclick = function () {
            closeModal('modalDetailJadwal');
            openEditModal(data);
        };
    }

    openModal('modalDetailJadwal');
}

const SEMESTER_PAGES = @json($semesterKeys);
let currentSemesterPage = {{ $initialSemester }};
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

    const btnCard = document.getElementById('btnViewModeCard');
    const btnTable = document.getElementById('btnViewModeTable');
    if (btnCard) btnCard.classList.toggle('active', normalized === 'card');
    if (btnTable) btnTable.classList.toggle('active', normalized === 'table');

    const subtitleEl = document.getElementById('scheduleViewSubtitle');
    if (subtitleEl) {
        subtitleEl.textContent = normalized === 'table'
            ? 'Dipisahkan per semester dan per hari dalam bentuk tabel terurut jam (setiap kelas ditampilkan terpisah) — klik tombol Detail untuk melihat rincian atau edit.'
            : 'Dipisahkan per semester. MK dengan banyak kelas digabungkan — klik kartu untuk melihat perbandingan detail antar kelas.';
    }

    const filterViewInput = document.getElementById('filterViewModeInput');
    if (filterViewInput) filterViewInput.value = normalized;

    if (persist) {
        try { localStorage.setItem('apjad_fakultas_jadwal_view', normalized); } catch (e) {}
        const url = new URL(window.location.href);
        url.searchParams.set('view', normalized);
        window.history.replaceState({}, '', url);
    }
}

function switchPenjadwalanTab(tab) {
    const panels = {
        generator: document.getElementById('panel-generator'),
        jadwal: document.getElementById('panel-jadwal'),
        log: document.getElementById('panel-log'),
    };
    const buttons = {
        generator: document.getElementById('tabBtnGenerator'),
        jadwal: document.getElementById('tabBtnJadwal'),
        log: document.getElementById('tabBtnLog'),
    };

    const activeKey = panels[tab] ? tab : 'generator';
    Object.keys(panels).forEach(key => {
        if (panels[key]) panels[key].style.display = (key === activeKey) ? 'block' : 'none';
        if (buttons[key]) buttons[key].classList.toggle('active', key === activeKey);
    });

    const url = new URL(window.location.href);
    url.searchParams.set('tab', activeKey);
    window.history.replaceState({}, '', url);
}

function showSemesterPage(semNum) {
    const target = parseInt(semNum, 10);
    if (!SEMESTER_PAGES.length) return;
    currentSemesterPage = target;

    document.querySelectorAll('.semester-schedule-block').forEach(block => {
        const blockSem = parseInt(block.getAttribute('data-semester-block'), 10);
        block.style.display = (blockSem === target) ? 'block' : 'none';
    });

    document.querySelectorAll('.semester-page-btn').forEach(btn => {
        const btnSem = parseInt(btn.getAttribute('data-sem-page'), 10);
        btn.classList.toggle('active', btnSem === target);
    });

    const url = new URL(window.location.href);
    url.searchParams.set('sem', String(target));
    window.history.replaceState({}, '', url);
}

document.addEventListener('DOMContentLoaded', function () {
    updatePeriodePreview();
    if (SEMESTER_PAGES.length > 0) {
        showSemesterPage(currentSemesterPage);
    }
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('view')) {
        switchScheduleViewMode(urlParams.get('view'), false);
    } else {
        try {
            const savedView = localStorage.getItem('apjad_fakultas_jadwal_view');
            if (savedView === 'table' || savedView === 'card') {
                switchScheduleViewMode(savedView, false);
            }
        } catch (e) {}
    }
});
</script>
@endsection



