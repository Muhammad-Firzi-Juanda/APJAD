{{-- Reusable Modal & JS: Gabung Kelas Lintas Prodi + Pembagian Kuota Prodi (MKWU / MKWF) --}}
@php
    $mergeCategoryCode = $categoryCode ?? 'UNV';
    $mergeCategoryLabel = $mergeCategoryCode === 'UNV' ? 'MKWU' : 'MKWF';
@endphp

<div id="modalMergeCourses" class="modal-backdrop">
    <div class="modal-window" style="max-width: 660px;">
        <div class="modal-header-blue" style="background:linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);">
            <h3>Gabung Kelas {{ $mergeCategoryLabel }} Lintas Prodi</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            <div style="background:#eef2ff; border:1px solid #c7d2fe; color:#312e81; padding:10px 14px; border-radius:8px; font-size:12.5px; margin-bottom:14px;">
                <strong>Aturan Penggabungan:</strong> Sesama <strong>{{ $mergeCategoryLabel }}</strong> dari <strong>Prodi berbeda</strong> dengan <strong>Dosen Ketua yang sama</strong> akan digabung menjadi <strong>1 kelas &amp; 1 jadwal bersama</strong>. Dosen Anggota yang berbeda akan otomatis digabung tanpa duplikat.
            </div>

            <div id="mergeValidationWarning" style="display:none; background:#fee2e2; border:1px solid #fca5a5; color:#b91c1c; padding:10px 14px; border-radius:8px; font-size:12.5px; font-weight:600; margin-bottom:14px;"></div>

            <form action="{{ route('fakultas.courses.merge') }}" method="POST" id="formMergeCourses" class="modal-form">
                @csrf
                <input type="hidden" name="category_code" value="{{ $mergeCategoryCode }}">
                <div id="mergeCourseIdsContainer"></div>

                {{-- Daftar MK terpilih --}}
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px; margin-bottom:14px;">
                    <div style="font-size:12px; font-weight:700; color:#475569; text-transform:uppercase; margin-bottom:8px;">Kelas yang Akan Digabungkan</div>
                    <div id="mergeSelectedList" style="display:flex; flex-direction:column; gap:6px; font-size:12.5px;"></div>
                </div>

                <div class="modal-form-row">
                    <label for="merge_name">Nama MK Gabungan</label>
                    <div class="modal-input-container">
                        <input type="text" id="merge_name" name="merged_name" required>
                    </div>
                </div>

                <div class="modal-form-row">
                    <label>Kelas &amp; Total Kapasitas</label>
                    <div class="modal-input-container" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div>
                            <input type="text" id="merge_kelas" name="merged_kelas" value="A" style="text-transform:uppercase;" required>
                            <span style="font-size:11px; color:#64748b;">Label Kelas Gabungan</span>
                        </div>
                        <div>
                            <input type="number" id="merge_kapasitas" name="kapasitas_per_kelas" min="1" max="500" value="100" required oninput="updateProdiQuotaSummary('merge')">
                            <span style="font-size:11px; color:#64748b;">Total Kuota MK / Ruangan</span>
                        </div>
                    </div>
                </div>

                {{-- Pembagian Kuota per Prodi --}}
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin:14px 0;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; gap:8px; flex-wrap:wrap;">
                        <span style="font-size:13px; font-weight:700; color:#1e293b;">Pembagian Kuota per Program Studi (Min. 2 Prodi)</span>
                        <button type="button" onclick="bagiRataKuotaProdi('merge')" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; padding:4px 10px; border-radius:6px; font-size:11.5px; font-weight:700; cursor:pointer;">
                            Bagi Rata Kuota
                        </button>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:8px;" id="merge_prodi_quota_list">
                        @foreach($prodis as $p)
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; background:#fff; border:1px solid #e2e8f0; border-radius:6px; padding:7px 10px;">
                                <label style="display:flex; align-items:center; gap:8px; font-size:12.5px; font-weight:600; color:#1e293b; cursor:pointer; flex:1; margin:0;">
                                    <input type="checkbox" name="prodi_ids[]" value="{{ $p->id }}" class="prodi-quota-cb-merge" data-prodi-id="{{ $p->id }}" onchange="toggleProdiQuotaInput('merge', {{ $p->id }})" style="width:15px; height:15px; accent-color:#4f46e5;">
                                    <span>{{ $p->nama }}</span>
                                </label>
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <input type="number" name="prodi_quota_map[{{ $p->id }}]" id="merge_quota_input_{{ $p->id }}" min="1" max="500" value="50" disabled oninput="updateProdiQuotaSummary('merge')" style="width:80px; padding:5px 8px; border:1px solid #cbd5e1; border-radius:5px; font-size:12.5px; text-align:center;">
                                    <span style="font-size:11.5px; color:#64748b;">kursi</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div id="merge_prodi_quota_summary" style="margin-top:8px; font-size:12px; font-weight:600; color:#475569;"></div>
                </div>

                {{-- Preview Tim Dosen Gabungan --}}
                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:12px 14px; margin-bottom:16px; font-size:12.5px; color:#166534;">
                    <div style="font-weight:700; margin-bottom:4px;">Pratinjau Tim Dosen Hasil Gabungan</div>
                    <div id="mergeDosenPreview">-</div>
                </div>

                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalMergeCourses')">Batal</button>
                    <button type="submit" id="btnSubmitMergeCourses" class="btn-modal-submit" style="background:#4f46e5; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Gabungkan Kelas Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleProdiQuotaInput(prefix, prodiId) {
    const cb = document.querySelector(`.prodi-quota-cb-${prefix}[data-prodi-id="${prodiId}"]`);
    const inp = document.getElementById(`${prefix}_quota_input_${prodiId}`);
    if (!cb || !inp) return;
    inp.disabled = !cb.checked;
    if (cb.checked && (!inp.value || parseInt(inp.value, 10) <= 0)) {
        const capEl = document.getElementById(prefix === 'add' ? 'add_kapasitas' : (prefix === 'edit' ? 'edit_kapasitas' : 'merge_kapasitas'));
        const checkedCount = document.querySelectorAll(`.prodi-quota-cb-${prefix}:checked`).length || 1;
        const cap = capEl ? (parseInt(capEl.value, 10) || 40) : 40;
        inp.value = Math.max(1, Math.floor(cap / checkedCount));
    }
    updateProdiQuotaSummary(prefix, true);
}

function bagiRataKuotaProdi(prefix) {
    const checked = Array.from(document.querySelectorAll(`.prodi-quota-cb-${prefix}:checked`));
    if (checked.length === 0) return;

    const capEl = document.getElementById(prefix === 'add' ? 'add_kapasitas' : (prefix === 'edit' ? 'edit_kapasitas' : 'merge_kapasitas'));
    const totalCap = capEl ? (parseInt(capEl.value, 10) || (checked.length * 40)) : (checked.length * 40);
    const base = Math.floor(totalCap / checked.length);
    let rem = totalCap - (base * checked.length);

    checked.forEach((cb) => {
        const pId = cb.dataset.prodiId;
        const inp = document.getElementById(`${prefix}_quota_input_${pId}`);
        if (inp) {
            const val = Math.max(1, base + (rem > 0 ? 1 : 0));
            if (rem > 0) rem--;
            inp.disabled = false;
            inp.value = val;
        }
    });
    updateProdiQuotaSummary(prefix, false);
}

function updateProdiQuotaSummary(prefix, syncCapacityIfBigger = false) {
    const checked = Array.from(document.querySelectorAll(`.prodi-quota-cb-${prefix}:checked`));
    const summaryEl = document.getElementById(`${prefix}_prodi_quota_summary`);
    const capEl = document.getElementById(prefix === 'add' ? 'add_kapasitas' : (prefix === 'edit' ? 'edit_kapasitas' : 'merge_kapasitas'));

    let total = 0;
    checked.forEach((cb) => {
        const pId = cb.dataset.prodiId;
        const inp = document.getElementById(`${prefix}_quota_input_${pId}`);
        if (inp && !inp.disabled) {
            total += Math.max(0, parseInt(inp.value, 10) || 0);
        }
    });

    if (syncCapacityIfBigger && capEl && total > 0) {
        capEl.value = total;
    }

    if (!summaryEl) return;
    if (checked.length === 0) {
        summaryEl.innerHTML = '<span style="color:#64748b;">Belum ada Prodi dipilih (opsional — jika kosong berlaku umum).</span>';
        return;
    }

    const cap = capEl ? (parseInt(capEl.value, 10) || 0) : 0;
    if (cap > 0 && total > cap) {
        summaryEl.innerHTML = `<span style="color:#dc2626;">Total kuota Prodi (${total} kursi) melebihi kapasitas kelas (${cap} kursi)! Sesuaikan kapasitas atau klik Bagi Rata.</span>`;
    } else {
        const labelGab = checked.length > 1 ? `Kelas Gabungan ${checked.length} Prodi` : '1 Prodi';
        summaryEl.innerHTML = `<span style="color:#15803d;">${labelGab} &bull; Total kuota Prodi: <strong>${total}</strong> / ${cap || total} kursi</span>`;
    }
}

function populateEditProdiQuotas(prodiQuotas) {
    const singleBlock = document.getElementById('edit_single_prodi_block');
    const mergedBlock = document.getElementById('edit_merged_prodi_block');
    const singleSelect = document.getElementById('edit_prodi_id');
    const list = Array.isArray(prodiQuotas) ? prodiQuotas.filter(it => it && it.prodi_id) : [];

    document.querySelectorAll('.prodi-quota-cb-edit').forEach((cb) => {
        cb.checked = false;
        cb.disabled = false;
        const inp = document.getElementById(`edit_quota_input_${cb.dataset.prodiId}`);
        if (inp) {
            inp.disabled = true;
            inp.value = 40;
        }
    });

    if (list.length > 1) {
        // Kelas gabungan lintas Prodi: tampilkan pembagian kuota multi-prodi
        if (singleBlock) singleBlock.style.display = 'none';
        if (singleSelect) { singleSelect.value = ''; singleSelect.disabled = true; }
        if (mergedBlock) mergedBlock.style.display = 'block';

        list.forEach((item) => {
            const cb = document.querySelector(`.prodi-quota-cb-edit[data-prodi-id="${item.prodi_id}"]`);
            const inp = document.getElementById(`edit_quota_input_${item.prodi_id}`);
            if (cb && inp) {
                cb.checked = true;
                inp.disabled = false;
                inp.value = item.kuota || 40;
            }
        });
        updateProdiQuotaSummary('edit', false);
    } else {
        // Kelas mandiri (0 atau 1 Prodi): tampilkan dropdown sederhana "Untuk Program Studi"
        if (mergedBlock) mergedBlock.style.display = 'none';
        document.querySelectorAll('.prodi-quota-cb-edit').forEach((cb) => { cb.disabled = true; });
        if (singleBlock) singleBlock.style.display = '';
        if (singleSelect) {
            singleSelect.disabled = false;
            singleSelect.value = list.length === 1 ? String(list[0].prodi_id) : '';
        }
    }
}

function openMergeModal() {
    const checkedBoxes = Array.from(document.querySelectorAll('.course-checkbox:checked'));
    if (checkedBoxes.length < 2) {
        alert('Pilih minimal 2 mata kuliah (centang checkbox di tabel) untuk menggabungkan kelas lintas Prodi.');
        return;
    }

    const items = checkedBoxes.map(cb => {
        let pq = [];
        try { pq = JSON.parse(cb.dataset.prodiQuotas || '[]'); } catch (e) { pq = []; }
        return {
            id: cb.value,
            code: cb.dataset.code || '',
            name: cb.dataset.name || '',
            sks: parseInt(cb.dataset.sks || '2', 10),
            kelas: cb.dataset.kelas || 'A',
            kapasitas: parseInt(cb.dataset.kapasitas || '40', 10),
            ketuaId: cb.dataset.dosenKetuaId || '',
            ketuaNama: cb.dataset.dosenKetuaNama || 'Belum diatur',
            anggotaNames: (cb.dataset.dosenAnggotaNames || '').split('|').filter(Boolean),
            prodiQuotas: Array.isArray(pq) ? pq : [],
        };
    });

    const idsContainer = document.getElementById('mergeCourseIdsContainer');
    idsContainer.innerHTML = '';
    items.forEach(it => {
        const h = document.createElement('input');
        h.type = 'hidden';
        h.name = 'course_ids[]';
        h.value = it.id;
        idsContainer.appendChild(h);
    });

    const listEl = document.getElementById('mergeSelectedList');
    listEl.innerHTML = items.map(it => {
        const pqText = it.prodiQuotas.length
            ? it.prodiQuotas.map(p => `${p.prodi_nama} (${p.kuota})`).join(', ')
            : 'Prodi belum diatur';
        return `<div style="background:#fff; border:1px solid #e2e8f0; border-radius:6px; padding:6px 10px; display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
            <span><strong>[${it.code}]</strong> ${it.name} (${it.sks} SKS, Kelas ${it.kelas})</span>
            <span style="color:#4f46e5; font-weight:600;">${pqText}</span>
        </div>`;
    }).join('');

    document.getElementById('merge_name').value = items[0].name;
    document.getElementById('merge_kelas').value = items[0].kelas || 'A';

    // Validasi client-side Dosen Ketua & SKS
    const uniqueKetua = [...new Set(items.map(i => i.ketuaId).filter(Boolean))];
    const uniqueSks = [...new Set(items.map(i => i.sks))];
    const warnEl = document.getElementById('mergeValidationWarning');
    const submitBtn = document.getElementById('btnSubmitMergeCourses');
    const warnings = [];
    if (uniqueKetua.length > 1) {
        warnings.push('Dosen Ketua pada kelas-kelas yang dipilih berbeda! Dosen Ketua harus sama untuk menggabungkan kelas.');
    }
    if (uniqueSks.length > 1) {
        warnings.push('Jumlah SKS pada kelas-kelas yang dipilih berbeda.');
    }
    if (warnings.length > 0) {
        warnEl.innerHTML = warnings.join('<br>');
        warnEl.style.display = 'block';
        if (submitBtn) submitBtn.disabled = true;
        if (submitBtn) submitBtn.style.opacity = '0.5';
    } else {
        warnEl.style.display = 'none';
        if (submitBtn) submitBtn.disabled = false;
        if (submitBtn) submitBtn.style.opacity = '1';
    }

    // Preview tim dosen gabungan unik
    const ketuaDisplay = items.find(i => i.ketuaId)?.ketuaNama || 'Belum diatur';
    const anggotaUnique = [...new Set(items.flatMap(i => i.anggotaNames).filter(n => n && n !== ketuaDisplay))];
    document.getElementById('mergeDosenPreview').innerHTML =
        `<div><strong>Ketua:</strong> ${ketuaDisplay}</div>` +
        `<div><strong>Anggota Gabungan:</strong> ${anggotaUnique.length ? anggotaUnique.join(', ') : 'Tidak ada'}</div>`;

    // Pre-fill prodi quotas dari MK sumber
    document.querySelectorAll('.prodi-quota-cb-merge').forEach(cb => {
        cb.checked = false;
        const inp = document.getElementById(`merge_quota_input_${cb.dataset.prodiId}`);
        if (inp) { inp.disabled = true; inp.value = 50; }
    });

    const combinedMap = {};
    items.forEach(it => {
        it.prodiQuotas.forEach(pq => {
            if (!pq.prodi_id) return;
            combinedMap[pq.prodi_id] = (combinedMap[pq.prodi_id] || 0) + (parseInt(pq.kuota, 10) || 0);
        });
    });

    let sumInitial = 0;
    Object.keys(combinedMap).forEach(pId => {
        const cb = document.querySelector(`.prodi-quota-cb-merge[data-prodi-id="${pId}"]`);
        const inp = document.getElementById(`merge_quota_input_${pId}`);
        if (cb && inp) {
            cb.checked = true;
            inp.disabled = false;
            inp.value = combinedMap[pId];
            sumInitial += combinedMap[pId];
        }
    });

    const fallbackCap = items.reduce((acc, it) => acc + (it.kapasitas || 40), 0);
    document.getElementById('merge_kapasitas').value = sumInitial > 0 ? sumInitial : fallbackCap;
    updateProdiQuotaSummary('merge', false);

    openModal('modalMergeCourses');
}
</script>
