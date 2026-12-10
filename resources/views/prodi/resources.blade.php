@extends('layouts.app')

@section('title', 'APJAD - Ruangan & Laboratorium Prodi')

@section('content')
<div class="admin-layout">
    @include('partials.smart-sidebar', ['active' => 'resources', 'activeFakultas' => 'resources', 'activeAdmin' => 'prodi-resources'])

    <main class="admin-main">
        <header class="admin-header">
            @include('partials.smart-user-badge')
        </header>

        <section class="admin-content">
            @include('partials.admin-scope-switcher', ['type' => 'prodi', 'currentId' => $prodi->id ?? null])

            @if (session('flash_success'))
                <div style="background:#dcfce7; border:1px solid #86efac; color:#15803d; padding:12px 16px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">
                    <span>{{ session('flash_success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:#15803d;font-weight:700;">✕</button>
                </div>
            @endif

            @if (session('flash_error'))
                <div style="background:#fee2e2; border:1px solid #fca5a5; color:#b91c1c; padding:12px 16px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">
                    <span>{{ session('flash_error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:#b91c1c;font-weight:700;">✕</button>
                </div>
            @endif

            @if ($errors->any())
                <div style="background:#fee2e2; border:1px solid #fca5a5; color:#b91c1c; padding:12px 16px; border-radius:8px; margin-bottom:20px;">
                    <ul style="margin:0; padding-left:20px;">
                        @foreach ($errors->all() as $err)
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
                .resource-tab-btn.active-lab {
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
                <h1 class="page-title" style="margin-bottom:4px;">Ruangan &amp; Laboratorium — {{ $prodi->nama }}</h1>
                <p style="color:#64748b; font-size:0.93rem; margin:0;">
                    Kelola dan alokasikan ruangan serta laboratorium untuk <strong>{{ $prodi->nama }}</strong>. Ruangan/Lab hanya bisa diedit atau dihapus apabila belum dialokasikan (batalkan alokasi terlebih dahulu).
                </p>
            </div>

            {{-- Navbar Tab Switcher (Ruangan Kelas | Laboratorium) --}}
            <div class="resource-tab-navbar">
                <button type="button" id="tabBtnRuangan" class="resource-tab-btn {{ $activeTab === 'ruangan' ? 'active' : '' }}" onclick="switchResourceTab('ruangan')">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span>Ruangan Kelas</span>
                    <span style="background:#dbeafe; color:#1d4ed8; font-size:11px; font-weight:700; padding:1px 8px; border-radius:12px;">{{ $rooms->count() }}</span>
                </button>

                <button type="button" id="tabBtnLaboratorium" class="resource-tab-btn {{ $activeTab === 'laboratorium' ? 'active-lab' : '' }}" onclick="switchResourceTab('laboratorium')">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 2v7.31"></path>
                        <path d="M14 9.3V1.99"></path>
                        <path d="M8.5 2h7"></path>
                        <path d="M14 9.3a6.5 6.5 0 1 1-4 0"></path>
                    </svg>
                    <span>Laboratorium</span>
                    <span style="background:#f3e8ff; color:#7e22ce; font-size:11px; font-weight:700; padding:1px 8px; border-radius:12px;">{{ $laboratories->count() }}</span>
                </button>
            </div>

            {{-- ================================================================= --}}
            {{-- PANEL 1: RUANGAN KELAS                                            --}}
            {{-- ================================================================= --}}
            <div id="panel-ruangan" style="display:{{ $activeTab === 'ruangan' ? 'block' : 'none' }};">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
                    <div style="display:flex; gap:12px; flex-wrap:wrap; font-size:13px;">
                        <span style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; padding:5px 12px; border-radius:20px; font-weight:600;">
                            Milik Prodi Ini: <strong>{{ $myRoomsCount }}</strong>
                        </span>
                        <span style="background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; padding:5px 12px; border-radius:20px; font-weight:600;">
                            Tersedia: <strong>{{ $availableRoomsCount }}</strong>
                        </span>
                    </div>
                    <button type="button" onclick="openModal('modalProdiAddRoom')" style="display:inline-flex; align-items:center; gap:6px; background:#0860be; color:#fff; border:none; padding:9px 16px; border-radius:6px; font-weight:600; font-size:13px; cursor:pointer; box-shadow:0 2px 6px rgba(8,96,190,0.25);">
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
                                        $isMine = $room->allocations->contains('study_program_id', $prodi->id);
                                        $isTakenByFakultas = ! $isMine && $ownerAlloc === null && strtolower(trim((string) $room->prodi)) === 'fakultas';
                                        $isTakenByOther = (! $isMine && $ownerAlloc !== null) || $isTakenByFakultas;
                                        $isAvailable = $room->allocations->isEmpty() && ! $isTakenByFakultas;
                                    @endphp
                                    <tr style="border-bottom:1px solid #f1f5f9; {{ $isTakenByOther ? 'background:#fafafa;' : '' }}">
                                        <td style="padding:12px 16px; font-weight:700; color:#1e293b;">{{ $room->code ?? ('R-' . $room->id) }}</td>
                                        <td style="padding:12px 16px; font-weight:600; color:#0f172a;">{{ $room->name }}</td>
                                        <td style="padding:12px 16px;"><strong>{{ $room->capacity }}</strong> kursi</td>
                                        <td style="padding:12px 16px;">
                                            @if($isMine)
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#dbeafe; color:#1e40af;">
                                                    Milik Prodi Anda ({{ $prodi->nama }})
                                                </span>
                                            @elseif($isTakenByFakultas)
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#fef3c7; color:#92400e;">
                                                    Terkunci &bull; Diambil Fakultas
                                                </span>
                                            @elseif($isTakenByOther)
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#fef3c7; color:#92400e;">
                                                    Terkunci &bull; Milik {{ $ownerAlloc->studyProgram->nama ?? 'Prodi Lain' }}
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
                                                    {{-- Ikon Ambil untuk Prodi Saya --}}
                                                    <form action="{{ route('prodi.resources.rooms.claim', $room) }}" method="POST" style="display:inline;">
                                                        @csrf
                                                        <button type="submit" class="icon-action-btn" title="Ambil Ruangan untuk Prodi Saya" style="background:#0860be; color:#fff;">
                                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path><polyline points="9 10 11 12 15 8"></polyline></svg>
                                                        </button>
                                                    </form>
                                                    {{-- Ikon Edit (Aktif karena belum diambil) --}}
                                                    <button type="button" class="icon-action-btn" title="Edit Ruangan" style="background:#eff6ff; color:#1d4ed8; border-color:#bfdbfe;"
                                                        data-id="{{ $room->id }}"
                                                        data-code="{{ $room->code }}"
                                                        data-name="{{ $room->name }}"
                                                        data-capacity="{{ $room->capacity }}"
                                                        onclick="openProdiEditRoom(this)">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                    </button>
                                                    {{-- Ikon Hapus (Aktif karena belum diambil) --}}
                                                    <form action="{{ route('prodi.resources.rooms.destroy', $room) }}" method="POST" style="display:inline;" onsubmit="return apjadConfirmForm(event, this, { title: 'Hapus Ruangan', message: @js('Apakah Anda yakin ingin menghapus ruangan ' . $room->name . '?'), confirmText: 'Iya, Hapus' });">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="icon-action-btn" title="Hapus Ruangan" style="background:#fef2f2; color:#dc2626; border-color:#fecaca;">
                                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                        </button>
                                                    </form>
                                                @elseif($isMine)
                                                    {{-- Ikon Batalkan Alokasi --}}
                                                    <button type="button"
                                                            class="icon-action-btn"
                                                            title="Batalkan Alokasi Prodi"
                                                            data-release-url="{{ route('prodi.resources.rooms.release', $room) }}"
                                                            data-release-label="ruangan {{ $room->name }}"
                                                            data-release-owner="{{ $prodi->nama }}"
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
                                                    <span style="font-size:12px; color:#94a3b8; font-weight:600;" title="Terkunci oleh Prodi lain">🔒 Terkunci</span>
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

            {{-- ================================================================= --}}
            {{-- PANEL 2: LABORATORIUM                                             --}}
            {{-- ================================================================= --}}
            <div id="panel-laboratorium" style="display:{{ $activeTab === 'laboratorium' ? 'block' : 'none' }};">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
                    <div style="display:flex; gap:12px; flex-wrap:wrap; font-size:13px;">
                        <span style="background:#faf5ff; color:#7e22ce; border:1px solid #e9d5ff; padding:5px 12px; border-radius:20px; font-weight:600;">
                            Milik Prodi Ini: <strong>{{ $myLabsCount }}</strong>
                        </span>
                        <span style="background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; padding:5px 12px; border-radius:20px; font-weight:600;">
                            Tersedia: <strong>{{ $availableLabsCount }}</strong>
                        </span>
                    </div>
                    <button type="button" onclick="openModal('modalProdiAddLab')" style="display:inline-flex; align-items:center; gap:6px; background:#7e22ce; color:#fff; border:none; padding:9px 16px; border-radius:6px; font-weight:600; font-size:13px; cursor:pointer; box-shadow:0 2px 6px rgba(126,34,206,0.25);">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Tambah Laboratorium</span>
                    </button>
                </div>

                <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                    <div class="table-responsive">
                        <table class="data-table" style="width:100%; border-collapse:collapse; font-size:13px;">
                            <thead>
                                <tr style="background:#f8fafc; text-align:left; border-bottom:1px solid #e2e8f0;">
                                    <th style="padding:12px 16px;">Nama Laboratorium</th>
                                    <th style="padding:12px 16px; width:150px;">Jenis Praktikum</th>
                                    <th style="padding:12px 16px; width:170px;">Lingkup Lab</th>
                                    <th style="padding:12px 16px; width:110px;">Kapasitas</th>
                                    <th style="padding:12px 16px;">Status Alokasi / Hak Milik</th>
                                    <th style="padding:12px 16px; width:150px; text-align:right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($laboratories as $lab)
                                    @php
                                        $isFakultasLab = $lab->isFakultasScope();
                                        $labOwnerAlloc = $lab->allocations->first();
                                        $isMyLab = $lab->allocations->contains('study_program_id', $prodi->id);
                                        $isLabTakenByOther = ! $isFakultasLab && ! $isMyLab && $labOwnerAlloc !== null;
                                        $isRestrictedToOtherProdi = ! $isFakultasLab
                                            && $lab->target_prodi_id !== null
                                            && (int) $lab->target_prodi_id !== (int) $prodi->id;
                                        $isLabAvailable = ! $isFakultasLab && $lab->allocations->isEmpty() && ! $isRestrictedToOtherProdi;
                                    @endphp
                                    <tr style="border-bottom:1px solid #f1f5f9; {{ ($isLabTakenByOther || $isRestrictedToOtherProdi) ? 'background:#fafafa;' : '' }}">
                                        <td style="padding:12px 16px; font-weight:700; color:#0f172a;">{{ $lab->name }}</td>
                                        <td style="padding:12px 16px;">
                                            @if(!empty($lab->lab_type))
                                                <span style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:600; background:#f3e8ff; color:#7e22ce;">
                                                    {{ $lab->lab_type }}
                                                </span>
                                            @else
                                                <span style="color:#94a3b8; font-size:11.5px; font-style:italic;">Belum ditentukan</span>
                                            @endif
                                        </td>
                                        <td style="padding:12px 16px;">
                                            @if($isFakultasLab)
                                                <span style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:700; background:#e0f2fe; color:#0369a1;">
                                                    Lab Fakultas
                                                </span>
                                            @else
                                                <span style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:700; background:#faf5ff; color:#6b21a8; border:1px solid #e9d5ff;">
                                                    Lab Prodi {{ $lab->targetProdi ? '('.$lab->targetProdi->kode.')' : '' }}
                                                </span>
                                            @endif
                                        </td>
                                        <td style="padding:12px 16px;"><strong>{{ $lab->capacity }}</strong> peserta</td>
                                        <td style="padding:12px 16px;">
                                            @if($isFakultasLab)
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#e0f2fe; color:#0369a1;">
                                                    Dapat Digunakan Seluruh Prodi
                                                </span>
                                            @elseif($isMyLab)
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#f3e8ff; color:#6b21a8;">
                                                    Milik Prodi Anda ({{ $prodi->nama }})
                                                </span>
                                            @elseif($isLabTakenByOther)
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#fef3c7; color:#92400e;">
                                                    Terkunci &bull; Milik {{ $labOwnerAlloc->studyProgram->nama ?? 'Prodi Lain' }}
                                                </span>
                                            @elseif($isRestrictedToOtherProdi)
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#fee2e2; color:#991b1b;">
                                                    Khusus {{ $lab->targetProdi->nama ?? 'Prodi Lain' }}
                                                </span>
                                            @else
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#dcfce7; color:#15803d;">
                                                    Tersedia {{ $lab->targetProdi ? 'untuk '.$lab->targetProdi->kode : '' }}
                                                </span>
                                            @endif
                                        </td>
                                        <td style="padding:12px 16px; text-align:right;">
                                            <div style="display:inline-flex; gap:6px; align-items:center;">
                                                @if($isFakultasLab)
                                                    <span style="font-size:11.5px; color:#0369a1; font-weight:700; margin-right:4px;">Bebas Pakai</span>
                                                    <button type="button" class="icon-action-btn" title="Edit Laboratorium" style="background:#faf5ff; color:#7e22ce; border-color:#e9d5ff;"
                                                        data-id="{{ $lab->id }}"
                                                        data-name="{{ $lab->name }}"
                                                        data-lab-type="{{ $lab->lab_type ?? '' }}"
                                                        data-scope="{{ $lab->scope ?? 'FAKULTAS' }}"
                                                        data-target-prodi-id="{{ $lab->target_prodi_id ?? '' }}"
                                                        data-capacity="{{ $lab->capacity }}"
                                                        onclick="openProdiEditLab(this)">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                    </button>
                                                    <form action="{{ route('prodi.resources.labs.destroy', $lab) }}" method="POST" style="display:inline;" onsubmit="return apjadConfirmForm(event, this, { title: 'Hapus Laboratorium', message: @js('Apakah Anda yakin ingin menghapus laboratorium ' . $lab->name . '?'), confirmText: 'Iya, Hapus' });">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="icon-action-btn" title="Hapus Laboratorium" style="background:#fef2f2; color:#dc2626; border-color:#fecaca;">
                                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                        </button>
                                                    </form>
                                                @elseif($isLabAvailable)
                                                    {{-- Ikon Ambil Lab untuk Prodi Saya --}}
                                                    <form action="{{ route('prodi.resources.labs.claim', $lab) }}" method="POST" style="display:inline;">
                                                        @csrf
                                                        <button type="submit" class="icon-action-btn" title="Klaim Laboratorium untuk {{ $prodi->nama }}" style="background:#7e22ce; color:#fff;">
                                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path><polyline points="9 10 11 12 15 8"></polyline></svg>
                                                        </button>
                                                    </form>
                                                    {{-- Ikon Edit Lab --}}
                                                    <button type="button" class="icon-action-btn" title="Edit Laboratorium" style="background:#faf5ff; color:#7e22ce; border-color:#e9d5ff;"
                                                        data-id="{{ $lab->id }}"
                                                        data-name="{{ $lab->name }}"
                                                        data-lab-type="{{ $lab->lab_type ?? '' }}"
                                                        data-scope="{{ $lab->scope ?? 'PRODI' }}"
                                                        data-target-prodi-id="{{ $lab->target_prodi_id ?? '' }}"
                                                        data-capacity="{{ $lab->capacity }}"
                                                        onclick="openProdiEditLab(this)">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                    </button>
                                                    {{-- Ikon Hapus Lab --}}
                                                    <form action="{{ route('prodi.resources.labs.destroy', $lab) }}" method="POST" style="display:inline;" onsubmit="return apjadConfirmForm(event, this, { title: 'Hapus Laboratorium', message: @js('Apakah Anda yakin ingin menghapus laboratorium ' . $lab->name . '?'), confirmText: 'Iya, Hapus' });">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="icon-action-btn" title="Hapus Laboratorium" style="background:#fef2f2; color:#dc2626; border-color:#fecaca;">
                                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                        </button>
                                                    </form>
                                                @elseif($isMyLab)
                                                    {{-- Ikon Batalkan Alokasi Lab --}}
                                                    <button type="button"
                                                            class="icon-action-btn"
                                                            title="Batalkan Alokasi Lab"
                                                            data-release-url="{{ route('prodi.resources.labs.release', $lab) }}"
                                                            data-release-label="laboratorium {{ $lab->name }}"
                                                            data-release-owner="{{ $prodi->nama }}"
                                                            onclick="openReleaseConfirmModal(this)"
                                                            style="background:#fef3c7; color:#b45309; border-color:#fde68a;">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                                    </button>
                                                    <button type="button" class="icon-action-btn" disabled title="Batalkan alokasi terlebih dahulu sebelum mengedit" style="background:#f1f5f9; color:#94a3b8; border-color:#e2e8f0;">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                    </button>
                                                    <button type="button" class="icon-action-btn" disabled title="Batalkan alokasi terlebih dahulu sebelum menghapus" style="background:#f1f5f9; color:#94a3b8; border-color:#e2e8f0;">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                    </button>
                                                @elseif($isRestrictedToOtherProdi)
                                                    <span style="font-size:12px; color:#991b1b; font-weight:600;" title="Hanya dapat diklaim oleh {{ $lab->targetProdi->nama ?? 'Prodi terkait' }}">🔒 Khusus {{ $lab->targetProdi->kode ?? 'Prodi Lain' }}</span>
                                                @else
                                                    <span style="font-size:12px; color:#94a3b8; font-weight:600;" title="Terkunci oleh Prodi lain">🔒 Terkunci</span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" style="padding:24px; text-align:center; color:#94a3b8;">Belum ada laboratorium aktif tersedia.</td>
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

{{-- Modal Tambah Ruangan Prodi --}}
<div id="modalProdiAddRoom" class="modal-backdrop">
    <div class="modal-window" style="max-width:480px;">
        <div class="modal-header-blue">
            <h3>Tambah Ruangan</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('prodi.resources.rooms.store') }}" method="POST" class="modal-form">
                @csrf
                <div class="modal-form-row">
                    <label>Kode Ruangan</label>
                    <div class="modal-input-container">
                        <input type="text" name="code" placeholder="Contoh: R13-TI (opsional)" style="text-transform:uppercase;">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Nama Ruangan *</label>
                    <div class="modal-input-container">
                        <input type="text" name="name" required placeholder="Contoh: Ruang Kuliah 13">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Kapasitas Kursi *</label>
                    <div class="modal-input-container">
                        <input type="number" name="capacity" min="1" max="500" value="40" required>
                    </div>
                </div>
                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalProdiAddRoom')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Ruangan Prodi --}}
<div id="modalProdiEditRoom" class="modal-backdrop">
    <div class="modal-window" style="max-width:480px;">
        <div class="modal-header-blue">
            <h3>Edit Ruangan</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form id="formProdiEditRoom" method="POST" class="modal-form">
                @csrf
                @method('PUT')
                <div class="modal-form-row">
                    <label>Kode Ruangan</label>
                    <div class="modal-input-container">
                        <input type="text" id="prodiEditRoomCode" name="code" style="text-transform:uppercase;">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Nama Ruangan *</label>
                    <div class="modal-input-container">
                        <input type="text" id="prodiEditRoomName" name="name" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Kapasitas Kursi *</label>
                    <div class="modal-input-container">
                        <input type="number" id="prodiEditRoomCap" name="capacity" min="1" max="500" required>
                    </div>
                </div>
                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalProdiEditRoom')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Tambah Laboratorium Prodi --}}
<div id="modalProdiAddLab" class="modal-backdrop">
    <div class="modal-window" style="max-width:520px;">
        <div class="modal-header-blue" style="background:linear-gradient(135deg,#7e22ce,#9333ea);">
            <h3>Tambah Laboratorium</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('prodi.resources.labs.store') }}" method="POST" class="modal-form">
                @csrf
                <div class="modal-form-row">
                    <label>Nama Laboratorium *</label>
                    <div class="modal-input-container">
                        <input type="text" name="name" required placeholder="Contoh: Lab Pemrograman">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Jenis Praktikum (Boleh Kosong)</label>
                    <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; gap:4px; width:100%;">
                        <select name="lab_type" id="prodiAddLabTypeSelect" style="width:100%;">
                            <option value="">-- Belum Ditentukan / Kosongkan --</option>
                            @foreach(($practicumTypes ?? []) as $pt)
                                <option value="{{ $pt }}">{{ $pt }}</option>
                            @endforeach
                        </select>
                        <small style="color:#64748b; font-size:11px;">Pilihan ditarik otomatis dari Jenis Praktikum pada data Mata Kuliah. Jika belum ada, kosongkan dulu lalu tambahkan di menu Mata Kuliah.</small>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Kepemilikan / Lingkup Lab *</label>
                    <div class="modal-input-container">
                        <select name="scope" id="prodiAddLabScope" onchange="toggleProdiLabTargetScope('Add')" style="width:100%;">
                            <option value="PRODI">Lab Program Studi (Diklaim Prodi Sesuai Peruntukan)</option>
                            <option value="FAKULTAS">Lab Fakultas (Dapat Digunakan Seluruh Prodi)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-form-row" id="prodiAddLabTargetProdiRow">
                    <label>Peruntukan Prodi</label>
                    <div class="modal-input-container">
                        <select name="target_prodi_id" id="prodiAddLabTargetProdi" style="width:100%;">
                            <option value="{{ $prodi->id }}">{{ $prodi->nama }} (Prodi Ini)</option>
                            @foreach(($allProdis ?? []) as $p)
                                @if((int) $p->id !== (int) $prodi->id)
                                    <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->kode }})</option>
                                @endif
                            @endforeach
                            <option value="">-- Umum Prodi (Bebas Diklaim Prodi Mana Saja) --</option>
                        </select>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Kapasitas Peserta *</label>
                    <div class="modal-input-container">
                        <input type="number" name="capacity" min="1" max="500" value="30" required>
                    </div>
                </div>
                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalProdiAddLab')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#7e22ce; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Laboratorium Prodi --}}
<div id="modalProdiEditLab" class="modal-backdrop">
    <div class="modal-window" style="max-width:520px;">
        <div class="modal-header-blue" style="background:linear-gradient(135deg,#7e22ce,#9333ea);">
            <h3>Edit Laboratorium</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form id="formProdiEditLab" method="POST" class="modal-form">
                @csrf
                @method('PUT')
                <div class="modal-form-row">
                    <label>Nama Laboratorium *</label>
                    <div class="modal-input-container">
                        <input type="text" id="prodiEditLabName" name="name" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Jenis Praktikum (Boleh Kosong)</label>
                    <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; gap:4px; width:100%;">
                        <select name="lab_type" id="prodiEditLabTypeSelect" style="width:100%;">
                            <option value="">-- Belum Ditentukan / Kosongkan --</option>
                            @foreach(($practicumTypes ?? []) as $pt)
                                <option value="{{ $pt }}">{{ $pt }}</option>
                            @endforeach
                        </select>
                        <small style="color:#64748b; font-size:11px;">Pilihan ditarik otomatis dari Jenis Praktikum pada data Mata Kuliah.</small>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Kepemilikan / Lingkup Lab *</label>
                    <div class="modal-input-container">
                        <select name="scope" id="prodiEditLabScope" onchange="toggleProdiLabTargetScope('Edit')" style="width:100%;">
                            <option value="PRODI">Lab Program Studi (Diklaim Prodi Sesuai Peruntukan)</option>
                            <option value="FAKULTAS">Lab Fakultas (Dapat Digunakan Seluruh Prodi)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-form-row" id="prodiEditLabTargetProdiRow">
                    <label>Peruntukan Prodi</label>
                    <div class="modal-input-container">
                        <select name="target_prodi_id" id="prodiEditLabTargetProdi" style="width:100%;">
                            <option value="">-- Umum Prodi (Bebas Diklaim Prodi Mana Saja) --</option>
                            @foreach(($allProdis ?? []) as $p)
                                <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->kode }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Kapasitas Peserta *</label>
                    <div class="modal-input-container">
                        <input type="number" id="prodiEditLabCap" name="capacity" min="1" max="500" required>
                    </div>
                </div>
                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalProdiEditLab')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#7e22ce; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleProdiLabTargetScope(mode) {
    const sel = document.getElementById('prodi' + mode + 'LabScope');
    const row = document.getElementById('prodi' + mode + 'LabTargetProdiRow');
    if (!sel || !row) return;
    row.style.display = sel.value === 'FAKULTAS' ? 'none' : '';
}

function switchResourceTab(tab) {
    const panelRuangan = document.getElementById('panel-ruangan');
    const panelLab = document.getElementById('panel-laboratorium');
    const btnRuangan = document.getElementById('tabBtnRuangan');
    const btnLab = document.getElementById('tabBtnLaboratorium');

    if (tab === 'laboratorium') {
        if (panelRuangan) panelRuangan.style.display = 'none';
        if (panelLab) panelLab.style.display = 'block';
        if (btnRuangan) btnRuangan.classList.remove('active');
        if (btnLab) btnLab.classList.add('active-lab');
    } else {
        if (panelRuangan) panelRuangan.style.display = 'block';
        if (panelLab) panelLab.style.display = 'none';
        if (btnRuangan) btnRuangan.classList.add('active');
        if (btnLab) btnLab.classList.remove('active-lab');
    }

    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.history.replaceState({}, '', url);
}

function openProdiEditRoom(btn) {
    document.getElementById('formProdiEditRoom').action = `/prodi/ruangan-laboratorium/rooms/${btn.dataset.id}`;
    document.getElementById('prodiEditRoomCode').value = btn.dataset.code || '';
    document.getElementById('prodiEditRoomName').value = btn.dataset.name || '';
    document.getElementById('prodiEditRoomCap').value = btn.dataset.capacity || 40;
    openModal('modalProdiEditRoom');
}

function openProdiEditLab(btn) {
    document.getElementById('formProdiEditLab').action = `/prodi/ruangan-laboratorium/labs/${btn.dataset.id}`;
    document.getElementById('prodiEditLabName').value = btn.dataset.name || '';
    document.getElementById('prodiEditLabCap').value = btn.dataset.capacity || 30;

    const typeSelect = document.getElementById('prodiEditLabTypeSelect');
    const rawType = btn.dataset.labType || '';
    if (typeSelect) {
        Array.from(typeSelect.querySelectorAll('option[data-temp="1"]')).forEach(o => o.remove());
        if (!rawType) {
            typeSelect.value = '';
        } else {
            const hasOption = Array.from(typeSelect.options).some(opt => opt.value === rawType);
            if (!hasOption) {
                const tempOpt = document.createElement('option');
                tempOpt.value = rawType;
                tempOpt.textContent = rawType + ' (Data sebelumnya)';
                tempOpt.setAttribute('data-temp', '1');
                typeSelect.appendChild(tempOpt);
            }
            typeSelect.value = rawType;
        }
    }

    const scopeSelect = document.getElementById('prodiEditLabScope');
    if (scopeSelect) {
        scopeSelect.value = btn.dataset.scope || 'PRODI';
    }
    const targetProdiSelect = document.getElementById('prodiEditLabTargetProdi');
    if (targetProdiSelect) {
        targetProdiSelect.value = btn.dataset.targetProdiId || '';
    }
    toggleProdiLabTargetScope('Edit');

    openModal('modalProdiEditLab');
}

function openReleaseConfirmModal(btn) {
    const url = btn.getAttribute('data-release-url');
    const label = btn.getAttribute('data-release-label') || 'data ini';
    const owner = btn.getAttribute('data-release-owner') || 'Prodi';

    const form = document.getElementById('formConfirmRelease');
    const textEl = document.getElementById('releaseConfirmText');
    if (form && url) form.action = url;
    if (textEl) {
        textEl.textContent = `Batalkan alokasi ${label} dari ${owner}?`;
    }
    openModal('modalConfirmRelease');
}

document.addEventListener('click', function (e) {
    if (e.target && e.target.classList.contains('modal-backdrop')) {
        closeModal(e.target.id);
    }
});
</script>

{{-- POP-UP KONFIRMASI BATALKAN ALOKASI (RUANGAN & LABORATORIUM) --}}
<div class="modal-backdrop" id="modalConfirmRelease">
    <div class="modal-window" style="max-width:420px;">
        <div class="modal-header-blue" style="background:linear-gradient(135deg, #d97706 0%, #b45309 100%);">
            <h3 style="color:#ffffff;">Batalkan Alokasi</h3>
        </div>
        <div class="modal-body" style="padding:22px; text-align:center;">
            <p id="releaseConfirmText" style="margin:0 0 20px; font-size:14px; color:#334155; line-height:1.55;">
                Apakah Anda yakin ingin membatalkan alokasi ini?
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
