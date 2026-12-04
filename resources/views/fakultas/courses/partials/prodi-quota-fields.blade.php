{{-- Reusable Form Block: Pilihan Lintas Prodi, Kuota per Prodi & Kuota Audit/Ruangan saat Input/Edit MKWU & MKWF --}}
@php
    $pqPrefix = $prefix ?? 'add';
@endphp

@if($pqPrefix === 'add')
    <input type="hidden" name="prodi_quotas_submitted" value="1">

    {{-- Pilihan Wajib saat Input MK: Lintas Prodi atau Tidak --}}
    <div class="modal-form-row" style="align-items:flex-start;">
        <label style="padding-top:6px;">Apakah Lintas Prodi? <span style="color:#ef4444;">*</span></label>
        <div class="modal-input-container" style="flex-direction:column; align-items:stretch; gap:6px; width:100%;">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <label id="add_card_lintas_0" style="display:flex; align-items:center; gap:8px; padding:9px 12px; border:1.5px solid #2563eb; background:#eff6ff; border-radius:8px; cursor:pointer; font-size:12.5px; font-weight:700; color:#1e3a8a; margin:0;">
                    <input type="radio" name="is_lintas_prodi" id="add_lintas_prodi_0" value="0" checked onchange="toggleLintasProdiMode('add')" style="accent-color:#2563eb; width:15px; height:15px; margin:0;">
                    <span>Tidak (1 Prodi Mandiri)</span>
                </label>
                <label id="add_card_lintas_1" style="display:flex; align-items:center; gap:8px; padding:9px 12px; border:1.5px solid #cbd5e1; background:#ffffff; border-radius:8px; cursor:pointer; font-size:12.5px; font-weight:700; color:#334155; margin:0;">
                    <input type="radio" name="is_lintas_prodi" id="add_lintas_prodi_1" value="1" onchange="toggleLintasProdiMode('add')" style="accent-color:#4f46e5; width:15px; height:15px; margin:0;">
                    <span>Ya, Gabung Lintas Prodi</span>
                </label>
            </div>
            <span style="font-size:11px; color:#64748b;">Ditentukan saat input awal MK. MK yang sudah disimpan tidak dapat digabung menyusul.</span>
        </div>
    </div>

    {{-- Mode 1: Tidak Lintas Prodi (1 Prodi Mandiri + Kuota Prodi) --}}
    <div class="modal-form-row" id="add_single_prodi_block" style="align-items:flex-start;">
        <label for="add_prodi_id" style="padding-top:8px;">Prodi &amp; Kuota Prodi</label>
        <div class="modal-input-container" style="flex-direction:column; align-items:stretch; gap:6px; width:100%;">
            <div style="display:grid; grid-template-columns:1.6fr 1fr; gap:10px;">
                <div>
                    <select name="prodi_id" id="add_prodi_id" onchange="onSingleProdiQuotaInput('add')" style="width:100%;">
                        <option value="">-- Pilih Program Studi --</option>
                        @foreach(($prodis ?? collect()) as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }}</option>
                        @endforeach
                    </select>
                    <span style="font-size:11px; color:#64748b;">Program Studi peserta kelas ini</span>
                </div>
                <div>
                    <input type="number" name="prodi_single_quota" id="add_prodi_single_quota" min="1" max="500" value="40" placeholder="40" oninput="onSingleProdiQuotaInput('add', true)" style="width:100%;">
                    <span style="font-size:11px; color:#64748b;">Kuota Mahasiswa Prodi (Kursi)</span>
                </div>
            </div>
            <div id="add_single_quota_summary" style="font-size:11.5px; font-weight:600; color:#64748b;"></div>
        </div>
    </div>

    {{-- Mode 2: Ya, Gabung Lintas Prodi (Min. 2 Prodi + Kuota per Prodi) --}}
    <div id="add_merged_prodi_block" style="display:none; background:#f8fafc; border:1px solid #c7d2fe; border-radius:8px; padding:14px; margin:12px 0;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:10px; gap:8px; flex-wrap:wrap;">
            <div>
                <span style="font-size:13px; font-weight:700; color:#312e81;">Pilih Prodi Peserta &amp; Kuota per Prodi (Min. 2 Prodi) <span style="color:#ef4444;">*</span></span>
                <span style="display:block; font-size:11px; color:#64748b;">Centang minimal 2 Prodi yang digabung pada kelas ini dan isi kuota kursi tiap Prodi.</span>
            </div>
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                <button type="button" onclick="bagiRataKuotaProdi('add')" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; padding:4px 9px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap;">
                    Bagi Rata Kuota Ruang
                </button>
                <button type="button" onclick="syncRoomToProdiTotal('add')" style="background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe; padding:4px 9px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap;">
                    Samakan Kuota Ruang
                </button>
            </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:6px;">
            @foreach(($prodis ?? collect()) as $p)
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; background:#fff; border:1px solid #e2e8f0; border-radius:6px; padding:6px 10px;">
                    <label style="display:flex; align-items:center; gap:8px; font-size:12.5px; font-weight:600; color:#1e293b; cursor:pointer; flex:1; margin:0;">
                        <input type="checkbox" name="prodi_ids[]" value="{{ $p->id }}" class="prodi-quota-cb-add" data-prodi-id="{{ $p->id }}" disabled onchange="toggleProdiQuotaInput('add', {{ $p->id }})" style="width:15px; height:15px; accent-color:#4f46e5;">
                        <span>{{ $p->nama }}</span>
                    </label>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <input type="number" name="prodi_quota_map[{{ $p->id }}]" id="add_quota_input_{{ $p->id }}" min="1" max="500" value="40" disabled oninput="updateProdiQuotaSummary('add')" style="width:78px; padding:4px 8px; border:1px solid #cbd5e1; border-radius:5px; font-size:12.5px; text-align:center;">
                        <span style="font-size:11.5px; color:#64748b;">kursi</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div id="add_prodi_quota_summary" style="margin-top:8px; font-size:12px; font-weight:600; color:#64748b;"></div>
    </div>
@else
    <input type="hidden" name="prodi_quotas_submitted" value="1">
    <input type="hidden" name="is_lintas_prodi" id="edit_is_lintas_prodi" value="0">

    {{-- Badge Status Lintas Prodi Terkunci (Sesuai Pilihan Saat Input Awal) --}}
    <div class="modal-form-row" style="align-items:center;">
        <label>Tipe Kelas Prodi</label>
        <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; gap:4px;">
            <div id="edit_lintas_mode_badge" style="display:inline-flex; align-items:center; gap:6px; padding:5px 11px; border-radius:6px; font-size:12px; font-weight:700; background:#f1f5f9; color:#334155; border:1px solid #cbd5e1;">
                Kelas Mandiri (Non-Lintas Prodi)
            </div>
            <span style="font-size:11px; color:#64748b;">Status lintas Prodi dikunci sesuai pilihan saat MK pertama kali diinput.</span>
        </div>
    </div>

    {{-- Mode Kelas 1 Prodi / Mandiri --}}
    <div class="modal-form-row" id="edit_single_prodi_block" style="align-items:flex-start;">
        <label for="edit_prodi_id" style="padding-top:8px;">Prodi &amp; Kuota Prodi</label>
        <div class="modal-input-container" style="flex-direction:column; align-items:stretch; gap:6px; width:100%;">
            <div style="display:grid; grid-template-columns:1.6fr 1fr; gap:10px;">
                <div>
                    <select name="prodi_id" id="edit_prodi_id" onchange="onSingleProdiQuotaInput('edit')" style="width:100%;">
                        <option value="">-- Pilih Program Studi --</option>
                        @foreach(($prodis ?? collect()) as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }}</option>
                        @endforeach
                    </select>
                    <span style="font-size:11px; color:#64748b;">Program Studi peserta kelas ini</span>
                </div>
                <div>
                    <input type="number" name="prodi_single_quota" id="edit_prodi_single_quota" min="1" max="500" value="40" placeholder="40" oninput="onSingleProdiQuotaInput('edit', true)" style="width:100%;">
                    <span style="font-size:11px; color:#64748b;">Kuota Mahasiswa Prodi (Kursi)</span>
                </div>
            </div>
            <div id="edit_single_quota_summary" style="font-size:11.5px; font-weight:600; color:#64748b;"></div>
        </div>
    </div>

    {{-- Mode Kelas Gabungan Lintas Prodi (hanya tampil saat mengedit MK yang diinput sebagai Lintas Prodi) --}}
    <div id="edit_merged_prodi_block" style="display:none; background:#f8fafc; border:1px solid #c7d2fe; border-radius:8px; padding:14px; margin:12px 0;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:10px; gap:8px; flex-wrap:wrap;">
            <div>
                <span style="font-size:13px; font-weight:700; color:#312e81;">Pembagian Kuota Kelas Gabungan Lintas Prodi (Min. 2 Prodi)</span>
                <span style="display:block; font-size:11px; color:#64748b;">Sesuaikan kuota kursi tiap Prodi peserta pada kelas gabungan ini.</span>
            </div>
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                <button type="button" onclick="bagiRataKuotaProdi('edit')" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; padding:4px 9px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap;">
                    Bagi Rata Kuota Ruang
                </button>
                <button type="button" onclick="syncRoomToProdiTotal('edit')" style="background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe; padding:4px 9px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap;">
                    Samakan Kuota Ruang
                </button>
            </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:6px;">
            @foreach(($prodis ?? collect()) as $p)
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; background:#fff; border:1px solid #e2e8f0; border-radius:6px; padding:6px 10px;">
                    <label style="display:flex; align-items:center; gap:8px; font-size:12.5px; font-weight:600; color:#1e293b; cursor:pointer; flex:1; margin:0;">
                        <input type="checkbox" name="prodi_ids[]" value="{{ $p->id }}" class="prodi-quota-cb-edit" data-prodi-id="{{ $p->id }}" onchange="toggleProdiQuotaInput('edit', {{ $p->id }})" style="width:15px; height:15px; accent-color:#4f46e5;">
                        <span>{{ $p->nama }}</span>
                    </label>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <input type="number" name="prodi_quota_map[{{ $p->id }}]" id="edit_quota_input_{{ $p->id }}" min="1" max="500" value="40" disabled oninput="updateProdiQuotaSummary('edit')" style="width:78px; padding:4px 8px; border:1px solid #cbd5e1; border-radius:5px; font-size:12.5px; text-align:center;">
                        <span style="font-size:11.5px; color:#64748b;">kursi</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div id="edit_prodi_quota_summary" style="margin-top:8px; font-size:12px; font-weight:600; color:#64748b;"></div>
    </div>
@endif
