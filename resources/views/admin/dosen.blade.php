@extends('layouts.app')

@section('title', 'APJAD - Data Dosen')

@section('content')
<div class="admin-layout">
    @include('partials.smart-sidebar', ['active' => 'mk-dosen', 'activeFakultas' => 'mk-dosen'])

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
                <div class="flash-alert error">
                    <span>{{ session('flash_error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;">✕</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="flash-alert error">
                    <ul style="margin:0; padding-left:20px;">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Header Toolbar --}}
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px; flex-wrap:wrap; gap:16px;">
                <div>
                    <h1 class="page-title" style="margin-bottom:4px;">Data Dosen</h1>
                    <p style="color:#64748b; font-size:0.95rem; margin:0;">
                        Kelola daftar Kode Dosen (singkatan) dan Nama Lengkap Dosen sebagai acuan pilihan dosen serta import Excel mata kuliah.
                    </p>
                </div>

                <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                    <a href="{{ route('admin.dosen.template') }}" style="display:inline-flex; align-items:center; gap:6px; background:#fff; color:#0369a1; border:1px solid #bae6fd; padding:9px 14px; border-radius:6px; font-weight:600; text-decoration:none; font-size:13px;" download>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        <span>Unduh Template</span>
                    </a>
                    <button type="button" onclick="openModal('modalImportDosen')" style="display:inline-flex; align-items:center; gap:6px; background:#16a34a; color:#fff; border:none; padding:9px 14px; border-radius:6px; font-weight:600; cursor:pointer; font-size:13px; box-shadow:0 2px 6px rgba(22,163,74,0.25);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                        <span>Import Excel</span>
                    </button>
                    <button type="button" onclick="openModal('modalTambahDosen')" style="background:#0860be; color:#fff; border:none; padding:9px 16px; border-radius:6px; font-weight:600; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:6px; box-shadow:0 2px 6px rgba(8,96,190,0.25);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Tambah Dosen</span>
                    </button>
                </div>
            </div>

            {{-- Info Banner --}}
            <div style="background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:18px;">
                <strong>Panduan Import Excel:</strong> Saat mengimpor mata kuliah lewat Excel, cukup isi kolom <strong>dosen_ketua</strong> / <strong>dosen_anggota</strong> dengan <strong>Kode Dosen</strong> (singkatan) yang terdaftar di bawah ini. Sistem akan otomatis menampilkan <strong>Nama Lengkap Dosen</strong> di tabel mata kuliah.
            </div>

            {{-- Search Bar --}}
            <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:14px 16px; margin-bottom:16px;">
                <form action="{{ route('admin.dosen.index') }}" method="GET" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                    <div style="flex:1; min-width:220px;">
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode dosen atau nama dosen..." style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                    </div>
                    <button type="submit" style="padding:8px 16px; background:#0860be; color:#fff; border:none; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">Cari</button>
                    @if(request()->filled('q'))
                        <a href="{{ route('admin.dosen.index') }}" style="font-size:13px; color:#dc2626; text-decoration:none; font-weight:600;">Reset</a>
                    @endif
                    <span style="margin-left:auto; font-size:12.5px; color:#64748b; font-weight:600;">
                        Total: {{ $dosens->count() }} Dosen
                    </span>
                </form>
            </div>

            {{-- Batch Action Bar --}}
            <div id="batchActionBar" style="display:none; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px 16px; margin-bottom:14px; align-items:center; justify-content:space-between;">
                <div style="font-size:13px; font-weight:600; color:#1e40af; display:flex; align-items:center; gap:8px;">
                    <span id="selectedCountBadge" style="background:#0860be; color:#fff; border-radius:12px; padding:2px 9px; font-size:11px;">0</span>
                    <span>dosen dipilih</span>
                </div>
                <button type="button" onclick="submitBulkDeleteDosen()" style="background:#ef4444; color:#fff; border:none; padding:7px 14px; border-radius:6px; font-size:12.5px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    <span>Hapus Terpilih</span>
                </button>
            </div>

            <form id="formBulkDeleteDosen" action="{{ route('admin.dosen.bulk-delete') }}" method="POST" style="display:none;">
                @csrf
                <div id="bulkDeleteInputsContainer"></div>
            </form>

            {{-- Table Data Dosen --}}
            <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                <div class="table-responsive">
                    <table class="data-table" style="width:100%; border-collapse:collapse; font-size:13px;">
                        <thead>
                            <tr style="background:#f8fafc; text-align:left; border-bottom:1px solid #e2e8f0;">
                                <th style="padding:12px 14px; width:42px; text-align:center;">
                                    <input type="checkbox" id="selectAllDosen" onchange="toggleSelectAllDosen(this)" style="width:16px; height:16px; cursor:pointer; accent-color:#0860be;">
                                </th>
                                <th style="padding:12px 16px; width:160px;">Kode Dosen</th>
                                <th style="padding:12px 16px;">Nama Dosen</th>
                                <th style="padding:12px 16px; width:120px; text-align:right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dosens as $d)
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:12px 14px; text-align:center;">
                                        <input type="checkbox" class="dosen-checkbox" value="{{ $d->id }}" onchange="updateDosenBatchBar()" style="width:16px; height:16px; cursor:pointer; accent-color:#0860be;">
                                    </td>
                                    <td style="padding:12px 16px;">
                                        <span style="display:inline-block; padding:3px 10px; border-radius:6px; font-size:12px; font-weight:700; background:#eff6ff; color:#1d4ed8; letter-spacing:0.4px;">
                                            {{ $d->inisial }}
                                        </span>
                                    </td>
                                    <td style="padding:12px 16px; font-weight:600; color:#0f172a;">{{ $d->nama }}</td>
                                    <td style="padding:12px 16px; text-align:right;">
                                        <div style="display:inline-flex; gap:6px; align-items:center;">
                                            <button type="button"
                                                class="btn-action edit-btn"
                                                title="Edit Dosen"
                                                data-id="{{ $d->id }}"
                                                data-inisial="{{ $d->inisial }}"
                                                data-nama="{{ $d->nama }}"
                                                onclick="openEditDosen(this)">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                </svg>
                                            </button>

                                            <form action="{{ route('admin.dosen.destroy', $d) }}" method="POST" style="display:inline;" onsubmit="return apjadConfirmForm(event, this, { title: 'Hapus Data Dosen', message: @js('Apakah Anda yakin ingin menghapus dosen ' . $d->nama . '?'), confirmText: 'Iya, Hapus' });">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-action delete-btn" title="Hapus Dosen">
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
                                    <td colspan="4" style="padding:28px; text-align:center; color:#94a3b8;">
                                        Belum ada data dosen terdaftar. Klik <strong>Tambah Dosen</strong> untuk menambahkan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>

{{-- Modal Tambah Dosen --}}
<div id="modalTambahDosen" class="modal-backdrop">
    <div class="modal-window" style="max-width:480px;">
        <div class="modal-header-blue">
            <h3>Tambah Data Dosen</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('admin.dosen.store') }}" method="POST" class="modal-form">
                @csrf
                <div class="modal-form-row">
                    <label for="addInisial">Kode Dosen (Singkatan) *</label>
                    <div class="modal-input-container">
                        <input type="text" id="addInisial" name="inisial" placeholder="Contoh: BS, MRR, NH" maxlength="20" style="text-transform:uppercase;" required>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="addNama">Nama Lengkap Dosen *</label>
                    <div class="modal-input-container">
                        <input type="text" id="addNama" name="nama" placeholder="Contoh: Dr. Budi Santoso, M.Kom" maxlength="100" required>
                    </div>
                </div>

                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalTambahDosen')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Dosen</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Dosen --}}
<div id="modalEditDosen" class="modal-backdrop">
    <div class="modal-window" style="max-width:480px;">
        <div class="modal-header-blue">
            <h3>Edit Data Dosen</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form id="formEditDosen" method="POST" class="modal-form">
                @csrf
                @method('PUT')
                <div class="modal-form-row">
                    <label for="editInisial">Kode Dosen (Singkatan) *</label>
                    <div class="modal-input-container">
                        <input type="text" id="editInisial" name="inisial" maxlength="20" style="text-transform:uppercase;" required>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="editNama">Nama Lengkap Dosen *</label>
                    <div class="modal-input-container">
                        <input type="text" id="editNama" name="nama" maxlength="100" required>
                    </div>
                </div>

                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalEditDosen')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Import Excel Data Dosen --}}
<div id="modalImportDosen" class="modal-backdrop">
    <div class="modal-window" id="modalImportDosenWindow" style="max-width:620px; transition: max-width 0.3s ease;">
        <div class="modal-header-blue">
            <h3>Import Data Dosen (Excel / Spreadsheet)</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('admin.dosen.import') }}" method="POST" enctype="multipart/form-data" class="modal-form" id="formImportDosen">
                @csrf
                <input type="hidden" name="verified_items" id="verifiedDosenItemsInput">

                <div class="modal-form-row" style="align-items:flex-start;">
                    <label for="importDosenFile" style="padding-top:8px;">File Spreadsheet</label>
                    <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; gap:6px; width:100%;">
                        <input type="file" id="importDosenFile" name="file" accept=".xlsx,.xls,.csv,.ods" style="width:100%;">
                        <div style="display:flex; justify-content:space-between; align-items:center; width:100%; flex-wrap:wrap; gap:8px;">
                            <span style="font-size:12px; color:#64748b;">Cukup berisi kolom <strong>kode_dosen</strong> dan <strong>nama_dosen</strong> (.xlsx, .xls, .csv, .ods).</span>
                            <a href="{{ route('admin.dosen.template') }}" style="color:#0284c7; font-weight:600; font-size:12px; text-decoration:underline; display:inline-flex; align-items:center; gap:4px;" download>
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                <span>Unduh Template (.xlsx)</span>
                            </a>
                        </div>
                    </div>
                </div>

                <div id="importDosenStatus" style="display:none; padding:12px 14px; background:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; font-size:13px; margin-top:12px;"></div>

                <div id="importDosenPreviewContainer" style="display:none; margin-top:16px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; flex-wrap:wrap; gap:8px;">
                        <span style="font-size:12.5px; color:#475569; font-weight:600;">
                            Pratinjau Data (<span id="dosenPreviewCount">0</span> baris — bisa diedit sebelum disimpan):
                        </span>
                        <button type="button" onclick="tambahBarisDosenPreview()" style="background:#f8fafc; color:#0369a1; border:1px solid #bae6fd; padding:5px 12px; border-radius:6px; font-size:12px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:5px;">
                            + Tambah Baris
                        </button>
                    </div>

                    <div style="max-height:280px; overflow-y:auto; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:12px;">
                        <table class="data-table" style="font-size:12px; margin:0; width:100%;">
                            <thead>
                                <tr style="background:#f8fafc; position:sticky; top:0; z-index:1;">
                                    <th style="padding:8px; width:120px;">Kode Dosen</th>
                                    <th style="padding:8px;">Nama Lengkap Dosen</th>
                                    <th style="padding:8px; width:90px; text-align:center;">Status</th>
                                    <th style="padding:8px; width:80px; text-align:center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="dosenPreviewTableBody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalImportDosen')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#16a34a; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Import Sekarang</button>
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

function openEditDosen(btn) {
    const form = document.getElementById('formEditDosen');
    form.action = `/mata-kuliah/dosen/${btn.dataset.id}`;
    document.getElementById('editInisial').value = btn.dataset.inisial || '';
    document.getElementById('editNama').value = btn.dataset.nama || '';
    openModal('modalEditDosen');
}

function toggleSelectAllDosen(master) {
    document.querySelectorAll('.dosen-checkbox').forEach(cb => {
        cb.checked = master.checked;
    });
    updateDosenBatchBar();
}

function updateDosenBatchBar() {
    const all = document.querySelectorAll('.dosen-checkbox');
    const selected = document.querySelectorAll('.dosen-checkbox:checked');
    const bar = document.getElementById('batchActionBar');
    const badge = document.getElementById('selectedCountBadge');
    const master = document.getElementById('selectAllDosen');

    if (badge) badge.textContent = selected.length;
    if (bar) bar.style.display = selected.length > 0 ? 'flex' : 'none';
    if (master && all.length > 0) {
        master.checked = (selected.length === all.length);
    }
}

function submitBulkDeleteDosen() {
    const selected = document.querySelectorAll('.dosen-checkbox:checked');
    if (selected.length === 0) return;

    apjadConfirmAction({
        title: 'Hapus Dosen Terpilih',
        message: `Apakah Anda yakin ingin menghapus ${selected.length} data dosen terpilih?`,
        confirmText: 'Iya, Hapus Semua',
        onConfirm: function () {
            const container = document.getElementById('bulkDeleteInputsContainer');
            container.innerHTML = '';
            selected.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });

            document.getElementById('formBulkDeleteDosen').submit();
        }
    });
}

window.dosenPreviewItems = [];

function syncDosenPreviewInput() {
    const input = document.getElementById('verifiedDosenItemsInput');
    const countEl = document.getElementById('dosenPreviewCount');
    if (input) input.value = JSON.stringify(window.dosenPreviewItems);
    if (countEl) countEl.textContent = window.dosenPreviewItems.length;
}

function escapeDosenHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderDosenPreview() {
    const tbody = document.getElementById('dosenPreviewTableBody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (window.dosenPreviewItems.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:16px; color:#94a3b8;">Tidak ada baris data.</td></tr>';
        syncDosenPreviewInput();
        return;
    }

    window.dosenPreviewItems.forEach((item, index) => {
        const tr = document.createElement('tr');
        tr.style.borderBottom = '1px solid #f1f5f9';

        if (item._isEditing) {
            tr.innerHTML = `
                <td style="padding:6px;"><input type="text" id="dp_kode_${index}" value="${escapeDosenHtml(item.inisial || '')}" style="width:100%; padding:4px 6px; border:1px solid #cbd5e1; border-radius:4px; font-size:11.5px; text-transform:uppercase;"></td>
                <td style="padding:6px;"><input type="text" id="dp_nama_${index}" value="${escapeDosenHtml(item.nama || '')}" style="width:100%; padding:4px 6px; border:1px solid #cbd5e1; border-radius:4px; font-size:11.5px;"></td>
                <td style="padding:6px; text-align:center;"><span style="font-size:10.5px; color:#64748b;">Edit</span></td>
                <td style="padding:6px; text-align:center;">
                    <button type="button" onclick="saveDosenPreviewItem(${index})" style="background:#16a34a; color:#fff; border:none; padding:4px 8px; border-radius:4px; font-size:11px; font-weight:700; cursor:pointer;">✓</button>
                    <button type="button" onclick="cancelDosenPreviewItem(${index})" style="background:#e2e8f0; color:#475569; border:none; padding:4px 8px; border-radius:4px; font-size:11px; font-weight:700; cursor:pointer; margin-left:3px;">✕</button>
                </td>
            `;
        } else {
            const statusBg = item.status === 'update' ? '#fef3c7; color:#92400e' : (item.status === 'duplikat' ? '#fee2e2; color:#b91c1c' : '#dcfce7; color:#15803d');
            const statusLabel = item.status === 'update' ? 'Perbarui' : (item.status === 'duplikat' ? 'Duplikat' : 'Baru');
            const statusTitle = escapeDosenHtml(item.reason || '');
            tr.innerHTML = `
                <td style="padding:8px;"><span style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:700; background:#eff6ff; color:#1d4ed8;">${escapeDosenHtml(item.inisial) || '(Kosong)'}</span></td>
                <td style="padding:8px; font-weight:600; color:#0f172a;">${item.nama ? escapeDosenHtml(item.nama) : '<span style="color:#ef4444;">(Kosong)</span>'}</td>
                <td style="padding:8px; text-align:center;"><span title="${statusTitle}" style="display:inline-block; padding:2px 7px; border-radius:10px; font-size:10.5px; font-weight:700; background:${statusBg};">${statusLabel}</span></td>
                <td style="padding:8px; text-align:center;">
                    <button type="button" onclick="editDosenPreviewItem(${index})" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; padding:3px 7px; border-radius:4px; font-size:11px; cursor:pointer;">✎</button>
                    <button type="button" onclick="deleteDosenPreviewItem(${index})" style="background:#fef2f2; color:#dc2626; border:1px solid #fecaca; padding:3px 7px; border-radius:4px; font-size:11px; cursor:pointer; margin-left:3px;">✕</button>
                </td>
            `;
        }
        tbody.appendChild(tr);
    });

    syncDosenPreviewInput();
}

function editDosenPreviewItem(index) {
    if (window.dosenPreviewItems[index]) {
        window.dosenPreviewItems[index]._isEditing = true;
        renderDosenPreview();
    }
}

function cancelDosenPreviewItem(index) {
    if (window.dosenPreviewItems[index]) {
        if (window.dosenPreviewItems[index]._isNew) {
            window.dosenPreviewItems.splice(index, 1);
        } else {
            window.dosenPreviewItems[index]._isEditing = false;
        }
        renderDosenPreview();
    }
}

function saveDosenPreviewItem(index) {
    const item = window.dosenPreviewItems[index];
    if (!item) return;
    const kodeEl = document.getElementById(`dp_kode_${index}`);
    const namaEl = document.getElementById(`dp_nama_${index}`);
    item.inisial = kodeEl ? kodeEl.value.trim().toUpperCase() : item.inisial;
    item.nama = namaEl ? namaEl.value.trim() : item.nama;
    item._isEditing = false;
    delete item._isNew;
    renderDosenPreview();
}

function deleteDosenPreviewItem(index) {
    window.dosenPreviewItems.splice(index, 1);
    renderDosenPreview();
}

function tambahBarisDosenPreview() {
    window.dosenPreviewItems.unshift({
        inisial: '',
        nama: '',
        status: 'baru',
        _isEditing: true,
        _isNew: true
    });
    renderDosenPreview();
}

document.addEventListener('DOMContentLoaded', function () {
    const fileInput = document.getElementById('importDosenFile');
    const modalWindow = document.getElementById('modalImportDosenWindow');
    const statusEl = document.getElementById('importDosenStatus');
    const previewContainer = document.getElementById('importDosenPreviewContainer');

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            if (!this.files || this.files.length === 0) return;

            const formData = new FormData();
            formData.append('file', this.files[0]);
            formData.append('_token', '{{ csrf_token() }}');

            if (statusEl) {
                statusEl.style.display = 'block';
                statusEl.innerHTML = '<div style="color:#0369a1;"><strong>Membaca file Excel...</strong> Memeriksa Kode Dosen dan Nama Dosen.</div>';
            }
            if (previewContainer) previewContainer.style.display = 'none';

            fetch('{{ route('admin.dosen.preview-import') }}', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data) {
                    if (modalWindow) modalWindow.style.maxWidth = '760px';
                    if (statusEl) statusEl.style.display = 'none';
                    if (previewContainer) previewContainer.style.display = 'block';
                    window.dosenPreviewItems = (res.data.items || []).map(it => ({ ...it, _isEditing: false }));
                    renderDosenPreview();
                } else if (statusEl) {
                    statusEl.innerHTML = '<div style="color:#b91c1c;">Gagal membaca pratinjau: ' + (res.message || 'Format tidak sesuai') + '. Anda tetap bisa klik Import Sekarang.</div>';
                }
            })
            .catch(() => {
                if (statusEl) {
                    statusEl.innerHTML = '<div style="color:#64748b;">Pratinjau otomatis tidak tersedia. Silakan klik Import Sekarang langsung.</div>';
                }
            });
        });
    }
});

document.addEventListener('click', function(e) {
    if (e.target && e.target.classList.contains('modal-backdrop')) {
        closeModal(e.target.id);
    }
});
</script>
@endsection
