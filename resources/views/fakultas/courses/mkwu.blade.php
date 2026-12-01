@extends('layouts.app')

@section('title', 'MKWU (Mata Kuliah Wajib Universitas) - Fakultas')

@section('content')
<div class="admin-layout">
    @include('partials.smart-sidebar', ['active' => 'mkwu', 'activeFakultas' => 'mkwu'])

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

            {{-- Header Toolbar --}}
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
                <div>
                    <h1 class="page-title" style="margin-bottom:4px;">MKWU (Mata Kuliah Wajib Universitas)</h1>
                    <p style="color:#64748b; font-size:0.95rem; margin:0;">
                        Kelola data mata kuliah kurikulum tingkat universitas (Kode kategori: <strong>UNV</strong>).
                    </p>
                </div>
                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <button type="button" onclick="openModal('modalImportTimDosen')" style="display:inline-flex; align-items:center; gap:6px; background:#0f766e; color:#fff; border:none; padding:9px 14px; border-radius:6px; font-weight:600; cursor:pointer; font-size:13px; box-shadow:0 2px 6px rgba(15,118,110,0.25);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        <span>Import Tim Dosen</span>
                    </button>
                    <button type="button" onclick="openModal('modalAddCourse')" style="display:inline-flex; align-items:center; gap:6px; background:#2563eb; color:#fff; padding:9px 16px; border-radius:6px; border:none; font-weight:600; cursor:pointer; font-size:13px; box-shadow:0 2px 6px rgba(37,99,235,0.25);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Tambah MKWU</span>
                    </button>
                </div>
            </div>

            {{-- Filter Bar --}}
            <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:20px;">
                <form action="{{ route('fakultas.mkwu') }}" method="GET" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode atau nama..." style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; min-width:220px;">
                    
                    <select name="prodi_id" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <option value="">Semua Program Studi</option>
                        @foreach($prodis as $p)
                            <option value="{{ $p->id }}" {{ (string) request('prodi_id') === (string) $p->id ? 'selected' : '' }}>{{ $p->nama }}</option>
                        @endforeach
                    </select>

                    <select name="semester" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <option value="">Semua Semester</option>
                        @for($s = 1; $s <= 8; $s++)
                            <option value="{{ $s }}" {{ request('semester') == $s ? 'selected' : '' }}>Semester {{ $s }}</option>
                        @endfor
                    </select>

                    <select name="type" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <option value="">Semua Jenis</option>
                        <option value="THEORY" {{ request('type') === 'THEORY' ? 'selected' : '' }}>Teori (THEORY)</option>
                        <option value="PRACTICUM" {{ request('type') === 'PRACTICUM' ? 'selected' : '' }}>Praktikum (PRACTICUM)</option>
                    </select>

                    <select name="status" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <option value="">Filter Status: Semua</option>
                        <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
                        <option value="INACTIVE" {{ request('status') === 'INACTIVE' ? 'selected' : '' }}>INACTIVE</option>
                    </select>

                    <button type="submit" style="padding:8px 16px; background:#0f172a; color:#fff; border:none; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">Filter</button>
                    <a href="{{ route('fakultas.mkwu') }}" style="padding:8px 14px; background:#f1f5f9; color:#475569; text-decoration:none; border-radius:6px; font-size:13px; font-weight:500;">Reset</a>
                </form>
            </div>

            {{-- Batch Action Bar (Bulk Delete) --}}
            <div id="batchActionBar" style="display:none; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px 16px; margin-bottom:14px; align-items:center; justify-content:space-between;">
                <div style="font-size:13px; font-weight:600; color:#1e40af; display:flex; align-items:center; gap:8px;">
                    <span id="selectedCountBadge" style="background:#2563eb; color:#fff; border-radius:12px; padding:2px 8px; font-size:11px;">0</span>
                    <span>data MKWU dipilih</span>
                </div>
                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                    <button type="button" onclick="openMergeModal()" style="background:#4f46e5; color:#fff; border:none; padding:7px 14px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        <span>Gabung Kelas Lintas Prodi</span>
                    </button>
                    <button type="button" onclick="submitBulkDelete()" style="background:#ef4444; color:#fff; border:none; padding:7px 14px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        <span>Hapus Terpilih</span>
                    </button>
                </div>
            </div>

            {{-- Form Tersembunyi Bulk Delete --}}
            <form id="formBulkDelete" action="{{ route('fakultas.courses.bulk-delete') }}" method="POST" style="display:none;">
                @csrf
                <input type="hidden" name="category_code" value="UNV">
                <div id="bulkDeleteInputsContainer"></div>
            </form>

            {{-- Table MKWU --}}
            <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                <div class="table-responsive">
                    <table class="data-table" style="width:100%; border-collapse:collapse; font-size:13px;">
                        <thead>
                            <tr style="background:#f8fafc; text-align:left; border-bottom:1px solid #e2e8f0;">
                                <th style="padding:12px 14px; width:40px; text-align:center;">
                                    <input type="checkbox" id="selectAllCourses" onchange="toggleSelectAll(this)" style="cursor:pointer; width:16px; height:16px;">
                                </th>
                                <th style="padding:12px 16px;">Kode</th>
                                <th style="padding:12px 16px;">Nama Mata Kuliah</th>
                                <th style="padding:12px 16px;">SKS / Sem</th>
                                <th style="padding:12px 16px;">Kelas &amp; Kapasitas</th>
                                <th style="padding:12px 16px;">Tim Dosen</th>
                                <th style="padding:12px 16px;">Jenis</th>
                                <th style="padding:12px 16px;">Status</th>
                                <th style="padding:12px 16px; text-align:right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($courses as $c)
                                @php
                                    $detail = $courseDetails[$c->id] ?? $c;
                                    $jumlahKelasVal = max(1, (int) ($detail->jumlah_kelas ?? 1));
                                    $kelasVal = ! empty($detail?->kelas)
                                        ? $detail->kelas
                                        : implode(', ', array_slice(range('A', 'Z'), 0, $jumlahKelasVal));
                                    $kapasitasVal = $detail->kapasitas_per_kelas ?? 40;
                                    $prodiQuotasVal = $c->getNormalizedProdiQuotas();
                                    $prodiSummaryVal = $c->prodi_quota_summary;
                                    $rowAnggotaNames = collect([
                                        $detail?->dosenAnggota?->nama,
                                        $detail?->dosenAnggota2?->nama,
                                        $detail?->dosenAnggota3?->nama,
                                    ])->filter()->values()->implode('|');
                                @endphp
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:12px 14px; text-align:center;">
                                        <input type="checkbox" class="course-checkbox" value="{{ $c->id }}"
                                            data-code="{{ preg_replace('/-[A-Z]$/', '', $c->code) }}"
                                            data-name="{{ $c->name }}"
                                            data-sks="{{ $c->sks }}"
                                            data-kelas="{{ $kelasVal }}"
                                            data-kapasitas="{{ $kapasitasVal }}"
                                            data-dosen-ketua-id="{{ $detail->dosen_ketua_id ?? '' }}"
                                            data-dosen-ketua-nama="{{ $detail->dosenKetua->nama ?? 'Belum diatur' }}"
                                            data-dosen-anggota-names="{{ $rowAnggotaNames }}"
                                            data-prodi-quotas="{{ json_encode($prodiQuotasVal) }}"
                                            onchange="updateBatchActionBar()" style="cursor:pointer; width:16px; height:16px;">
                                    </td>
                                    <td style="padding:12px 16px; font-weight:700; color:#1e293b;">{{ preg_replace('/-[A-Z]$/', '', $c->code) }}</td>
                                    <td style="padding:12px 16px; font-weight:600; color:#0f172a;">
                                        {{ $c->name }}
                                        @if(count($prodiQuotasVal) > 1)
                                            <div style="margin-top:4px; display:flex; align-items:center; gap:5px; flex-wrap:wrap;">
                                                <span style="background:#eef2ff; color:#4f46e5; border:1px solid #c7d2fe; padding:1px 7px; border-radius:10px; font-size:10.5px; font-weight:700;">Gabungan {{ count($prodiQuotasVal) }} Prodi</span>
                                                <span style="font-size:11px; color:#475569; font-weight:500;">{{ $prodiSummaryVal }}</span>
                                            </div>
                                        @elseif(count($prodiQuotasVal) === 1)
                                            <div style="margin-top:4px; display:flex; align-items:center; gap:5px; flex-wrap:wrap;">
                                                <span style="background:#f0f9ff; color:#0369a1; border:1px solid #bae6fd; padding:1px 7px; border-radius:10px; font-size:10.5px; font-weight:700;">{{ $prodiQuotasVal[0]['prodi_nama'] }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding:12px 16px; white-space:nowrap;">
                                        <span style="font-weight:700; color:#0f172a;">{{ $c->sks }} SKS</span>
                                        <span style="color:#64748b; font-size:12px; display:block;">Semester {{ $c->semester }}</span>
                                    </td>
                                    <td style="padding:12px 16px; white-space:nowrap;">
                                        <span style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:700; background:#eff6ff; color:#1d4ed8;">Kelas {{ $kelasVal }}</span>
                                        <span style="color:#64748b; font-size:11.5px; display:block; margin-top:2px;">{{ $kapasitasVal }} kursi</span>
                                    </td>
                                    <td style="padding:12px 16px; font-size:12px; color:#334155;">
                                        @if($detail && $detail->dosenKetua)
                                            <div style="font-weight:600; color:#0f172a;">Ketua: {{ $detail->dosenKetua->nama }}</div>
                                            @php
                                                $anggotaNames = collect([
                                                    $detail->dosenAnggota?->nama,
                                                    $detail->dosenAnggota2?->nama,
                                                    $detail->dosenAnggota3?->nama,
                                                ])->filter()->values();
                                            @endphp
                                            @if($anggotaNames->isNotEmpty())
                                                <div style="color:#64748b; font-size:11.5px; margin-top:2px;">Anggota: {{ $anggotaNames->implode(', ') }}</div>
                                            @endif
                                        @else
                                            <span style="color:#94a3b8; font-style:italic;">Belum diatur</span>
                                        @endif
                                    </td>
                                    <td style="padding:12px 16px;">
                                        <span style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:600; background:{{ $c->type === 'THEORY' ? '#e0e7ff; color:#3730a3' : '#fef3c7; color:#92400e' }};">
                                            @if($c->type === 'THEORY')
                                                Teori
                                            @else
                                                Praktikum{{ !empty($c->jenis_praktikum) ? ' (' . $c->jenis_praktikum . ')' : '' }}
                                            @endif
                                        </span>
                                    </td>
                                    <td style="padding:12px 16px;">
                                        <form action="{{ route('fakultas.courses.toggle-status', $c) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <button type="submit" style="background:none; border:none; cursor:pointer; padding:0;" title="Klik untuk mengubah status">
                                                <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; background:{{ $c->status === 'ACTIVE' ? '#dcfce7; color:#15803d' : '#fee2e2; color:#b91c1c' }};">
                                                    {{ $c->status }}
                                                </span>
                                            </button>
                                        </form>
                                    </td>
                                    <td style="padding:12px 16px; text-align:right;">
                                        <div style="display:inline-flex; gap:6px; align-items:center;">
                                            <button type="button" 
                                                class="btn-action edit-btn btn-edit-course"
                                                title="Edit MKWU"
                                                data-id="{{ $c->id }}"
                                                data-code="{{ $c->code }}"
                                                data-name="{{ $c->name }}"
                                                data-sks="{{ $c->sks }}"
                                                data-semester="{{ $c->semester }}"
                                                data-type="{{ $c->type }}"
                                                data-jenis-praktikum="{{ $c->jenis_praktikum ?? '' }}"
                                                data-status="{{ $c->status }}"
                                                data-kelas="{{ $kelasVal }}"
                                                data-kapasitas="{{ $kapasitasVal }}"
                                                data-prodi-quotas="{{ json_encode($prodiQuotasVal) }}"
                                                data-dosen-ketua="{{ $detail->dosen_ketua_id ?? '' }}"
                                                data-dosen-anggota1="{{ $detail->dosen_anggota_id ?? '' }}"
                                                data-dosen-anggota2="{{ $detail->dosen_anggota_2_id ?? '' }}"
                                                data-dosen-anggota3="{{ $detail->dosen_anggota_3_id ?? '' }}"
                                                onclick="openEditModalFromBtn(this)">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                </svg>
                                            </button>
                                            <form action="{{ route('fakultas.courses.destroy', $c) }}" method="POST" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus MKWU {{ $c->code }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-action delete-btn" title="Hapus MKWU">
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
                                    <td colspan="9" style="padding:24px; text-align:center; color:#94a3b8;">
                                        Tidak ada data MKWU yang sesuai.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($courses->hasPages())
                    <div class="pagination-wrapper" style="padding:14px 18px; border-top:1px solid #e2e8f0;">
                        <style>
                            .pagination-wrapper svg { width: 18px !important; height: 18px !important; max-width: 18px !important; max-height: 18px !important; display: inline-block !important; }
                        </style>
                        {{ $courses->links() }}
                    </div>
                @endif
            </div>
        </section>
    </main>
</div>

{{-- MODAL TAMBAH MKWU --}}
<div id="modalAddCourse" class="modal-backdrop">
    <div class="modal-window" style="max-width: 640px;">
        <div class="modal-header-blue">
            <h3>Tambah MKWU Baru</h3>
        </div>
        <div class="modal-body">
            <form action="{{ route('fakultas.courses.store') }}" method="POST" class="modal-form">
                @csrf
                <input type="hidden" name="category_code" value="UNV">

                <div class="modal-form-row">
                    <label>Kode Mata Kuliah <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="text" name="code" required placeholder="Contoh: UNV101" style="text-transform:uppercase; font-weight:600;">
                    </div>
                </div>

                <div class="modal-form-row">
                    <label>Nama Mata Kuliah <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="text" name="name" required placeholder="Contoh: Pendidikan Pancasila">
                    </div>
                </div>

                <div class="modal-form-row">
                    <label>SKS &amp; Semester <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div>
                            <input type="number" name="sks" min="1" max="6" value="2" required placeholder="SKS">
                            <span style="font-size:11px; color:#64748b;">SKS (1–6)</span>
                        </div>
                        <div>
                            <input type="number" name="semester" min="1" max="8" value="1" required placeholder="Semester">
                            <span style="font-size:11px; color:#64748b;">Semester (1–8)</span>
                        </div>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label>Kelas &amp; Kapasitas</label>
                    <div class="modal-input-container" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div>
                            <input type="text" name="kelas" value="A" placeholder="Contoh: A atau A, B" style="text-transform:uppercase;">
                            <span style="font-size:11px; color:#64748b;">Kelas Paralel (mis: A, B)</span>
                        </div>
                        <div>
                            <input type="number" id="add_kapasitas" name="kapasitas_per_kelas" min="1" max="500" value="40" placeholder="40" oninput="updateProdiQuotaSummary('add', false)">
                            <span style="font-size:11px; color:#64748b;">Kapasitas Kursi / Kelas</span>
                        </div>
                    </div>
                </div>

                @include('fakultas.courses.partials.prodi-quota-fields', ['prefix' => 'add'])

                <div class="modal-form-row">
                    <label>Jenis Perkuliahan <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <select name="type" id="add_type" required onchange="toggleJenisPraktikumField('add')">
                            <option value="THEORY">THEORY (Teori)</option>
                            <option value="PRACTICUM">PRACTICUM (Praktikum)</option>
                        </select>
                    </div>
                </div>

                <div class="modal-form-row" id="add_jenis_praktikum_row" style="display:none;">
                    <label>Jenis Praktikum</label>
                    <div class="modal-input-container">
                        <input type="text" name="jenis_praktikum" id="add_jenis_praktikum" placeholder="Contoh: Komputer, Elektro, BLK (opsional)">
                    </div>
                </div>

                {{-- Tim Dosen Pengampu --}}
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin:14px 0;">
                    <div style="font-size:13px; font-weight:700; color:#1e293b; margin-bottom:10px; display:flex; align-items:center; justify-content:space-between;">
                        <span>Tim Dosen Pengampu</span>
                        <span style="font-size:11px; font-weight:600; color:#0369a1; background:#e0f2fe; padding:2px 8px; border-radius:4px;">1 Ketua + Anggota</span>
                    </div>

                    <div class="modal-form-row" style="align-items:flex-start; margin-bottom:10px;">
                        <label style="padding-top:8px;">Dosen Ketua</label>
                        <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; width:100%; gap:6px;">
                            <select name="dosen_ketua_id" style="width:100%;">
                                <option value="">-- Pilih Dosen Ketua --</option>
                                @foreach($dosens as $d)
                                    <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ? $d->inisial.' • ' : '' }}{{ $d->prodi ?? 'Dosen' }})</option>
                                @endforeach
                            </select>
                            <input type="text" name="nama_dosen_ketua_baru" placeholder="Atau ketik nama dosen ketua baru..." style="width:100%; font-size:12px; padding:6px 10px;">
                        </div>
                    </div>

                    <div class="modal-form-row" style="align-items:flex-start; margin-bottom:8px;">
                        <label style="padding-top:8px;">Dosen Anggota 1</label>
                        <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; width:100%; gap:6px;">
                            <select name="dosen_anggota_id" style="width:100%;">
                                <option value="">-- Pilih Dosen Anggota 1 (Opsional) --</option>
                                @foreach($dosens as $d)
                                    <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ? $d->inisial.' • ' : '' }}{{ $d->prodi ?? 'Dosen' }})</option>
                                @endforeach
                            </select>
                            <input type="text" name="nama_dosen_anggota_baru" placeholder="Atau ketik nama dosen anggota 1 baru..." style="width:100%; font-size:12px; padding:6px 10px;">
                        </div>
                    </div>

                    <div id="add_extra_dosen" style="display:none; padding-top:8px; border-top:1px dashed #cbd5e1; margin-top:8px;">
                        <div class="modal-form-row" style="align-items:flex-start; margin-bottom:10px;">
                            <label style="padding-top:8px;">Dosen Anggota 2</label>
                            <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; width:100%; gap:6px;">
                                <select name="dosen_anggota_2_id" style="width:100%;">
                                    <option value="">-- Pilih Dosen Anggota 2 (Opsional) --</option>
                                    @foreach($dosens as $d)
                                        <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ? $d->inisial.' • ' : '' }}{{ $d->prodi ?? 'Dosen' }})</option>
                                    @endforeach
                                </select>
                                <input type="text" name="nama_dosen_anggota_2_baru" placeholder="Atau ketik nama dosen anggota 2 baru..." style="width:100%; font-size:12px; padding:6px 10px;">
                            </div>
                        </div>

                        <div class="modal-form-row" style="align-items:flex-start; margin-bottom:6px;">
                            <label style="padding-top:8px;">Dosen Anggota 3</label>
                            <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; width:100%; gap:6px;">
                                <select name="dosen_anggota_3_id" style="width:100%;">
                                    <option value="">-- Pilih Dosen Anggota 3 (Opsional) --</option>
                                    @foreach($dosens as $d)
                                        <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ? $d->inisial.' • ' : '' }}{{ $d->prodi ?? 'Dosen' }})</option>
                                    @endforeach
                                </select>
                                <input type="text" name="nama_dosen_anggota_3_baru" placeholder="Atau ketik nama dosen anggota 3 baru..." style="width:100%; font-size:12px; padding:6px 10px;">
                            </div>
                        </div>
                    </div>

                    <div style="text-align:right; margin-top:6px;">
                        <button type="button" onclick="toggleExtraDosen('add')" style="background:none; border:none; color:#0284c7; font-size:12px; font-weight:600; cursor:pointer;">
                            <span id="btnToggleAddExtraDosenText">+ Tambah Anggota Tim (Hingga 4 Dosen)</span>
                        </button>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label>Status</label>
                    <div class="modal-input-container">
                        <select name="status">
                            <option value="ACTIVE">ACTIVE</option>
                            <option value="INACTIVE">INACTIVE</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalAddCourse')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:8px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan MKWU</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL EDIT MKWU --}}
<div id="modalEditCourse" class="modal-backdrop">
    <div class="modal-window" style="max-width: 640px;">
        <div class="modal-header-blue">
            <h3>Edit MKWU</h3>
        </div>
        <div class="modal-body">
            <form id="formEditCourse" method="POST" class="modal-form">
                @csrf
                @method('PUT')

                <div class="modal-form-row">
                    <label>Kode Mata Kuliah <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="text" id="edit_code" name="code" required style="font-weight:600; text-transform:uppercase;">
                    </div>
                </div>

                <div class="modal-form-row">
                    <label>Nama Mata Kuliah <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="text" id="edit_name" name="name" required>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label>SKS &amp; Semester <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div>
                            <input type="number" id="edit_sks" name="sks" min="1" max="6" required>
                            <span style="font-size:11px; color:#64748b;">SKS (1–6)</span>
                        </div>
                        <div>
                            <input type="number" id="edit_semester" name="semester" min="1" max="8" required>
                            <span style="font-size:11px; color:#64748b;">Semester (1–8)</span>
                        </div>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label>Kelas &amp; Kapasitas</label>
                    <div class="modal-input-container" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div>
                            <input type="text" id="edit_kelas" name="kelas" placeholder="Contoh: A atau A, B" style="text-transform:uppercase;">
                            <span style="font-size:11px; color:#64748b;">Kelas Paralel (mis: A, B)</span>
                        </div>
                        <div>
                            <input type="number" id="edit_kapasitas" name="kapasitas_per_kelas" min="1" max="500" placeholder="40" oninput="updateProdiQuotaSummary('edit', false)">
                            <span style="font-size:11px; color:#64748b;">Kapasitas Kursi / Kelas</span>
                        </div>
                    </div>
                </div>

                @include('fakultas.courses.partials.prodi-quota-fields', ['prefix' => 'edit'])

                <div class="modal-form-row">
                    <label>Jenis Perkuliahan <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <select id="edit_type" name="type" required onchange="toggleJenisPraktikumField('edit')">
                            <option value="THEORY">THEORY (Teori)</option>
                            <option value="PRACTICUM">PRACTICUM (Praktikum)</option>
                        </select>
                    </div>
                </div>

                <div class="modal-form-row" id="edit_jenis_praktikum_row" style="display:none;">
                    <label>Jenis Praktikum</label>
                    <div class="modal-input-container">
                        <input type="text" name="jenis_praktikum" id="edit_jenis_praktikum" placeholder="Contoh: Komputer, Elektro, BLK (opsional)">
                    </div>
                </div>

                {{-- Tim Dosen Pengampu --}}
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin:14px 0;">
                    <div style="font-size:13px; font-weight:700; color:#1e293b; margin-bottom:10px; display:flex; align-items:center; justify-content:space-between;">
                        <span>Tim Dosen Pengampu</span>
                        <span style="font-size:11px; font-weight:600; color:#0369a1; background:#e0f2fe; padding:2px 8px; border-radius:4px;">1 Ketua + Anggota</span>
                    </div>

                    <div class="modal-form-row" style="align-items:flex-start; margin-bottom:10px;">
                        <label style="padding-top:8px;">Dosen Ketua</label>
                        <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; width:100%; gap:6px;">
                            <select id="edit_dosen_ketua_id" name="dosen_ketua_id" style="width:100%;">
                                <option value="">-- Pilih Dosen Ketua --</option>
                                @foreach($dosens as $d)
                                    <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ? $d->inisial.' • ' : '' }}{{ $d->prodi ?? 'Dosen' }})</option>
                                @endforeach
                            </select>
                            <input type="text" id="edit_nama_dosen_ketua_baru" name="nama_dosen_ketua_baru" placeholder="Atau ketik nama dosen ketua baru..." style="width:100%; font-size:12px; padding:6px 10px;">
                        </div>
                    </div>

                    <div class="modal-form-row" style="align-items:flex-start; margin-bottom:8px;">
                        <label style="padding-top:8px;">Dosen Anggota 1</label>
                        <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; width:100%; gap:6px;">
                            <select id="edit_dosen_anggota_id" name="dosen_anggota_id" style="width:100%;">
                                <option value="">-- Pilih Dosen Anggota 1 (Opsional) --</option>
                                @foreach($dosens as $d)
                                    <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ? $d->inisial.' • ' : '' }}{{ $d->prodi ?? 'Dosen' }})</option>
                                @endforeach
                            </select>
                            <input type="text" id="edit_nama_dosen_anggota_baru" name="nama_dosen_anggota_baru" placeholder="Atau ketik nama dosen anggota 1 baru..." style="width:100%; font-size:12px; padding:6px 10px;">
                        </div>
                    </div>

                    <div id="edit_extra_dosen" style="display:none; padding-top:8px; border-top:1px dashed #cbd5e1; margin-top:8px;">
                        <div class="modal-form-row" style="align-items:flex-start; margin-bottom:10px;">
                            <label style="padding-top:8px;">Dosen Anggota 2</label>
                            <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; width:100%; gap:6px;">
                                <select id="edit_dosen_anggota_2_id" name="dosen_anggota_2_id" style="width:100%;">
                                    <option value="">-- Pilih Dosen Anggota 2 (Opsional) --</option>
                                    @foreach($dosens as $d)
                                        <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ? $d->inisial.' • ' : '' }}{{ $d->prodi ?? 'Dosen' }})</option>
                                    @endforeach
                                </select>
                                <input type="text" id="edit_nama_dosen_anggota_2_baru" name="nama_dosen_anggota_2_baru" placeholder="Atau ketik nama dosen anggota 2 baru..." style="width:100%; font-size:12px; padding:6px 10px;">
                            </div>
                        </div>

                        <div class="modal-form-row" style="align-items:flex-start; margin-bottom:6px;">
                            <label style="padding-top:8px;">Dosen Anggota 3</label>
                            <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; width:100%; gap:6px;">
                                <select id="edit_dosen_anggota_3_id" name="dosen_anggota_3_id" style="width:100%;">
                                    <option value="">-- Pilih Dosen Anggota 3 (Opsional) --</option>
                                    @foreach($dosens as $d)
                                        <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ? $d->inisial.' • ' : '' }}{{ $d->prodi ?? 'Dosen' }})</option>
                                    @endforeach
                                </select>
                                <input type="text" id="edit_nama_dosen_anggota_3_baru" name="nama_dosen_anggota_3_baru" placeholder="Atau ketik nama dosen anggota 3 baru..." style="width:100%; font-size:12px; padding:6px 10px;">
                            </div>
                        </div>
                    </div>

                    <div style="text-align:right; margin-top:6px;">
                        <button type="button" onclick="toggleExtraDosen('edit')" style="background:none; border:none; color:#0284c7; font-size:12px; font-weight:600; cursor:pointer;">
                            <span id="btnToggleEditExtraDosenText">+ Tambah Anggota Tim (Hingga 4 Dosen)</span>
                        </button>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label>Status</label>
                    <div class="modal-input-container">
                        <select id="edit_status" name="status">
                            <option value="ACTIVE">ACTIVE</option>
                            <option value="INACTIVE">INACTIVE</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalEditCourse')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:8px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('fakultas.courses.partials.tim-dosen-import-modal', ['categoryCode' => 'UNV', 'categoryLabel' => 'MKWU'])

<script>
function toggleJenisPraktikumField(prefix) {
    const typeEl = document.getElementById(prefix + '_type');
    const rowEl = document.getElementById(prefix + '_jenis_praktikum_row');
    const inputEl = document.getElementById(prefix + '_jenis_praktikum');
    if (!typeEl || !rowEl) return;
    if (typeEl.value === 'PRACTICUM') {
        rowEl.style.display = '';
    } else {
        rowEl.style.display = 'none';
        if (inputEl) inputEl.value = '';
    }
}

function openModal(modalId) {
    const el = document.getElementById(modalId);
    if (el) {
        el.classList.add('show');
    }
}

function closeModal(modalId) {
    const el = document.getElementById(modalId);
    if (el) {
        el.classList.remove('show');
        el.style.display = '';
    }
}

function toggleExtraDosen(prefix) {
    const el = document.getElementById(prefix + '_extra_dosen');
    const textEl = document.getElementById('btnToggle' + (prefix.charAt(0).toUpperCase() + prefix.slice(1)) + 'ExtraDosenText');
    if (!el) return;
    if (el.style.display === 'none' || el.style.display === '') {
        el.style.display = 'block';
        if (textEl) textEl.textContent = '- Sembunyikan Anggota 2 & 3';
    } else {
        el.style.display = 'none';
        if (textEl) textEl.textContent = '+ Tambah Anggota Tim (Hingga 4 Dosen)';
    }
}

function openEditModal(course) {
    document.getElementById('formEditCourse').action = `/fakultas/courses/${course.id}`;
    document.getElementById('edit_code').value = course.code;
    document.getElementById('edit_name').value = course.name;
    document.getElementById('edit_sks').value = course.sks;
    document.getElementById('edit_semester').value = course.semester;
    document.getElementById('edit_type').value = course.type;
    if (document.getElementById('edit_jenis_praktikum')) {
        document.getElementById('edit_jenis_praktikum').value = course.jenisPraktikum || '';
    }
    toggleJenisPraktikumField('edit');
    if (document.getElementById('edit_kelas')) {
        document.getElementById('edit_kelas').value = course.kelas || 'A';
    }
    if (document.getElementById('edit_kapasitas')) {
        document.getElementById('edit_kapasitas').value = course.kapasitas || 40;
    }
    if (typeof populateEditProdiQuotas === 'function') {
        populateEditProdiQuotas(course.prodiQuotas || []);
    }
    if (document.getElementById('edit_dosen_ketua_id')) {
        document.getElementById('edit_dosen_ketua_id').value = course.dosenKetua || '';
    }
    if (document.getElementById('edit_dosen_anggota_id')) {
        document.getElementById('edit_dosen_anggota_id').value = course.dosenAnggota1 || '';
    }
    if (document.getElementById('edit_dosen_anggota_2_id')) {
        document.getElementById('edit_dosen_anggota_2_id').value = course.dosenAnggota2 || '';
    }
    if (document.getElementById('edit_dosen_anggota_3_id')) {
        document.getElementById('edit_dosen_anggota_3_id').value = course.dosenAnggota3 || '';
    }
    ['edit_nama_dosen_ketua_baru', 'edit_nama_dosen_anggota_baru', 'edit_nama_dosen_anggota_2_baru', 'edit_nama_dosen_anggota_3_baru'].forEach(id => {
        const inp = document.getElementById(id);
        if (inp) inp.value = '';
    });
    const extra = document.getElementById('edit_extra_dosen');
    const textEl = document.getElementById('btnToggleEditExtraDosenText');
    if (course.dosenAnggota2 || course.dosenAnggota3) {
        if (extra) extra.style.display = 'block';
        if (textEl) textEl.textContent = '- Sembunyikan Anggota 2 & 3';
    } else {
        if (extra) extra.style.display = 'none';
        if (textEl) textEl.textContent = '+ Tambah Anggota Tim (Hingga 4 Dosen)';
    }
    if (document.getElementById('edit_status')) {
        document.getElementById('edit_status').value = course.status || 'ACTIVE';
    }
    openModal('modalEditCourse');
}

function openEditModalFromBtn(btn) {
    let prodiQuotas = [];
    try { prodiQuotas = JSON.parse(btn.dataset.prodiQuotas || '[]'); } catch (e) { prodiQuotas = []; }
    openEditModal({
        id: btn.dataset.id,
        code: btn.dataset.code,
        name: btn.dataset.name,
        sks: btn.dataset.sks,
        semester: btn.dataset.semester,
        type: btn.dataset.type,
        jenisPraktikum: btn.dataset.jenisPraktikum || '',
        status: btn.dataset.status || 'ACTIVE',
        kelas: btn.dataset.kelas || 'A',
        kapasitas: btn.dataset.kapasitas || 40,
        prodiQuotas: prodiQuotas,
        dosenKetua: btn.dataset.dosenKetua || '',
        dosenAnggota1: btn.dataset.dosenAnggota1 || '',
        dosenAnggota2: btn.dataset.dosenAnggota2 || '',
        dosenAnggota3: btn.dataset.dosenAnggota3 || ''
    });
}

function toggleSelectAll(masterCheckbox) {
    const checkboxes = document.querySelectorAll('.course-checkbox');
    checkboxes.forEach(cb => cb.checked = masterCheckbox.checked);
    updateBatchActionBar();
}

function updateBatchActionBar() {
    const selected = document.querySelectorAll('.course-checkbox:checked');
    const bar = document.getElementById('batchActionBar');
    const badge = document.getElementById('selectedCountBadge');
    const master = document.getElementById('selectAllCourses');
    const all = document.querySelectorAll('.course-checkbox');

    if (badge) badge.textContent = selected.length;
    if (master && all.length > 0) {
        master.checked = (selected.length === all.length);
    }

    if (bar) {
        bar.style.display = selected.length > 0 ? 'flex' : 'none';
    }
}

function submitBulkDelete() {
    const selected = document.querySelectorAll('.course-checkbox:checked');
    if (selected.length === 0) {
        alert('Pilih minimal satu data mata kuliah untuk dihapus.');
        return;
    }

    if (!confirm(`Apakah Anda yakin ingin menghapus ${selected.length} mata kuliah MKWU yang dipilih?`)) {
        return;
    }

    const container = document.getElementById('bulkDeleteInputsContainer');
    container.innerHTML = '';
    selected.forEach(cb => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'selected_ids[]';
        input.value = cb.value;
        container.appendChild(input);
    });

    document.getElementById('formBulkDelete').submit();
}

document.addEventListener('click', function(e) {
    if (e.target && e.target.classList.contains('modal-backdrop')) {
        closeModal(e.target.id);
    }
});
</script>
@include('fakultas.courses.partials.prodi-quota-and-merge', ['categoryCode' => 'UNV'])
@endsection


