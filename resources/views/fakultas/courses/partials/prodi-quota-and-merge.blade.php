{{-- Reusable JS Helpers: Pengaturan Lintas Prodi, Kuota per Prodi & Kuota Auditorium/Ruangan saat Input/Edit MKWU & MKWF --}}
<script>
const singleQuotaManualDirty = { add: false, edit: false };

function isLintasProdiSelected(prefix) {
    if (prefix === 'add') {
        const radioLintas = document.getElementById('add_lintas_prodi_1');
        return !!(radioLintas && radioLintas.checked);
    }
    const hiddenEdit = document.getElementById('edit_is_lintas_prodi');
    return !!(hiddenEdit && hiddenEdit.value === '1');
}

function toggleLintasProdiMode(prefix) {
    const isLintas = isLintasProdiSelected(prefix);
    const singleBlock = document.getElementById(`${prefix}_single_prodi_block`);
    const mergedBlock = document.getElementById(`${prefix}_merged_prodi_block`);
    const singleSelect = document.getElementById(`${prefix}_prodi_id`);
    const singleQuota = document.getElementById(`${prefix}_prodi_single_quota`);

    if (prefix === 'add') {
        const card0 = document.getElementById('add_card_lintas_0');
        const card1 = document.getElementById('add_card_lintas_1');
        if (card0 && card1) {
            if (isLintas) {
                card0.style.borderColor = '#cbd5e1';
                card0.style.background = '#ffffff';
                card0.style.color = '#334155';
                card1.style.borderColor = '#4f46e5';
                card1.style.background = '#eef2ff';
                card1.style.color = '#312e81';
            } else {
                card0.style.borderColor = '#2563eb';
                card0.style.background = '#eff6ff';
                card0.style.color = '#1e3a8a';
                card1.style.borderColor = '#cbd5e1';
                card1.style.background = '#ffffff';
                card1.style.color = '#334155';
            }
        }
    }

    if (isLintas) {
        if (singleBlock) singleBlock.style.display = 'none';
        if (singleSelect) singleSelect.disabled = true;
        if (singleQuota) singleQuota.disabled = true;
        if (mergedBlock) mergedBlock.style.display = 'block';

        document.querySelectorAll(`.prodi-quota-cb-${prefix}`).forEach((cb) => {
            cb.disabled = false;
            const inp = document.getElementById(`${prefix}_quota_input_${cb.dataset.prodiId}`);
            if (inp) inp.disabled = !cb.checked;
        });
        updateProdiQuotaSummary(prefix);
    } else {
        if (mergedBlock) mergedBlock.style.display = 'none';
        document.querySelectorAll(`.prodi-quota-cb-${prefix}`).forEach((cb) => {
            cb.disabled = true;
            const inp = document.getElementById(`${prefix}_quota_input_${cb.dataset.prodiId}`);
            if (inp) inp.disabled = true;
        });

        if (singleBlock) singleBlock.style.display = '';
        if (singleSelect) singleSelect.disabled = false;
        if (singleQuota) singleQuota.disabled = false;
        onSingleProdiQuotaInput(prefix, false);
    }
}

function onRoomCapacityInput(prefix) {
    const capEl = document.getElementById(`${prefix}_kapasitas`);
    const singleQuotaEl = document.getElementById(`${prefix}_prodi_single_quota`);
    const roomCap = capEl ? (parseInt(capEl.value, 10) || 0) : 0;

    if (!isLintasProdiSelected(prefix)) {
        if (singleQuotaEl && !singleQuotaManualDirty[prefix] && roomCap > 0) {
            singleQuotaEl.value = roomCap;
        }
        onSingleProdiQuotaInput(prefix, false);
    } else {
        updateProdiQuotaSummary(prefix);
    }
}

function onSingleProdiQuotaInput(prefix, markedManual = false) {
    if (markedManual) {
        singleQuotaManualDirty[prefix] = true;
    }
    const summaryEl = document.getElementById(`${prefix}_single_quota_summary`);
    const selectEl = document.getElementById(`${prefix}_prodi_id`);
    const quotaEl = document.getElementById(`${prefix}_prodi_single_quota`);
    const capEl = document.getElementById(`${prefix}_kapasitas`);
    if (!summaryEl) return;

    const prodiSelected = selectEl && selectEl.value !== '';
    const prodiQuota = quotaEl ? (parseInt(quotaEl.value, 10) || 0) : 0;
    const roomCap = capEl ? (parseInt(capEl.value, 10) || 0) : 0;

    if (!prodiSelected) {
        summaryEl.innerHTML = `<span style="color:#64748b;">Kuota Audit / Ruangan: <strong>${roomCap || 40}</strong> kursi (pilih Program Studi peserta di atas).</span>`;
        return;
    }

    if (roomCap > 0 && prodiQuota > roomCap) {
        summaryEl.innerHTML = `<span style="color:#dc2626;">Kuota Prodi (${prodiQuota} kursi) melebihi Kuota Audit/Ruangan (${roomCap} kursi)!</span> ` +
            `<button type="button" onclick="setRoomCapacity('${prefix}', ${prodiQuota})" style="background:#fee2e2; color:#b91c1c; border:1px solid #fca5a5; border-radius:4px; padding:1px 7px; font-size:11px; font-weight:700; cursor:pointer;">Set Ruang = ${prodiQuota}</button>`;
    } else {
        const sisaInfo = roomCap > prodiQuota ? ` (sisa kapasitas ruang: ${roomCap - prodiQuota} kursi)` : '';
        summaryEl.innerHTML = `<span style="color:#15803d;">Kuota Prodi: <strong>${prodiQuota}</strong> kursi &bull; Kuota Audit/Ruangan: <strong>${roomCap}</strong> kursi${sisaInfo}</span>`;
    }
}

function setRoomCapacity(prefix, newCap) {
    const capEl = document.getElementById(`${prefix}_kapasitas`);
    if (capEl && newCap > 0) {
        capEl.value = newCap;
    }
    if (isLintasProdiSelected(prefix)) {
        updateProdiQuotaSummary(prefix);
    } else {
        onSingleProdiQuotaInput(prefix, false);
    }
}

function syncRoomToProdiTotal(prefix) {
    const checked = Array.from(document.querySelectorAll(`.prodi-quota-cb-${prefix}:checked`));
    let total = 0;
    checked.forEach((cb) => {
        const inp = document.getElementById(`${prefix}_quota_input_${cb.dataset.prodiId}`);
        if (inp && !inp.disabled) {
            total += Math.max(0, parseInt(inp.value, 10) || 0);
        }
    });
    if (total > 0) {
        setRoomCapacity(prefix, total);
    }
}

function toggleProdiQuotaInput(prefix, prodiId) {
    const cb = document.querySelector(`.prodi-quota-cb-${prefix}[data-prodi-id="${prodiId}"]`);
    const inp = document.getElementById(`${prefix}_quota_input_${prodiId}`);
    if (!cb || !inp) return;
    inp.disabled = !cb.checked;
    if (cb.checked && (!inp.value || parseInt(inp.value, 10) <= 0)) {
        inp.value = 40;
    }
    updateProdiQuotaSummary(prefix);
}

function bagiRataKuotaProdi(prefix) {
    const checked = Array.from(document.querySelectorAll(`.prodi-quota-cb-${prefix}:checked`));
    if (checked.length === 0) {
        alert('Centang minimal 2 Program Studi terlebih dahulu untuk membagi kuota.');
        return;
    }

    const capEl = document.getElementById(`${prefix}_kapasitas`);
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
    updateProdiQuotaSummary(prefix);
}

function updateProdiQuotaSummary(prefix) {
    const checked = Array.from(document.querySelectorAll(`.prodi-quota-cb-${prefix}:checked`));
    const summaryEl = document.getElementById(`${prefix}_prodi_quota_summary`);
    const capEl = document.getElementById(`${prefix}_kapasitas`);
    if (!summaryEl) return;

    let total = 0;
    checked.forEach((cb) => {
        const pId = cb.dataset.prodiId;
        const inp = document.getElementById(`${prefix}_quota_input_${pId}`);
        if (inp && !inp.disabled) {
            total += Math.max(0, parseInt(inp.value, 10) || 0);
        }
    });

    const cap = capEl ? (parseInt(capEl.value, 10) || 0) : 0;

    if (checked.length < 2) {
        summaryEl.innerHTML = `<span style="color:#b45309;">Pilih minimal <strong>2 Program Studi</strong> untuk kelas gabungan lintas Prodi (terpilih: ${checked.length} Prodi).</span>`;
        return;
    }

    if (cap > 0 && total > cap) {
        summaryEl.innerHTML = `<span style="color:#dc2626;">Total kuota Prodi (<strong>${total}</strong> kursi) melebihi Kuota Audit/Ruangan (<strong>${cap}</strong> kursi)!</span> ` +
            `<button type="button" onclick="setRoomCapacity('${prefix}', ${total})" style="background:#fee2e2; color:#b91c1c; border:1px solid #fca5a5; border-radius:4px; padding:1px 8px; font-size:11px; font-weight:700; cursor:pointer; margin-left:4px;">Set Kuota Ruang = ${total}</button>`;
    } else {
        const sisaInfo = cap > total ? ` (sisa kapasitas ruang: ${cap - total} kursi)` : '';
        summaryEl.innerHTML = `<span style="color:#15803d;">Gabungan <strong>${checked.length} Prodi</strong> &bull; Total Kuota Prodi: <strong>${total}</strong> kursi | Kuota Audit/Ruangan: <strong>${cap || total}</strong> kursi${sisaInfo}</span>`;
    }
}

function populateEditProdiQuotas(prodiQuotas) {
    const singleBlock = document.getElementById('edit_single_prodi_block');
    const mergedBlock = document.getElementById('edit_merged_prodi_block');
    const singleSelect = document.getElementById('edit_prodi_id');
    const singleQuota = document.getElementById('edit_prodi_single_quota');
    const hiddenMode = document.getElementById('edit_is_lintas_prodi');
    const badgeEl = document.getElementById('edit_lintas_mode_badge');
    const capEl = document.getElementById('edit_kapasitas');
    const roomCap = capEl ? (parseInt(capEl.value, 10) || 40) : 40;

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
        // MK ini diinput sebagai Gabungan Lintas Prodi (terkunci pada mode Lintas Prodi)
        if (hiddenMode) hiddenMode.value = '1';
        if (badgeEl) {
            badgeEl.textContent = `Gabungan Lintas Prodi (${list.length} Prodi)`;
            badgeEl.style.background = '#eef2ff';
            badgeEl.style.color = '#4338ca';
            badgeEl.style.borderColor = '#c7d2fe';
        }
        if (singleBlock) singleBlock.style.display = 'none';
        if (singleSelect) { singleSelect.value = ''; singleSelect.disabled = true; }
        if (singleQuota) singleQuota.disabled = true;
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
        updateProdiQuotaSummary('edit');
    } else {
        // MK ini diinput sebagai Mandiri / Non-Lintas Prodi (terkunci pada mode 1 Prodi)
        if (hiddenMode) hiddenMode.value = '0';
        if (badgeEl) {
            badgeEl.textContent = 'Kelas Mandiri (Non-Lintas Prodi)';
            badgeEl.style.background = '#f0f9ff';
            badgeEl.style.color = '#0369a1';
            badgeEl.style.borderColor = '#bae6fd';
        }
        if (mergedBlock) mergedBlock.style.display = 'none';
        document.querySelectorAll('.prodi-quota-cb-edit').forEach((cb) => { cb.disabled = true; });
        if (singleBlock) singleBlock.style.display = '';
        if (singleSelect) {
            singleSelect.disabled = false;
            singleSelect.value = list.length === 1 ? String(list[0].prodi_id) : '';
        }
        if (singleQuota) {
            singleQuota.disabled = false;
            const qVal = list.length === 1 ? (parseInt(list[0].kuota, 10) || roomCap) : roomCap;
            singleQuota.value = qVal;
            singleQuotaManualDirty.edit = (qVal !== roomCap);
        }
        onSingleProdiQuotaInput('edit', false);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    toggleLintasProdiMode('add');

    const bindFormValidation = (formSelector, prefix) => {
        const formEl = document.querySelector(formSelector);
        if (!formEl) return;
        formEl.addEventListener('submit', function (e) {
            const capEl = document.getElementById(`${prefix}_kapasitas`);
            const roomCap = capEl ? (parseInt(capEl.value, 10) || 0) : 0;

            if (isLintasProdiSelected(prefix)) {
                const checked = Array.from(document.querySelectorAll(`.prodi-quota-cb-${prefix}:checked`));
                if (checked.length < 2) {
                    e.preventDefault();
                    alert('Untuk mata kuliah Gabungan Lintas Prodi, pilih minimal 2 Program Studi beserta kuota masing-masing Prodi.');
                    return;
                }
                let totalProdi = 0;
                checked.forEach((cb) => {
                    const inp = document.getElementById(`${prefix}_quota_input_${cb.dataset.prodiId}`);
                    if (inp && !inp.disabled) totalProdi += Math.max(0, parseInt(inp.value, 10) || 0);
                });
                if (roomCap > 0 && totalProdi > roomCap) {
                    e.preventDefault();
                    alert(`Total kuota Prodi (${totalProdi} kursi) tidak boleh melebihi Kuota Audit / Ruangan (${roomCap} kursi).`);
                    return;
                }
            } else {
                const sel = document.getElementById(`${prefix}_prodi_id`);
                const sq = document.getElementById(`${prefix}_prodi_single_quota`);
                const prodiQuota = sq ? (parseInt(sq.value, 10) || 0) : 0;
                if (sel && sel.value !== '' && roomCap > 0 && prodiQuota > roomCap) {
                    e.preventDefault();
                    alert(`Kuota Mahasiswa Prodi (${prodiQuota} kursi) tidak boleh melebihi Kuota Audit / Ruangan (${roomCap} kursi).`);
                    return;
                }
            }
        });
    };

    bindFormValidation('#modalAddCourse form', 'add');
    bindFormValidation('#formEditCourse', 'edit');
});
</script>
