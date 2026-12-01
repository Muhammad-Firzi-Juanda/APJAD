@extends('layouts.app')

@section('title', 'APJAD - Mata Kuliah ' . $prodi->nama)

@section('content')
<div class="admin-layout">
    @include('admin.sidebar', ['active' => 'mk-prodi-' . $prodi->id])

    <main class="admin-main">
        <header class="admin-header">
            <div class="user-badge">
                <span>{{ Auth::user()->role }}, <span class="user-name">{{ Auth::user()->nama }}</span></span>
            </div>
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

            {{-- Header Toolbar & Identitas Prodi --}}
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px; flex-wrap:wrap; gap:16px;">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
                        <span style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; font-size:11.5px; font-weight:700; padding:2px 8px; border-radius:12px; letter-spacing:0.5px;">
                            PRODI: {{ $prodi->kode }}
                        </span>
                        <span style="background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; font-size:11.5px; font-weight:600; padding:2px 8px; border-radius:12px;">
                            Jurusan: {{ $prodi->jurusan->nama ?? '-' }}
                        </span>
                        <span style="background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; font-size:11.5px; font-weight:600; padding:2px 8px; border-radius:12px;">
                            Fakultas: {{ $prodi->fakultas->nama ?? '-' }}
                        </span>
                    </div>
                    <h1 class="page-title" style="margin-bottom:4px;">Mata Kuliah {{ $prodi->nama }}</h1>
                    <p style="color:#64748b; font-size:0.95rem; margin:0;">
                        Kelola data mata kuliah, kurikulum per semester, dan dosen pengampu khusus Program Studi {{ $prodi->nama }}.
                    </p>
                </div>

                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    {{-- Switcher Pindah Prodi Cepat --}}
                    <div style="display:flex; align-items:center; gap:6px;">
                        <label for="prodiSwitcher" style="font-size:13px; font-weight:600; color:#475569;">Pilih Prodi:</label>
                        <select id="prodiSwitcher" onchange="if(this.value) window.location.href=this.value;" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; font-weight:600; color:#1e293b; background:#fff; cursor:pointer;">
                            @foreach($allProdis as $ap)
                                <option value="{{ route('admin.mata-kuliah.prodi', ['prodi' => $ap->id]) }}" {{ $ap->id === $prodi->id ? 'selected' : '' }}>
                                    {{ $ap->nama }} ({{ $ap->kode }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <a href="{{ route('admin.mata-kuliah.prodi.template', ['prodi' => $prodi->id]) }}" style="display:inline-flex; align-items:center; gap:6px; background:#fff; color:#0369a1; border:1px solid #bae6fd; padding:9px 14px; border-radius:6px; font-weight:600; cursor:pointer; font-size:13px; text-decoration:none;" download>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        <span>Unduh Template</span>
                    </a>

                    <button type="button" onclick="openModal('modalImportMk')" style="display:inline-flex; align-items:center; gap:6px; background:#16a34a; color:#fff; border:none; padding:9px 14px; border-radius:6px; font-weight:600; cursor:pointer; font-size:13px; box-shadow:0 2px 6px rgba(22,163,74,0.25);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                        <span>Import Excel</span>
                    </button>

                    <button type="button" class="btn-add" onclick="openModal('modalTambahMk')" style="background:#0860be; color:#fff; border:none; padding:9px 16px; border-radius:6px; font-weight:600; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:6px; box-shadow:0 2px 6px rgba(8,96,190,0.25);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Tambah Mata Kuliah</span>
                    </button>
                </div>
            </div>

            {{-- 4 KPI Stat Cards --}}
            <div class="stats-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:16px; margin-bottom:24px;">
                <div class="stat-card">
                    <div class="stat-icon mata-kuliah-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Total Mata Kuliah</p>
                        <p class="stat-value">{{ $stats['total_mk'] }}</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon aktif-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Total Bobot SKS</p>
                        <p class="stat-value">{{ $stats['total_sks'] }}</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon dosen-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Dosen Prodi Ini</p>
                        <p class="stat-value">{{ $stats['total_dosen'] }}</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon rombel-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <p class="stat-label">Total Kelas Dibuka</p>
                        <p class="stat-value">{{ $stats['total_kelas'] }}</p>
                    </div>
                </div>
            </div>

            {{-- Filter & Search Bar --}}
            <div class="card" style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:20px;">
                <form action="{{ route('admin.mata-kuliah.prodi', ['prodi' => $prodi->id]) }}" method="GET" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
                    <div style="flex:1; min-width:220px;">
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode atau nama mata kuliah..." style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                    </div>

                    <div>
                        <select name="semester" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="all">Semua Semester</option>
                            @for($s=1; $s<=8; $s++)
                                <option value="{{ $s }}" {{ request('semester') == $s ? 'selected' : '' }}>Semester {{ $s }}</option>
                            @endfor
                        </select>
                    </div>

                    <div>
                        <select name="tipe" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="all">Semua Tipe</option>
                            <option value="Wajib" {{ request('tipe') === 'Wajib' ? 'selected' : '' }}>Wajib</option>
                            <option value="Pilihan" {{ request('tipe') === 'Pilihan' ? 'selected' : '' }}>Pilihan</option>
                        </select>
                    </div>

                    <button type="submit" style="padding:8px 16px; background:#0860be; color:#fff; border:none; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">
                        Filter
                    </button>

                    @if(request()->hasAny(['q', 'semester', 'tipe']))
                        <a href="{{ route('admin.mata-kuliah.prodi', ['prodi' => $prodi->id]) }}" style="font-size:13px; color:#dc2626; text-decoration:none; font-weight:600;">
                            Reset Filter
                        </a>
                    @endif
                </form>
            </div>

            {{-- Batch Action Bar (Select All & Bulk Delete) --}}
            @if($mataKuliahs->isNotEmpty())
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 16px; margin-bottom:16px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
                    <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600; color:#1e293b; user-select:none;">
                        <input type="checkbox" id="selectAllGlobal" onchange="toggleSelectAllGlobal(this)" style="width:16px; height:16px; cursor:pointer; accent-color:#0860be;">
                        <span>Pilih Semua Mata Kuliah</span>
                    </label>

                    <div id="batchActionBar" style="display:none; align-items:center; gap:12px;">
                        <span style="font-size:13px; font-weight:600; color:#1e40af; display:inline-flex; align-items:center; gap:6px;">
                            <span id="selectedCountBadge" style="background:#0860be; color:#fff; border-radius:12px; padding:2px 9px; font-size:11px;">0</span>
                            <span>mata kuliah dipilih</span>
                        </span>
                        <button type="button" onclick="submitBulkDeleteMkProdi()" style="background:#ef4444; color:#fff; border:none; padding:7px 14px; border-radius:6px; font-size:12.5px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            <span>Hapus Terpilih</span>
                        </button>
                    </div>
                </div>

                <form id="formBulkDeleteMkProdi" action="{{ route('admin.mata-kuliah.prodi.bulk-delete', ['prodi' => $prodi->id]) }}" method="POST" style="display:none;">
                    @csrf
                    <div id="bulkDeleteInputsContainer"></div>
                </form>
            @endif

            {{-- Daftar Mata Kuliah Per Semester --}}
            @forelse($mataKuliahs as $smt => $listMk)
                <div class="table-card" style="margin-bottom:24px; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; background:#fff;">
                    <div style="background:#f8fafc; border-bottom:1px solid #e2e8f0; padding:12px 18px; display:flex; justify-content:space-between; align-items:center;">
                        <h3 style="margin:0; font-size:15px; font-weight:700; color:#0f172a;">Semester {{ $smt }}</h3>
                        <span style="font-size:12px; color:#64748b; font-weight:600;">
                            {{ $listMk->count() }} Mata Kuliah &middot; {{ $listMk->sum('sks') }} SKS &middot; {{ $listMk->sum('jumlah_kelas') }} Kelas
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="data-table" style="width:100%; border-collapse:collapse; font-size:13px;">
                            <thead>
                                <tr style="background:#f8fafc; text-align:left; border-bottom:1px solid #e2e8f0;">
                                    <th style="padding:12px 14px; width:40px; text-align:center;">
                                        <input type="checkbox" class="select-semester-checkbox" data-semester="{{ $smt }}" onchange="toggleSelectSemester(this, '{{ $smt }}')" title="Pilih semua Semester {{ $smt }}" style="width:16px; height:16px; cursor:pointer; accent-color:#0860be;">
                                    </th>
                                    <th style="padding:12px 16px;">Kode</th>
                                    <th style="padding:12px 16px;">Nama Mata Kuliah</th>
                                    <th style="padding:12px 16px;">SKS / Sem</th>
                                    <th style="padding:12px 16px;">Kelas &amp; Kapasitas</th>
                                    <th style="padding:12px 16px;">Tim Dosen</th>
                                    <th style="padding:12px 16px;">Tipe</th>
                                    <th style="padding:12px 16px;">Jenis</th>
                                    <th style="padding:12px 16px; text-align:right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($listMk as $mk)
                                    @php
                                        $jumlahKelasVal = max(1, (int) ($mk->jumlah_kelas ?? 1));
                                        $kelasVal = ! empty($mk->kelas)
                                            ? $mk->kelas
                                            : implode(', ', array_slice(range('A', 'Z'), 0, $jumlahKelasVal));
                                        $kapasitasVal = $mk->kapasitas_per_kelas ?? 40;
                                        $anggotaNames = collect([
                                            $mk->dosenAnggota?->nama,
                                            $mk->dosenAnggota2?->nama,
                                            $mk->dosenAnggota3?->nama,
                                        ])->filter()->values();
                                    @endphp
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:12px 14px; text-align:center;">
                                            <input type="checkbox" class="mk-checkbox" data-semester="{{ $smt }}" value="{{ $mk->id }}" onchange="updateMkBatchBar()" style="width:16px; height:16px; cursor:pointer; accent-color:#0860be;">
                                        </td>
                                        <td style="padding:12px 16px; font-weight:700; color:#1e293b;">{{ preg_replace('/-[A-Z]$/', '', $mk->kode_mk) }}</td>
                                        <td style="padding:12px 16px; font-weight:600; color:#0f172a;">{{ $mk->nama_mk }}</td>
                                        <td style="padding:12px 16px; white-space:nowrap;">
                                            <span style="font-weight:700; color:#0f172a;">{{ $mk->sks }} SKS</span>
                                            <span style="color:#64748b; font-size:12px; display:block;">Semester {{ $mk->semester }}</span>
                                        </td>
                                        <td style="padding:12px 16px; white-space:nowrap;">
                                            <span style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:700; background:#eff6ff; color:#1d4ed8;">Kelas {{ $kelasVal }}</span>
                                            <span style="color:#64748b; font-size:11.5px; display:block; margin-top:2px;">{{ $kapasitasVal }} kursi</span>
                                        </td>
                                        <td style="padding:12px 16px; font-size:12px; color:#334155;">
                                            @if($mk->dosenKetua)
                                                <div style="font-weight:600; color:#0f172a;">Ketua: {{ $mk->dosenKetua->nama }}</div>
                                                @if($anggotaNames->isNotEmpty())
                                                    <div style="color:#64748b; font-size:11.5px; margin-top:2px;">Anggota: {{ $anggotaNames->implode(', ') }}</div>
                                                @endif
                                            @else
                                                <span style="color:#94a3b8; font-style:italic;">Belum diatur</span>
                                            @endif
                                        </td>
                                        <td style="padding:12px 16px;">
                                            <span style="display:inline-block; padding:2px 8px; border-radius:12px; font-weight:700; font-size:11px; {{ $mk->tipe === 'Wajib' ? 'background:#dbeafe; color:#1e40af;' : 'background:#fef3c7; color:#92400e;' }}">
                                                {{ $mk->tipe }}
                                            </span>
                                        </td>
                                        <td style="padding:12px 16px;">
                                            <span style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:600; background:{{ $mk->butuh_lab ? '#fef3c7; color:#92400e' : '#e0e7ff; color:#3730a3' }};">
                                                @if($mk->butuh_lab)
                                                    Praktikum{{ !empty($mk->jenis_praktikum) ? ' (' . $mk->jenis_praktikum . ')' : '' }}
                                                @else
                                                    Teori
                                                @endif
                                            </span>
                                        </td>
                                        <td style="padding:12px 16px; text-align:right;">
                                            <div style="display:inline-flex; gap:6px; align-items:center;">
                                                <button type="button" class="btn-action edit-btn" onclick="editMk({{ json_encode($mk) }})" title="Edit Mata Kuliah">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
                                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                    </svg>
                                                </button>

                                                <form action="{{ route('admin.mata-kuliah.prodi.destroy', ['prodi' => $prodi->id, 'mataKuliah' => $mk->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus mata kuliah {{ $mk->nama_mk }}?');" style="display:inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-action delete-btn" title="Hapus Mata Kuliah">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
                                                            <polyline points="3 6 5 6 21 6"></polyline>
                                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="card" style="text-align:center; padding:40px 20px; background:#fff; border:1px dashed #cbd5e1; border-radius:10px;">
                    <p style="font-size:15px; color:#64748b; margin-bottom:12px;">Belum ada mata kuliah yang terdaftar untuk Program Studi {{ $prodi->nama }}.</p>
                    <button type="button" class="btn-add" onclick="openModal('modalTambahMk')" style="background:#0860be; color:#fff; border:none; padding:8px 16px; border-radius:6px; font-weight:600; font-size:13px; cursor:pointer;">
                        + Tambah Mata Kuliah Pertama
                    </button>
                </div>
            @endforelse
        </section>
    </main>
</div>

{{-- Modal Tambah Mata Kuliah --}}
<div id="modalTambahMk" class="modal-backdrop">
    <div class="modal-window" style="max-width:650px;">
        <div class="modal-header-blue">
            <h3>Tambah Mata Kuliah - {{ $prodi->nama }}</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <div style="background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; padding:10px 14px; border-radius:6px; font-size:12.5px; margin-bottom:16px;">
                ℹ️ Mata kuliah ini akan disimpan untuk <strong>Program Studi {{ $prodi->nama }}</strong> (Jurusan: {{ $prodi->jurusan->nama ?? '-' }}).
            </div>

            <form action="{{ route('admin.mata-kuliah.prodi.store', ['prodi' => $prodi->id]) }}" method="POST" class="modal-form">
                @csrf
                <div class="modal-form-row">
                    <label for="mkKode">Kode MK *</label>
                    <div class="modal-input-container">
                        <input type="text" id="mkKode" name="kode_mk" placeholder="Contoh: TIF101" required>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="mkNama">Nama Mata Kuliah *</label>
                    <div class="modal-input-container">
                        <input type="text" id="mkNama" name="nama_mk" placeholder="Contoh: Algoritma dan Pemrograman" required>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="modal-form-row">
                        <label for="mkSks">Bobot SKS *</label>
                        <div class="modal-input-container">
                            <input type="number" id="mkSks" name="sks" min="1" max="6" value="3" required>
                        </div>
                    </div>

                    <div class="modal-form-row">
                        <label for="mkSemester">Semester *</label>
                        <div class="modal-input-container">
                            <select id="mkSemester" name="semester" required>
                                @for($s=1; $s<=8; $s++)
                                    <option value="{{ $s }}">Semester {{ $s }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="modal-form-row">
                        <label for="mkTipe">Tipe Mata Kuliah *</label>
                        <div class="modal-input-container">
                            <select id="mkTipe" name="tipe" required>
                                <option value="Wajib">Wajib</option>
                                <option value="Pilihan">Pilihan</option>
                            </select>
                        </div>
                    </div>

                    <div class="modal-form-row">
                        <label for="mkJumlahKelas">Jumlah Kelas/Rombel *</label>
                        <div class="modal-input-container">
                            <input type="number" id="mkJumlahKelas" name="jumlah_kelas" min="1" max="10" value="1" required>
                        </div>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="mkKapasitas">Kapasitas per Kelas *</label>
                    <div class="modal-input-container">
                        <input type="number" id="mkKapasitas" name="kapasitas_per_kelas" min="1" max="200" value="35" required>
                    </div>
                </div>

                {{-- Catatan Dosen: Dosen difilter KHUSUS prodi ini (tidak digabung) --}}
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px; margin-bottom:14px;">
                    <div style="font-size:12px; font-weight:700; color:#475569; margin-bottom:8px;">
                        👨‍🏫 Dosen Pengampu (Data Dosen Khusus {{ $prodi->nama }}):
                    </div>

                    <div class="modal-form-row" style="margin-bottom:10px;">
                        <label for="mkKetua">Dosen Ketua (Koordinator)</label>
                        <div class="modal-input-container">
                            <select id="mkKetua" name="dosen_ketua_id">
                                <option value="">-- Pilih Dosen Ketua (Opsional) --</option>
                                @foreach($dosens as $d)
                                    <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ?? 'Dosen' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="modal-form-row" style="margin-bottom:0;">
                        <label for="mkAnggota">Dosen Anggota (Tim Pengajar)</label>
                        <div class="modal-input-container">
                            <select id="mkAnggota" name="dosen_anggota_id">
                                <option value="">-- Pilih Dosen Anggota (Opsional) --</option>
                                @foreach($dosens as $d)
                                    <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ?? 'Dosen' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-form-row" style="align-items:center;">
                    <label style="cursor:pointer; display:inline-flex; align-items:center; gap:8px;">
                        <input type="checkbox" name="butuh_lab" id="addLab" value="1" onchange="document.getElementById('addJenisPraktikumRow').style.display = this.checked ? '' : 'none';" style="width:16px; height:16px; accent-color:#0860be;">
                        <span style="font-weight:600; color:#1e293b; font-size:13px;">Mata Kuliah Praktikum / Membutuhkan Laboratorium</span>
                    </label>
                </div>

                <div class="modal-form-row" id="addJenisPraktikumRow" style="display:none;">
                    <label for="addJenisPraktikum">Jenis Praktikum</label>
                    <div class="modal-input-container">
                        <input type="text" id="addJenisPraktikum" name="jenis_praktikum" placeholder="Contoh: Komputer, Elektro, BLK (opsional)">
                    </div>
                </div>

                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalTambahMk')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Mata Kuliah</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Mata Kuliah --}}
<div id="modalEditMk" class="modal-backdrop">
    <div class="modal-window" style="max-width:650px;">
        <div class="modal-header-blue">
            <h3>Edit Mata Kuliah</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form id="formEditMk" method="POST" class="modal-form">
                @csrf
                @method('PUT')
                <div class="modal-form-row">
                    <label for="editKode">Kode MK *</label>
                    <div class="modal-input-container">
                        <input type="text" id="editKode" name="kode_mk" required>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="editNama">Nama Mata Kuliah *</label>
                    <div class="modal-input-container">
                        <input type="text" id="editNama" name="nama_mk" required>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="modal-form-row">
                        <label for="editSks">Bobot SKS *</label>
                        <div class="modal-input-container">
                            <input type="number" id="editSks" name="sks" min="1" max="6" required>
                        </div>
                    </div>

                    <div class="modal-form-row">
                        <label for="editSemester">Semester *</label>
                        <div class="modal-input-container">
                            <select id="editSemester" name="semester" required>
                                @for($s=1; $s<=8; $s++)
                                    <option value="{{ $s }}">Semester {{ $s }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="modal-form-row">
                        <label for="editTipe">Tipe Mata Kuliah *</label>
                        <div class="modal-input-container">
                            <select id="editTipe" name="tipe" required>
                                <option value="Wajib">Wajib</option>
                                <option value="Pilihan">Pilihan</option>
                            </select>
                        </div>
                    </div>

                    <div class="modal-form-row">
                        <label for="editJumlahKelas">Jumlah Kelas/Rombel *</label>
                        <div class="modal-input-container">
                            <input type="number" id="editJumlahKelas" name="jumlah_kelas" min="1" max="10" required>
                        </div>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label for="editKapasitas">Kapasitas per Kelas *</label>
                    <div class="modal-input-container">
                        <input type="number" id="editKapasitas" name="kapasitas_per_kelas" min="1" max="200" required>
                    </div>
                </div>

                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px; margin-bottom:14px;">
                    <div style="font-size:12px; font-weight:700; color:#475569; margin-bottom:8px;">
                        👨‍🏫 Dosen Pengampu (Data Dosen Khusus {{ $prodi->nama }}):
                    </div>

                    <div class="modal-form-row" style="margin-bottom:10px;">
                        <label for="editKetua">Dosen Ketua (Koordinator)</label>
                        <div class="modal-input-container">
                            <select id="editKetua" name="dosen_ketua_id">
                                <option value="">-- Tidak ada --</option>
                                @foreach($dosens as $d)
                                    <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ?? 'Dosen' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="modal-form-row" style="margin-bottom:0;">
                        <label for="editAnggota">Dosen Anggota (Tim Pengajar)</label>
                        <div class="modal-input-container">
                            <select id="editAnggota" name="dosen_anggota_id">
                                <option value="">-- Tidak ada --</option>
                                @foreach($dosens as $d)
                                    <option value="{{ $d->id }}">{{ $d->nama }} ({{ $d->inisial ?? 'Dosen' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-form-row" style="align-items:center;">
                    <label style="cursor:pointer; display:inline-flex; align-items:center; gap:8px;">
                        <input type="checkbox" id="editLab" name="butuh_lab" value="1" onchange="document.getElementById('editJenisPraktikumRow').style.display = this.checked ? '' : 'none';" style="width:16px; height:16px; accent-color:#0860be;">
                        <span style="font-weight:600; color:#1e293b; font-size:13px;">Mata Kuliah Praktikum / Membutuhkan Laboratorium</span>
                    </label>
                </div>

                <div class="modal-form-row" id="editJenisPraktikumRow" style="display:none;">
                    <label for="editJenisPraktikum">Jenis Praktikum</label>
                    <div class="modal-input-container">
                        <input type="text" id="editJenisPraktikum" name="jenis_praktikum" placeholder="Contoh: Komputer, Elektro, BLK (opsional)">
                    </div>
                </div>

                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalEditMk')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL SMART IMPORT MK PRODI (EXCEL / SPREADSHEET) --}}
<div class="modal-backdrop" id="modalImportMk">
    <div class="modal-window" id="modalImportMkWindow" style="max-width: 650px; transition: max-width 0.3s ease;">
        <div class="modal-header-blue">
            <h3>Smart Import Mata Kuliah {{ $prodi->nama }} (Excel / Spreadsheet)</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <form action="{{ route('admin.mata-kuliah.prodi.import', ['prodi' => $prodi->id]) }}" method="POST" enctype="multipart/form-data" class="modal-form" id="formImportMkProdi">
                @csrf
                <input type="hidden" name="verified_items" id="verifiedItemsInput">

                <div class="modal-form-row" style="align-items: flex-start;">
                    <label for="importFile" style="padding-top:8px;">File Spreadsheet</label>
                    <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; gap:6px; width:100%;">
                        <input type="file" id="importFile" name="file" accept=".xlsx,.xls,.csv,.ods" style="width:100%;">
                        <div style="display:flex; justify-content:space-between; align-items:center; width:100%; flex-wrap:wrap; gap:8px;">
                            <span style="font-size:12px; color:#64748b;">Mendukung: Excel (.xlsx, .xls), CSV (.csv), dan ODS (.ods). Kolom <strong>dosen_ketua</strong> / <strong>dosen_anggota</strong> cukup diisi <strong>Kode Dosen</strong> yang sudah terdaftar di Data Dosen.</span>
                            <a href="{{ route('admin.mata-kuliah.prodi.template', ['prodi' => $prodi->id]) }}" style="color:#0284c7; font-weight:600; font-size:12px; text-decoration:underline; display:inline-flex; align-items:center; gap:4px;" download>
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                <span>Unduh Template {{ $prodi->nama }} (.xlsx)</span>
                            </a>
                        </div>
                    </div>
                </div>

                <div id="importPreviewStatus" style="display:none; padding:12px 14px; background:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; font-size:13px; margin-top:12px;"></div>

                {{-- Interactive Smart Preview CRUD Table --}}
                <div id="importPreviewContainer" style="display:none; margin-top:16px;">
                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)); gap:10px; margin-bottom:14px;">
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px; text-align:center;">
                            <span style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase;">Total Baris</span>
                            <div id="badgeTotal" style="font-size:18px; font-weight:700; color:#1e293b; margin-top:2px;">0</div>
                        </div>
                        <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:10px; text-align:center;">
                            <span style="font-size:11px; color:#166534; font-weight:600; text-transform:uppercase;">Dikenali</span>
                            <div id="badgeDikenali" style="font-size:18px; font-weight:700; color:#15803d; margin-top:2px;">0</div>
                        </div>
                        <div style="background:#fefce8; border:1px solid #fef08a; border-radius:8px; padding:10px; text-align:center;">
                            <span style="font-size:11px; color:#854d0e; font-weight:600; text-transform:uppercase;">Duplikat</span>
                            <div id="badgeDuplikat" style="font-size:18px; font-weight:700; color:#a16207; margin-top:2px;">0</div>
                        </div>
                        <div style="background:#fff7ed; border:1px solid #fed7aa; border-radius:8px; padding:10px; text-align:center;">
                            <span style="font-size:11px; color:#9a3412; font-weight:600; text-transform:uppercase;">Perlu Verifikasi</span>
                            <div id="badgePerluVerifikasi" style="font-size:18px; font-weight:700; color:#c2410c; margin-top:2px;">0</div>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; flex-wrap:wrap; gap:8px;">
                        <span style="font-size:12.5px; color:#475569; font-weight:600;">
                            Pratinjau Data (Bisa diedit/dikoreksi langsung sebelum disimpan):
                        </span>
                        <button type="button" onclick="tambahBarisManualPreview()" style="background:#f8fafc; color:#0369a1; border:1px solid #bae6fd; padding:5px 12px; border-radius:6px; font-size:12px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:5px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            Tambah Baris
                        </button>
                    </div>

                    <div style="max-height: 300px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 12px;">
                        <table class="data-table" style="font-size: 12px; margin: 0; width:100%;">
                            <thead>
                                <tr style="background:#f8fafc; position:sticky; top:0; z-index:1;">
                                    <th style="padding:8px; width:90px;">Kode MK</th>
                                    <th style="padding:8px;">Nama Mata Kuliah</th>
                                    <th style="padding:8px; width:55px; text-align:center;">Kelas</th>
                                    <th style="padding:8px; width:45px; text-align:center;">SKS</th>
                                    <th style="padding:8px; width:45px; text-align:center;">Sem</th>
                                    <th style="padding:8px; width:75px; text-align:center;">Tipe</th>
                                    <th style="padding:8px; width:80px; text-align:center;">Jenis</th>
                                    <th style="padding:8px; width:75px; text-align:center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="previewTableBody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalImportMk')">Batal</button>
                    <button type="submit" class="btn-modal-submit" id="btnSubmitImport" style="background:#16a34a; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Import Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(id) {
    const el = document.getElementById(id);
    if(el) el.classList.add('show');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if(el) el.classList.remove('show');
}

function editMk(mk) {
    const form = document.getElementById('formEditMk');
    form.action = `/admin/mata-kuliah/prodi/{{ $prodi->id }}/${mk.id}`;

    document.getElementById('editKode').value = mk.kode_mk || '';
    document.getElementById('editNama').value = mk.nama_mk || '';
    document.getElementById('editSks').value = mk.sks || 3;
    document.getElementById('editSemester').value = mk.semester || 1;
    document.getElementById('editTipe').value = mk.tipe || 'Wajib';
    document.getElementById('editJumlahKelas').value = mk.jumlah_kelas || 1;
    document.getElementById('editKapasitas').value = mk.kapasitas_per_kelas || 35;
    document.getElementById('editKetua').value = mk.dosen_ketua_id || '';
    document.getElementById('editAnggota').value = mk.dosen_anggota_id || '';
    document.getElementById('editLab').checked = Boolean(mk.butuh_lab);
    if (document.getElementById('editJenisPraktikum')) {
        document.getElementById('editJenisPraktikum').value = mk.jenis_praktikum || '';
    }
    if (document.getElementById('editJenisPraktikumRow')) {
        document.getElementById('editJenisPraktikumRow').style.display = Boolean(mk.butuh_lab) ? '' : 'none';
    }

    openModal('modalEditMk');
}

function toggleSelectAllGlobal(masterCheckbox) {
    document.querySelectorAll('.mk-checkbox').forEach(cb => {
        cb.checked = masterCheckbox.checked;
    });
    document.querySelectorAll('.select-semester-checkbox').forEach(cb => {
        cb.checked = masterCheckbox.checked;
    });
    updateMkBatchBar();
}

function toggleSelectSemester(semesterCheckbox, smt) {
    document.querySelectorAll(`.mk-checkbox[data-semester="${smt}"]`).forEach(cb => {
        cb.checked = semesterCheckbox.checked;
    });
    updateMkBatchBar();
}

function updateMkBatchBar() {
    const all = document.querySelectorAll('.mk-checkbox');
    const selected = document.querySelectorAll('.mk-checkbox:checked');
    const bar = document.getElementById('batchActionBar');
    const badge = document.getElementById('selectedCountBadge');
    const globalMaster = document.getElementById('selectAllGlobal');

    if (badge) badge.textContent = selected.length;
    if (bar) bar.style.display = selected.length > 0 ? 'flex' : 'none';
    if (globalMaster && all.length > 0) {
        globalMaster.checked = (selected.length === all.length);
    }

    document.querySelectorAll('.select-semester-checkbox').forEach(semCb => {
        const smt = semCb.dataset.semester;
        const smtAll = document.querySelectorAll(`.mk-checkbox[data-semester="${smt}"]`);
        const smtChecked = document.querySelectorAll(`.mk-checkbox[data-semester="${smt}"]:checked`);
        semCb.checked = (smtAll.length > 0 && smtChecked.length === smtAll.length);
    });
}

function submitBulkDeleteMkProdi() {
    const selected = document.querySelectorAll('.mk-checkbox:checked');
    if (selected.length === 0) {
        alert('Pilih minimal satu mata kuliah untuk dihapus.');
        return;
    }

    if (!confirm(`Apakah Anda yakin ingin menghapus ${selected.length} mata kuliah terpilih? Jadwal terkait juga akan terhapus.`)) {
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

    document.getElementById('formBulkDeleteMkProdi').submit();
}

window.previewItemsList = [];

function updatePreviewSummary() {
    const badgeTotal = document.getElementById('badgeTotal');
    const badgeDikenali = document.getElementById('badgeDikenali');
    const badgeDuplikat = document.getElementById('badgeDuplikat');
    const badgePerluVerifikasi = document.getElementById('badgePerluVerifikasi');
    const verifiedInput = document.getElementById('verifiedItemsInput');

    const total = window.previewItemsList.length;
    let dikenali = 0;
    let duplikat = 0;
    let perluVerif = 0;

    const seenCodes = new Set();
    window.previewItemsList.forEach(item => {
        const code = (item.kode_mk || '').trim().toUpperCase();
        if (code && seenCodes.has(code)) {
            duplikat++;
        } else if (code) {
            seenCodes.add(code);
        }

        if (!code || !item.nama_mk || !item.sks || !item.semester) {
            perluVerif++;
        } else {
            dikenali++;
        }
    });

    if (badgeTotal) badgeTotal.textContent = total;
    if (badgeDikenali) badgeDikenali.textContent = dikenali;
    if (badgeDuplikat) badgeDuplikat.textContent = duplikat;
    if (badgePerluVerifikasi) badgePerluVerifikasi.textContent = perluVerif;

    if (verifiedInput) {
        verifiedInput.value = JSON.stringify(window.previewItemsList);
    }
}

function renderInteractivePreview() {
    const tbody = document.getElementById('previewTableBody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (window.previewItemsList.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:16px; color:#94a3b8;">Tidak ada baris data.</td></tr>';
        return;
    }

    window.previewItemsList.forEach((item, index) => {
        const tr = document.createElement('tr');
        tr.style.borderBottom = '1px solid #f1f5f9';
        const displayKode = item.kode_induk || (item.kode_mk || '').replace(/-[A-Z]$/, '');
        const displayKelas = item.kelas || 'A';
        const tipeVal = item.tipe === 'Pilihan' ? 'Pilihan' : 'Wajib';

        if (item._isEditing) {
            tr.innerHTML = `
                <td style="padding:6px;"><input type="text" id="edit_kode_${index}" value="${displayKode}" style="width:100%; padding:4px 6px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;"></td>
                <td style="padding:6px;"><input type="text" id="edit_nama_${index}" value="${item.nama_mk || ''}" style="width:100%; padding:4px 6px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;"></td>
                <td style="padding:6px; text-align:center;"><input type="text" id="edit_kelas_${index}" value="${displayKelas}" style="width:42px; padding:4px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px; text-align:center; text-transform:uppercase;"></td>
                <td style="padding:6px; text-align:center;"><input type="number" id="edit_sks_${index}" value="${item.sks || 3}" min="1" max="6" style="width:40px; padding:4px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px; text-align:center;"></td>
                <td style="padding:6px; text-align:center;"><input type="number" id="edit_sem_${index}" value="${item.semester || 1}" min="1" max="8" style="width:40px; padding:4px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px; text-align:center;"></td>
                <td style="padding:6px; text-align:center;">
                    <select id="edit_tipe_${index}" style="padding:4px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                        <option value="Wajib" ${tipeVal === 'Wajib' ? 'selected' : ''}>Wajib</option>
                        <option value="Pilihan" ${tipeVal === 'Pilihan' ? 'selected' : ''}>Pilihan</option>
                    </select>
                </td>
                <td style="padding:6px; text-align:center;">
                    <select id="edit_type_${index}" style="padding:4px; border:1px solid #cbd5e1; border-radius:4px; font-size:11px;">
                        <option value="THEORY" ${!item.butuh_lab ? 'selected' : ''}>Teori</option>
                        <option value="PRACTICUM" ${item.butuh_lab ? 'selected' : ''}>Praktikum</option>
                    </select>
                </td>
                <td style="padding:6px; text-align:center;">
                    <button type="button" onclick="savePreviewItem(${index})" style="background:#16a34a; color:#fff; border:none; padding:4px 8px; border-radius:4px; font-size:11px; font-weight:700; cursor:pointer;" title="Simpan">✓</button>
                    <button type="button" onclick="cancelPreviewItem(${index})" style="background:#e2e8f0; color:#475569; border:none; padding:4px 8px; border-radius:4px; font-size:11px; font-weight:700; cursor:pointer; margin-left:3px;" title="Batal">✕</button>
                </td>
            `;
        } else {
            const isPraktikum = (item.type === 'PRACTICUM' || item.butuh_lab === true || item.butuh_lab === 'Ya');
            tr.innerHTML = `
                <td style="padding:8px; font-weight:700; color:#1e293b;">${displayKode || '<span style="color:#ef4444;">(Kosong)</span>'}</td>
                <td style="padding:8px;">${item.nama_mk || '<span style="color:#ef4444;">(Kosong)</span>'}</td>
                <td style="padding:8px; text-align:center;"><span style="display:inline-block; padding:2px 7px; border-radius:4px; font-size:10.5px; font-weight:700; background:#eff6ff; color:#1d4ed8;">${displayKelas}</span></td>
                <td style="padding:8px; text-align:center;">${item.sks || 3}</td>
                <td style="padding:8px; text-align:center;">${item.semester || 1}</td>
                <td style="padding:8px; text-align:center;">
                    <span style="display:inline-block; padding:2px 7px; border-radius:10px; font-size:10px; font-weight:700; ${tipeVal === 'Wajib' ? 'background:#dbeafe; color:#1e40af;' : 'background:#fef3c7; color:#92400e;'}">
                        ${tipeVal}
                    </span>
                </td>
                <td style="padding:8px; text-align:center;">
                    <span style="display:inline-block; padding:2px 6px; border-radius:4px; font-size:10px; font-weight:600; background:${isPraktikum ? '#fef3c7; color:#92400e' : '#e0e7ff; color:#3730a3'};">
                        ${isPraktikum ? 'Praktikum' : 'Teori'}
                    </span>
                </td>
                <td style="padding:8px; text-align:center;">
                    <button type="button" onclick="editPreviewItem(${index})" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; padding:4px 8px; border-radius:4px; font-size:11px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center;" title="Edit baris">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    </button>
                    <button type="button" onclick="deletePreviewItem(${index})" style="background:#fef2f2; color:#dc2626; border:1px solid #fecaca; padding:4px 8px; border-radius:4px; font-size:11px; font-weight:600; cursor:pointer; margin-left:3px; display:inline-flex; align-items:center;" title="Hapus baris">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    </button>
                </td>
            `;
        }

        tbody.appendChild(tr);
    });
}

function editPreviewItem(index) {
    if (window.previewItemsList[index]) {
        window.previewItemsList[index]._isEditing = true;
        renderInteractivePreview();
    }
}

function cancelPreviewItem(index) {
    if (window.previewItemsList[index]) {
        if (window.previewItemsList[index]._isNew) {
            window.previewItemsList.splice(index, 1);
        } else {
            window.previewItemsList[index]._isEditing = false;
        }
        updatePreviewSummary();
        renderInteractivePreview();
    }
}

function savePreviewItem(index) {
    const item = window.previewItemsList[index];
    if (!item) return;

    const kodeEl = document.getElementById(`edit_kode_${index}`);
    const namaEl = document.getElementById(`edit_nama_${index}`);
    const kelasEl = document.getElementById(`edit_kelas_${index}`);
    const sksEl = document.getElementById(`edit_sks_${index}`);
    const semEl = document.getElementById(`edit_sem_${index}`);
    const tipeEl = document.getElementById(`edit_tipe_${index}`);
    const typeEl = document.getElementById(`edit_type_${index}`);

    const cleanKode = kodeEl ? kodeEl.value.trim().toUpperCase().replace(/-[A-Z]$/, '') : (item.kode_induk || '');
    const cleanKelas = kelasEl ? kelasEl.value.trim().toUpperCase() : (item.kelas || '');
    item.kode_induk = cleanKode;
    item.kelas = cleanKelas || null;
    item.kode_mk = cleanKelas ? `${cleanKode}-${cleanKelas}` : cleanKode;
    if (namaEl) item.nama_mk = namaEl.value.trim();
    if (sksEl) item.sks = parseInt(sksEl.value) || 3;
    if (semEl) item.semester = parseInt(semEl.value) || 1;
    if (tipeEl) item.tipe = tipeEl.value;
    if (typeEl) {
        item.type = typeEl.value;
        item.butuh_lab = typeEl.value === 'PRACTICUM';
    }

    item._isEditing = false;
    delete item._isNew;

    updatePreviewSummary();
    renderInteractivePreview();
}

function deletePreviewItem(index) {
    window.previewItemsList.splice(index, 1);
    updatePreviewSummary();
    renderInteractivePreview();
}

function tambahBarisManualPreview() {
    window.previewItemsList.unshift({
        kode_mk: '',
        kode_induk: '',
        nama_mk: '',
        kelas: 'A',
        sks: 3,
        semester: 1,
        tipe: 'Wajib',
        type: 'THEORY',
        butuh_lab: false,
        _isEditing: true,
        _isNew: true
    });
    updatePreviewSummary();
    renderInteractivePreview();
}

document.addEventListener('DOMContentLoaded', function () {
    const importFileInput = document.getElementById('importFile');
    const modalWindow = document.getElementById('modalImportMkWindow');
    const previewContainer = document.getElementById('importPreviewContainer');
    const previewStatus = document.getElementById('importPreviewStatus');

    if (importFileInput) {
        importFileInput.addEventListener('change', function () {
            if (!this.files || this.files.length === 0) return;

            const file = this.files[0];
            const formData = new FormData();
            formData.append('file', file);
            formData.append('_token', '{{ csrf_token() }}');

            if (previewStatus) {
                previewStatus.style.display = 'block';
                previewStatus.innerHTML = '<div style="display:flex; align-items:center; gap:8px; color:#0369a1;"><strong>Menganalisis file Excel...</strong> Membaca kolom dan memverifikasi data mata kuliah.</div>';
            }
            if (previewContainer) previewContainer.style.display = 'none';

            fetch('{{ route('admin.mata-kuliah.prodi.preview-import', ['prodi' => $prodi->id]) }}', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data) {
                    const data = res.data;
                    if (modalWindow) modalWindow.style.maxWidth = '900px';
                    if (previewStatus) previewStatus.style.display = 'none';
                    if (previewContainer) previewContainer.style.display = 'block';

                    window.previewItemsList = (data.items || []).map(item => ({ ...item, _isEditing: false }));
                    updatePreviewSummary();
                    renderInteractivePreview();
                } else {
                    if (previewStatus) {
                        previewStatus.innerHTML = '<div style="color:#b91c1c;">Gagal membaca pratinjau: ' + (res.message || 'Format tidak sesuai') + '. Anda tetap bisa klik Import Sekarang.</div>';
                    }
                }
            })
            .catch(() => {
                if (previewStatus) {
                    previewStatus.innerHTML = '<div style="color:#64748b;">Pratinjau otomatis tidak tersedia. Silakan klik Import Sekarang langsung.</div>';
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

