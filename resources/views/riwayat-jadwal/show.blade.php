@extends('layouts.app')

@section('title', 'APJAD - Detail Arsip: ' . ($savedSchedule->title ?? 'Riwayat Jadwal'))

@section('content')
<style>
    @media print {
        .admin-sidebar,
        .admin-header,
        .no-print,
        .modal-backdrop {
            display: none !important;
        }
        .admin-layout {
            display: block !important;
        }
        .admin-main {
            margin: 0 !important;
            padding: 0 !important;
        }
        .admin-content {
            padding: 0 !important;
            max-width: 100% !important;
        }
        .semester-snapshot-block {
            display: block !important;
            page-break-inside: avoid;
        }
        body {
            background: #ffffff !important;
        }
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
    }
    .view-mode-btn.active {
        background: #2563eb;
        color: #ffffff;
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
    }
    .semester-page-btn.active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }
    .snapshot-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    .snapshot-table th {
        padding: 10px 12px;
        background: #f8fafc;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        text-align: left;
        border-bottom: 1px solid #e2e8f0;
    }
    .snapshot-table td {
        padding: 11px 12px;
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
        vertical-align: top;
    }
    .snapshot-day-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        padding: 18px;
        background: #f8fafc;
    }
    .snapshot-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px;
    }
    .export-dropdown-wrapper {
        position: relative;
        display: inline-block;
    }
    .export-dropdown-menu {
        position: absolute;
        top: calc(100% + 6px);
        right: 0;
        min-width: 185px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
        padding: 5px;
        display: none;
        flex-direction: column;
        gap: 2px;
        z-index: 1200;
    }
    .export-dropdown-menu.show {
        display: flex;
    }
    .export-dropdown-item {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 8px 11px;
        border: none;
        background: transparent;
        color: #1e293b;
        font-size: 12.5px;
        font-weight: 600;
        font-family: inherit;
        text-decoration: none;
        text-align: left;
        border-radius: 6px;
        cursor: pointer;
        box-sizing: border-box;
        transition: background 0.14s ease, color 0.14s ease;
    }
    .export-dropdown-item:hover {
        background: #f1f5f9;
        color: #0860be;
    }
</style>

<div class="admin-layout">
    @include('partials.smart-sidebar', [
        'active' => $sidebarActive ?? 'riwayat-jadwal',
        'activeFakultas' => $sidebarActiveFakultas ?? 'riwayat-jadwal',
        'activeAdmin' => $sidebarActiveAdmin ?? 'fakultas-riwayat-jadwal',
    ])

    <main class="admin-main">
        <header class="admin-header">
            @include('partials.smart-user-badge')
        </header>

        <section class="admin-content">
            @if(session('flash_error'))
                <div class="no-print" style="background:#fee2e2; border:1px solid #fca5a5; color:#b91c1c; padding:12px 16px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">
                    <span>{{ session('flash_error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:#b91c1c;font-weight:700;">✕</button>
                </div>
            @endif

            {{-- Toolbar Aksi Atas --}}
            <div class="no-print" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
                <a href="{{ $backToHistoryUrl }}" style="display:inline-flex; align-items:center; gap:7px; background:#f1f5f9; color:#334155; border:1px solid #cbd5e1; padding:9px 15px; border-radius:8px; font-weight:600; font-size:0.88rem; text-decoration:none;">
                    <span>&larr; Kembali ke Riwayat Jadwal</span>
                </a>

                <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                    <div class="export-dropdown-wrapper">
                        <button type="button" id="btnShowExportDropdown" onclick="toggleShowExportDropdown(event)" style="display:inline-flex; align-items:center; gap:7px; background:#16a34a; color:#ffffff; border:none; padding:9px 16px; border-radius:8px; font-weight:600; font-size:13px; cursor:pointer; box-shadow:0 2px 6px rgba(22,163,74,0.22);">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                            <span>Export</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="export-dropdown-menu" id="showExportDropdownMenu">
                            <a href="{{ route($exportRouteName, ['savedSchedule' => $savedSchedule, 'format' => 'xlsx']) }}" onclick="closeAllExportDropdowns()" class="export-dropdown-item">
                                <span>Export Excel (.xlsx)</span>
                            </a>
                            <a href="{{ route($exportRouteName, ['savedSchedule' => $savedSchedule, 'format' => 'csv']) }}" onclick="closeAllExportDropdowns()" class="export-dropdown-item">
                                <span>Export CSV (.csv)</span>
                            </a>
                            <button type="button" onclick="closeAllExportDropdowns(); window.print();" class="export-dropdown-item">
                                <span>Cetak / PDF</span>
                            </button>
                        </div>
                    </div>

                    <button type="button"
                            data-restore-url="{{ route($restoreRouteName, $savedSchedule) }}"
                            data-title="{{ $savedSchedule->title }}"
                            data-periode="{{ $savedSchedule->periode_label ?: '-' }}"
                            data-total="{{ $savedSchedule->total_jadwal }}"
                            data-scope="{{ $savedSchedule->scope_label ?: '-' }}"
                            onclick="openRestoreHistoryModal(this)"
                            style="display:inline-flex; align-items:center; gap:6px; background:#fef3c7; color:#92400e; border:1px solid #fcd34d; padding:9px 14px; border-radius:8px; font-weight:600; font-size:13px; cursor:pointer;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                        <span>Restore / Aktifkan Jadwal</span>
                    </button>

                    <button type="button"
                            data-delete-url="{{ route($destroyRouteName, $savedSchedule) }}"
                            data-title="{{ $savedSchedule->title }}"
                            data-periode="{{ $savedSchedule->periode_label ?: '-' }}"
                            onclick="openDeleteHistoryModal(this)"
                            style="display:inline-flex; align-items:center; gap:6px; background:#fee2e2; color:#dc2626; border:1px solid #fecaca; padding:9px 14px; border-radius:8px; font-weight:600; font-size:13px; cursor:pointer;">
                        <span>Hapus Arsip</span>
                    </button>
                </div>
            </div>

            {{-- Kartu Info Arsip --}}
            <div class="card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:22px; margin-bottom:20px; box-shadow:0 2px 8px rgba(15,23,42,0.04);">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:14px;">
                    <div>
                        <span style="display:inline-block; background:#eff6ff; color:#1d4ed8; font-size:11px; font-weight:700; padding:3px 10px; border-radius:999px; margin-bottom:8px; text-transform:uppercase;">
                            Arsip Tersimpan &bull; {{ strtoupper($savedSchedule->scope_type) }}
                        </span>
                        <h1 class="page-title" style="margin:0 0 6px;">{{ $savedSchedule->title }}</h1>
                        <div style="font-size:13px; color:#475569; display:flex; flex-wrap:wrap; gap:12px;">
                            <span><strong>Periode:</strong> {{ $savedSchedule->periode_label ?: ($savedSchedule->tahun_ajaran ?: '-') }}</span>
                            <span>&bull;</span>
                            <span><strong>Cakupan:</strong> {{ $savedSchedule->scope_label ?: '-' }}</span>
                            <span>&bull;</span>
                            <span><strong>Disimpan oleh:</strong> {{ $savedSchedule->saved_by_name }} ({{ $savedSchedule->saved_by_role }})</span>
                            <span>&bull;</span>
                            <span><strong>Tanggal Simpan:</strong> {{ $savedSchedule->created_at?->format('d M Y, H:i') }}</span>
                        </div>
                        @if(!empty($savedSchedule->notes))
                            <div style="margin-top:10px; background:#f8fafc; border-left:3px solid #0860be; padding:8px 12px; font-size:13px; color:#334155;">
                                <strong>Catatan:</strong> {{ $savedSchedule->notes }}
                            </div>
                        @endif
                    </div>

                    <div style="display:flex; flex-wrap:wrap; gap:8px; font-size:12px; font-weight:700;">
                        <span style="background:#f1f5f9; color:#0f172a; padding:6px 12px; border-radius:8px;">{{ $savedSchedule->total_jadwal }} Jadwal</span>
                        <span style="background:#e0f2fe; color:#0369a1; padding:6px 12px; border-radius:8px;">{{ $savedSchedule->total_manual }} Manual</span>
                        <span style="background:#dcfce7; color:#15803d; padding:6px 12px; border-radius:8px;">{{ $savedSchedule->total_otomatis }} Otomatis</span>
                        <span style="background:#f3e8ff; color:#7e22ce; padding:6px 12px; border-radius:8px;">{{ $savedSchedule->total_sks }} SKS</span>
                    </div>
                </div>
            </div>

            {{-- Filter Client-Side & Mode Switcher --}}
            <div class="card no-print" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:14px 18px; margin-bottom:20px; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px;">
                <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                    <input type="text" id="snapshotSearchInput" placeholder="Cari MK, kode, dosen, atau ruangan..." oninput="applySnapshotFilters()" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; min-width:220px;">

                    <select id="snapshotHariFilter" onchange="applySnapshotFilters()" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                        <option value="">Semua Hari</option>
                        @foreach($hariList as $hOpt)
                            <option value="{{ $hOpt }}">{{ $hOpt }}</option>
                        @endforeach
                    </select>

                    <select id="snapshotTipeFilter" onchange="applySnapshotFilters()" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                        <option value="">Semua Tipe</option>
                        <option value="manual">Input Manual</option>
                        <option value="otomatis">Generate Otomatis</option>
                    </select>
                </div>

                <div class="view-mode-switcher">
                    <button type="button" id="btnSnapshotViewTable" class="view-mode-btn active" onclick="switchSnapshotViewMode('table')">Mode Tabel</button>
                    <button type="button" id="btnSnapshotViewCard" class="view-mode-btn" onclick="switchSnapshotViewMode('card')">Mode Kartu</button>
                </div>
            </div>

            {{-- Konten Jadwal --}}
            <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; box-shadow:0 2px 8px rgba(15,23,42,0.04);">
                @if($itemsBySemester->isNotEmpty())
                    <div class="no-print" style="padding:14px 20px; background:#f8fafc; border-bottom:1px solid #e2e8f0; display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                        <span style="font-size:12.5px; font-weight:700; color:#475569; margin-right:4px;">Semester:</span>
                        <button type="button" class="semester-page-btn active" data-sem-target="all" onclick="filterSnapshotSemester('all', this)">
                            Semua ({{ $items->count() }})
                        </button>
                        @foreach($itemsBySemester as $smtNum => $smtItems)
                            <button type="button" class="semester-page-btn" data-sem-target="{{ $smtNum }}" onclick="filterSnapshotSemester('{{ $smtNum }}', this)">
                                Semester {{ $smtNum }} ({{ $smtItems->count() }})
                            </button>
                        @endforeach
                    </div>

                    @foreach($itemsBySemester as $smtNum => $smtItems)
                        @php
                            $smtSks = $smtItems->sum(fn (array $i) => (int) ($i['sks'] ?? 0));
                            $smtPerHari = $smtItems->groupBy('hari');
                        @endphp
                        <div class="semester-snapshot-block" data-snapshot-semester="{{ $smtNum }}" style="border-bottom:1px solid #e2e8f0;">
                            <div style="padding:12px 20px; background:#eff6ff; border-bottom:1px solid #dbeafe; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                                <span style="background:#0860be; color:#fff; font-size:12px; font-weight:700; padding:3px 10px; border-radius:6px;">Semester {{ $smtNum }}</span>
                                <span style="font-size:12px; font-weight:600; color:#1e3a8a;">{{ $smtItems->count() }} Jadwal &middot; {{ $smtSks }} SKS</span>
                            </div>

                            {{-- Mode Tabel --}}
                            <div class="snapshot-view-table" style="overflow-x:auto;">
                                <table class="snapshot-table">
                                    <thead>
                                        <tr>
                                            <th style="width:42px; text-align:center;">No</th>
                                            <th style="width:90px;">Hari</th>
                                            <th style="width:115px;">Jam</th>
                                            <th>Kode &amp; Mata Kuliah</th>
                                            <th style="width:110px;">Kelas &amp; Kursi</th>
                                            <th style="width:135px;">SKS / Kategori</th>
                                            <th style="width:155px;">Ruangan</th>
                                            <th>Tim Dosen</th>
                                            <th style="width:95px; text-align:center;">Tipe</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($smtItems->values() as $rowIdx => $row)
                                            @php
                                                $anggota = array_values(array_filter([
                                                    $row['dosen_anggota_1'] ?? null,
                                                    $row['dosen_anggota_2'] ?? null,
                                                    $row['dosen_anggota_3'] ?? null,
                                                ]));
                                                $searchHaystack = mb_strtolower(implode(' ', [
                                                    $row['kode_mk'] ?? '',
                                                    $row['nama_mk'] ?? '',
                                                    $row['dosen_ketua'] ?? '',
                                                    implode(' ', $anggota),
                                                    $row['ruangan'] ?? '',
                                                    $row['hari'] ?? '',
                                                ]));
                                                $tipeKey = ! empty($row['is_manual']) ? 'manual' : 'otomatis';
                                            @endphp
                                            <tr class="snapshot-item-row"
                                                data-hari="{{ $row['hari'] ?? '' }}"
                                                data-tipe="{{ $tipeKey }}"
                                                data-search="{{ $searchHaystack }}">
                                                <td style="text-align:center; font-weight:600; color:#64748b;">{{ $rowIdx + 1 }}</td>
                                                <td style="font-weight:700; color:#0f172a;">{{ $row['hari'] ?? '-' }}</td>
                                                <td style="white-space:nowrap; font-weight:700; color:#0f172a;">{{ $row['waktu'] ?? '-' }}</td>
                                                <td>
                                                    <div style="font-weight:700; color:#0f172a;">{{ $row['nama_mk'] ?? '-' }}</div>
                                                    <div style="font-size:11.5px; color:#64748b; margin-top:2px; font-weight:600;">{{ $row['kode_mk'] ?? '-' }}</div>
                                                    @if(!empty($row['prodi_quota_summary']))
                                                        <div style="font-size:11px; color:#4f46e5; font-weight:600; margin-top:2px;">{{ $row['prodi_quota_summary'] }}</div>
                                                    @endif
                                                </td>
                                                <td style="white-space:nowrap;">
                                                    <span style="display:inline-block; background:#eff6ff; color:#1d4ed8; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:700;">Kelas {{ $row['kelas'] ?? 'A' }}</span>
                                                    <div style="font-size:11px; color:#64748b; margin-top:3px;">{{ $row['kapasitas'] ?? 40 }} kursi</div>
                                                </td>
                                                <td>
                                                    <div style="font-weight:700; color:#0f172a;">{{ $row['sks'] ?? 0 }} SKS</div>
                                                    <div style="font-size:11px; color:#7e22ce; font-weight:600; margin-top:2px;">{{ $row['kategori'] ?? '-' }}</div>
                                                </td>
                                                <td style="font-weight:600; color:#15803d;">{{ $row['ruangan'] ?? '-' }}</td>
                                                <td>
                                                    <div style="font-weight:600; color:#0f172a;">{{ $row['dosen_ketua'] ?? '-' }}</div>
                                                    @if(!empty($anggota))
                                                        <div style="font-size:11px; color:#64748b; margin-top:2px;">Anggota: {{ implode(', ', $anggota) }}</div>
                                                    @endif
                                                </td>
                                                <td style="text-align:center; white-space:nowrap;">
                                                    @if(!empty($row['is_manual']))
                                                        <span style="display:inline-block; background:#e0f2fe; color:#0369a1; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">Manual</span>
                                                    @else
                                                        <span style="display:inline-block; background:#dcfce7; color:#15803d; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">Otomatis</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            {{-- Mode Kartu Per Hari --}}
                            <div class="snapshot-view-card snapshot-day-grid" style="display:none;">
                                @foreach($hariList as $hariNama)
                                    @php
                                        $dayCards = $smtPerHari->get($hariNama, collect());
                                    @endphp
                                    <div>
                                        <h4 style="font-size:14px; font-weight:700; color:#334155; margin:0 0 10px;">{{ $hariNama }}</h4>
                                        <div style="display:flex; flex-direction:column; gap:10px;">
                                            @forelse($dayCards as $cardItem)
                                                @php
                                                    $cardSearch = mb_strtolower(implode(' ', [
                                                        $cardItem['kode_mk'] ?? '',
                                                        $cardItem['nama_mk'] ?? '',
                                                        $cardItem['dosen_ketua'] ?? '',
                                                        $cardItem['ruangan'] ?? '',
                                                        $cardItem['hari'] ?? '',
                                                    ]));
                                                    $cardTipe = ! empty($cardItem['is_manual']) ? 'manual' : 'otomatis';
                                                @endphp
                                                <div class="snapshot-card snapshot-item-card"
                                                     data-hari="{{ $cardItem['hari'] ?? '' }}"
                                                     data-tipe="{{ $cardTipe }}"
                                                     data-search="{{ $cardSearch }}">
                                                    <div style="font-weight:700; color:#0f172a; font-size:13.5px; margin-bottom:4px;">{{ $cardItem['nama_mk'] ?? '-' }} ({{ $cardItem['sks'] ?? 0 }} SKS)</div>
                                                    <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center; margin-bottom:8px; font-size:11px;">
                                                        <span style="color:#64748b; font-weight:600;">{{ $cardItem['kode_mk'] ?? '-' }}</span>
                                                        <span style="background:#eff6ff; color:#1d4ed8; padding:1px 7px; border-radius:10px; font-weight:700;">Kelas {{ $cardItem['kelas'] ?? 'A' }}</span>
                                                        <span style="background:{{ $cardTipe === 'manual' ? '#e0f2fe; color:#0369a1' : '#dcfce7; color:#15803d' }}; padding:1px 7px; border-radius:10px; font-weight:700;">{{ $cardTipe === 'manual' ? 'Manual' : 'Otomatis' }}</span>
                                                    </div>
                                                    <div style="font-size:12px; color:#475569; display:flex; flex-direction:column; gap:4px;">
                                                        <div><strong>Jam:</strong> {{ $cardItem['waktu'] ?? '-' }}</div>
                                                        <div><strong>Ruangan:</strong> {{ $cardItem['ruangan'] ?? '-' }}</div>
                                                        <div><strong>Dosen:</strong> {{ $cardItem['dosen_ketua'] ?? '-' }}</div>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="snapshot-card" style="color:#94a3b8; font-size:12.5px;">Tidak ada jadwal kuliah.</div>
                                            @endforelse
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @else
                    <div style="padding:32px; text-align:center; color:#64748b;">
                        Arsip ini tidak memiliki data jadwal.
                    </div>
                @endif
            </div>
        </section>
    </main>
</div>

@include('partials.history-restore-modal')

{{-- POP-UP VERIFIKASI HAPUS RIWAYAT JADWAL (IYA / TIDAK) --}}
<div class="modal-backdrop" id="modalConfirmDeleteHistory">
    <div class="modal-window" style="max-width:460px;">
        <div class="modal-header-blue" style="background:linear-gradient(135deg, #dc2626 0%, #991b1b 100%);">
            <h3 style="color:#ffffff;">Konfirmasi Hapus Riwayat Jadwal</h3>
        </div>
        <div class="modal-body" style="padding:24px; text-align:center;">
            <div style="width:54px; height:54px; margin:0 auto 14px; border-radius:50%; background:#fee2e2; color:#dc2626; display:flex; align-items:center; justify-content:center;">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
            </div>

            <p id="deleteHistoryConfirmText" style="margin:0 0 20px; font-size:14px; color:#334155; line-height:1.55;">
                Apakah Anda yakin ingin menghapus arsip jadwal ini?
            </p>

            <form id="formDeleteHistory" method="POST" style="display:none;">
                @csrf
                @method('DELETE')
            </form>

            <div style="display:flex; justify-content:center; gap:12px;">
                <button type="button" onclick="closeModal('modalConfirmDeleteHistory')" style="padding:9px 22px; background:#e2e8f0; color:#1e293b; border:none; border-radius:6px; font-size:13.5px; font-weight:700; cursor:pointer;">Tidak</button>
                <button type="button" onclick="submitDeleteHistoryConfirmed()" style="padding:9px 22px; background:#dc2626; color:#ffffff; border:none; border-radius:6px; font-size:13.5px; font-weight:700; cursor:pointer; box-shadow:0 2px 6px rgba(220,38,38,0.25);">Iya, Hapus</button>
            </div>
        </div>
    </div>
</div>

<script>
function filterSnapshotSemester(semTarget, btnEl) {
    document.querySelectorAll('.semester-page-btn').forEach(btn => btn.classList.remove('active'));
    if (btnEl) btnEl.classList.add('active');

    document.querySelectorAll('.semester-snapshot-block').forEach(block => {
        const blockSem = block.getAttribute('data-snapshot-semester');
        block.style.display = (semTarget === 'all' || blockSem === String(semTarget)) ? 'block' : 'none';
    });
}

function switchSnapshotViewMode(mode) {
    const isCard = mode === 'card';
    document.querySelectorAll('.snapshot-view-table').forEach(el => {
        el.style.display = isCard ? 'none' : 'block';
    });
    document.querySelectorAll('.snapshot-view-card').forEach(el => {
        el.style.display = isCard ? 'grid' : 'none';
    });
    const btnTable = document.getElementById('btnSnapshotViewTable');
    const btnCard = document.getElementById('btnSnapshotViewCard');
    if (btnTable) btnTable.classList.toggle('active', !isCard);
    if (btnCard) btnCard.classList.toggle('active', isCard);
}

function applySnapshotFilters() {
    const query = (document.getElementById('snapshotSearchInput')?.value || '').trim().toLowerCase();
    const hari = document.getElementById('snapshotHariFilter')?.value || '';
    const tipe = document.getElementById('snapshotTipeFilter')?.value || '';

    const matchEl = (el) => {
        const elHari = el.getAttribute('data-hari') || '';
        const elTipe = el.getAttribute('data-tipe') || '';
        const elSearch = el.getAttribute('data-search') || '';
        if (hari && elHari !== hari) return false;
        if (tipe && elTipe !== tipe) return false;
        if (query && !elSearch.includes(query)) return false;
        return true;
    };

    document.querySelectorAll('.snapshot-item-row').forEach(row => {
        row.style.display = matchEl(row) ? '' : 'none';
    });
    document.querySelectorAll('.snapshot-item-card').forEach(card => {
        card.style.display = matchEl(card) ? '' : 'none';
    });
}

function openDeleteHistoryModal(btn) {
    const deleteUrl = btn.getAttribute('data-delete-url');
    const title = btn.getAttribute('data-title') || 'arsip ini';
    const periode = btn.getAttribute('data-periode') || '';

    const form = document.getElementById('formDeleteHistory');
    const msgEl = document.getElementById('deleteHistoryConfirmText');

    if (form && deleteUrl) {
        form.action = deleteUrl;
    }
    if (msgEl) {
        const periodeTxt = periode && periode !== '-' ? ` (${periode})` : '';
        msgEl.innerHTML = `Apakah Anda yakin ingin menghapus arsip jadwal <strong>"${escapeHtmlText(title)}"</strong>${escapeHtmlText(periodeTxt)}?<br><span style="font-size:12.5px; color:#dc2626;">Data arsip yang sudah dihapus tidak dapat dikembalikan.</span>`;
    }

    openModal('modalConfirmDeleteHistory');
}

function submitDeleteHistoryConfirmed() {
    const form = document.getElementById('formDeleteHistory');
    if (form && form.action) {
        form.submit();
    }
}

function escapeHtmlText(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

function closeAllExportDropdowns() {
    document.querySelectorAll('.export-dropdown-menu').forEach(menu => {
        menu.classList.remove('show');
    });
}

function toggleShowExportDropdown(event) {
    event.stopPropagation();
    const menu = document.getElementById('showExportDropdownMenu');
    if (menu) {
        menu.classList.toggle('show');
    }
}

document.addEventListener('click', function () {
    closeAllExportDropdowns();
});

document.addEventListener('DOMContentLoaded', function () {
    if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
        setTimeout(() => window.print(), 250);
    }
});
</script>
@endsection
