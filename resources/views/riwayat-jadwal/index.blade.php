@extends('layouts.app')

@section('title', 'APJAD - ' . ($pageTitle ?? 'Riwayat Jadwal Tersimpan'))

@section('content')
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

            {{-- Header --}}
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px; margin-bottom:22px;">
                <div>
                    <h1 class="page-title" style="margin-bottom:4px;">{{ $pageTitle ?? 'Riwayat Jadwal Tersimpan' }}</h1>
                    <p style="color:#64748b; font-size:0.93rem; margin:0; max-width:760px;">
                        {{ $pageSubtitle ?? 'Daftar arsip jadwal kuliah yang pernah disimpan.' }}
                    </p>
                </div>
            </div>

            {{-- 3 KPI Cards --}}
            <div class="stats-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-bottom:22px;">
                <div class="stat-card">
                    <div class="stat-icon users-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                            <polyline points="7 3 7 8 15 8"></polyline>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">Total Arsip Tersimpan</div>
                        <div class="stat-value">{{ $totalArsip }}</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon aktif-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">Jadwal di Arsip Terbaru</div>
                        <div class="stat-value">{{ $totalJadwalTerakhir }} Kelas</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon mkwu-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">Terakhir Disimpan</div>
                        <div class="stat-value" style="font-size:1.15rem;">{{ $terakhirDisimpan }}</div>
                    </div>
                </div>
            </div>

            {{-- Filter Bar --}}
            <div class="card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:20px;">
                <form action="{{ route($indexRouteName) }}" method="GET" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul, periode, atau catatan..." style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; min-width:240px; flex:1; max-width:340px;">

                    <select name="semester_mode" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                        <option value="">Semua Periode</option>
                        <option value="ganjil" {{ request('semester_mode') === 'ganjil' ? 'selected' : '' }}>Ganjil</option>
                        <option value="genap" {{ request('semester_mode') === 'genap' ? 'selected' : '' }}>Genap</option>
                    </select>

                    @if(!empty($isAdminAllProdiMode) && ($allProdis ?? collect())->isNotEmpty())
                        <select name="filter_prodi_id" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                            <option value="">Semua Program Studi</option>
                            @foreach($allProdis as $pItem)
                                <option value="{{ $pItem->id }}" {{ (string) request('filter_prodi_id') === (string) $pItem->id ? 'selected' : '' }}>
                                    {{ $pItem->nama }}
                                </option>
                            @endforeach
                        </select>
                    @endif

                    <button type="submit" style="padding:8px 16px; background:#0f172a; color:#fff; border:none; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">Filter</button>
                    @if(request()->hasAny(['search', 'semester_mode', 'filter_prodi_id']))
                        <a href="{{ route($indexRouteName) }}" style="padding:8px 14px; background:#f1f5f9; color:#475569; text-decoration:none; border-radius:6px; font-size:13px; font-weight:500;">Reset</a>
                    @endif
                </form>
            </div>

            {{-- Table Daftar Arsip Jadwal --}}
            <div class="table-card" style="background:#ffffff; border-radius:12px; border:1px solid #e2e8f0; box-shadow:0 4px 16px rgba(0,0,0,0.05); padding:20px;">
                <div style="overflow-x:auto;">
                    <table class="data-table" style="width:100%; border-collapse:collapse; text-align:left; font-size:13px;">
                        <thead>
                            <tr style="border-bottom:2px solid #e2e8f0; background:#f8fafc;">
                                <th style="padding:12px; color:#64748b; font-size:0.78rem; text-transform:uppercase; width:44px; text-align:center;">No</th>
                                <th style="padding:12px; color:#64748b; font-size:0.78rem; text-transform:uppercase;">Judul &amp; Catatan</th>
                                <th style="padding:12px; color:#64748b; font-size:0.78rem; text-transform:uppercase;">Periode &amp; Cakupan</th>
                                <th style="padding:12px; color:#64748b; font-size:0.78rem; text-transform:uppercase;">Ringkasan Jadwal</th>
                                <th style="padding:12px; color:#64748b; font-size:0.78rem; text-transform:uppercase;">Disimpan Oleh &amp; Waktu</th>
                                <th style="padding:12px; color:#64748b; font-size:0.78rem; text-transform:uppercase; text-align:right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($histories as $idx => $item)
                                @php
                                    $rowNumber = ($histories->firstItem() ?? 1) + $idx;
                                @endphp
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:14px 12px; vertical-align:top; text-align:center; font-weight:600; color:#64748b;">
                                        {{ $rowNumber }}
                                    </td>
                                    <td style="padding:14px 12px; vertical-align:top;">
                                        <div style="font-weight:700; color:#0f172a; font-size:0.94rem;">{{ $item->title }}</div>
                                        @if(!empty($item->notes))
                                            <div style="font-size:0.8rem; color:#475569; margin-top:4px; line-height:1.4;">{{ $item->notes }}</div>
                                        @else
                                            <div style="font-size:0.76rem; color:#94a3b8; margin-top:3px; font-style:italic;">Tanpa catatan tambahan</div>
                                        @endif
                                    </td>
                                    <td style="padding:14px 12px; vertical-align:top;">
                                        <div style="font-weight:700; color:#1e3a8a;">{{ $item->periode_label ?: ($item->tahun_ajaran ?: '-') }}</div>
                                        @if(!empty($item->scope_label))
                                            <span style="display:inline-block; margin-top:4px; background:#eff6ff; color:#1d4ed8; font-size:0.75rem; font-weight:700; padding:2px 9px; border-radius:999px;">
                                                {{ $item->scope_label }}
                                            </span>
                                        @endif
                                    </td>
                                    <td style="padding:14px 12px; vertical-align:top;">
                                        <div style="display:flex; flex-wrap:wrap; gap:6px; font-size:0.76rem; font-weight:700;">
                                            <span style="background:#f1f5f9; color:#0f172a; padding:3px 9px; border-radius:999px;">
                                                {{ $item->total_jadwal }} Jadwal
                                            </span>
                                            <span style="background:#e0f2fe; color:#0369a1; padding:3px 9px; border-radius:999px;">
                                                {{ $item->total_manual }} Manual
                                            </span>
                                            <span style="background:#dcfce7; color:#15803d; padding:3px 9px; border-radius:999px;">
                                                {{ $item->total_otomatis }} Otomatis
                                            </span>
                                            <span style="background:#f3e8ff; color:#7e22ce; padding:3px 9px; border-radius:999px;">
                                                {{ $item->total_sks }} SKS
                                            </span>
                                        </div>
                                    </td>
                                    <td style="padding:14px 12px; vertical-align:top; white-space:nowrap;">
                                        <div style="font-weight:700; color:#0f172a;">{{ $item->saved_by_name }}</div>
                                        <div style="font-size:0.76rem; color:#64748b; margin-top:2px;">{{ $item->created_at?->format('d M Y, H:i') }}</div>
                                    </td>
                                    <td style="padding:14px 12px; vertical-align:top; text-align:right; white-space:nowrap;">
                                        <div style="display:inline-flex; gap:6px; align-items:center; flex-wrap:nowrap; justify-content:flex-end;">
                                            <a href="{{ route($showRouteName, $item) }}" style="display:inline-flex; align-items:center; gap:5px; padding:6px 12px; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; border-radius:6px; font-size:12px; font-weight:600; text-decoration:none;">
                                                Lihat
                                            </a>

                                            <div class="export-dropdown-wrapper" style="position:relative; display:inline-block;">
                                                <button type="button"
                                                        onclick="toggleExportDropdown(this, event)"
                                                        style="display:inline-flex; align-items:center; gap:5px; padding:6px 11px; background:#dcfce7; color:#15803d; border:1px solid #86efac; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                                    <span>Export</span>
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                                </button>
                                                <div class="export-dropdown-menu" style="display:none; position:fixed; min-width:170px; background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; box-shadow:0 10px 25px rgba(15,23,42,0.14); padding:5px; flex-direction:column; gap:2px; z-index:1300; text-align:left;">
                                                    <a href="{{ route($exportRouteName, ['savedSchedule' => $item, 'format' => 'xlsx']) }}" onclick="closeAllExportDropdowns()" class="export-dropdown-item">
                                                        <span>Excel (.xlsx)</span>
                                                    </a>
                                                    <a href="{{ route($exportRouteName, ['savedSchedule' => $item, 'format' => 'csv']) }}" onclick="closeAllExportDropdowns()" class="export-dropdown-item">
                                                        <span>CSV (.csv)</span>
                                                    </a>
                                                    <a href="{{ route($showRouteName, ['savedSchedule' => $item, 'autoprint' => 1]) }}" target="_blank" onclick="closeAllExportDropdowns()" class="export-dropdown-item">
                                                        <span>Cetak / PDF</span>
                                                    </a>
                                                </div>
                                            </div>

                                            <button type="button"
                                                    data-restore-url="{{ route($restoreRouteName, $item) }}"
                                                    data-title="{{ $item->title }}"
                                                    data-periode="{{ $item->periode_label ?: '-' }}"
                                                    data-total="{{ $item->total_jadwal }}"
                                                    data-scope="{{ $item->scope_label ?: '-' }}"
                                                    onclick="openRestoreHistoryModal(this)"
                                                    style="display:inline-flex; align-items:center; gap:5px; padding:6px 11px; background:#fef3c7; color:#92400e; border:1px solid #fcd34d; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                                                <span>Restore</span>
                                            </button>

                                            <button type="button"
                                                    data-delete-url="{{ route($destroyRouteName, $item) }}"
                                                    data-title="{{ $item->title }}"
                                                    data-periode="{{ $item->periode_label ?: '-' }}"
                                                    onclick="openDeleteHistoryModal(this)"
                                                    style="display:inline-flex; align-items:center; gap:5px; padding:6px 11px; background:#fff; color:#dc2626; border:1px solid #fca5a5; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align:center; padding:36px 20px; color:#64748b;">
                                        <div style="font-weight:700; font-size:0.95rem; color:#334155; margin-bottom:4px;">Belum ada jadwal yang disimpan ke riwayat.</div>
                                        <div style="font-size:0.85rem;">Buka halaman <strong>Penjadwalan Kuliah</strong> lalu klik tombol <strong>Simpan Jadwal</strong> setelah membuat jadwal.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($histories->hasPages())
                    <div style="padding-top:16px; margin-top:12px; border-top:1px solid #e2e8f0;">
                        {{ $histories->links() }}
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

<style>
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
        text-decoration: none;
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

<script>
function closeAllExportDropdowns() {
    document.querySelectorAll('.export-dropdown-menu').forEach(menu => {
        menu.style.display = 'none';
    });
}

function toggleExportDropdown(btn, event) {
    event.stopPropagation();
    const wrapper = btn.closest('.export-dropdown-wrapper');
    const menu = wrapper ? wrapper.querySelector('.export-dropdown-menu') : null;
    if (!menu) return;

    const isCurrentlyOpen = menu.style.display === 'flex';
    closeAllExportDropdowns();
    if (isCurrentlyOpen) return;

    const rect = btn.getBoundingClientRect();
    menu.style.display = 'flex';
    const menuHeight = menu.offsetHeight || 120;
    const openUpward = (window.innerHeight - rect.bottom) < (menuHeight + 12) && rect.top > menuHeight;

    menu.style.right = Math.max(8, window.innerWidth - rect.right) + 'px';
    menu.style.left = 'auto';
    if (openUpward) {
        menu.style.top = Math.max(8, rect.top - menuHeight - 6) + 'px';
    } else {
        menu.style.top = (rect.bottom + 6) + 'px';
    }
}

document.addEventListener('click', function () {
    closeAllExportDropdowns();
});
window.addEventListener('scroll', closeAllExportDropdowns, true);
window.addEventListener('resize', closeAllExportDropdowns);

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
</script>
@endsection
