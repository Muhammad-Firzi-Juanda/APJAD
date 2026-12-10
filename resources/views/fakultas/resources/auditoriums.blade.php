@extends('layouts.app')

@section('title', 'Auditorium & Ruangan - Fakultas')

@section('content')
@php
    $activeTab = $activeTab ?? (request('tab') === 'ruangan' ? 'ruangan' : 'auditorium');
    $rooms = $rooms ?? collect();
    $myFakultasRoomsCount = $myFakultasRoomsCount ?? 0;
    $availableRoomsCount = $availableRoomsCount ?? 0;
@endphp
<div class="admin-layout">
    @include('partials.smart-sidebar', ['active' => 'auditoriums', 'activeFakultas' => 'auditoriums', 'activeAdmin' => 'fakultas-auditoriums'])

    <main class="admin-main">
        <header class="admin-header">
            @include('partials.smart-user-badge')
        </header>

        <section class="admin-content">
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

            <style>
                .resource-tab-navbar {
                    display: flex;
                    gap: 4px;
                    border-bottom: 2px solid #e2e8f0;
                    margin-bottom: 22px;
                }
                .resource-tab-btn {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    padding: 12px 20px;
                    background: transparent;
                    border: none;
                    border-bottom: 3px solid transparent;
                    margin-bottom: -2px;
                    font-size: 14px;
                    font-weight: 600;
                    color: #64748b;
                    cursor: pointer;
                    transition: color 0.15s ease, border-color 0.15s ease, background 0.15s ease;
                    border-radius: 8px 8px 0 0;
                }
                .resource-tab-btn:hover {
                    color: #0f172a;
                    background: #f8fafc;
                }
                .resource-tab-btn.active {
                    color: #0860be;
                    border-bottom-color: #0860be;
                    background: #eff6ff;
                }
                .resource-tab-btn.active-audit {
                    color: #7e22ce;
                    border-bottom-color: #7e22ce;
                    background: #faf5ff;
                }
                .icon-action-btn {
                    width: 32px;
                    height: 32px;
                    border-radius: 6px;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                    border: 1px solid transparent;
                    transition: opacity 0.15s ease, transform 0.1s ease;
                    padding: 0;
                }
                .icon-action-btn:hover:not(:disabled) {
                    transform: translateY(-1px);
                }
                .icon-action-btn:disabled {
                    opacity: 0.38;
                    cursor: not-allowed;
                }
            </style>

            {{-- Page Header --}}
            <div style="margin-bottom:18px;">
                <h1 class="page-title" style="margin-bottom:4px;">Auditorium &amp; Ruangan Fakultas</h1>
                <p style="color:#64748b; font-size:0.93rem; margin:0;">
                    Kelola <strong>Auditorium (Khusus MKWU &amp; MKWF)</strong> serta <strong>Ruangan Kelas</strong> yang dapat digunakan secara opsional oleh Fakultas apabila diperlukan.
                </p>
            </div>

            {{-- Navbar Tab Switcher (Auditorium | Ruangan Kelas) — 2 Halaman dalam 1 Halaman --}}
            <div class="resource-tab-navbar">
                <button type="button" id="tabBtnAuditorium" class="resource-tab-btn {{ $activeTab === 'auditorium' ? 'active-audit' : '' }}" onclick="switchFakultasResourceTab('auditorium')">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 21h18"></path>
                        <path d="M5 21V7l7-4 7 4v14"></path>
                        <path d="M9 21v-6h6v6"></path>
                    </svg>
                    <span>Auditorium</span>
                    <span style="background:#f3e8ff; color:#7e22ce; font-size:11px; font-weight:700; padding:1px 8px; border-radius:12px;">{{ $auditoriums->count() }}</span>
                </button>

                <button type="button" id="tabBtnRuangan" class="resource-tab-btn {{ $activeTab === 'ruangan' ? 'active' : '' }}" onclick="switchFakultasResourceTab('ruangan')">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span>Ruangan Kelas</span>
                    <span style="background:#dbeafe; color:#1d4ed8; font-size:11px; font-weight:700; padding:1px 8px; border-radius:12px;">{{ $rooms->count() }}</span>
                </button>
            </div>

            {{-- ================================================================= --}}
            {{-- HALAMAN 1: AUDITORIUM (KHUSUS MKWU & MKWF)                        --}}
            {{-- ================================================================= --}}
            <div id="panel-auditorium" style="display:{{ $activeTab === 'auditorium' ? 'block' : 'none' }};">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:12px;">
                    <div>
                        <h2 style="margin:0 0 2px; font-size:16px; font-weight:700; color:#0f172a;">Auditorium (Khusus MKWU &amp; MKWF)</h2>
                        <p style="margin:0; font-size:13px; color:#64748b;">
                            Ruangan Auditorium berkapasitas besar yang menjadi prioritas utama untuk penjadwalan MKWU &amp; MKWF.
                        </p>
                    </div>
                    <button type="button" onclick="openModal('modalAddAuditorium')" style="display:inline-flex; align-items:center; gap:6px; background:#0860be; color:#fff; padding:9px 16px; border-radius:6px; border:none; font-weight:600; cursor:pointer; font-size:13px; box-shadow:0 2px 6px rgba(8,96,190,0.25);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Tambah Auditorium</span>
                    </button>
                </div>

                {{-- Filter Bar Auditorium --}}
                <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:14px 16px; margin-bottom:18px;">
                    <form action="{{ route('fakultas.auditoriums.index') }}" method="GET" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                        <input type="hidden" name="tab" value="auditorium">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode, nama, atau lokasi auditorium..." style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; min-width:240px; flex:1;">
                        <select name="status" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="">Semua Status</option>
                            <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
                            <option value="INACTIVE" {{ request('status') === 'INACTIVE' ? 'selected' : '' }}>INACTIVE</option>
                        </select>
                        <button type="submit" style="padding:8px 16px; background:#0f172a; color:#fff; border:none; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">Filter</button>
                        @if(request()->hasAny(['search', 'status']))
                            <a href="{{ route('fakultas.auditoriums.index', ['tab' => 'auditorium']) }}" style="padding:8px 14px; background:#f1f5f9; color:#475569; text-decoration:none; border-radius:6px; font-size:13px; font-weight:500;">Reset</a>
                        @endif
                    </form>
                </div>

                {{-- Table Auditorium --}}
                <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                    <div class="table-responsive">
                        <table class="data-table" style="width:100%; border-collapse:collapse; font-size:13px;">
                            <thead>
                                <tr style="background:#f8fafc; text-align:left; border-bottom:1px solid #e2e8f0;">
                                    <th style="padding:12px 16px; width:150px;">Kode</th>
                                    <th style="padding:12px 16px;">Nama Auditorium</th>
                                    <th style="padding:12px 16px; width:130px;">Kapasitas</th>
                                    <th style="padding:12px 16px;">Lokasi / Gedung</th>
                                    <th style="padding:12px 16px; width:130px;">Peruntukan</th>
                                    <th style="padding:12px 16px; width:110px;">Status</th>
                                    <th style="padding:12px 16px; width:110px; text-align:right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($auditoriums as $a)
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:12px 16px; font-weight:700; color:#1e293b;">{{ $a->kode }}</td>
                                        <td style="padding:12px 16px; font-weight:600; color:#0f172a;">{{ $a->nama }}</td>
                                        <td style="padding:12px 16px; font-weight:600; color:#0369a1;">{{ $a->kapasitas }} kursi</td>
                                        <td style="padding:12px 16px; color:#475569;">{{ $a->gedung ?: '-' }}</td>
                                        <td style="padding:12px 16px;">
                                            <span style="display:inline-block; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:700; background:#f3e8ff; color:#7e22ce;">
                                                MKWU &amp; MKWF
                                            </span>
                                        </td>
                                        <td style="padding:12px 16px;">
                                            <form action="{{ route('fakultas.auditoriums.toggle-status', $a) }}" method="POST" style="display:inline;">
                                                @csrf
                                                <button type="submit" style="background:none; border:none; cursor:pointer; padding:0;" title="Klik untuk ubah status">
                                                    <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; background:{{ $a->is_active ? '#dcfce7; color:#15803d' : '#fee2e2; color:#b91c1c' }};">
                                                        {{ $a->is_active ? 'ACTIVE' : 'INACTIVE' }}
                                                    </span>
                                                </button>
                                            </form>
                                        </td>
                                        <td style="padding:12px 16px; text-align:right;">
                                            <div style="display:inline-flex; gap:6px; align-items:center;">
                                                <button type="button" class="btn-action edit-btn" title="Edit Auditorium"
                                                    data-id="{{ $a->id }}"
                                                    data-kode="{{ $a->kode }}"
                                                    data-nama="{{ $a->nama }}"
                                                    data-kapasitas="{{ $a->kapasitas }}"
                                                    data-gedung="{{ $a->gedung ?? '' }}"
                                                    data-active="{{ $a->is_active ? '1' : '0' }}"
                                                    onclick="openEditAuditorium(this)">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
                                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                    </svg>
                                                </button>
                                                <form action="{{ route('fakultas.auditoriums.destroy', $a) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus Auditorium {{ $a->nama }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-action delete-btn" title="Hapus Auditorium">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
                                                            <polyline points="3 6 5 6 21 6"></polyline>
                                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" style="padding:28px; text-align:center; color:#94a3b8;">
                                            Belum ada data Auditorium. Klik <strong>Tambah Auditorium</strong> untuk menambahkan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ================================================================= --}}
            {{-- HALAMAN 2: RUANGAN KELAS (OPSIONAL UNTUK FAKULTAS, TANPA LAB)     --}}
            {{-- ================================================================= --}}
            <div id="panel-ruangan" style="display:{{ $activeTab === 'ruangan' ? 'block' : 'none' }};">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
                    <div style="display:flex; gap:12px; flex-wrap:wrap; font-size:13px;">
                        <span style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; padding:5px 12px; border-radius:20px; font-weight:600;">
                            Diambil Fakultas: <strong>{{ $myFakultasRoomsCount }}</strong>
                        </span>
                        <span style="background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; padding:5px 12px; border-radius:20px; font-weight:600;">
                            Tersedia: <strong>{{ $availableRoomsCount }}</strong>
                        </span>
                    </div>
                    <button type="button" onclick="openModal('modalFakultasAddRoom')" style="display:inline-flex; align-items:center; gap:6px; background:#0860be; color:#fff; border:none; padding:9px 16px; border-radius:6px; font-weight:600; font-size:13px; cursor:pointer; box-shadow:0 2px 6px rgba(8,96,190,0.25);">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Tambah Ruangan</span>
                    </button>
                </div>

                <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                    <div class="table-responsive">
                        <table class="data-table" style="width:100%; border-collapse:collapse; font-size:13px;">
                            <thead>
                                <tr style="background:#f8fafc; text-align:left; border-bottom:1px solid #e2e8f0;">
                                    <th style="padding:12px 16px; width:130px;">Kode</th>
                                    <th style="padding:12px 16px;">Nama Ruangan</th>
                                    <th style="padding:12px 16px; width:120px;">Kapasitas</th>
                                    <th style="padding:12px 16px;">Status Alokasi / Hak Milik</th>
                                    <th style="padding:12px 16px; width:150px; text-align:right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rooms as $room)
                                    @php
                                        $ownerAlloc = $room->allocations->first();
                                        $isMineFakultas = $ownerAlloc === null && strtolower(trim((string) $room->prodi)) === 'fakultas';
                                        $isTakenByProdi = $ownerAlloc !== null;
                                        $isAvailable = ! $isTakenByProdi && ! $isMineFakultas;
                                    @endphp
                                    <tr style="border-bottom:1px solid #f1f5f9; {{ $isTakenByProdi ? 'background:#fafafa;' : '' }}">
                                        <td style="padding:12px 16px; font-weight:700; color:#1e293b;">{{ $room->code ?? ('R-' . $room->id) }}</td>
                                        <td style="padding:12px 16px; font-weight:600; color:#0f172a;">{{ $room->name }}</td>
                                        <td style="padding:12px 16px;"><strong>{{ $room->capacity }}</strong> kursi</td>
                                        <td style="padding:12px 16px;">
                                            @if($isMineFakultas)
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#dbeafe; color:#1e40af;">
                                                    Diambil Fakultas (Opsional MKWU/MKWF)
                                                </span>
                                            @elseif($isTakenByProdi)
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#fef3c7; color:#92400e;">
                                                    Terkunci &bull; Milik {{ $ownerAlloc->studyProgram->nama ?? 'Prodi' }}
                                                </span>
                                            @else
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#dcfce7; color:#15803d;">
                                                    Tersedia
                                                </span>
                                            @endif
                                        </td>
                                        <td style="padding:12px 16px; text-align:right;">
                                            <div style="display:inline-flex; gap:6px; align-items:center;">
                                                @if($isAvailable)
                                                    {{-- Ikon Ambil untuk Fakultas --}}
                                                    <form action="{{ route('fakultas.auditoriums.rooms.claim', $room) }}" method="POST" style="display:inline;">
                                                        @csrf
                                                        <button type="submit" class="icon-action-btn" title="Ambil Ruangan untuk Fakultas (Opsional)" style="background:#0860be; color:#fff;">
                                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path><polyline points="9 10 11 12 15 8"></polyline></svg>
                                                        </button>
                                                    </form>
                                                    {{-- Ikon Edit (Aktif karena belum dialokasikan) --}}
                                                    <button type="button" class="icon-action-btn" title="Edit Ruangan" style="background:#eff6ff; color:#1d4ed8; border-color:#bfdbfe;"
                                                        data-id="{{ $room->id }}"
                                                        data-code="{{ $room->code }}"
                                                        data-name="{{ $room->name }}"
                                                        data-capacity="{{ $room->capacity }}"
                                                        onclick="openFakultasEditRoom(this)">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                    </button>
                                                    {{-- Ikon Hapus (Aktif karena belum dialokasikan) --}}
                                                    <form action="{{ route('fakultas.auditoriums.rooms.destroy', $room) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus ruangan {{ $room->name }}?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="icon-action-btn" title="Hapus Ruangan" style="background:#fef2f2; color:#dc2626; border-color:#fecaca;">
                                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                        </button>
                                                    </form>
                                                @elseif($isMineFakultas)
                                                    {{-- Ikon Batalkan Alokasi Fakultas --}}
                                                    <button type="button"
                                                            class="icon-action-btn"
                                                            title="Batalkan Alokasi Fakultas"
                                                            data-release-url="{{ route('fakultas.auditoriums.rooms.release', $room) }}"
                                                            data-release-label="ruangan {{ $room->name }}"
                                                            onclick="openReleaseConfirmModal(this)"
                                                            style="background:#fef3c7; color:#b45309; border-color:#fde68a;">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                                    </button>
                                                    {{-- Edit & Hapus terkunci sebelum alokasi dibatalkan --}}
                                                    <button type="button" class="icon-action-btn" disabled title="Batalkan alokasi terlebih dahulu sebelum mengedit" style="background:#f1f5f9; color:#94a3b8; border-color:#e2e8f0;">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                    </button>
                                                    <button type="button" class="icon-action-btn" disabled title="Batalkan alokasi terlebih dahulu sebelum menghapus" style="background:#f1f5f9; color:#94a3b8; border-color:#e2e8f0;">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                    </button>
                                                @else
                                                    <span style="font-size:12px; color:#94a3b8; font-weight:600;" title="Terkunci oleh Prodi">🔒 Terkunci</span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" style="padding:24px; text-align:center; color:#94a3b8;">Belum ada ruangan aktif tersedia.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

{{-- Modal Tambah Auditorium --}}
<div id="modalAddAuditorium" class="modal-backdrop">
    <div class="modal-window" style="max-width:500px;">
        <div class="modal-header-blue">
            <h3>Tambah Auditorium (MKWU &amp; MKWF)</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('fakultas.auditoriums.store') }}" method="POST" class="modal-form">
                @csrf
                <div class="modal-form-row">
                    <label for="addAuditKode">Kode Auditorium *</label>
                    <div class="modal-input-container">
                        <input type="text" id="addAuditKode" name="kode" placeholder="Contoh: AUDIT-02-FTTK" maxlength="30" style="text-transform:uppercase;" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label for="addAuditNama">Nama Auditorium *</label>
                    <div class="modal-input-container">
                        <input type="text" id="addAuditNama" name="nama" placeholder="Contoh: Auditorium Kampus 2" maxlength="100" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label for="addAuditKapasitas">Kapasitas Kursi *</label>
                    <div class="modal-input-container">
                        <input type="number" id="addAuditKapasitas" name="kapasitas" min="20" max="1000" value="200" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label for="addAuditGedung">Gedung / Lokasi</label>
                    <div class="modal-input-container">
                        <input type="text" id="addAuditGedung" name="gedung" placeholder="Contoh: Gedung FTTK Lt. 1" maxlength="150">
                    </div>
                </div>
                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalAddAuditorium')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Auditorium --}}
<div id="modalEditAuditorium" class="modal-backdrop">
    <div class="modal-window" style="max-width:500px;">
        <div class="modal-header-blue">
            <h3>Edit Auditorium</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form id="formEditAuditorium" method="POST" class="modal-form">
                @csrf
                @method('PUT')
                <div class="modal-form-row">
                    <label for="editAuditKode">Kode Auditorium *</label>
                    <div class="modal-input-container">
                        <input type="text" id="editAuditKode" name="kode" maxlength="30" style="text-transform:uppercase;" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label for="editAuditNama">Nama Auditorium *</label>
                    <div class="modal-input-container">
                        <input type="text" id="editAuditNama" name="nama" maxlength="100" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label for="editAuditKapasitas">Kapasitas Kursi *</label>
                    <div class="modal-input-container">
                        <input type="number" id="editAuditKapasitas" name="kapasitas" min="20" max="1000" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label for="editAuditGedung">Gedung / Lokasi</label>
                    <div class="modal-input-container">
                        <input type="text" id="editAuditGedung" name="gedung" maxlength="150">
                    </div>
                </div>
                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalEditAuditorium')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Tambah Ruangan Kelas (Fakultas) --}}
<div id="modalFakultasAddRoom" class="modal-backdrop">
    <div class="modal-window" style="max-width:480px;">
        <div class="modal-header-blue">
            <h3>Tambah Ruangan Kelas</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('fakultas.auditoriums.rooms.store') }}" method="POST" class="modal-form">
                @csrf
                <div class="modal-form-row">
                    <label for="addFakultasRoomCode">Kode Ruangan</label>
                    <div class="modal-input-container">
                        <input type="text" id="addFakultasRoomCode" name="code" placeholder="Contoh: R-12" maxlength="30" style="text-transform:uppercase;">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label for="addFakultasRoomName">Nama Ruangan *</label>
                    <div class="modal-input-container">
                        <input type="text" id="addFakultasRoomName" name="name" placeholder="Contoh: Ruang Kelas 12" maxlength="100" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label for="addFakultasRoomCapacity">Kapasitas Kursi *</label>
                    <div class="modal-input-container">
                        <input type="number" id="addFakultasRoomCapacity" name="capacity" min="1" max="500" value="40" required>
                    </div>
                </div>
                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalFakultasAddRoom')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Ruangan Kelas (Fakultas) --}}
<div id="modalFakultasEditRoom" class="modal-backdrop">
    <div class="modal-window" style="max-width:480px;">
        <div class="modal-header-blue">
            <h3>Edit Ruangan Kelas</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form id="formFakultasEditRoom" method="POST" class="modal-form">
                @csrf
                @method('PUT')
                <div class="modal-form-row">
                    <label for="editFakultasRoomCode">Kode Ruangan</label>
                    <div class="modal-input-container">
                        <input type="text" id="editFakultasRoomCode" name="code" maxlength="30" style="text-transform:uppercase;">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label for="editFakultasRoomName">Nama Ruangan *</label>
                    <div class="modal-input-container">
                        <input type="text" id="editFakultasRoomName" name="name" maxlength="100" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label for="editFakultasRoomCapacity">Kapasitas Kursi *</label>
                    <div class="modal-input-container">
                        <input type="number" id="editFakultasRoomCapacity" name="capacity" min="1" max="500" required>
                    </div>
                </div>
                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalFakultasEditRoom')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function switchFakultasResourceTab(tab) {
    const isRuangan = (tab === 'ruangan');
    const panelAudit = document.getElementById('panel-auditorium');
    const panelRuang = document.getElementById('panel-ruangan');
    const btnAudit = document.getElementById('tabBtnAuditorium');
    const btnRuang = document.getElementById('tabBtnRuangan');

    if (panelAudit) panelAudit.style.display = isRuangan ? 'none' : 'block';
    if (panelRuang) panelRuang.style.display = isRuangan ? 'block' : 'none';
    if (btnAudit) btnAudit.classList.toggle('active-audit', !isRuangan);
    if (btnRuang) btnRuang.classList.toggle('active', isRuangan);

    const url = new URL(window.location.href);
    url.searchParams.set('tab', isRuangan ? 'ruangan' : 'auditorium');
    window.history.replaceState({}, '', url);
}

function openEditAuditorium(btn) {
    const form = document.getElementById('formEditAuditorium');
    form.action = `/fakultas/auditorium/${btn.dataset.id}`;
    document.getElementById('editAuditKode').value = btn.dataset.kode || '';
    document.getElementById('editAuditNama').value = btn.dataset.nama || '';
    document.getElementById('editAuditKapasitas').value = btn.dataset.kapasitas || 200;
    document.getElementById('editAuditGedung').value = btn.dataset.gedung || '';
    openModal('modalEditAuditorium');
}

function openFakultasEditRoom(btn) {
    const form = document.getElementById('formFakultasEditRoom');
    form.action = `/fakultas/auditorium/rooms/${btn.dataset.id}`;
    document.getElementById('editFakultasRoomCode').value = btn.dataset.code || '';
    document.getElementById('editFakultasRoomName').value = btn.dataset.name || '';
    document.getElementById('editFakultasRoomCapacity').value = btn.dataset.capacity || 40;
    openModal('modalFakultasEditRoom');
}

function openReleaseConfirmModal(btn) {
    const url = btn.getAttribute('data-release-url');
    const label = btn.getAttribute('data-release-label') || 'ruangan ini';

    const form = document.getElementById('formConfirmRelease');
    const textEl = document.getElementById('releaseConfirmText');
    if (form && url) form.action = url;
    if (textEl) {
        textEl.textContent = `Batalkan alokasi ${label} dari Fakultas?`;
    }
    openModal('modalConfirmRelease');
}

document.addEventListener('click', function (e) {
    if (e.target && e.target.classList.contains('modal-backdrop')) {
        closeModal(e.target.id);
    }
});
</script>

{{-- POP-UP KONFIRMASI BATALKAN ALOKASI RUANGAN FAKULTAS --}}
<div class="modal-backdrop" id="modalConfirmRelease">
    <div class="modal-window" style="max-width:420px;">
        <div class="modal-header-blue" style="background:linear-gradient(135deg, #d97706 0%, #b45309 100%);">
            <h3 style="color:#ffffff;">Batalkan Alokasi</h3>
        </div>
        <div class="modal-body" style="padding:22px; text-align:center;">
            <p id="releaseConfirmText" style="margin:0 0 20px; font-size:14px; color:#334155; line-height:1.55;">
                Apakah Anda yakin ingin membatalkan alokasi ruangan ini?
            </p>
            <form id="formConfirmRelease" method="POST" style="display:none;">
                @csrf
                @method('DELETE')
            </form>
            <div style="display:flex; justify-content:center; gap:10px;">
                <button type="button" onclick="closeModal('modalConfirmRelease')" style="padding:8px 20px; background:#e2e8f0; color:#1e293b; border:none; border-radius:6px; font-size:13px; font-weight:700; cursor:pointer;">Tidak</button>
                <button type="button" onclick="document.getElementById('formConfirmRelease').submit()" style="padding:8px 20px; background:#d97706; color:#ffffff; border:none; border-radius:6px; font-size:13px; font-weight:700; cursor:pointer;">Iya, Batalkan</button>
            </div>
        </div>
    </div>
</div>
@endsection
