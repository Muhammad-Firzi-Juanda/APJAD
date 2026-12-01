{{-- Reusable Form Block: Pemilihan Prodi saat Create/Edit MKWU & MKWF --}}
@php
    $pqPrefix = $prefix ?? 'add';
@endphp

@if($pqPrefix === 'add')
    <div class="modal-form-row">
        <label for="add_prodi_id">Untuk Program Studi</label>
        <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; gap:4px;">
            <input type="hidden" name="prodi_quotas_submitted" value="1">
            <select name="prodi_id" id="add_prodi_id" style="width:100%;">
                <option value="">-- Pilih Program Studi (Opsional / Umum) --</option>
                @foreach(($prodis ?? collect()) as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                @endforeach
            </select>
            <span style="font-size:11px; color:#64748b;">Tentukan Prodi pemilik kelas ini. Pembagian kuota per Prodi diatur saat menggabungkan kelas lintas Prodi.</span>
        </div>
    </div>
@else
    <input type="hidden" name="prodi_quotas_submitted" value="1">

    {{-- Mode Kelas 1 Prodi / Mandiri --}}
    <div class="modal-form-row" id="edit_single_prodi_block">
        <label for="edit_prodi_id">Untuk Program Studi</label>
        <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; gap:4px;">
            <select name="prodi_id" id="edit_prodi_id" style="width:100%;">
                <option value="">-- Pilih Program Studi (Opsional / Umum) --</option>
                @foreach(($prodis ?? collect()) as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                @endforeach
            </select>
            <span style="font-size:11px; color:#64748b;">Ubah Prodi pemilik kelas ini. Untuk menggabungkan lintas Prodi &amp; membagi kuota, gunakan tombol <strong>Gabung Kelas Lintas Prodi</strong>.</span>
        </div>
    </div>

    {{-- Mode Kelas Gabungan Lintas Prodi (hanya tampil saat mengedit MK yang sudah digabung 2+ Prodi) --}}
    <div id="edit_merged_prodi_block" style="display:none; background:#f8fafc; border:1px solid #c7d2fe; border-radius:8px; padding:14px; margin:14px 0;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; gap:8px; flex-wrap:wrap;">
            <div>
                <span style="font-size:13px; font-weight:700; color:#312e81;">Pembagian Kuota Kelas Gabungan Lintas Prodi</span>
                <span style="display:block; font-size:11px; color:#64748b;">Atur ulang pembagian kuota kursi tiap Prodi peserta pada kelas gabungan ini.</span>
            </div>
            <button type="button" onclick="bagiRataKuotaProdi('edit')" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; padding:4px 10px; border-radius:6px; font-size:11.5px; font-weight:700; cursor:pointer; white-space:nowrap;">
                Bagi Rata Kuota
            </button>
        </div>

        <div style="display:flex; flex-direction:column; gap:6px;">
            @foreach(($prodis ?? collect()) as $p)
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; background:#fff; border:1px solid #e2e8f0; border-radius:6px; padding:6px 10px;">
                    <label style="display:flex; align-items:center; gap:8px; font-size:12.5px; font-weight:600; color:#1e293b; cursor:pointer; flex:1; margin:0;">
                        <input type="checkbox" name="prodi_ids[]" value="{{ $p->id }}" class="prodi-quota-cb-edit" data-prodi-id="{{ $p->id }}" onchange="toggleProdiQuotaInput('edit', {{ $p->id }})" style="width:15px; height:15px; accent-color:#4f46e5;">
                        <span>{{ $p->nama }}</span>
                    </label>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <input type="number" name="prodi_quota_map[{{ $p->id }}]" id="edit_quota_input_{{ $p->id }}" min="1" max="500" value="40" disabled oninput="updateProdiQuotaSummary('edit', true)" style="width:78px; padding:4px 8px; border:1px solid #cbd5e1; border-radius:5px; font-size:12.5px; text-align:center;">
                        <span style="font-size:11.5px; color:#64748b;">kursi</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div id="edit_prodi_quota_summary" style="margin-top:8px; font-size:12px; font-weight:600; color:#64748b;"></div>
    </div>
@endif
