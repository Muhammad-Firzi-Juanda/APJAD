@extends('layouts.app')

@section('title', 'APJAD - Ruangan & Laboratorium Fakultas')

@section('content')
<div class="admin-layout">
    @include('partials.smart-sidebar', ['active' => 'rooms', 'activeFakultas' => 'rooms'])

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

            {{-- Page Header --}}
            <div style="margin-bottom:22px;">
                <h1 class="page-title" style="margin-bottom:4px;">Ruangan &amp; Laboratorium Fakultas</h1>
                <p style="color:#64748b; font-size:0.95rem; margin:0;">
                    Kelola data <strong>Ruangan Kelas</strong> dan <strong>Laboratorium</strong> beserta <strong>Alokasi Hak Milik masing-masing Program Studi</strong> dalam satu halaman.
                </p>
            </div>

            {{-- ================================================================= --}}
            {{-- SECTION 1: RUANGAN KELAS & ALOKASI HAK MILIK PRODI                --}}
            {{-- ================================================================= --}}
            <div id="section-ruangan" style="margin-bottom:34px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="background:#0860be; color:#fff; font-size:12px; font-weight:700; padding:4px 10px; border-radius:6px;">Section 1</span>
                        <h2 style="margin:0; font-size:18px; font-weight:700; color:#0f172a;">Daftar Ruangan Kelas &amp; Alokasi Prodi</h2>
                    </div>
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <button type="button" onclick="openModal('modalAddAllocation')" style="display:inline-flex; align-items:center; gap:7px; background:#e0f2fe; color:#0369a1; padding:9px 14px; border-radius:6px; border:1px solid #bae6fd; font-weight:600; cursor:pointer; font-size:13px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 3 21 3 21 8"></polyline><line x1="4" y1="20" x2="21" y2="3"></line><polyline points="21 16 21 21 16 21"></polyline><line x1="15" y1="15" x2="21" y2="21"></line></svg>
                            <span>Alokasi Ruangan ke Prodi</span>
                        </button>
                        <button type="button" onclick="openModal('modalAddRoom')" style="display:inline-flex; align-items:center; gap:7px; background:#0860be; color:#fff; padding:9px 16px; border-radius:6px; border:none; font-weight:600; cursor:pointer; font-size:13px; box-shadow:0 2px 6px rgba(8,96,190,0.25);">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>Tambah Ruangan</span>
                        </button>
                    </div>
                </div>

                {{-- Filter Bar Ruangan --}}
                <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:14px 16px; margin-bottom:14px;">
                    <form action="{{ route('fakultas.rooms.index') }}" method="GET" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode atau nama ruangan..." style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; min-width:210px;">
                        <select name="status" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="">Semua Status</option>
                            <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
                            <option value="INACTIVE" {{ request('status') === 'INACTIVE' ? 'selected' : '' }}>INACTIVE</option>
                        </select>
                        <input type="number" name="min_capacity" value="{{ request('min_capacity') }}" min="1" placeholder="Min. Kapasitas..." style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; width:145px;">
                        <button type="submit" style="padding:8px 16px; background:#0f172a; color:#fff; border:none; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">Filter</button>
                        @if(request()->hasAny(['search', 'status', 'min_capacity']))
                            <a href="{{ route('fakultas.rooms.index') }}" style="padding:8px 14px; background:#f1f5f9; color:#475569; text-decoration:none; border-radius:6px; font-size:13px; font-weight:500;">Reset</a>
                        @endif
                    </form>
                </div>

                {{-- Batch Action Bar Ruangan --}}
                <div id="batchActionBar" style="display:none; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px 16px; margin-bottom:12px; align-items:center; justify-content:space-between;">
                    <div style="font-size:13px; font-weight:600; color:#1e40af; display:flex; align-items:center; gap:8px;">
                        <span id="selectedCountBadge" style="background:#0860be; color:#fff; border-radius:12px; padding:2px 8px; font-size:11px;">0</span>
                        <span>data ruangan dipilih</span>
                    </div>
                    <button type="button" onclick="submitBulkDelete()" style="background:#ef4444; color:#fff; border:none; padding:7px 14px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        <span>Hapus Terpilih</span>
                    </button>
                </div>

                <form id="formBulkDelete" action="{{ route('fakultas.rooms.bulk-delete') }}" method="POST" style="display:none;">
                    @csrf
                    <div id="bulkDeleteInputsContainer"></div>
                </form>

                {{-- Table Ruangan + Alokasi Hak Milik Prodi --}}
                <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                    <div class="table-responsive">
                        <table class="data-table" style="width:100%; border-collapse:collapse; font-size:13px;">
                            <thead>
                                <tr style="background:#f8fafc; text-align:left; border-bottom:1px solid #e2e8f0;">
                                    <th style="padding:12px 14px; width:40px; text-align:center;">
                                        <input type="checkbox" id="selectAllRooms" onchange="toggleSelectAll(this)" style="cursor:pointer; width:16px; height:16px;">
                                    </th>
                                    <th style="padding:12px 16px; width:130px;">Kode Ruangan</th>
                                    <th style="padding:12px 16px;">Nama Ruangan</th>
                                    <th style="padding:12px 16px; width:110px;">Kapasitas</th>
                                    <th style="padding:12px 16px;">Hak Milik / Alokasi Prodi</th>
                                    <th style="padding:12px 16px; width:100px;">Status</th>
                                    <th style="padding:12px 16px; width:110px; text-align:right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rooms as $room)
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:12px 14px; text-align:center;">
                                            <input type="checkbox" class="room-checkbox" value="{{ $room->id }}" onchange="updateBatchActionBar()" style="cursor:pointer; width:16px; height:16px;">
                                        </td>
                                        <td style="padding:12px 16px; font-weight:700; color:#1e293b;">
                                            {{ $room->code ?? ('R-' . str_pad($room->id, 2, '0', STR_PAD_LEFT)) }}
                                        </td>
                                        <td style="padding:12px 16px; font-weight:600; color:#0f172a;">
                                            {{ $room->name }}
                                        </td>
                                        <td style="padding:12px 16px;">
                                            <span style="font-weight:700; color:#0f172a;">{{ $room->capacity }}</span>
                                            <span style="color:#64748b; font-size:11px;">Kursi</span>
                                        </td>
                                        <td style="padding:12px 16px;">
                                            <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                                                @forelse($room->allocations as $alloc)
                                                    <span style="display:inline-flex; align-items:center; gap:5px; padding:2px 8px; border-radius:5px; font-size:11.5px; font-weight:600; background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;">
                                                        <span>{{ $alloc->studyProgram->kode ?? '' }} - {{ $alloc->studyProgram->nama ?? '-' }}</span>
                                                        <form action="{{ route('fakultas.allocations.rooms.destroy', $alloc) }}" method="POST" style="display:inline; margin:0;" onsubmit="return confirm('Hapus alokasi prodi ini dari {{ $room->name }}?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <input type="hidden" name="redirect_to" value="unified_rooms">
                                                            <button type="submit" title="Lepas alokasi Prodi ini" style="background:none; border:none; color:#0284c7; cursor:pointer; font-weight:700; font-size:12px; padding:0; line-height:1;">×</button>
                                                        </form>
                                                    </span>
                                                @empty
                                                    <span style="color:#94a3b8; font-size:12px; font-style:italic;">Belum dialokasikan ke Prodi</span>
                                                @endforelse
                                            </div>
                                        </td>
                                        <td style="padding:12px 16px;">
                                            <form action="{{ route('fakultas.rooms.toggle-status', $room) }}" method="POST" style="display:inline;">
                                                @csrf
                                                <button type="submit" style="background:none; border:none; cursor:pointer; padding:0;" title="Klik untuk ubah status">
                                                    <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; background:{{ $room->status === 'ACTIVE' ? '#dcfce7; color:#15803d' : '#fee2e2; color:#b91c1c' }};">
                                                        {{ $room->status }}
                                                    </span>
                                                </button>
                                            </form>
                                        </td>
                                        <td style="padding:12px 16px; text-align:right;">
                                            <div style="display:inline-flex; gap:6px; align-items:center;">
                                                <button type="button"
                                                    class="btn-action edit-btn"
                                                    title="Edit Ruangan &amp; Hak Milik Prodi"
                                                    data-id="{{ $room->id }}"
                                                    data-code="{{ $room->code }}"
                                                    data-name="{{ $room->name }}"
                                                    data-capacity="{{ $room->capacity }}"
                                                    data-status="{{ $room->status }}"
                                                    data-prodis='@json($room->studyPrograms->pluck("id")->values())'
                                                    onclick="openEditModalFromBtn(this)">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
                                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                    </svg>
                                                </button>
                                                <form action="{{ route('fakultas.rooms.destroy', $room) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus ruangan {{ $room->name }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-action delete-btn" title="Hapus Ruangan">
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
                                        <td colspan="7" style="padding:24px; text-align:center; color:#94a3b8;">
                                            Belum ada data ruangan yang terdaftar.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($rooms->hasPages())
                        <div class="pagination-wrapper" style="padding:12px 18px; border-top:1px solid #e2e8f0;">
                            {{ $rooms->links() }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- ================================================================= --}}
            {{-- SECTION 2: LABORATORIUM & ALOKASI HAK MILIK PRODI                 --}}
            {{-- ================================================================= --}}
            <div id="section-laboratorium">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="background:#7e22ce; color:#fff; font-size:12px; font-weight:700; padding:4px 10px; border-radius:6px;">Section 2</span>
                        <h2 style="margin:0; font-size:18px; font-weight:700; color:#0f172a;">Laboratorium &amp; Alokasi Prodi</h2>
                    </div>
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <button type="button" onclick="openModal('modalAddLabAllocation')" style="display:inline-flex; align-items:center; gap:7px; background:#f3e8ff; color:#7e22ce; padding:9px 14px; border-radius:6px; border:1px solid #e9d5ff; font-weight:600; cursor:pointer; font-size:13px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                            <span>Alokasikan Lab ke Prodi</span>
                        </button>
                        <button type="button" onclick="openModal('modalAddLab')" style="display:inline-flex; align-items:center; gap:7px; background:#7e22ce; color:#fff; padding:9px 16px; border-radius:6px; border:none; font-weight:600; cursor:pointer; font-size:13px; box-shadow:0 2px 6px rgba(126,34,206,0.25);">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>Tambah Laboratorium</span>
                        </button>
                    </div>
                </div>

                {{-- Table Laboratorium + Alokasi Hak Milik Prodi --}}
                <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                    <div class="table-responsive">
                        <table class="data-table" style="width:100%; border-collapse:collapse; font-size:13px;">
                            <thead>
                                <tr style="background:#f8fafc; text-align:left; border-bottom:1px solid #e2e8f0;">
                                    <th style="padding:12px 16px;">Nama Laboratorium</th>
                                    <th style="padding:12px 16px; width:170px;">Jenis / Tipe Lab</th>
                                    <th style="padding:12px 16px; width:130px;">Kapasitas</th>
                                    <th style="padding:12px 16px;">Hak Milik / Alokasi Prodi</th>
                                    <th style="padding:12px 16px; width:100px;">Status</th>
                                    <th style="padding:12px 16px; width:110px; text-align:right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($laboratories as $lab)
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:12px 16px; font-weight:700; color:#1e293b;">{{ $lab->name }}</td>
                                        <td style="padding:12px 16px;">
                                            @if(!empty($lab->lab_type))
                                                <span style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:600; background:#f3e8ff; color:#7e22ce;">
                                                    {{ $lab->lab_type }}
                                                </span>
                                            @else
                                                <span style="color:#94a3b8; font-size:11.5px; font-style:italic;">Belum ditentukan</span>
                                            @endif
                                        </td>
                                        <td style="padding:12px 16px; font-weight:600;">
                                            {{ $lab->capacity }} Peserta
                                        </td>
                                        <td style="padding:12px 16px;">
                                            <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                                                @forelse($lab->allocations as $labAlloc)
                                                    <span style="display:inline-flex; align-items:center; gap:5px; padding:2px 8px; border-radius:5px; font-size:11.5px; font-weight:600; background:#f3e8ff; color:#7e22ce; border:1px solid #e9d5ff;">
                                                        <span>{{ $labAlloc->studyProgram->kode ?? '' }} - {{ $labAlloc->studyProgram->nama ?? '-' }}</span>
                                                        <form action="{{ route('fakultas.allocations.laboratories.destroy', $labAlloc) }}" method="POST" style="display:inline; margin:0;" onsubmit="return confirm('Hapus alokasi prodi ini dari {{ $lab->name }}?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <input type="hidden" name="redirect_to" value="unified_rooms">
                                                            <button type="submit" title="Lepas alokasi Prodi ini" style="background:none; border:none; color:#7e22ce; cursor:pointer; font-weight:700; font-size:12px; padding:0; line-height:1;">×</button>
                                                        </form>
                                                    </span>
                                                @empty
                                                    <span style="color:#94a3b8; font-size:12px; font-style:italic;">Belum dialokasikan ke Prodi</span>
                                                @endforelse
                                            </div>
                                        </td>
                                        <td style="padding:12px 16px;">
                                            <form action="{{ route('fakultas.laboratories.toggle-status', $lab) }}" method="POST" style="display:inline;">
                                                @csrf
                                                <input type="hidden" name="redirect_to" value="unified_rooms">
                                                <button type="submit" style="background:none; border:none; cursor:pointer; padding:0;" title="Klik untuk ubah status">
                                                    <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; background:{{ $lab->status === 'ACTIVE' ? '#dcfce7; color:#15803d' : '#fee2e2; color:#b91c1c' }};">
                                                        {{ $lab->status }}
                                                    </span>
                                                </button>
                                            </form>
                                        </td>
                                        <td style="padding:12px 16px; text-align:right;">
                                            <div style="display:inline-flex; gap:6px; align-items:center;">
                                                <button type="button"
                                                    class="btn-action edit-btn"
                                                    title="Edit Laboratorium &amp; Hak Milik Prodi"
                                                    data-id="{{ $lab->id }}"
                                                    data-name="{{ $lab->name }}"
                                                    data-capacity="{{ $lab->capacity }}"
                                                    data-lab-type="{{ $lab->lab_type }}"
                                                    data-status="{{ $lab->status }}"
                                                    data-prodis='@json($lab->studyPrograms->pluck("id")->values())'
                                                    onclick="openEditLabFromBtn(this)">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
                                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                    </svg>
                                                </button>
                                                <form action="{{ route('fakultas.laboratories.destroy', $lab) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus laboratorium {{ $lab->name }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="redirect_to" value="unified_rooms">
                                                    <button type="submit" class="btn-action delete-btn" title="Hapus Laboratorium">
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
                                        <td colspan="6" style="padding:24px; text-align:center; color:#94a3b8;">
                                            Belum ada data laboratorium yang terdaftar.
                                        </td>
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

{{-- MODAL TAMBAH RUANGAN --}}
<div id="modalAddRoom" class="modal-backdrop">
    <div class="modal-window">
        <div class="modal-header-blue">
            <h3>Tambah Ruangan Baru</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('fakultas.rooms.store') }}" method="POST" class="modal-form">
                @csrf
                <div class="modal-form-row">
                    <label>Kode Ruangan</label>
                    <div class="modal-input-container">
                        <input type="text" name="code" placeholder="Contoh: R13-FTTK (opsional)" style="text-transform:uppercase;">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Nama Ruangan <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="text" name="name" required placeholder="Contoh: Ruang Kuliah 13">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Kapasitas (Kursi) <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="number" name="capacity" min="1" max="500" value="42" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Status</label>
                    <div class="modal-input-container">
                        <select name="status">
                            <option value="ACTIVE">ACTIVE (Aktif)</option>
                            <option value="INACTIVE">INACTIVE (Nonaktif)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-form-row" style="align-items:flex-start;">
                    <label style="padding-top:4px;">Hak Milik Prodi</label>
                    <div class="modal-input-container" style="display:flex; flex-direction:column; gap:6px;">
                        @foreach($prodis as $p)
                            <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                                <input type="checkbox" name="study_program_ids[]" value="{{ $p->id }}" style="width:15px; height:15px; accent-color:#0860be;">
                                <span>{{ $p->kode }} - {{ $p->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalAddRoom')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Ruangan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL EDIT RUANGAN --}}
<div id="modalEditRoom" class="modal-backdrop">
    <div class="modal-window">
        <div class="modal-header-blue">
            <h3>Edit Ruangan &amp; Hak Milik Prodi</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form id="formEditRoom" method="POST" class="modal-form">
                @csrf
                @method('PUT')
                <input type="hidden" name="sync_prodi" value="1">
                <div class="modal-form-row">
                    <label>Kode Ruangan</label>
                    <div class="modal-input-container">
                        <input type="text" id="edit_code" name="code" style="text-transform:uppercase; font-weight:600;">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Nama Ruangan <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="text" id="edit_name" name="name" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Kapasitas (Kursi) <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="number" id="edit_capacity" name="capacity" min="1" max="500" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Status</label>
                    <div class="modal-input-container">
                        <select id="edit_status" name="status">
                            <option value="ACTIVE">ACTIVE (Aktif)</option>
                            <option value="INACTIVE">INACTIVE (Nonaktif)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-form-row" style="align-items:flex-start;">
                    <label style="padding-top:4px;">Hak Milik Prodi</label>
                    <div class="modal-input-container" style="display:flex; flex-direction:column; gap:6px;">
                        @foreach($prodis as $p)
                            <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                                <input type="checkbox" class="edit-room-prodi-cb" name="study_program_ids[]" value="{{ $p->id }}" style="width:15px; height:15px; accent-color:#0860be;">
                                <span>{{ $p->kode }} - {{ $p->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalEditRoom')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL ALOKASI RUANGAN KE PRODI --}}
<div id="modalAddAllocation" class="modal-backdrop">
    <div class="modal-window">
        <div class="modal-header-blue">
            <h3>Alokasi Ruangan ke Program Studi</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('fakultas.allocations.rooms.store') }}" method="POST" class="modal-form">
                @csrf
                <input type="hidden" name="redirect_to" value="unified_rooms">
                <div class="modal-form-row">
                    <label>Pilih Ruangan <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <select name="room_id" required>
                            <option value="">-- Pilih Ruangan --</option>
                            @foreach($allRooms as $r)
                                @if($r->status === 'ACTIVE')
                                    <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->capacity }} Kursi)</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Pilih Program Studi <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <select name="study_program_id" required>
                            <option value="">-- Pilih Program Studi --</option>
                            @foreach($prodis as $p)
                                <option value="{{ $p->id }}">{{ $p->kode }} - {{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalAddAllocation')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0284c7; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Alokasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL TAMBAH LABORATORIUM --}}
<div id="modalAddLab" class="modal-backdrop">
    <div class="modal-window">
        <div class="modal-header-blue" style="background:linear-gradient(135deg,#7e22ce,#9333ea);">
            <h3>Tambah Laboratorium Baru</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('fakultas.laboratories.store') }}" method="POST" class="modal-form">
                @csrf
                <input type="hidden" name="redirect_to" value="unified_rooms">
                <div class="modal-form-row">
                    <label>Nama Laboratorium <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="text" name="name" required placeholder="Contoh: Lab Pemrograman">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Jenis Praktikum (Boleh Kosong)</label>
                    <div class="modal-input-container">
                        <input type="text" name="lab_type" placeholder="Contoh: Komputer / Elektro / BLK (opsional)">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Kapasitas (Peserta) <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="number" name="capacity" min="1" max="500" value="30" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Status</label>
                    <div class="modal-input-container">
                        <select name="status">
                            <option value="ACTIVE">ACTIVE (Aktif)</option>
                            <option value="INACTIVE">INACTIVE (Nonaktif)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-form-row" style="align-items:flex-start;">
                    <label style="padding-top:4px;">Hak Milik Prodi</label>
                    <div class="modal-input-container" style="display:flex; flex-direction:column; gap:6px;">
                        @foreach($prodis as $p)
                            <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                                <input type="checkbox" name="study_program_ids[]" value="{{ $p->id }}" style="width:15px; height:15px; accent-color:#7e22ce;">
                                <span>{{ $p->kode }} - {{ $p->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalAddLab')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#7e22ce; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Laboratorium</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL EDIT LABORATORIUM --}}
<div id="modalEditLab" class="modal-backdrop">
    <div class="modal-window">
        <div class="modal-header-blue" style="background:linear-gradient(135deg,#7e22ce,#9333ea);">
            <h3>Edit Laboratorium &amp; Hak Milik Prodi</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form id="formEditLab" method="POST" class="modal-form">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_to" value="unified_rooms">
                <input type="hidden" name="sync_prodi" value="1">
                <div class="modal-form-row">
                    <label>Nama Laboratorium <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="text" id="edit_lab_name" name="name" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Jenis Praktikum (Boleh Kosong)</label>
                    <div class="modal-input-container">
                        <input type="text" id="edit_lab_type" name="lab_type">
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Kapasitas (Peserta) <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <input type="number" id="edit_lab_capacity" name="capacity" min="1" max="500" required>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Status</label>
                    <div class="modal-input-container">
                        <select id="edit_lab_status" name="status">
                            <option value="ACTIVE">ACTIVE (Aktif)</option>
                            <option value="INACTIVE">INACTIVE (Nonaktif)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-form-row" style="align-items:flex-start;">
                    <label style="padding-top:4px;">Hak Milik Prodi</label>
                    <div class="modal-input-container" style="display:flex; flex-direction:column; gap:6px;">
                        @foreach($prodis as $p)
                            <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                                <input type="checkbox" class="edit-lab-prodi-cb" name="study_program_ids[]" value="{{ $p->id }}" style="width:15px; height:15px; accent-color:#7e22ce;">
                                <span>{{ $p->kode }} - {{ $p->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalEditLab')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#7e22ce; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL ALOKASI LABORATORIUM KE PRODI --}}
<div id="modalAddLabAllocation" class="modal-backdrop">
    <div class="modal-window">
        <div class="modal-header-blue" style="background:linear-gradient(135deg,#7e22ce,#9333ea);">
            <h3>Alokasi Laboratorium ke Program Studi</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('fakultas.allocations.laboratories.store') }}" method="POST" class="modal-form">
                @csrf
                <input type="hidden" name="redirect_to" value="unified_rooms">
                <div class="modal-form-row">
                    <label>Pilih Laboratorium <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <select name="laboratory_id" required>
                            <option value="">-- Pilih Laboratorium --</option>
                            @foreach($allLabs as $l)
                                @if($l->status === 'ACTIVE')
                                    <option value="{{ $l->id }}">{{ $l->name }} ({{ $l->capacity }} Peserta)</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-form-row">
                    <label>Pilih Program Studi <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container">
                        <select name="study_program_id" required>
                            <option value="">-- Pilih Program Studi --</option>
                            @foreach($prodis as $p)
                                <option value="{{ $p->id }}">{{ $p->kode }} - {{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalAddLabAllocation')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#7e22ce; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Alokasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(modalId) {
    const el = document.getElementById(modalId);
    if (el) el.classList.add('show');
}

function closeModal(modalId) {
    const el = document.getElementById(modalId);
    if (el) {
        el.classList.remove('show');
        el.style.display = '';
    }
}

function openEditModalFromBtn(btn) {
    document.getElementById('formEditRoom').action = `/fakultas/ruangan/${btn.dataset.id}`;
    document.getElementById('edit_code').value = btn.dataset.code || '';
    document.getElementById('edit_name').value = btn.dataset.name || '';
    document.getElementById('edit_capacity').value = btn.dataset.capacity || '';
    document.getElementById('edit_status').value = btn.dataset.status || 'ACTIVE';

    let selectedProdis = [];
    try { selectedProdis = JSON.parse(btn.dataset.prodis || '[]').map(String); } catch (e) {}
    document.querySelectorAll('.edit-room-prodi-cb').forEach(cb => {
        cb.checked = selectedProdis.includes(String(cb.value));
    });

    openModal('modalEditRoom');
}

function openEditLabFromBtn(btn) {
    document.getElementById('formEditLab').action = `/fakultas/laboratorium/${btn.dataset.id}`;
    document.getElementById('edit_lab_name').value = btn.dataset.name || '';
    document.getElementById('edit_lab_type').value = btn.dataset.labType || '';
    document.getElementById('edit_lab_capacity').value = btn.dataset.capacity || '';
    document.getElementById('edit_lab_status').value = btn.dataset.status || 'ACTIVE';

    let selectedProdis = [];
    try { selectedProdis = JSON.parse(btn.dataset.prodis || '[]').map(String); } catch (e) {}
    document.querySelectorAll('.edit-lab-prodi-cb').forEach(cb => {
        cb.checked = selectedProdis.includes(String(cb.value));
    });

    openModal('modalEditLab');
}

function toggleSelectAll(masterCheckbox) {
    document.querySelectorAll('.room-checkbox').forEach(cb => cb.checked = masterCheckbox.checked);
    updateBatchActionBar();
}

function updateBatchActionBar() {
    const selected = document.querySelectorAll('.room-checkbox:checked');
    const bar = document.getElementById('batchActionBar');
    const badge = document.getElementById('selectedCountBadge');
    const master = document.getElementById('selectAllRooms');
    const all = document.querySelectorAll('.room-checkbox');

    if (badge) badge.textContent = selected.length;
    if (master && all.length > 0) {
        master.checked = (selected.length === all.length);
    }
    if (bar) {
        bar.style.display = selected.length > 0 ? 'flex' : 'none';
    }
}

function submitBulkDelete() {
    const selected = document.querySelectorAll('.room-checkbox:checked');
    if (selected.length === 0) {
        alert('Pilih minimal satu data ruangan untuk dihapus.');
        return;
    }
    if (!confirm(`Apakah Anda yakin ingin menghapus ${selected.length} data ruangan yang dipilih?`)) {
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
@endsection
